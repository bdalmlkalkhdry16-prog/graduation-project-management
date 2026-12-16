@extends('layouts.app')
@section('title', 'ملفات الموظفين')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">ملفات الموظفين وأعضاء هيئة التدريس</h2>
        <span class="text-muted">لديهم ملف وظيفي: {{ $withRecord }} من {{ $total }}</span>
    </div>
    @include('layouts._errors')
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-3"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="الاسم أو البريد أو الرقم الوظيفي"></div>
        <div class="col-md-3"><select name="department_id" class="form-select"><option value="">كل الأقسام</option>
            @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name_ar }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="job_title_id" class="form-select"><option value="">كل المسميات</option>
            @foreach ($jobs as $j)<option value="{{ $j->id }}" @selected(request('job_title_id') == $j->id)>{{ $j->name_ar }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">كل الحالات</option>
            @foreach (\App\Models\EmployeeRecord::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            <option value="none" @selected(request('status') === 'none')>بلا ملف وظيفي</option></select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">تصفية</button></div>
    </form>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>الاسم</th><th>الرقم الوظيفي</th><th>المسمى</th><th>القسم</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                @php($r = $u->employeeRecord)
                <tr>
                    <td>{{ $u->name }}<div class="small text-muted">{{ $u->email }}</div></td>
                    <td>{{ $u->employee_id ?: '-' }}</td>
                    <td>{{ $r?->jobTitle?->name_ar ?? '-' }}</td>
                    <td>{{ $r?->department?->name_ar ?? '-' }}</td>
                    <td>@if ($r)<span class="badge bg-{{ $r->status === 'active' ? 'success' : ($r->status === 'ended' ? 'secondary' : 'warning text-dark') }}">{{ \App\Models\EmployeeRecord::STATUSES[$r->status] }}</span>@else<span class="badge bg-light text-muted border">بلا ملف</span>@endif</td>
                    <td class="text-end">
                        <a href="{{ route('hr.employees.show', $u) }}" class="btn btn-sm btn-outline-secondary">عرض</a>
                        <a href="{{ route('hr.employees.edit', $u) }}" class="btn btn-sm btn-outline-primary">{{ $r ? 'تعديل' : 'إنشاء الملف' }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لا نتائج.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
    <div class="mt-3">{{ $users->links() }}</div>
</div>
@endsection
