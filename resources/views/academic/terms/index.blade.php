@extends('layouts.app')
@section('title', 'الفصول الدراسية')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">الفصول الدراسية</h2>
        <a href="{{ route('academic.terms.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> فتح فصل</a>
    </div>
    @include('layouts._errors')
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>السنة الدراسية</th><th>الفصل</th><th>البداية</th><th>النهاية</th><th>الشعب</th><th></th></tr></thead>
            <tbody>
            @forelse ($terms as $t)
                <tr>
                    <td>{{ $t->academicYear->name ?? '—' }}</td>
                    <td>{{ \App\Http\Controllers\Academic\TermController::SEMESTERS[$t->semester] ?? $t->semester }}</td>
                    <td>{{ $t->start_date?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $t->end_date?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ $t->sections_count }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('academic.sections.index', ['term' => $t->id]) }}" class="btn btn-sm btn-outline-primary">الشعب</a>
                        <a href="{{ route('academic.terms.edit', $t) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>
                        <form method="POST" action="{{ route('academic.terms.destroy', $t) }}" class="d-inline" onsubmit="return confirm('حذف هذا الفصل؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لم تُفتح فصول بعد.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
