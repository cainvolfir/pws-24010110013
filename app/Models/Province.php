<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy([AuditObserver::class])]
#[Fillable(['code', 'name'])]
class Province extends Model
{
    use SoftDeletes;

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
