<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Consultation;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\CrmAttachment;
use App\Models\CrmNote;
use App\Models\CrmQuotation;
use App\Models\CrmSegment;
use App\Models\CrmSetting;
use App\Models\Deal;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadScoreRule;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\CrmAccessScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminCrmOperationsController extends Controller
{
    private const MODELS = ['clients' => Client::class, 'companies' => Company::class, 'contacts' => Contact::class, 'leads' => Lead::class, 'deals' => Deal::class, 'follow-ups' => FollowUp::class];

    public function archive(Request $request, string $resource, int $id)
    {
        $map = ['clients' => Client::class, 'companies' => Company::class, 'contacts' => Contact::class];
        abort_unless(isset($map[$resource]), 404);
        $model = $map[$resource]::findOrFail($id);
        $model->delete();
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => $model::class, 'auditable_id' => $model->id, 'action' => 'crm.'.$resource.'.archived', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['message' => ucfirst($resource).' archived.']);
    }

    public function restore(Request $request, string $resource, int $id)
    {
        $map = ['clients' => Client::class, 'companies' => Company::class, 'contacts' => Contact::class];
        abort_unless(isset($map[$resource]), 404);
        $model = $map[$resource]::withTrashed()->findOrFail($id);
        abort_if(! $model->trashed(), 422, 'The record is already active.');
        $model->restore();
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => $model::class, 'auditable_id' => $model->id, 'action' => 'crm.'.$resource.'.restored', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['data' => $model->fresh(), 'message' => ucfirst($resource).' restored.']);
    }

    public function timeline(Request $request, string $resource, int $id)
    {
        $map = ['clients' => Client::class, 'companies' => Company::class, 'contacts' => Contact::class, 'leads' => Lead::class, 'deals' => Deal::class];
        abort_unless(isset($map[$resource]), 404);
        $model = CrmAccessScope::apply($map[$resource]::query(), $request->user(), $resource)->findOrFail($id);
        $events = collect([['type' => 'record.created', 'title' => ucfirst($resource).' created', 'description' => null, 'created_at' => $model->created_at, 'actor_id' => null]]);
        $append = function ($items, string $type) use (&$events): void {
            foreach ($items as $item) {
                $events->push(['type' => $type, 'title' => $item->title ?? $item->subject ?? $item->body ?? $type, 'description' => $item->description ?? $item->content ?? $item->notes ?? null, 'created_at' => $item->created_at, 'actor_id' => $item->created_by ?? $item->user_id ?? $item->assigned_to ?? null, 'id' => $item->id]);
            }
        };
        $append(CrmActivity::where('related_type', $map[$resource])->where('related_id', $model->id)->latest()->get(), 'activity');
        $append(Communication::where('communicable_type', $map[$resource])->where('communicable_id', $model->id)->latest()->get(), 'communication');
        $append(CrmNote::where('notable_type', $map[$resource])->where('notable_id', $model->id)->latest()->get(), 'note');
        if ($resource === 'clients') {
            $append(FollowUp::where('client_id', $model->id)->latest()->get(), 'follow-up');
            $append(Deal::where('client_id', $model->id)->latest()->get(), 'deal');
        }if ($resource === 'leads') {
            $append(FollowUp::where('lead_id', $model->id)->latest()->get(), 'follow-up');
            $append(Consultation::where('lead_id', $model->id)->latest()->get(), 'consultation');
        }

        return response()->json(['data' => $events->sortByDesc('created_at')->values()]);
    }

    public function inquiries(Request $request)
    {
        $leads = Lead::query()->select(['id', 'full_name', 'email', 'company_name', 'status', 'source', 'created_at'])->where('is_spam', false);
        $quotes = QuoteRequest::query()->select(['id', 'full_name', 'email', 'company_name', 'status', 'created_at'])->where('is_spam', false);
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $leads->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('company_name', 'like', $term));
            $quotes->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('company_name', 'like', $term));
        }$rows = $leads->get()->map(fn ($row) => $row->setAttribute('inquiry_type', 'contact'))->concat($quotes->get()->map(fn ($row) => $row->setAttribute('inquiry_type', 'project')))->sortByDesc('created_at')->values();

        return response()->json(['data' => $rows]);
    }

    public function showInquiry(Request $request, int $id)
    {
        $type = $request->string('type')->toString();
        $query = $type === 'project' ? QuoteRequest::query() : Lead::query();
        $record = $query->with($type === 'project' ? ['service', 'assignee', 'lead'] : ['notes.user', 'assignee', 'quoteRequests'])->whereKey($id)->where('is_spam', false)->first();

        if (! $record && $type === '') {
            $record = QuoteRequest::with(['service', 'assignee', 'lead'])->whereKey($id)->where('is_spam', false)->first();
        }

        abort_unless($record, 404, 'The requested inquiry was not found.');

        return response()->json(['data' => $record->setAttribute('inquiry_type', $record instanceof QuoteRequest ? 'project' : 'contact')]);
    }

    public function calendar(Request $request)
    {
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $consultations = Consultation::with(['lead:id,full_name', 'client:id,full_name'])->whereBetween('starts_at', [$from, $to])->get()->map(fn ($event) => ['id' => $event->id, 'type' => 'consultation', 'title' => $event->type, 'starts_at' => $event->starts_at, 'ends_at' => $event->starts_at->copy()->addMinutes($event->duration_minutes), 'status' => $event->status, 'assigned_to' => $event->assigned_to, 'related' => $event->lead?->full_name ?? $event->client?->full_name]);
        $followUps = FollowUp::with(['lead:id,full_name', 'client:id,full_name'])->whereBetween('due_at', [$from, $to])->get()->map(fn ($event) => ['id' => $event->id, 'type' => 'follow-up', 'title' => $event->title, 'starts_at' => $event->due_at, 'ends_at' => $event->due_at, 'status' => $event->status, 'assigned_to' => $event->assigned_to, 'related' => $event->lead?->full_name ?? $event->client?->full_name]);
        $activities = CrmActivity::query()->whereNotNull('scheduled_at')->whereBetween('scheduled_at', [$from, $to])->get()->map(fn ($event) => ['id' => $event->id, 'type' => 'activity', 'title' => $event->subject, 'starts_at' => $event->scheduled_at, 'ends_at' => $event->scheduled_at, 'status' => $event->completed_at ? 'completed' : 'scheduled', 'assigned_to' => $event->assigned_to]);

        return response()->json(['data' => $consultations->concat($followUps)->concat($activities)->sortBy('starts_at')->values(), 'range' => ['from' => $from, 'to' => $to]]);
    }

    public function scoringRules()
    {
        return response()->json(['data' => LeadScoreRule::orderBy('category')->get()]);
    }

    public function updateScoringRule(Request $request, int $id)
    {
        $rule = LeadScoreRule::findOrFail($id);
        $data = $request->validate(['label' => 'sometimes|string|max:120', 'weight' => 'sometimes|integer|min:0|max:100', 'is_enabled' => 'sometimes|boolean', 'criteria' => 'sometimes|array']);
        $rule->update($data);

        return response()->json(['data' => $rule->fresh()]);
    }

    public function quotations(Request $request)
    {
        $query = CrmQuotation::with(['client', 'company', 'deal', 'items'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where('number', 'like', $term);
        }

        return response()->json(['data' => $query->paginate(min(max((int) $request->input('per_page', 20), 1), 100))]);
    }

    public function storeQuotation(Request $request)
    {
        $data = $request->validate(['client_id' => 'nullable|exists:clients,id', 'company_id' => 'nullable|exists:companies,id', 'deal_id' => 'nullable|exists:deals,id', 'currency' => 'required|string|size:3', 'discount' => 'nullable|numeric|min:0', 'valid_until' => 'nullable|date', 'notes' => 'nullable|string|max:10000', 'items' => 'required|array|min:1', 'items.*.service_id' => 'nullable|exists:services,id', 'items.*.package_id' => 'nullable|exists:packages,id', 'items.*.description' => 'required|string|max:255', 'items.*.quantity' => 'required|numeric|min:0.01', 'items.*.unit_price' => 'required|numeric|min:0']);

        return DB::transaction(function () use ($request, $data) {
            $items = $data['items'];
            unset($data['items']);
            $subtotal = collect($items)->sum(fn ($item) => (float) $item['quantity'] * (float) $item['unit_price']);
            $discount = (float) ($data['discount'] ?? 0);
            $quote = CrmQuotation::create($data + ['number' => 'QT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)), 'created_by' => $request->user()->id, 'subtotal' => $subtotal, 'total' => max(0, $subtotal - $discount)]);
            foreach ($items as $item) {
                $quote->items()->create($item + ['currency' => $data['currency']]);
            }AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => CrmQuotation::class, 'auditable_id' => $quote->id, 'action' => 'crm.quotation_created', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

            return response()->json(['data' => $quote->load('items')], 201);
        });
    }

    public function showQuotation(int $id)
    {
        return response()->json(['data' => CrmQuotation::with(['client', 'company', 'deal', 'items.service', 'items.package'])->findOrFail($id)]);
    }

    public function updateQuotation(Request $request, int $id)
    {
        $quote = CrmQuotation::findOrFail($id);
        abort_if($quote->status !== 'draft', 422, 'Only draft quotations can be edited.');
        $data = $request->validate(['status' => 'sometimes|in:draft,sent,accepted,rejected,expired', 'valid_until' => 'nullable|date', 'notes' => 'nullable|string|max:10000']);
        $quote->update($data);

        return response()->json(['data' => $quote->fresh('items')]);
    }

    public function show(Request $request, string $resource, int $id)
    {
        abort_unless(isset(self::MODELS[$resource]), 404);
        $model = CrmAccessScope::apply(self::MODELS[$resource]::query(), $request->user(), $resource);
        if ($resource === 'clients') {
            $model->with(['company', 'user', 'contacts', 'deals', 'followUps']);
        }if ($resource === 'deals') {
            $model->with(['lead', 'client', 'company', 'pipeline', 'stage', 'history']);
        }if ($resource === 'leads') {
            $model->with(['notes.user', 'assignee']);
        }

        return response()->json(['data' => $model->findOrFail($id)]);
    }

    public function linkClient(Request $request, int $id)
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'role' => ['nullable', 'in:owner,administrator,billing_contact,marketing_reviewer,project_reviewer,viewer']]);

        return DB::transaction(function () use ($request, $id, $data) {
            $client = CrmAccessScope::apply(Client::query(), $request->user(), 'clients')->lockForUpdate()->findOrFail($id);
            $customer = \App\Models\User::with('roles')->whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            // Existing registration can create an active account before role assignment;
            // allow that neutral account, but never link an administrator account.
            $eligibleCustomer = $customer->isActive() && ! $customer->isAdministrator() && ($customer->hasRole('customer') || ! $customer->roles->count());
            abort_unless($eligibleCustomer, 422, 'Only an active customer account can be linked.');
            abort_unless($client->status === 'active', 422, 'Only an active client organization can be linked.');
            abort_if($client->user_id && (int) $client->user_id !== (int) $customer->id, 409, 'This client already has a different primary account.');
            abort_if(Client::where('user_id', $customer->id)->where('id', '!=', $client->id)->exists(), 422, 'That account is already linked to another client.');

            $now = now();
            $client->update(['user_id' => $customer->id, 'membership_verified_at' => $now]);
            $membership = DB::table('client_memberships')->where(['client_id' => $client->id, 'user_id' => $customer->id])->first();
            $membershipValues = ['company_id' => $client->company_id, 'role' => $data['role'] ?? 'owner', 'status' => 'active', 'verified_at' => $now, 'updated_at' => $now];
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'activated_by')) $membershipValues['activated_by'] = $request->user()->id;
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'activated_at')) $membershipValues['activated_at'] = $now;
            if ($membership) {
                DB::table('client_memberships')->where('id', $membership->id)->update($membershipValues);
            } else {
                DB::table('client_memberships')->insert($membershipValues + ['client_id' => $client->id, 'user_id' => $customer->id, 'created_at' => $now]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => Client::class, 'auditable_id' => $client->id, 'action' => 'crm.client_account_linked', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => ['linked_user_id' => $customer->id, 'role' => $data['role'] ?? 'owner']]);

            return response()->json(['data' => $client->fresh('user')]);
        });
    }

    public function membershipAccounts(Request $request, int $id)
    {
        $client = CrmAccessScope::apply(Client::query(), $request->user(), 'clients')->findOrFail($id);
        $memberships = DB::table('client_memberships as memberships')
            ->join('users', 'users.id', '=', 'memberships.user_id')
            ->where('memberships.client_id', $client->id)
            ->orderBy('memberships.created_at')
            ->get(['memberships.id', 'memberships.user_id', 'memberships.role', 'memberships.status', 'memberships.verified_at', 'memberships.created_at', 'memberships.updated_at', 'users.name', 'users.email', 'users.status as user_status', 'users.email_verified_at']);
        $candidates = User::with('roles')->where('status', 'active')->get()->filter(fn (User $user): bool => ! $user->isAdministrator() && ($user->hasRole('customer') || ! $user->roles->count()))->values()->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'email_verified' => (bool) $user->email_verified_at]);

        return response()->json(['data' => ['client' => $client->only(['id', 'identifier', 'full_name', 'status', 'user_id', 'membership_verified_at']), 'memberships' => $memberships, 'candidates' => $candidates]]);
    }

    public function updateMembership(Request $request, int $id, int $userId)
    {
        $data = $request->validate(['status' => ['required', 'in:active,suspended,revoked,pending'], 'role' => ['sometimes', 'in:owner,administrator,billing_contact,marketing_reviewer,project_reviewer,viewer']]);

        return DB::transaction(function () use ($request, $id, $userId, $data) {
            $client = CrmAccessScope::apply(Client::query(), $request->user(), 'clients')->lockForUpdate()->findOrFail($id);
            $membership = DB::table('client_memberships')->where(['client_id' => $client->id, 'user_id' => $userId])->lockForUpdate()->first();
            abort_unless($membership, 404, 'The client membership was not found.');
            $now = now();
            $values = ['status' => $data['status'], 'role' => $data['role'] ?? $membership->role, 'verified_at' => $data['status'] === 'active' ? ($membership->verified_at ?? $now) : null, 'updated_at' => $now];
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'activated_by')) $values['activated_by'] = $data['status'] === 'active' ? $request->user()->id : $membership->activated_by;
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'activated_at')) $values['activated_at'] = $data['status'] === 'active' ? ($membership->activated_at ?? $now) : $membership->activated_at;
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'suspended_at')) $values['suspended_at'] = $data['status'] === 'suspended' ? $now : null;
            if (DB::getSchemaBuilder()->hasColumn('client_memberships', 'revoked_at')) $values['revoked_at'] = $data['status'] === 'revoked' ? $now : null;
            DB::table('client_memberships')->where('id', $membership->id)->update($values);
            if (DB::getSchemaBuilder()->hasTable('client_membership_status_histories') && $membership->status !== $data['status']) {
                DB::table('client_membership_status_histories')->insert(['client_membership_id' => $membership->id, 'actor_id' => $request->user()->id, 'from_status' => $membership->status, 'to_status' => $data['status'], 'metadata' => json_encode(['role' => $data['role'] ?? $membership->role]), 'created_at' => $now, 'updated_at' => $now]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => Client::class, 'auditable_id' => $client->id, 'action' => 'crm.client_membership_'.$data['status'], 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => ['member_user_id' => $userId, 'role' => $data['role'] ?? $membership->role]]);

            return response()->json(['data' => DB::table('client_memberships as memberships')->join('users', 'users.id', '=', 'memberships.user_id')->where('memberships.id', $membership->id)->first(['memberships.*', 'users.name', 'users.email', 'users.status as user_status', 'users.email_verified_at'])]);
        });
    }

    public function import(Request $request, string $resource)
    {
        abort_unless(in_array($resource, ['clients', 'companies', 'contacts', 'leads', 'deals'], true), 404);
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']])['file'];
        $handle = fopen($file->getRealPath(), 'r');
        $headers = array_map(fn ($h) => Str::snake(trim((string) $h)), fgetcsv($handle));
        $created = 0;
        $skipped = 0;
        $errors = [];
        $row = 1;
        while (($values = fgetcsv($handle)) !== false && $row <= 1000) {
            $row++;
            $data = array_combine($headers, $values);
            try {
                $data = $this->importData($resource, $data);
                $model = self::MODELS[$resource];
                $duplicate = isset($data['email']) && $data['email'] && $model::where('email', $data['email'])->exists();
                if ($resource === 'deals' && isset($data['title'])) {
                    $duplicate = $model::where('title', $data['title'])->where('pipeline_id', $data['pipeline_id'])->exists();
                }if ($duplicate) {
                    $skipped++;

                    continue;
                }$model::create($data);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = ['row' => $row, 'message' => 'Invalid record.'];
            }
        }fclose($handle);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'crm.imported', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => ['resource' => $resource, 'created' => $created, 'skipped' => $skipped, 'errors' => count($errors)]]);

        return response()->json(['data' => compact('created', 'skipped', 'errors'), 'message' => 'Import processed.']);
    }

    public function previewImport(Request $request, string $resource)
    {
        abort_unless(in_array($resource, ['clients', 'companies', 'contacts', 'leads', 'deals'], true), 404);
        $file = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']])['file'];
        $handle = fopen($file->getRealPath(), 'r');
        $headers = fgetcsv($handle) ?: [];
        $columns = array_map(fn ($h) => Str::snake(trim((string) $h)), $headers);
        $rows = [];
        while (count($rows) < 5 && ($values = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($columns, $values) ?: [];
        }fclose($handle);

        return response()->json(['data' => ['columns' => $columns, 'rows' => $rows, 'preview_count' => count($rows)]]);
    }

    private function importData(string $resource, array $data): array
    {
        $allowed = ['clients' => ['full_name', 'email', 'phone', 'type', 'status', 'source'], 'companies' => ['name', 'email', 'phone', 'industry', 'status'], 'contacts' => ['first_name', 'last_name', 'email', 'phone', 'job_title'], 'leads' => ['full_name', 'email', 'phone', 'company_name', 'subject', 'message', 'source', 'status'], 'deals' => ['title', 'pipeline_id', 'pipeline_stage_id', 'value', 'currency', 'priority']][$resource];
        $clean = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $clean[$key] = trim((string) $data[$key]);
            }
        }if ($resource === 'clients') {
            $clean['identifier'] = 'CLI-'.strtoupper(Str::random(8));
        }if (! $clean) {
            throw new \InvalidArgumentException;
        }

        return $clean;
    }

    public function upload(Request $request)
    {
        $data = $request->validate(['resource' => ['required', 'in:clients,companies,contacts,leads,deals'], 'record_id' => ['required', 'integer'], 'file' => ['required', 'file', 'max:10240', 'mimetypes:application/pdf,image/jpeg,image/png,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document']]);
        $attachable = self::MODELS[$data['resource']]::findOrFail($data['record_id']);
        $file = $data['file'];
        $path = $file->store('crm/'.$data['resource'], 'local');
        $attachment = CrmAttachment::create(['attachable_type' => $attachable::class, 'attachable_id' => $attachable->id, 'uploaded_by' => $request->user()->id, 'disk' => 'local', 'path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);

        return response()->json(['data' => $attachment], 201);
    }

    public function download(Request $request, int $id): BinaryFileResponse
    {
        $attachment = CrmAttachment::findOrFail($id);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return response()->download(Storage::disk($attachment->disk)->path($attachment->path), $attachment->original_name, ['Content-Type' => $attachment->mime_type]);
    }

    public function report(Request $request)
    {
        $from = $request->date('from')?->startOfDay();
        $to = $request->date('to')?->endOfDay();
        $leads = Lead::query();
        $deals = Deal::query();
        if ($from) {
            $leads->where('created_at', '>=', $from);
        }if ($to) {
            $leads->where('created_at', '<=', $to);
        }if ($from) {
            $deals->where('created_at', '>=', $from);
        }if ($to) {
            $deals->where('created_at', '<=', $to);
        }

        return response()->json(['data' => ['leads' => $leads->count(), 'clients' => Client::when($from, fn ($q) => $q->where('created_at', '>=', $from))->when($to, fn ($q) => $q->where('created_at', '<=', $to))->count(), 'opportunities' => $deals->count(), 'won_value' => (clone $deals)->whereHas('stage', fn ($q) => $q->where('is_won', true))->sum('value'), 'lead_sources' => Lead::select('source', DB::raw('count(*) as total'))->groupBy('source')->orderByDesc('total')->get()]]);
    }

    public function settings()
    {
        return response()->json(['data' => CrmSetting::orderBy('key')->get()]);
    }

    public function updateSetting(Request $request, string $key)
    {
        $data = $request->validate(['value' => ['required']]);
        $setting = CrmSetting::updateOrCreate(['key' => $key], ['value' => $data['value']]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'crm.setting_updated', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => ['key' => $key]]);

        return response()->json(['data' => $setting]);
    }

    public function segments()
    {
        return response()->json(['data' => CrmSegment::where('is_active', true)->latest()->get()]);
    }

    public function storeSegment(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'conditions' => ['required', 'array']]);
        $segment = CrmSegment::create($data);

        return response()->json(['data' => $segment], 201);
    }
}
