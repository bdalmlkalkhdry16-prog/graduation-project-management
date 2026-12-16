@extends('layouts.app')
@section('title', $section->exists ? 'تعديل شعبة' : 'شعبة جديدة')
@section('content')
<div class="container-fluid" style="max-width:800px">
    <h2 class="mb-3">{{ $section->exists ? 'تعديل شعبة' : 'فتح شعبة' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $section->exists ? route('academic.sections.update', $section) : route('academic.sections.store') }}">
        @csrf @if ($section->exists) @method('PUT') @endif
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">المقرر</label>
                <select name="course_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach ($courses as $c)<option value="{{ $c->id }}" @selected(old('course_id', $section->course_id) == $c->id)>{{ $c->code }} — {{ $c->name_ar }}</option>@endforeach
                </select></div>
            <div class="col-md-6 mb-3"><label class="form-label">الفصل الدراسي</label>
                <select name="academic_term_id" class="form-select" required>
                    <option value="">اختر</option>
                    @foreach ($terms as $t)<option value="{{ $t->id }}" @selected(old('academic_term_id', $section->academic_term_id) == $t->id)>{{ $t->label() }}</option>@endforeach
                </select>
                @if (!empty($locked))<div class="form-text text-warning">سُجّل طلاب في هذه الشعبة، فلا يمكن تغيير مقررها أو فصلها.</div>@endif</div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">رمز الشعبة</label>
                <input name="code" class="form-control" value="{{ old('code', $section->code) }}" required maxlength="20" placeholder="أ"></div>
            <div class="col-md-4 mb-3"><label class="form-label">السعة (اختياري)</label>
                <input type="number" name="capacity" class="form-control" min="1" max="1000" value="{{ old('capacity', $section->capacity) }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label">المدرّس (اختياري)</label>
                <select name="faculty_profile_id" class="form-select">
                    <option value="">غير مسند</option>
                    @foreach ($faculty as $f)<option value="{{ $f->id }}" @selected(old('faculty_profile_id', $section->faculty_profile_id) == $f->id)>{{ $f->user->name ?? '—' }}</option>@endforeach
                </select></div>
        </div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('academic.sections.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
