<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessRegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'version' => $this->version,
            'business' => [
                'business_name' => $this->business_name,
                'legal_name' => $this->legal_name,
                'business_type' => $this->business_type,
                'industry' => $this->industry,
                'website' => $this->website,
                'country' => $this->country,
                'address' => $this->address,
                'business_phone' => $this->business_phone,
            ],
            'owner' => [
                'name' => $this->user?->name,
                'email' => $this->user?->email,
                'email_verified' => (bool) $this->user?->hasVerifiedEmail(),
            ],
            'plan' => $this->package ? [
                'id' => $this->package->id,
                'name' => $this->package->name,
                'slug' => $this->package->slug,
                'currency' => $this->currency,
                'billing_frequency' => $this->billing_frequency,
                'price' => $this->selected_price,
                'setup_fee' => $this->selected_setup_fee,
                'trial_days' => $this->selected_trial_days,
                'snapshot' => $this->pricing_snapshot,
            ] : null,
            'timestamps' => [
                'submitted_at' => $this->submitted_at,
                'reviewed_at' => $this->reviewed_at,
                'approved_at' => $this->approved_at,
                'rejected_at' => $this->rejected_at,
            ],
            'review_notes' => $this->review_notes,
            'next_action' => $this->nextAction(),
        ];
    }

    private function nextAction(): string
    {
        return match ($this->status) {
            'draft' => ! $this->user?->hasVerifiedEmail() ? 'verify_email' : (! $this->package_id ? 'select_plan' : 'submit'),
            'requested_information' => 'update_registration',
            'submitted', 'under_review' => 'wait_for_review',
            'approved' => 'complete_activation',
            'rejected' => 'contact_support',
            default => 'review_status',
        };
    }
}
