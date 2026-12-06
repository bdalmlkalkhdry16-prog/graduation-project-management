@extends('layouts.app')
@section('title', 'المسميات الوظيفية')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">المسميات الوظيفية</h2>
        <a href="{{ route('hr.jobs.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> مسمى جديد</a>
    </div>
    @include('layouts._errors')
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>المسمى</th><th>الفئة</th><th>الموظفون</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            @forelse ($jobs as $j)
                <tr>
                    <td>{{ $j->name_ar }}</td>
                    <td>{{ \App\Models\JobTitle::CATEGORIES[$j->category] ?? $j->category }}</td>
                    <td>{{ $j->employees_count }}</td>
                    <td>@if ($j->is_active)<span class="badge bg-success">فعّال</span>@else<span class="badge bg-secondary">معطّل</span>@endif</td>
                    <td class="text-end">
                        <a href="{{ route('hr.jobs.edit', $j) }}" class="btn btn-sm btn-outline-primary">تعديل</a>
                        <form method="POST" action="{{ route('hr.jobs.destroy', $j) }}" class="d-inline" onsubmit="return confirm('حذف المسمى؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">لا مسميات وظيفية بعد. أضف أولها.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
