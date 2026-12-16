@extends('layouts.app')
@section('title', 'استيراد المقررات والخطط')
@section('content')
<div class="container-fluid" style="max-width:860px">
    <h2 class="mb-3">استيراد المقررات والخطط الدراسية</h2>
    @include('layouts._errors')
    @if (session('import_errors'))
        <div class="alert alert-danger"><strong>لم يُستورد شيء. صحّح الأخطاء التالية ثم أعد الرفع:</strong>
            <ul class="mb-0 mt-2">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <div class="card mb-3"><div class="card-body">
        <p class="mb-2">ارفع ملف CSV (UTF-8 — يمكن حفظه من Excel) يحوي صفًا لكل مقرر في كل مستوى. يُنشئ المقررات ويربطها بخطة البرنامج، وإعادة الرفع آمنة.</p>
        <ul class="small text-muted">
            <li><code>specialization_code</code>: رمز التخصص (ACC، ITE، GRA، PHA، NUR، MID)</li>
            <li><code>program_type</code>: bachelor أو diploma (أو بكالوريوس/دبلوم) حسب ما يسمح به التخصص</li>
            <li><code>level_number</code>: 1–4 للبكالوريوس، 1–3 للدبلوم</li>
            <li><code>course_code</code>، <code>name_ar</code>، <code>credit_hours</code> (1–12)، <code>is_mandatory</code> (1 إجباري، 0 اختياري)</li>
            <li>المقرر المشترك بين البكالوريوس والدبلوم: اكتب نفس الرمز في صفين.</li>
        </ul>
        <a href="{{ route('academic.import.template') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-download me-1"></i> تنزيل نموذج الملف</a>
    </div></div>
    <form method="POST" action="{{ route('academic.import.store') }}" enctype="multipart/form-data" class="card card-body">
        @csrf
        <div class="mb-3"><label class="form-label">ملف CSV</label><input type="file" name="file" class="form-control" accept=".csv,.txt" required></div>
        <div><button class="btn btn-primary"><i class="fas fa-upload me-1"></i> استيراد</button> <a href="{{ route('academic.programs.index') }}" class="btn btn-outline-secondary">رجوع</a></div>
    </form>
</div>
@endsection
