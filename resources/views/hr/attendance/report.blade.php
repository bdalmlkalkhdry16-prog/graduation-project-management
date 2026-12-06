@extends('layouts.app')
@section('title', 'تقرير حضور الموظفين')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">تقرير الحضور الشهري</h2>
        <a href="{{ route('hr.attendance.sheet') }}" class="btn btn-outline-secondary">رجوع</a>
    </div>
    <form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">عرض</button></div></form>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>الموظف</th>@foreach (\App\Models\StaffAttendance::STATUSES as $v)<th>{{ $v }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($users as $u)
                @php($by = $counts[$u->id]->keyBy('status'))
                <tr><td>{{ $u->name }}</td>@foreach (\App\Models\StaffAttendance::STATUSES as $k => $v)<td>{{ $by[$k]->c ?? 0 }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">لا سجلات في هذا الشهر.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
