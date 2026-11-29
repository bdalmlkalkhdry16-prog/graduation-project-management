@extends('layouts.app')
@section('title', 'الإعلانات')
@section('content')
<div class="container-fluid">
    <h2 class="mb-3"><i class="fas fa-bullhorn text-primary me-2"></i>الإعلانات</h2>
    @forelse ($announcements as $a)
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between">
                <h5 class="mb-1">{{ $a->title }}</h5>
                <small class="text-muted">{{ ($a->publish_at ?? $a->created_at)->format('Y-m-d') }}</small>
            </div>
            <p class="mb-0" style="white-space:pre-line">{{ $a->body }}</p>
        </div></div>
    @empty
        <div class="card"><div class="card-body text-center text-muted py-5">لا توجد إعلانات حالياً.</div></div>
    @endforelse
    {{ $announcements->links() }}
</div>
@endsection
