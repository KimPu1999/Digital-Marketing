<?php
namespace App\Services\Seo;

use App\Models\SeoProviderConnection;

class SeoProviderGatewayService
{
    public function verify(SeoProviderConnection $connection): array
    {
        return ['status' => 'configuration_required', 'message' => 'An official provider adapter, OAuth flow, and approved credentials are required. No provider request was made.'];
    }
}
