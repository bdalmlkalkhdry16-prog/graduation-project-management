@extends('layouts.app')
@section('title', 'مستحقاتي')
@section('content')
<div class="container-fluid" style="max-width:800px">
    <h2 class="mb-3">مستحقاتي</h2>
    <div class="card"><div class="card-body p-0"><table class="table mb-0">
        <thead><tr><th>الشهر</th><th>المحاضرات</th><th>سعر المحاضرة ({{ \App\Services\LecturePayrollService::CURRENCY }})</th><th>المبلغ ({{ \App\Services\LecturePayrollService::CURRENCY }})</th></tr></thead>
        <tbody>
        @forelse ($lines as $l)
            <tr><td>{{ $l->run->label() }}</td><td>{{ $l->lectures }}</td><td>{{ number_format($l->rate) }}</td><td>{{ number_format($l->amount) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">لا مستحقات معتمدة بعد.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
@endsection
