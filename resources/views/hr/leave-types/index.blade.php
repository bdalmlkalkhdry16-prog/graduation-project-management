@extends('layouts.app')
@section('title', 'أنواع الإجازات')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">أنواع الإجازات</h2>
        <a href="{{ route('hr.leave-types.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> نوع جديد</a>
    </div>
    @include('layouts._errors')
    <div class="alert alert-info small">الرصيد السنوي تحدده الكلية؛ اتركه فارغًا لإجازة بلا حد سنوي. تُحسب الأيام تقويمية (شاملة الطرفين).</div>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>النوع</th><th>الرصيد السنوي</th><th>الطلبات</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            @forelse ($types as $t)
                <tr><td>{{ $t->name_ar }}</td><td>{{ $t->annual_days ? $t->annual_days.' يوم' : 'بلا حد' }}</td><td>{{ $t->requests_count }}</td>
                    <td>@if ($t->is_active)<span class="badge bg-success">فعّال</span>@else<span class="badge bg-secondary">معطّل</span>@endif</td>
                    <td class="text-end"><a href="{{ route('hr.leave-types.edit', $t) }}" class="btn btn-sm btn-outline-primary">تعديل</a>
                        <form method="POST" action="{{ route('hr.leave-types.destroy', $t) }}" class="d-inline" onsubmit="return confirm('حذف النوع؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">حذف</button></form></td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">لا أنواع إجازات بعد. أضف الأنواع التي تعتمدها الكلية.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
