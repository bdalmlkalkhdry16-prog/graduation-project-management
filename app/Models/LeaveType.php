<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = ['name_ar', 'annual_days', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /** الأيام المستهلكة أو المحجوزة (معتمدة + قيد المراجعة) للمستخدم في سنة تقويمية. */
    public function usedDays(int $userId, int $year, ?int $exceptRequestId = null): int
    {
        return (int) $this->requests()->where('user_id', $userId)->whereIn('status', ['approved', 'pending'])
            ->whereYear('start_date', $year)
            ->when($exceptRequestId, fn ($q) => $q->where('id', '!=', $exceptRequestId))
            ->sum('days');
    }

    public function remainingDays(int $userId, int $year): ?int
    {
        return $this->annual_days === null ? null : max(0, $this->annual_days - $this->usedDays($userId, $year));
    }
}
