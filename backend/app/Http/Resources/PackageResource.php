<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug, 'eyebrow' => $this->eyebrow, 'description' => $this->description, 'price' => $this->price, 'price_label' => $this->price_label, 'price_note' => $this->price_note, 'currency' => $this->currency, 'billing_frequency' => $this->billing_frequency, 'setup_fee' => $this->setup_fee, 'is_featured' => $this->is_featured, 'status' => $this->status, 'is_visible' => $this->is_visible, 'published_at' => $this->published_at, 'features' => $this->whenLoaded('features', fn () => $this->features->pluck('label')->values()), 'finance_prices' => $this->whenLoaded('financePrices', fn () => $this->financePrices->where('is_active', true)->values()), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
