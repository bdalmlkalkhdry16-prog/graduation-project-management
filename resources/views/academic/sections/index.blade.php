@extends('layouts.app')
@section('title', 'الشعب الدراسية')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">الشعب الدراسية</h2>
        <a href="{{ route('academic.sections.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> شعبة جديدة</a>
    </div>
    @include('layouts._errors')
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="بحث برمز المقرر أو اسمه"></div>
        <div class="col-md-4"><select name="term" class="form-select"><option value="">كل الفصول</option>
            @foreach ($terms as $t)<option value="{{ $t->id }}" @selected(request('term') == $t->id)>{{ $t->label() }}</option>@endforeach</select></div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">تصفية</button></div>
    </form>
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>المقرر</th><th>الشعبة</th><th>الفصل</th><th>المدرّس</th><th>المسجلون / السعة</th><th></th></tr></thead>
            <tbody>
            @forelse ($sections as $s)
                <tr>
                    <td>{{ $s->course->code }} — {{ $s->course->name_ar }}</td>
                    <td>{{ $s->code }}</td>
                    <td>{{ $s->academicTerm->label() }}</td>
                    <td>{{ $s->faculty?->user?->name ?? 'غير مسند' }}</td>
                    <td>{{ $s->active_count }} / {{ $s->capacity ?? '∞' }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('academic.sections.edit', $s) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>
                        <form method="POST" action="{{ route('academic.sections.destroy', $s) }}" class="d-inline" onsubmit="return confirm('حذف هذه الشعبة؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لا توجد شعب.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
    <div class="mt-3">{{ $sections->links() }}</div>
</div>
@endsection
