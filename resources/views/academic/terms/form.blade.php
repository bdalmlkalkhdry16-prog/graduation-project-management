@extends('layouts.app')
@section('title', $term->exists ? 'تعديل فصل' : 'فتح فصل')
@section('content')
<div class="container-fluid" style="max-width:700px">
    <h2 class="mb-3">{{ $term->exists ? 'تعديل فصل دراسي' : 'فتح فصل دراسي' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $term->exists ? route('academic.terms.update', $term) : route('academic.terms.store') }}">
        @csrf @if ($term->exists) @method('PUT') @endif
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">السنة الدراسية</label>
                <select name="academic_year_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach ($years as $y)<option value="{{ $y->id }}" @selected(old('academic_year_id', $term->academic_year_id) == $y->id)>{{ $y->name }}</option>@endforeach
                </select></div>
            <div class="col-md-6 mb-3"><label class="form-label">الفصل</label>
                <select name="semester" class="form-select" required>
                    @foreach (\App\Http\Controllers\Academic\TermController::SEMESTERS as $k => $v)<option value="{{ $k }}" @selected(old('semester', $term->semester) === $k)>{{ $v }}</option>@endforeach
                </select></div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">تاريخ البداية (اختياري)</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $term->start_date?->format('Y-m-d')) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">تاريخ النهاية (اختياري)</label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $term->end_date?->format('Y-m-d')) }}"></div>
        </div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('academic.terms.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
