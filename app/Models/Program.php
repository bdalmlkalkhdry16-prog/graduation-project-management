<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    /** مدة الدراسة بالمستويات (سنوات): الدبلوم 3، البكالوريوس 4. */
    public const YEARS = ['diploma' => 3, 'bachelor' => 4];

    public function durationYears(): int
    {
        return self::YEARS[$this->level] ?? 4;
    }

    protected $fillable = [
        'specialization_id',
        'level',
        'total_credit_hours',
    ];

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class);
    }

    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }
}
