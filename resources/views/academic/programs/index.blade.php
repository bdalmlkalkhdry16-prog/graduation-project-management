@extends('layouts.app')
@section('title', 'البرامج والخطط الدراسية')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">البرامج والخطط الدراسية</h2>
        <a href="{{ route('academic.programs.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> برنامج جديد</a>
    </div>
    @include('layouts._errors')
    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>التخصص</th><th>النوع</th><th>الساعات المعتمدة</th><th>المستويات</th><th>الطلاب</th><th></th></tr></thead>
            <tbody>
            @forelse ($programs as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->specialization->name_ar ?? '—' }}</td>
                    <td>{{ \App\Http\Controllers\Academic\ProgramController::LEVELS[$p->level] ?? $p->level }}</td>
                    <td>{{ $p->total_credit_hours ?? '—' }}</td>
                    <td>{{ $p->levels_count }}</td>
                    <td>{{ $p->student_profiles_count }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('academic.programs.show', $p) }}" class="btn btn-sm btn-primary">الخطة والمستويات</a>
                        <a href="{{ route('academic.programs.edit', $p) }}" class="btn btn-sm btn-outline-secondary">تعديل</a>
                        <form method="POST" action="{{ route('academic.programs.destroy', $p) }}" class="d-inline" onsubmit="return confirm('حذف هذا البرنامج؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">لا توجد برامج.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div></div>
</div>
@endsection
