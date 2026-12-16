<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    const AUDIENCES = [
        'all' => 'الجميع',
        'student' => 'الطلاب',
        'faculty' => 'أعضاء هيئة التدريس',
        'staff' => 'الموظفون',
    ];

    protected $fillable = ['title', 'body', 'audience', 'is_published', 'publish_at', 'expires_at', 'created_by'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'publish_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** فئات المستخدم: الطالب، عضو هيئة التدريس، أو موظف (كل ما عداهما). */
    public static function audiencesOf(User $user): array
    {
        if ($user->role === 'student' || $user->hasRole('student')) {
            return ['all', 'student'];
        }
        if (in_array($user->role, ['faculty', 'supervisor'], true) || $user->hasRole('faculty')) {
            return ['all', 'faculty'];
        }

        return ['all', 'staff'];
    }

    /** منشور الآن (لم يحن موعده ولم ينتهِ). */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_published', true)
            ->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->live()->whereIn('audience', self::audiencesOf($user));
    }
}
