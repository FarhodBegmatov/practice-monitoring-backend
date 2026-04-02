<?php

namespace App\Traits;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->organization_id = auth()->user()->organization_id;
            }
        });

        // Global Scope: Faqat joriy userga tegishli tashkilot ma'lumotlarini chiqarish
        static::addGlobalScope('organization', function (Builder $builder) {
            if (auth()->check()) {
                $builder->where('organization_id', auth()->user()->organization_id);
            }
        });
    }
}