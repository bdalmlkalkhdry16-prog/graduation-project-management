@extends('layouts.app')
@section('title', 'طلبات الإجازات')
@section('content')
<div class="container-fluid">
    <h2 class="mb-3">طلبات الإجازات</h2>
    @include('layouts._errors')
    <div class="mb-3">
        @foreach (\App\Models\LeaveRequest::STATUSES as $k => $v)
            <a href="{{ route('hr.leaves.index', ['status' => $k]) }}" class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-outline-primary' }}">{{ $v }}</a>
        @endforeach
    </div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>الموظف</th><th>النوع</th><th>الفترة</th><th>الأيام</th><th>السبب</th><th>القرار</th></tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr>
                    <td>{{ $r->user->name }}</td><td>{{ $r->type->name_ar }}</td>
                    <td>{{ $r->start_date->format('Y-m-d') }} ← {{ $r->end_date->format('Y-m-d') }}</td><td>{{ $r->days }}</td><td>{{ $r->reason ?: '-' }}</td>
                    <td>
                        @if ($r->status === 'pending')
                            <form method="POST" action="{{ route('hr.leaves.decide', $r) }}" class="d-flex gap-1 align-items-start">@csrf
                                <input name="decision_note" class="form-control form-control-sm" placeholder="ملاحظة (إلزامية عند الرفض)" maxlength="1000">
                                <button name="decision" value="approved" class="btn btn-sm btn-success">اعتماد</button>
                                <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">رفض</button>
                            </form>
                        @else
                            <span class="badge bg-secondary">{{ \App\Models\LeaveRequest::STATUSES[$r->status] }}</span>
                            @if ($r->decision_note)<div class="small text-muted">{{ $r->decision_note }}</div>@endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لا طلبات.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
    <div class="mt-3">{{ $requests->links() }}</div>
</div>
@endsection
