@extends('layouts.app')
@section('title', $job->exists ? 'تعديل مسمى وظيفي' : 'مسمى وظيفي جديد')
@section('content')
<div class="container-fluid" style="max-width:600px">
    <h2 class="mb-3">{{ $job->exists ? 'تعديل مسمى وظيفي' : 'مسمى وظيفي جديد' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $job->exists ? route('hr.jobs.update', $job) : route('hr.jobs.store') }}">
        @csrf @if ($job->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">المسمى</label>
            <input name="name_ar" class="form-control" value="{{ old('name_ar', $job->name_ar) }}" required maxlength="150"></div>
        <div class="mb-3"><label class="form-label">الفئة</label>
            <select name="category" class="form-select">
                @foreach (\App\Models\JobTitle::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(old('category', $job->category) === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="form-check mb-3"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="ja" @checked(old('is_active', $job->is_active ?? true))><label class="form-check-label" for="ja">فعّال</label></div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('hr.jobs.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
