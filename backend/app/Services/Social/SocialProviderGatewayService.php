<?php
namespace App\Services\Social;

use App\Models\SocialAccount;

class SocialProviderGatewayService
{
    public function verify(SocialAccount $account): array
    {
        return ['status' => 'configuration_required', 'message' => 'An official provider adapter, OAuth flow, and approved scopes are required. No external request was made.'];
    }

    public function publish(SocialAccount $account): array
    {
        return ['status' => 'unsupported', 'message' => 'Provider publication is not configured. No external mutation was made.'];
    }
}
