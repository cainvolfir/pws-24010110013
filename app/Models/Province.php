<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name'])]
class Province extends Model
{
    use SoftDeletes;

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
