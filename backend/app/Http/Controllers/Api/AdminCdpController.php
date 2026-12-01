<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CdpDataSource;
use App\Models\CustomerConsent;
use App\Models\CustomerEvent;
use App\Models\CustomerProfile;
use App\Models\OmnichannelMessage;
use App\Services\Cdp\CustomerDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class AdminCdpController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json(['data' => ['profiles' => CustomerProfile::count(), 'events_24h' => CustomerEvent::where('created_at', '>=', now()->subDay())->count(), 'active_sources' => CdpDataSource::where('status', 'active')->count(), 'draft_messages' => OmnichannelMessage::where('status', 'draft')->count(), 'consent_withdrawals' => CustomerConsent::where('status', 'withdrawn')->where('updated_at', '>=', now()->subDays(30))->count()]]);
    }

    public function sources(Request $request): JsonResponse { return response()->json(['data' => CdpDataSource::latest()->paginate(min(max($request->integer('per_page', 30), 1), 100))]); }

    public function storeSource(Request $request): JsonResponse
    {
        $data = $request->validate(['client_id' => ['nullable', 'integer', 'exists:clients,id'], 'name' => ['required', 'string', 'max:160'], 'source_type' => ['required', 'in:website,mobile,crm,email,sms,messaging,social,commerce,csv,webhook,api'], 'allowed_event_types' => ['nullable', 'array'], 'mapping' => ['nullable', 'array']]);
        $source = CdpDataSource::create($data + ['status' => 'configuration_required']);
        return response()->json(['data' => $source], 201);
    }

    public function updateSource(Request $request, int $source): JsonResponse
    {
        $record = CdpDataSource::findOrFail($source);
        $data = $request->validate(['status' => ['sometimes', 'in:configuration_required,active,paused'], 'allowed_event_types' => ['nullable', 'array'], 'mapping' => ['nullable', 'array']]);
        $record->update($data);
        return response()->json(['data' => $record->fresh()]);
    }

    public function profiles(Request $request): JsonResponse
    {
        $query = CustomerProfile::withCount(['events', 'messages'])->latest('last_seen_at');
        if ($request->filled('client_id')) $query->where('client_id', $request->integer('client_id'));
        if ($request->filled('search')) $query->where(fn ($q) => $q->where('email', 'like', '%'.$request->string('search').'%')->orWhere('full_name', 'like', '%'.$request->string('search').'%'));
        return response()->json(['data' => $query->paginate(min(max($request->integer('per_page', 30), 1), 100))]);
    }

    public function profile(int $profile): JsonResponse { return response()->json(['data' => CustomerProfile::with(['identifiers', 'consents', 'events' => fn ($q) => $q->latest()->limit(50), 'messages'])->findOrFail($profile)]); }

    public function ingest(Request $request, CustomerDataService $service): JsonResponse
    {
        $data = $request->validate(['cdp_data_source_id' => ['required', 'integer', 'exists:cdp_data_sources,id'], 'source' => ['required', 'string', 'max:80'], 'event_id' => ['required', 'string', 'max:160'], 'event_name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_.-]+$/'], 'email' => ['nullable', 'email', 'max:320'], 'phone' => ['nullable', 'string', 'max:40'], 'full_name' => ['nullable', 'string', 'max:160'], 'occurred_at' => ['nullable', 'date'], 'consent_status' => ['sometimes', 'in:accepted,declined,unknown'], 'properties' => ['nullable', 'array', 'max:30'], 'attributes' => ['nullable', 'array']]);
        try { $event = $service->ingest($data); return response()->json(['data' => $event], $event->wasRecentlyCreated ? 201 : 200); } catch (RuntimeException $exception) { return response()->json(['message' => $exception->getMessage()], 422); }
    }

    public function consent(Request $request, int $profile, CustomerDataService $service): JsonResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:email,sms,whatsapp,push,in_app'], 'purpose' => ['sometimes', 'string', 'max:80'], 'status' => ['required', 'in:granted,withdrawn,unknown'], 'source' => ['nullable', 'string', 'max:80']]);
        return response()->json(['data' => $service->setConsent(CustomerProfile::findOrFail($profile), $data)]);
    }

    public function message(Request $request, int $profile, CustomerDataService $service): JsonResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:email,sms,whatsapp,push,in_app'], 'purpose' => ['sometimes', 'string', 'max:80'], 'subject' => ['nullable', 'string', 'max:255'], 'content' => ['required', 'string', 'max:10000'], 'idempotency_key' => ['required', 'string', 'max:160']]);
        $customer = CustomerProfile::findOrFail($profile);
        if (! $service->canMessage($customer, $data['channel'], $data['purpose'] ?? 'marketing')) return response()->json(['message' => 'The customer has not granted consent for this channel and purpose.'], 422);
        $message = OmnichannelMessage::firstOrCreate(['idempotency_key' => $data['idempotency_key']], ['client_id' => $customer->client_id, 'customer_profile_id' => $customer->id, 'channel' => $data['channel'], 'direction' => 'outbound', 'status' => 'draft', 'subject' => $data['subject'] ?? null, 'content' => $data['content'], 'consent_checked_at' => now(), 'metadata' => ['provider_required' => true]]);
        return response()->json(['data' => $message], $message->wasRecentlyCreated ? 201 : 200);
    }
}
