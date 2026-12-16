@extends('layouts.app')
@section('title', 'رواتب المحاضرين')
@section('content')
<div class="container-fluid" style="max-width:900px">
    <h2 class="mb-3">رواتب المحاضرين</h2>
    @include('layouts._errors')
    <div class="alert alert-info small">راتب المحاضر = سعر المحاضرة (من {{ number_format(\App\Services\LecturePayrollService::RATE_MIN) }} إلى {{ number_format(\App\Services\LecturePayrollService::RATE_MAX) }} {{ \App\Services\LecturePayrollService::CURRENCY }}، تحدده العمادة لكل مدرس من ملفه الوظيفي) × عدد المحاضرات التي أعطاها في الشهر، وتُحتسب من جلسات المحاضرات المسجَّلة في النظام.</div>
    <form method="POST" action="{{ route('hr.payroll.store') }}" class="card card-body mb-3">@csrf
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label">احتساب كشف شهر</label><input type="month" name="month" class="form-control" max="{{ now()->format('Y-m') }}" value="{{ old('month', now()->format('Y-m')) }}" required></div>
            <div class="col-md-3"><button class="btn btn-primary">احتساب</button></div>
        </div>
    </form>
    <div class="card"><div class="card-body p-0"><table class="table mb-0 align-middle">
        <thead><tr><th>الشهر</th><th>المحاضرون</th><th>الإجمالي ({{ \App\Services\LecturePayrollService::CURRENCY }})</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        @forelse ($runs as $r)
            <tr><td>{{ $r->label() }}</td><td>{{ $r->lines_count }}</td><td>{{ number_format($r->total()) }}</td>
                <td><span class="badge bg-{{ $r->status === 'approved' ? 'success' : 'warning text-dark' }}">{{ \App\Models\PayrollRun::STATUSES[$r->status] }}</span></td>
                <td class="text-end"><a href="{{ route('hr.payroll.show', $r) }}" class="btn btn-sm btn-outline-primary">فتح</a></td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">لا كشوف بعد.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
@endsection
