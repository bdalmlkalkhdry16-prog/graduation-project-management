@extends('layouts.app')
@section('title', 'كشف رواتب '.$run->label())
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">كشف رواتب المحاضرين — {{ $run->label() }}
            <span class="badge bg-{{ $run->status === 'approved' ? 'success' : 'warning text-dark' }} fs-6">{{ \App\Models\PayrollRun::STATUSES[$run->status] }}</span></h2>
        <div>
            <a href="{{ route('hr.payroll.export', $run) }}" class="btn btn-outline-secondary btn-sm">تصدير CSV</a>
            <a href="{{ route('hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm">رجوع</a>
        </div>
    </div>
    @include('layouts._errors')
    @if ($withoutRate->isNotEmpty())
        <div class="alert alert-warning small">لم يُحتسب لهؤلاء لعدم تحديد سعر محاضرة في ملفاتهم: {{ $withoutRate->pluck('user.name')->implode('، ') }}.</div>
    @endif
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>المحاضر</th><th>المحاضرات المسجَّلة</th><th>المحاضرات المعتمدة</th><th>السعر ({{ \App\Services\LecturePayrollService::CURRENCY }})</th><th>المبلغ ({{ \App\Services\LecturePayrollService::CURRENCY }})</th><th>ملاحظة</th><th></th></tr></thead>
            <tbody>
            @foreach ($run->lines as $l)
                <tr>
                    <td>{{ $l->user->name }}</td><td>{{ $l->lectures_auto }}</td>
                    @if ($run->status === 'draft')
                        <form method="POST" action="{{ route('hr.payroll.lines.update', $l) }}">@csrf @method('PUT')
                        <td style="width:130px"><input type="number" name="lectures" min="0" max="1000" value="{{ $l->lectures }}" class="form-control form-control-sm"></td>
                        <td>{{ number_format($l->rate) }}</td><td>{{ number_format($l->amount) }}</td>
                        <td><input name="note" value="{{ $l->note }}" maxlength="255" class="form-control form-control-sm" placeholder="سبب التعديل"></td>
                        <td><button class="btn btn-sm btn-outline-primary">حفظ</button></td></form>
                    @else
                        <td>{{ $l->lectures }}</td><td>{{ number_format($l->rate) }}</td><td>{{ number_format($l->amount) }}</td><td>{{ $l->note }}</td><td></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr class="table-light"><th colspan="4">الإجمالي</th><th>{{ number_format($run->total()) }}</th><th colspan="2"></th></tr></tfoot>
        </table>
    </div></div></div>
    @if ($run->status === 'draft')
        <div class="mt-3 d-flex gap-2">
            <form method="POST" action="{{ route('hr.payroll.approve', $run) }}" onsubmit="return confirm('اعتماد الكشف سيقفله نهائيًا. متابعة؟')">@csrf<button class="btn btn-success">اعتماد الكشف</button></form>
            <form method="POST" action="{{ route('hr.payroll.destroy', $run) }}" onsubmit="return confirm('حذف المسودة؟')">@csrf @method('DELETE')<button class="btn btn-outline-danger">حذف المسودة</button></form>
        </div>
    @else
        <div class="text-muted small mt-2">اعتُمد في {{ $run->approved_at?->format('Y-m-d H:i') }}.</div>
    @endif
</div>
@endsection
