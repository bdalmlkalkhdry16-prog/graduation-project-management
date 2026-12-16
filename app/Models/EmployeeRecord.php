<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeRecord extends Model
{
    public const TYPES = ['permanent' => 'دائم', 'contract' => 'عقد', 'part_time' => 'جزئي / محاضر'];
    public const STATUSES = ['active' => 'على رأس العمل', 'on_leave' => 'في إجازة', 'suspended' => 'موقوف', 'ended' => 'منتهي الخدمة'];

    protected $fillable = ['user_id', 'job_title_id', 'department_id', 'employment_type', 'hire_date', 'status', 'end_date', 'qualification', 'lecture_rate', 'notes'];

    protected function casts(): array
    {
        return ['hire_date' => 'date', 'end_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
