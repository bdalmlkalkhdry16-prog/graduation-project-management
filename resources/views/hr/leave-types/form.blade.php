@extends('layouts.app')
@section('title', $type->exists ? 'تعديل نوع إجازة' : 'نوع إجازة جديد')
@section('content')
<div class="container-fluid" style="max-width:600px">
    <h2 class="mb-3">{{ $type->exists ? 'تعديل نوع إجازة' : 'نوع إجازة جديد' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $type->exists ? route('hr.leave-types.update', $type) : route('hr.leave-types.store') }}">
        @csrf @if ($type->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">الاسم</label><input name="name_ar" class="form-control" value="{{ old('name_ar', $type->name_ar) }}" required maxlength="150"></div>
        <div class="mb-3"><label class="form-label">الرصيد السنوي (أيام) — اختياري</label><input type="number" name="annual_days" class="form-control" min="1" max="366" value="{{ old('annual_days', $type->annual_days) }}"></div>
        <div class="form-check mb-3"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="ta" @checked(old('is_active', $type->is_active ?? true))><label class="form-check-label" for="ta">فعّال</label></div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('hr.leave-types.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
