<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Specialization extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'name_ar',
        'name_en',
        'code',
        'description',
        'duration_years',
        'allows_bachelor',
        'allows_diploma',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'duration_years' => 'integer',
        'allows_bachelor' => 'boolean',
        'allows_diploma' => 'boolean',
    ];

    /** أنواع البرامج المسموحة لهذا التخصص (bachelor/diploma). */
    public function allowedLevels(): array
    {
        return array_values(array_filter([
            $this->allows_bachelor ? 'bachelor' : null,
            $this->allows_diploma ? 'diploma' : null,
        ]));
    }

    public function allowsLevel(string $level): bool
    {
        return in_array($level, $this->allowedLevels(), true);
    }

    /** وصف مختصر: «بكالوريوس 4 سنوات / دبلوم 3 سنوات». */
    public function programTypesLabel(): string
    {
        $labels = ['bachelor' => 'بكالوريوس', 'diploma' => 'دبلوم'];

        return collect($this->allowedLevels())
            ->map(fn ($l) => $labels[$l].' '.Program::YEARS[$l].' سنوات')
            ->implode(' / ');
    }

    /**
     * العلاقة مع القسم
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * العلاقة مع المشاريع
     */
    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    /**
     * العلاقة مع البرامج (Phase 3 — Academic Structure).
     * العلاقة المعاكسة لـ Program::specialization().
     */
    public function programs()
    {
        return $this->hasMany(Program::class);
    }

    /**
     * العلاقة مع المستخدمين (الطلاب)
     */
    public function students()
    {
        return $this->hasMany(User::class);
    }

    /**
     * الحصول على اسم التخصص (حسب اللغة)
     */
    public function getNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : ($this->name_en ?? $this->name_ar);
    }

    /**
     * نطاق البحث عن التخصصات النشطة
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}