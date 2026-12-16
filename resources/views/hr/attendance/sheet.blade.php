@extends('layouts.app')
@section('title', 'حضور الموظفين')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">حضور الموظفين</h2>
        <a href="{{ route('hr.attendance.report') }}" class="btn btn-outline-secondary">التقرير الشهري</a>
    </div>
    @include('layouts._errors')
    <form method="GET" class="row g-2 mb-3"><div class="col-md-3"><input type="date" name="date" value="{{ $date->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">عرض</button></div></form>
    @if ($users->isEmpty())
        <div class="alert alert-info">لا موظفين على رأس العمل لهم ملفات وظيفية. أنشئ الملفات من «ملفات الموظفين» أولًا.</div>
    @else
    <form method="POST" action="{{ route('hr.attendance.save') }}">@csrf
        <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
        <div class="card"><div class="card-body p-0"><div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead><tr><th>الموظف</th><th style="width:200px">الحالة</th><th>ملاحظة</th></tr></thead>
                <tbody>
                @foreach ($users as $u)
                    @php($e = $existing->get($u->id))
                    <tr><td>{{ $u->name }}</td>
                        <td><select name="rows[{{ $u->id }}][status]" class="form-select form-select-sm"><option value="">— لم يُسجَّل —</option>
                            @foreach (\App\Models\StaffAttendance::STATUSES as $k => $v)<option value="{{ $k }}" @selected($e?->status === $k)>{{ $v }}</option>@endforeach</select></td>
                        <td><input name="rows[{{ $u->id }}][note]" value="{{ $e?->note }}" maxlength="255" class="form-control form-control-sm"></td></tr>
                @endforeach
                </tbody>
            </table>
        </div></div></div>
        <button class="btn btn-primary mt-3">حفظ</button>
    </form>
    @endif
</div>
@endsection
