<?php

namespace App\Services;

use App\Models\BusinessRegistration;
use App\Models\BusinessRegistrationVersion;
use App\Models\FinancePackagePrice;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessRegistrationService
{
    public const ACTIVE_STATUSES = ['draft', 'requested_information', 'submitted', 'under_review', 'approved'];

    public function draftFor(User $user): ?BusinessRegistration
    {
        return BusinessRegistration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->latest('id')
            ->first();
    }

    public function saveBusinessProfile(User $user, array $data): BusinessRegistration
    {
        return DB::transaction(function () use ($user, $data): BusinessRegistration {
            $registration = $this->draftFor($user);

            if (! $registration) {
                $registration = BusinessRegistration::create([
                    'reference' => 'REG-'.now()->format('Ym').'-'.Str::upper(Str::random(8)),
                    'user_id' => $user->id,
                    'business_name' => $data['business_name'],
                    'status' => 'draft',
                ]);
            }

            if (in_array($registration->status, ['submitted', 'under_review', 'approved'], true)) {
                return $registration;
            }

            $registration->fill($data);
            $registration->save();
            $this->recordVersion($registration, $user);

            return $registration->fresh(['package']);
        });
    }

    public function selectPlan(BusinessRegistration $registration, User $user, Package $package, string $currency, string $billingFrequency): BusinessRegistration
    {
        $price = FinancePackagePrice::query()
            ->where('package_id', $package->id)
            ->where('currency', $currency)
            ->where('billing_frequency', $billingFrequency)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', now()->toDateString()))
            ->latest('effective_from')
            ->first();

        if (! $price && $package->currency === $currency && $package->billing_frequency === $billingFrequency && $package->price !== null) {
            $pricing = [
                'package_id' => $package->id,
                'package_slug' => $package->slug,
                'currency' => $currency,
                'billing_frequency' => $billingFrequency,
                'price' => (string) $package->price,
                'setup_fee' => (string) ($package->setup_fee ?? 0),
                'trial_days' => 0,
                'source' => 'package_default',
            ];
        } else {
            abort_unless($price, 422, 'The selected plan is not currently available for this currency and billing frequency.');
            $pricing = [
                'package_id' => $package->id,
                'package_slug' => $package->slug,
                'price_id' => $price->id,
                'currency' => $price->currency,
                'billing_frequency' => $price->billing_frequency,
                'price' => (string) $price->price,
                'setup_fee' => (string) $price->setup_fee,
                'trial_days' => $price->trial_days,
                'source' => 'finance_package_price',
            ];
        }

        $registration->fill([
            'package_id' => $package->id,
            'currency' => $currency,
            'billing_frequency' => $billingFrequency,
            'selected_price' => $pricing['price'],
            'selected_setup_fee' => $pricing['setup_fee'],
            'selected_trial_days' => $pricing['trial_days'],
            'pricing_snapshot' => $pricing,
        ]);
        $registration->save();
        $this->recordVersion($registration, $user);

        return $registration->fresh(['package']);
    }

    public function submit(BusinessRegistration $registration, User $user): BusinessRegistration
    {
        abort_if(! $user->hasVerifiedEmail(), 422, 'Verify your email address before submitting the business registration.');
        abort_if(! $registration->package_id || ! $registration->pricing_snapshot, 422, 'Select an available subscription plan before submitting.');
        abort_if(blank($registration->business_name), 422, 'Complete the business profile before submitting.');
        abort_if(! in_array($registration->status, ['draft', 'requested_information'], true), 422, 'This registration is no longer editable.');

        $registration->forceFill(['status' => 'submitted', 'submitted_at' => now()])->save();
        $this->recordVersion($registration, $user);

        return $registration->fresh(['package']);
    }

    public function recordVersion(BusinessRegistration $registration, User $user): BusinessRegistrationVersion
    {
        $registration->increment('version');

        return BusinessRegistrationVersion::create([
            'business_registration_id' => $registration->id,
            'version' => $registration->version,
            'created_by' => $user->id,
            'snapshot' => $registration->only([
                'reference', 'status', 'business_name', 'legal_name', 'business_type', 'industry', 'website', 'country', 'address', 'business_phone',
                'package_id', 'currency', 'billing_frequency', 'selected_price', 'selected_setup_fee', 'selected_trial_days', 'pricing_snapshot',
            ]),
        ]);
    }
}
