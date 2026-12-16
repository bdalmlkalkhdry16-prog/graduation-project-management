@extends('layouts.app')

@section('title', 'تفاصيل المستخدم')

@php
    $sp = $user->studentProfile;
    $fp = $user->facultyProfile;
    $roleList = $user->newRoles->isNotEmpty() ? $user->newRoles->pluck('name') : collect([$user->role_name]);
    $row = fn ($label, $value) => '<div class="col-md-6 mb-3"><div class="text-muted small">'.e($label).'</div><div class="fw-semibold">'.($value !== null && $value !== '' ? e($value) : '—').'</div></div>';
@endphp

@section('content')
<div class="container">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="fas fa-user text-primary me-2"></i>{{ $user->name }}</h4>
            <div>
                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-primary"><i class="fas fa-edit me-1"></i> تعديل</a>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">عودة</a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                {!! $row('البريد الإلكتروني', $user->email) !!}
                {!! $row('رقم الجوال', $user->phone) !!}
                <div class="col-md-6 mb-3"><div class="text-muted small">الأدوار</div>
                    @foreach ($roleList as $r)<span class="badge bg-primary">{{ $r }}</span> @endforeach</div>
                <div class="col-md-6 mb-3"><div class="text-muted small">الحالة</div>
                    @if ($user->is_active)<span class="badge bg-success">نشط</span>@else<span class="badge bg-secondary">معطّل</span>@endif</div>
                {!! $row('تاريخ التسجيل', $user->created_at->format('Y-m-d')) !!}
                {!! $row('التخصص', $user->specialization->name_ar ?? null) !!}
            </div>
        </div>
    </div>

    @if ($sp)
    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-user-graduate text-primary me-2"></i>الملف الأكاديمي للطالب</div>
        <div class="card-body"><div class="row">
            {!! $row('رقم القيد', $sp->number_student) !!}
            {!! $row('البرنامج', $sp->program ? ($sp->program->specialization->name_ar ?? '').' — '.(['diploma' => 'دبلوم', 'bachelor' => 'بكالوريوس'][$sp->program->level] ?? $sp->program->level) : null) !!}
            {!! $row('المستوى الحالي', $sp->currentLevel->name ?? null) !!}
            {!! $row('سنة القبول', $sp->admission_year) !!}
            {!! $row('الحالة الأكاديمية', ['active' => 'منتظم', 'suspended' => 'موقوف', 'withdrawn' => 'منسحب', 'graduated' => 'متخرج'][$sp->academic_status] ?? $sp->academic_status) !!}
        </div></div>
    </div>
    @endif

    @if ($fp)
    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-chalkboard-teacher text-primary me-2"></i>ملف عضو هيئة التدريس</div>
        <div class="card-body"><div class="row">
            {!! $row('الرقم الوظيفي', $user->employee_id) !!}
            {!! $row('الرتبة الأكاديمية', $fp->academic_rank) !!}
            {!! $row('سنة التعيين', $fp->hiring_year) !!}
        </div></div>
    </div>
    @elseif ($user->employee_id)
    <div class="card mb-4"><div class="card-body"><div class="row">{!! $row('الرقم الوظيفي', $user->employee_id) !!}</div></div></div>
    @endif

    @if ($user->isStudent() || $user->isSupervisor())
    <div class="card">
        <div class="card-header"><i class="fas fa-project-diagram text-primary me-2"></i>مشاريع التخرج المرتبطة</div>
        <div class="card-body">
            @php $projects = $user->isStudent() ? $user->projects : $user->supervisedProjects; @endphp
            @if ($projects->count())
                <ul class="mb-0">@foreach ($projects as $project)<li><a href="{{ route('projects.show', $project) }}">{{ $project->title_ar }}</a></li>@endforeach</ul>
            @else
                <p class="text-muted mb-0">لا توجد مشاريع.</p>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
