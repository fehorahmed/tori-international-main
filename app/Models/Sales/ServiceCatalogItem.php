<?php

namespace App\Models\Sales;

use App\Models\BranchManagement\SisterConcern;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceCatalogItem extends Model
{
    protected $fillable = ['name', 'sister_concern_id', 'is_active', 'created_by'];

    public function branch()
    {
        return $this->belongsTo(SisterConcern::class, 'sister_concern_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(
            !$user->active_sister_concern?->is_head_office,
            fn (Builder $query) => $query->where('sister_concern_id', $user->activeConcernId())
        );
    }
}
