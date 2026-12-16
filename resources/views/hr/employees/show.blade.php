@extends('layouts.app')
@section('title', 'الملف الوظيفي')
@section('content')
@php($r = $user->employeeRecord)
<div class="container-fluid" style="max-width:800px">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">{{ $user->name }}</h2>
        <div><a href="{{ route('hr.employees.edit', $user) }}" class="btn btn-primary">{{ $r ? 'تعديل الملف' : 'إنشاء الملف الوظيفي' }}</a>
            <a href="{{ route('hr.employees.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </div>
    @include('layouts._errors')
    <div class="card mb-3"><div class="card-header">بيانات الحساب</div><div class="card-body row">
        <div class="col-md-4 mb-2"><strong>البريد:</strong> {{ $user->email }}</div>
        <div class="col-md-4 mb-2"><strong>الرقم الوظيفي:</strong> {{ $user->employee_id ?: '-' }}</div>
        <div class="col-md-4 mb-2"><strong>الهاتف:</strong> {{ $user->phone ?: '-' }}</div>
    </div></div>
    @if ($r)
    <div class="card"><div class="card-header">الملف الوظيفي</div><div class="card-body row">
        <div class="col-md-6 mb-2"><strong>المسمى:</strong> {{ $r->jobTitle?->name_ar ?? '-' }}</div>
        <div class="col-md-6 mb-2"><strong>القسم:</strong> {{ $r->department?->name_ar ?? '-' }}</div>
        <div class="col-md-6 mb-2"><strong>نوع التوظيف:</strong> {{ \App\Models\EmployeeRecord::TYPES[$r->employment_type] ?? $r->employment_type }}</div>
        <div class="col-md-6 mb-2"><strong>الحالة:</strong> {{ \App\Models\EmployeeRecord::STATUSES[$r->status] ?? $r->status }}</div>
        <div class="col-md-6 mb-2"><strong>تاريخ التعيين:</strong> {{ $r->hire_date?->format('Y-m-d') ?? '-' }}</div>
        <div class="col-md-6 mb-2"><strong>تاريخ انتهاء الخدمة:</strong> {{ $r->end_date?->format('Y-m-d') ?? '-' }}</div>
        <div class="col-md-6 mb-2"><strong>سعر المحاضرة:</strong> {{ $r->lecture_rate ? number_format($r->lecture_rate) : '-' }}</div>
        <div class="col-md-12 mb-2"><strong>المؤهل:</strong> {{ $r->qualification ?: '-' }}</div>
        <div class="col-md-12"><strong>ملاحظات:</strong> {{ $r->notes ?: '-' }}</div>
    </div></div>
    @else
        <div class="alert alert-info">لا يوجد ملف وظيفي لهذا المستخدم بعد.</div>
    @endif
</div>
@endsection
