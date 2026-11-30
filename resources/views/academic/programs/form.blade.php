@extends('layouts.app')
@section('title', $program->exists ? 'تعديل برنامج' : 'برنامج جديد')
@section('content')
<div class="container-fluid" style="max-width:700px">
    <h2 class="mb-3">{{ $program->exists ? 'تعديل برنامج' : 'برنامج جديد' }}</h2>
    @include('layouts._errors')
    <form method="POST" class="card card-body" action="{{ $program->exists ? route('academic.programs.update', $program) : route('academic.programs.store') }}">
        @csrf @if ($program->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">التخصص</label>
            <select name="specialization_id" class="form-select" required>
                <option value="">اختر</option>
                @foreach ($specializations as $s)<option value="{{ $s->id }}" @selected(old('specialization_id', $program->specialization_id) == $s->id)>{{ $s->name_ar }}</option>@endforeach
            </select></div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">نوع البرنامج</label>
                <select name="level" class="form-select" required>
                    @foreach (\App\Http\Controllers\Academic\ProgramController::LEVELS as $k => $v)<option value="{{ $k }}" @selected(old('level', $program->level) === $k)>{{ $v }}</option>@endforeach
                </select>
                @if (!empty($locked))<div class="form-text text-warning">للبرنامج مستويات أو طلاب، فلا يمكن تغيير تخصصه أو نوعه.</div>@endif</div>
            <div class="col-md-6 mb-3"><label class="form-label">إجمالي الساعات المعتمدة (اختياري)</label>
                <input type="number" name="total_credit_hours" class="form-control" min="1" max="400" value="{{ old('total_credit_hours', $program->total_credit_hours) }}"></div>
        </div>
        <div><button class="btn btn-primary">حفظ</button> <a href="{{ route('academic.programs.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
