@extends('layouts.app')
@section('title', $announcement->exists ? 'تعديل إعلان' : 'إعلان جديد')
@section('content')
<div class="container-fluid" style="max-width:800px">
    <h2 class="mb-3">{{ $announcement->exists ? 'تعديل إعلان' : 'إعلان جديد' }}</h2>
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" class="card card-body"
          action="{{ $announcement->exists ? route('announcements.update', $announcement) : route('announcements.store') }}">
        @csrf
        @if ($announcement->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">العنوان</label>
            <input name="title" class="form-control" value="{{ old('title', $announcement->title) }}" required maxlength="200"></div>
        <div class="mb-3"><label class="form-label">النص</label>
            <textarea name="body" rows="6" class="form-control" required>{{ old('body', $announcement->body) }}</textarea></div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">الفئة المستهدفة</label>
                <select name="audience" class="form-select">
                    @foreach (\App\Models\Announcement::AUDIENCES as $k => $v)
                        <option value="{{ $k }}" @selected(old('audience', $announcement->audience) === $k)>{{ $v }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-4 mb-3"><label class="form-label">تاريخ النشر (اختياري)</label>
                <input type="datetime-local" name="publish_at" class="form-control" value="{{ old('publish_at', $announcement->publish_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label">تاريخ الانتهاء (اختياري)</label>
                <input type="datetime-local" name="expires_at" class="form-control" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}"></div>
        </div>
        <div class="form-check mb-3">
            <input type="checkbox" name="is_published" value="1" id="pub" class="form-check-input" @checked(old('is_published', $announcement->is_published))>
            <label class="form-check-label" for="pub">منشور (غير المحدد يبقى مسودة)</label>
        </div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
