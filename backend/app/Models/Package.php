<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use SoftDeletes;
    protected $fillable = ['name', 'slug', 'eyebrow', 'description', 'pricing_model', 'price', 'currency', 'billing_frequency', 'setup_fee', 'price_label', 'price_note', 'is_featured', 'display_order', 'is_visible', 'status', 'published_at'];
    protected $casts = ['price' => 'decimal:2', 'setup_fee' => 'decimal:2', 'is_featured' => 'boolean', 'is_visible' => 'boolean', 'published_at' => 'datetime'];
    public function features(): HasMany { return $this->hasMany(PackageFeature::class)->orderBy('sort_order'); }
    public function financePrices(): HasMany { return $this->hasMany(FinancePackagePrice::class, 'package_id')->where('is_active', true); }
}
