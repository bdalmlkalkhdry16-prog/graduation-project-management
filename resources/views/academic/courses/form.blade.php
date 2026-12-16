@extends('layouts.app')
@section('title', $course->exists ? 'تعديل مقرر' : 'مقرر جديد')
@section('content')
<div class="container-fluid" style="max-width:800px">
    <h2 class="mb-3">{{ $course->exists ? 'تعديل مقرر' : 'مقرر جديد' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $course->exists ? route('academic.courses.update', $course) : route('academic.courses.store') }}">
        @csrf @if ($course->exists) @method('PUT') @endif
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">التخصص</label>
                <select name="specialization_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach ($specializations as $s)<option value="{{ $s->id }}" @selected(old('specialization_id', $course->specialization_id) == $s->id)>{{ $s->name_ar }}</option>@endforeach
                </select>
                @if (!empty($locked))<div class="form-text text-warning">المقرر مرتبط بخطة أو شعبة، فلا يمكن تغيير تخصصه.</div>@endif</div>
            <div class="col-md-3 mb-3"><label class="form-label">الرمز</label>
                <input name="code" class="form-control" value="{{ old('code', $course->code) }}" required maxlength="30" placeholder="IT101"></div>
            <div class="col-md-3 mb-3"><label class="form-label">الساعات المعتمدة</label>
                <input type="number" name="credit_hours" class="form-control" value="{{ old('credit_hours', $course->credit_hours) }}" min="1" max="20" required></div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">الاسم بالعربية</label>
                <input name="name_ar" class="form-control" value="{{ old('name_ar', $course->name_ar) }}" required maxlength="255"></div>
            <div class="col-md-6 mb-3"><label class="form-label">الاسم بالإنجليزية (اختياري)</label>
                <input name="name_en" class="form-control" value="{{ old('name_en', $course->name_en) }}" maxlength="255" dir="ltr"></div>
        </div>
        <div class="mb-3"><label class="form-label">الوصف (اختياري)</label>
            <textarea name="description" rows="3" class="form-control">{{ old('description', $course->description) }}</textarea></div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('academic.courses.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
