<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceReportingGroup extends Model
{
    protected $table = 'finance_reporting_groups';
    protected $guarded = [];
    public function entities(): BelongsToMany { return $this->belongsToMany(FinanceLegalEntity::class, 'finance_reporting_group_entities', 'reporting_group_id', 'entity_id')->withPivot(['consolidation_method', 'ownership_percentage', 'effective_from', 'effective_to', 'status'])->withTimestamps(); }
    public function accounts(): HasMany { return $this->hasMany(FinanceGroupAccount::class, 'reporting_group_id'); }
    public function mappings(): HasMany { return $this->hasMany(FinanceGroupAccountMapping::class, 'reporting_group_id'); }
}
