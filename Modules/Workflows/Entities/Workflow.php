<?php

namespace Modules\Workflows\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Workflows\Support\WorkflowModuleRegistry;

class Workflow extends Model
{
    protected $table = 'workflows';

    protected $fillable = [
        'name',
        'key',
        'description',
        'module',
        'is_active',
        'parent_id',
        'created_by',
    ];

    protected $attributes = [
        'module' => WorkflowModuleRegistry::GENERAL,
    ];

    protected $casts = [
        'is_active' => 'bool',
    ];

    public function scopeForModule(Builder $query, string $module): Builder
    {
        return $query->where($this->qualifyColumn('module'), $module);
    }

    public function getModuleLabelAttribute(): string
    {
        return WorkflowModuleRegistry::label($this->module ?: WorkflowModuleRegistry::GENERAL);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Workflow::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Workflow::class, 'parent_id');
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(WorkflowNode::class);
    }

    public function edges(): HasMany
    {
        return $this->hasMany(WorkflowEdge::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(WorkflowStage::class)->orderBy('sort_order');
    }

    public function instances(): HasMany
    {
        return $this->hasMany(WorkflowInstance::class);
    }

    public function triggers(): HasMany
    {
        return $this->hasMany(WorkflowTrigger::class);
    }

    public function activeInstances(): HasMany
    {
        return $this->hasMany(WorkflowInstance::class)->where('status', WorkflowInstance::STATUS_ACTIVE);
    }
}
