@extends('layouts.app')
@section('title', 'المقررات')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">المقررات</h2>
        <a href="{{ route('academic.courses.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> مقرر جديد</a>
    </div>
    @include('layouts._errors')
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="بحث بالرمز أو الاسم"></div>
        <div class="col-md-4"><select name="specialization_id" class="form-select"><option value="">كل التخصصات</option>
            @foreach ($specializations as $s)<option value="{{ $s->id }}" @selected(request('specialization_id') == $s->id)>{{ $s->name_ar }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">تصفية</button></div>
    </form>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>الرمز</th><th>المقرر</th><th>التخصص</th><th>الساعات</th><th>في الخطط</th><th>الشعب</th><th></th></tr></thead>
            <tbody>
            @forelse ($courses as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->code }}</td>
                    <td>{{ $c->name_ar }}@if($c->name_en)<div class="small text-muted">{{ $c->name_en }}</div>@endif</td>
                    <td>{{ $c->specialization->name_ar ?? '—' }}</td>
                    <td>{{ $c->credit_hours }}</td>
                    <td>{{ $c->study_plans_count }}</td>
                    <td>{{ $c->sections_count }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('academic.courses.edit', $c) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>
                        <form method="POST" action="{{ route('academic.courses.destroy', $c) }}" class="d-inline" onsubmit="return confirm('حذف هذا المقرر؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">لا توجد مقررات.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
    <div class="mt-3">{{ $courses->links() }}</div>
</div>
@endsection
