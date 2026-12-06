<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobTitle extends Model
{
    public const CATEGORIES = ['academic' => 'أكاديمية', 'administrative' => 'إدارية'];

    protected $fillable = ['name_ar', 'category', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(EmployeeRecord::class);
    }
}
