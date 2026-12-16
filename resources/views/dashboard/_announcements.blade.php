@php($latestAnnouncements = \App\Models\Announcement::visibleTo(auth()->user())->latest()->limit(3)->get())
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between">
        <span><i class="fas fa-bullhorn text-primary me-2"></i>آخر الإعلانات</span>
        <a href="{{ route('news.index') }}" class="small text-decoration-none">عرض الكل</a>
    </div>
    <ul class="list-group list-group-flush">
        @forelse ($latestAnnouncements as $a)
            <li class="list-group-item">
                <div class="d-flex justify-content-between"><span class="fw-semibold">{{ $a->title }}</span>
                    <small class="text-muted">{{ ($a->publish_at ?? $a->created_at)->format('Y-m-d') }}</small></div>
                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($a->body, 110) }}</div>
            </li>
        @empty
            <li class="list-group-item text-muted text-center py-3">لا توجد إعلانات.</li>
        @endforelse
    </ul>
</div>
