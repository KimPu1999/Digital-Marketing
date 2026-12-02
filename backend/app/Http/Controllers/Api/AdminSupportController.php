<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminSupportController extends Controller
{
    private const STATUSES = ['open', 'in_progress', 'waiting_for_customer', 'waiting_for_support', 'resolved', 'closed'];

    public function dashboard(Request $request)
    {
        $query = $this->tickets($request);
        $counts = collect(self::STATUSES)->mapWithKeys(fn (string $status): array => [$status => (clone $query)->where('support_tickets.status', $status)->count()]);

        return response()->json(['data' => ['counts' => $counts, 'total' => (clone $query)->count()]]);
    }

    public function index(Request $request)
    {
        $query = $this->tickets($request)->select('support_tickets.*', 'clients.identifier as client_identifier', 'clients.full_name as client_name', 'users.name as customer_name', 'assignee.name as assignee_name')
            ->join('clients', 'clients.id', '=', 'support_tickets.client_id')
            ->join('users', 'users.id', '=', 'support_tickets.user_id')
            ->leftJoin('users as assignee', 'assignee.id', '=', 'support_tickets.assigned_to')
            ->when($request->filled('status'), fn ($q) => $q->where('support_tickets.status', $request->string('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('support_tickets.priority', $request->string('priority')))
            ->when($request->filled('category'), fn ($q) => $q->where('support_tickets.category', $request->string('category')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($nested) => $nested->where('support_tickets.number', 'like', $term)->orWhere('support_tickets.subject', 'like', $term)->orWhere('clients.full_name', 'like', $term)->orWhere('users.name', 'like', $term));
            });

        return response()->json($query->latest('support_tickets.updated_at')->paginate(min($request->integer('per_page', 25), 100)));
    }

    public function show(Request $request, int $id)
    {
        $ticket = $this->tickets($request)->select('support_tickets.*', 'clients.identifier as client_identifier', 'clients.full_name as client_name', 'users.name as customer_name', 'users.email as customer_email', 'assignee.name as assignee_name')
            ->join('clients', 'clients.id', '=', 'support_tickets.client_id')->join('users', 'users.id', '=', 'support_tickets.user_id')->leftJoin('users as assignee', 'assignee.id', '=', 'support_tickets.assigned_to')->where('support_tickets.id', $id)->firstOrFail();
        $replies = DB::table('support_ticket_replies')->join('users', 'users.id', '=', 'support_ticket_replies.user_id')->where('ticket_id', $id)->orderBy('support_ticket_replies.created_at')->get(['support_ticket_replies.*', 'users.name as sender_name', 'users.email as sender_email']);

        return response()->json(['data' => $ticket, 'replies' => $replies]);
    }

    public function agents(Request $request)
    {
        return response()->json(['data' => DB::table('users')->where('status', 'active')->whereNotIn('id', [$request->user()->id])->whereNotIn('id', function ($q): void { $q->select('id')->from('users')->whereIn('id', function ($inner): void { $inner->select('model_id')->from('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->where('model_type', 'App\\Models\\User')->where('roles.slug', 'customer'); }); })->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function reply(Request $request, int $id)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $ticket = $this->ticketOrFail($request, $id);
        $reply = DB::transaction(function () use ($data, $ticket, $request) {
            $replyId = DB::table('support_ticket_replies')->insertGetId(['ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'body' => $data['body'], 'is_internal' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('support_tickets')->where('id', $ticket->id)->update(['status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status, 'updated_at' => now()]);
            $this->log($ticket->id, $request->user()->id, 'reply_sent', ['internal' => false]);
            return DB::table('support_ticket_replies')->find($replyId);
        });

        return response()->json(['data' => $reply], 201);
    }

    public function note(Request $request, int $id)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $ticket = $this->ticketOrFail($request, $id);
        $reply = DB::transaction(function () use ($data, $ticket, $request) {
            $replyId = DB::table('support_ticket_replies')->insertGetId(['ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'body' => $data['body'], 'is_internal' => true, 'created_at' => now(), 'updated_at' => now()]);
            $this->log($ticket->id, $request->user()->id, 'internal_note_added');
            return DB::table('support_ticket_replies')->find($replyId);
        });

        return response()->json(['data' => $reply], 201);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['status' => ['sometimes', 'in:'.implode(',', self::STATUSES)], 'priority' => ['sometimes', 'in:low,normal,high,urgent'], 'assigned_to' => ['nullable', 'integer', 'exists:users,id']]);
        $ticket = $this->ticketOrFail($request, $id);
        if (array_key_exists('assigned_to', $data) && $data['assigned_to']) abort_unless(DB::table('users')->where('id', $data['assigned_to'])->where('status', 'active')->exists(), 422, 'The selected support agent is inactive.');
        if (isset($data['status']) && ! $this->transitionAllowed($ticket->status, $data['status'])) abort(422, 'This ticket status transition is not allowed.');
        $changes = $data;
        if (($data['status'] ?? null) === 'closed') $changes['closed_at'] = now();
        if (($data['status'] ?? null) && $data['status'] !== 'closed') $changes['closed_at'] = null;
        $changes['updated_at'] = now();
        DB::transaction(function () use ($ticket, $changes, $request, $data): void {
            DB::table('support_tickets')->where('id', $ticket->id)->update($changes);
            $this->log($ticket->id, $request->user()->id, 'ticket_updated', ['changes' => array_keys($data)]);
        });

        return response()->json(['data' => DB::table('support_tickets')->find($ticket->id)]);
    }

    private function tickets(Request $request)
    {
        $query = DB::table('support_tickets');
        $companyId = $request->user()?->company_id;
        if ($companyId) $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('clients')->whereColumn('clients.id', 'support_tickets.client_id')->where('clients.company_id', $companyId));
        return $query;
    }

    private function ticketOrFail(Request $request, int $id)
    {
        return $this->tickets($request)->where('id', $id)->firstOrFail();
    }

    private function transitionAllowed(string $from, string $to): bool
    {
        if ($from === $to) return true;
        $transitions = ['open' => ['in_progress'], 'in_progress' => ['waiting_for_customer', 'waiting_for_support', 'resolved'], 'waiting_for_customer' => ['waiting_for_support', 'in_progress', 'resolved'], 'waiting_for_support' => ['in_progress', 'resolved'], 'resolved' => ['closed', 'in_progress'], 'closed' => ['in_progress']];
        return in_array($to, $transitions[$from] ?? [], true);
    }

    private function log(int $ticketId, int $userId, string $event, array $metadata = []): void
    {
        if (DB::getSchemaBuilder()->hasTable('support_ticket_activity_logs')) DB::table('support_ticket_activity_logs')->insert(['ticket_id' => $ticketId, 'user_id' => $userId, 'event' => $event, 'metadata' => json_encode($metadata), 'created_at' => now(), 'updated_at' => now()]);
    }
}
