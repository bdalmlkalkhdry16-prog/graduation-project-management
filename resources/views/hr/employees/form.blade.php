@extends('layouts.app')
@section('title', 'الملف الوظيفي')
@section('content')
<div class="container-fluid" style="max-width:800px">
    <h2 class="mb-3">الملف الوظيفي — {{ $user->name }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ route('hr.employees.update', $user) }}">
        @csrf @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">المسمى الوظيفي</label>
                <select name="job_title_id" class="form-select"><option value="">—</option>
                    @foreach ($jobs as $j)<option value="{{ $j->id }}" @selected(old('job_title_id', $record->job_title_id) == $j->id)>{{ $j->name_ar }}</option>@endforeach</select>
                <div class="form-text"><a href="{{ route('hr.jobs.create') }}">إضافة مسمى جديد</a></div></div>
            <div class="col-md-6 mb-3"><label class="form-label">القسم</label>
                <select name="department_id" class="form-select"><option value="">—</option>
                    @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $record->department_id) == $d->id)>{{ $d->name_ar }}</option>@endforeach</select></div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">نوع التوظيف</label>
                <select name="employment_type" class="form-select">@foreach (\App\Models\EmployeeRecord::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('employment_type', $record->employment_type) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-4 mb-3"><label class="form-label">الحالة</label>
                <select name="status" class="form-select">@foreach (\App\Models\EmployeeRecord::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $record->status) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-4 mb-3"><label class="form-label">تاريخ التعيين</label>
                <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date', $record->hire_date?->format('Y-m-d')) }}"></div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">تاريخ انتهاء الخدمة <small class="text-muted">(إلزامي إن كانت الحالة منتهي الخدمة)</small></label>
                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $record->end_date?->format('Y-m-d')) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">المؤهل العلمي</label>
                <input name="qualification" class="form-control" maxlength="255" value="{{ old('qualification', $record->qualification) }}"></div>
        </div>
        <div class="mb-3"><label class="form-label">سعر المحاضرة (للمحاضرين) — من {{ number_format(\App\Services\LecturePayrollService::RATE_MIN) }} إلى {{ number_format(\App\Services\LecturePayrollService::RATE_MAX) }} {{ \App\Services\LecturePayrollService::CURRENCY }}</label>
            <input type="number" name="lecture_rate" class="form-control" style="max-width:240px" min="{{ \App\Services\LecturePayrollService::RATE_MIN }}" max="{{ \App\Services\LecturePayrollService::RATE_MAX }}" value="{{ old('lecture_rate', $record->lecture_rate) }}">
            <div class="form-text">يحدده القرار الصادر عن العمادة لكل مدرس؛ اتركه فارغًا لمن لا يُحتسب راتبه بالمحاضرة.</div></div>
        <div class="mb-3"><label class="form-label">ملاحظات</label><textarea name="notes" rows="3" class="form-control" maxlength="2000">{{ old('notes', $record->notes) }}</textarea></div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('hr.employees.show', $user) }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
