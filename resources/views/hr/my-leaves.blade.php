@extends('layouts.app')
@section('title', 'إجازاتي')
@section('content')
<div class="container-fluid" style="max-width:1000px">
    <h2 class="mb-3">إجازاتي</h2>
    @include('layouts._errors')
    <div class="row g-3 mb-3">
        @foreach ($types as $t)
            <div class="col-md-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted small">{{ $t->name_ar }} ({{ $year }})</div>
                <div class="fs-4">{{ $balances[$t->id] === null ? 'بلا حد' : $balances[$t->id].' يوم' }}</div>
                <div class="small text-muted">المتبقي</div>
            </div></div></div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('hr.my-leaves.store') }}" class="card card-body mb-4">@csrf
        <h5>طلب إجازة جديد</h5>
        <div class="row g-2">
            <div class="col-md-3"><select name="leave_type_id" class="form-select" required><option value="">النوع</option>
                @foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('leave_type_id') == $t->id)>{{ $t->name_ar }}</option>@endforeach</select></div>
            <div class="col-md-2"><input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}" required></div>
            <div class="col-md-2"><input type="date" name="end_date" class="form-control" value="{{ old('end_date') }}" required></div>
            <div class="col-md-3"><input name="reason" class="form-control" placeholder="السبب (اختياري)" maxlength="1000" value="{{ old('reason') }}"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">إرسال</button></div>
        </div>
        <div class="form-text">الأيام تقويمية شاملة اليوم الأول والأخير.</div>
    </form>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>النوع</th><th>الفترة</th><th>الأيام</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr><td>{{ $r->type->name_ar }}</td><td>{{ $r->start_date->format('Y-m-d') }} ← {{ $r->end_date->format('Y-m-d') }}</td><td>{{ $r->days }}</td>
                    <td>{{ \App\Models\LeaveRequest::STATUSES[$r->status] }}@if ($r->decision_note)<div class="small text-muted">{{ $r->decision_note }}</div>@endif</td>
                    <td>@if ($r->status === 'pending')<form method="POST" action="{{ route('hr.my-leaves.cancel', $r) }}">@csrf<button class="btn btn-sm btn-outline-danger">إلغاء</button></form>@endif</td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">لا طلبات سابقة.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
