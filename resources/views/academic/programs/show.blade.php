@extends('layouts.app')
@section('title', 'الخطة الدراسية')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">{{ $program->specialization->name_ar }} — {{ \App\Http\Controllers\Academic\ProgramController::LEVELS[$program->level] ?? $program->level }}</h2>
        <a href="{{ route('academic.programs.index') }}" class="btn btn-outline-secondary">رجوع</a>
    </div>
    @include('layouts._errors')
    <div class="alert {{ $program->total_credit_hours && $planHours != $program->total_credit_hours ? 'alert-warning' : 'alert-success' }}">
        مجموع ساعات الخطة: <strong>{{ $planHours }}</strong>
        @if ($program->total_credit_hours) من أصل <strong>{{ $program->total_credit_hours }}</strong> ساعة معتمدة للبرنامج
            @if ($planHours != $program->total_credit_hours) — الفرق {{ abs($program->total_credit_hours - $planHours) }} ساعة. @endif
        @endif
    </div>

    @foreach ($program->levels as $level)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ $level->name ?: 'المستوى '.$level->level_number }} <small class="text-muted">({{ $level->studyPlans->sum(fn ($p) => $p->course->credit_hours) }} ساعة)</small></span>
                <form method="POST" action="{{ route('academic.levels.destroy', $level) }}" onsubmit="return confirm('حذف المستوى؟')">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">حذف المستوى</button></form>
            </div>
            <div class="table-responsive"><table class="table mb-0 align-middle">
                <thead><tr><th>الرمز</th><th>المقرر</th><th>الساعات</th><th>النوع</th><th></th></tr></thead>
                <tbody>
                @forelse ($level->studyPlans->sortBy('course.code') as $plan)
                    <tr>
                        <td>{{ $plan->course->code }}</td><td>{{ $plan->course->name_ar }}</td><td>{{ $plan->course->credit_hours }}</td>
                        <td>
                            <form method="POST" action="{{ route('academic.plan.update', $plan) }}" class="d-inline">@csrf @method('PUT')
                                <input type="hidden" name="is_mandatory" value="{{ $plan->is_mandatory ? 0 : 1 }}">
                                <button class="btn btn-sm {{ $plan->is_mandatory ? 'btn-success' : 'btn-outline-secondary' }}" title="اضغط للتبديل">{{ $plan->is_mandatory ? 'إجباري' : 'اختياري' }}</button>
                            </form>
                        </td>
                        <td><form method="POST" action="{{ route('academic.plan.destroy', $plan) }}" class="d-inline" onsubmit="return confirm('إزالة المقرر من الخطة؟')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">إزالة</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">لا مقررات في هذا المستوى.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($available->isNotEmpty())
            <div class="card-footer">
                <form method="POST" action="{{ route('academic.plan.store', $level) }}" class="row g-2 align-items-center">@csrf
                    <div class="col-md-6"><select name="course_id" class="form-select" required>
                        <option value="">إضافة مقرر إلى هذا المستوى…</option>
                        @foreach ($available as $c)<option value="{{ $c->id }}">{{ $c->code }} — {{ $c->name_ar }} ({{ $c->credit_hours }} س)</option>@endforeach
                    </select></div>
                    <div class="col-auto form-check ms-3"><input type="checkbox" class="form-check-input" name="is_mandatory" value="1" id="m{{ $level->id }}" checked><label class="form-check-label" for="m{{ $level->id }}">إجباري</label></div>
                    <div class="col-auto"><button class="btn btn-primary">إضافة</button></div>
                </form>
            </div>
            @endif
        </div>
    @endforeach

    <div class="card"><div class="card-header">إضافة مستوى</div><div class="card-body">
        <form method="POST" action="{{ route('academic.levels.store', $program) }}" class="row g-2">@csrf
            <div class="col-md-3"><input type="number" name="level_number" class="form-control" min="1" max="12" placeholder="رقم المستوى" required value="{{ ($program->levels->max('level_number') ?? 0) + 1 }}"></div>
            <div class="col-md-5"><input name="name" class="form-control" placeholder="الاسم (مثال: المستوى الأول) — اختياري" maxlength="100"></div>
            <div class="col-auto"><button class="btn btn-primary">إضافة</button></div>
        </form>
    </div></div>
</div>
@endsection
