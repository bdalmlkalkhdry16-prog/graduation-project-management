@extends('layouts.app')
@section('title', 'إدارة الإعلانات')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">إدارة الإعلانات</h2>
        <a href="{{ route('announcements.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> إعلان جديد</a>
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>العنوان</th><th>الفئة</th><th>الحالة</th><th>النشر</th><th>الانتهاء</th><th></th></tr></thead>
            <tbody>
            @forelse ($announcements as $a)
                <tr>
                    <td>{{ $a->title }}</td>
                    <td>{{ \App\Models\Announcement::AUDIENCES[$a->audience] ?? $a->audience }}</td>
                    <td>
                        @if (! $a->is_published) <span class="badge bg-secondary">مسودة</span>
                        @elseif ($a->expires_at && $a->expires_at->isPast()) <span class="badge bg-dark">منتهٍ</span>
                        @elseif ($a->publish_at && $a->publish_at->isFuture()) <span class="badge bg-warning text-dark">مجدول</span>
                        @else <span class="badge bg-success">منشور</span> @endif
                    </td>
                    <td>{{ $a->publish_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>{{ $a->expires_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('announcements.edit', $a) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>
                        <form method="POST" action="{{ route('announcements.destroy', $a) }}" class="d-inline" onsubmit="return confirm('حذف هذا الإعلان؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لا توجد إعلانات.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
    {{ $announcements->links() }}
</div>
@endsection
