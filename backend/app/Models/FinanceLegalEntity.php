<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceLegalEntity extends Model
{
    protected $table = 'finance_legal_entities';
    protected $guarded = [];

    public function tenant(): BelongsTo { return $this->belongsTo(Client::class, 'client_id'); }

    public function memberships(): HasMany { return $this->hasMany(FinanceEntityMembership::class, 'entity_id'); }
    public function users(): BelongsToMany { return $this->belongsToMany(User::class, 'finance_entity_memberships', 'entity_id', 'user_id')->withPivot(['role', 'status'])->withTimestamps(); }
    public function parentRelationships(): HasMany { return $this->hasMany(FinanceOwnershipRelationship::class, 'investee_entity_id'); }
    public function childRelationships(): HasMany { return $this->hasMany(FinanceOwnershipRelationship::class, 'parent_entity_id'); }
    public function books(): HasMany { return $this->hasMany(FinanceAccountingBook::class, 'entity_id'); }
    public function reportingGroups(): BelongsToMany { return $this->belongsToMany(FinanceReportingGroup::class, 'finance_reporting_group_entities', 'entity_id', 'reporting_group_id')->withPivot(['consolidation_method', 'ownership_percentage', 'effective_from', 'effective_to', 'status'])->withTimestamps(); }
}
