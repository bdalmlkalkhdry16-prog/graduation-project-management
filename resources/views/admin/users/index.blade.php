@extends('layouts.app')

@section('title', 'إدارة المستخدمين')

@php
    $primary = \App\Http\Controllers\Admin\UserController::PRIMARY_ROLES;
    $badge = fn ($slug) => match ($slug) {
        'admin' => 'bg-danger',
        'student' => 'bg-success',
        'faculty', 'supervisor' => 'bg-info text-dark',
        'staff' => 'bg-secondary',
        default => 'bg-warning text-dark',
    };
    $filtered = request()->hasAny(['search', 'role', 'is_active', 'sort']) && (request('search') || request('role') || request('is_active') !== null && request('is_active') !== '' || request('sort'));
@endphp

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="mb-0"><i class="fas fa-users text-primary me-2"></i>المستخدمون</h2>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="fas fa-plus me-2"></i> مستخدم جديد</a>
    </div>

    {{-- ملخص --}}
    <div class="row g-3 mb-4">
        @foreach ([['إجمالي المستخدمين', $stats['total'], 'fa-users', ''], ['نشطون', $stats['active'], 'fa-user-check', 'bg-success'], ['معطّلون', $stats['inactive'], 'fa-user-slash', 'bg-danger'],
                   ['طلاب', $stats['students'], 'fa-user-graduate', 'bg-info'], ['أعضاء هيئة تدريس', $stats['faculty'], 'fa-chalkboard-teacher', 'bg-warning'], ['موظفون وإداريون', $stats['staff'], 'fa-user-tie', '']] as [$label, $n, $icon, $cls])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card stat-card {{ $cls }} text-white h-100"><div class="card-body d-flex justify-content-between align-items-center">
                    <div><h6 class="mb-1">{{ $label }}</h6><h3 class="mb-0">{{ $n }}</h3></div>
                    <i class="fas {{ $icon }} fa-2x opacity-50"></i>
                </div></div>
            </div>
        @endforeach
    </div>

    {{-- البحث والتصفية --}}
    <div class="card mb-4"><div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label class="form-label">بحث</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="الاسم، البريد، الرقم الجامعي/الوظيفي، الجوال…" value="{{ request('search') }}" autofocus>
                </div>
            </div>
            <div class="col-md-3 col-lg-2">
                <label class="form-label">الدور</label>
                <select name="role" class="form-select">
                    <option value="">كل الأدوار</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->slug }}" @selected(request('role') === $r->slug)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label class="form-label">الحالة</label>
                <select name="is_active" class="form-select">
                    <option value="">الكل</option>
                    <option value="1" @selected(request('is_active') === '1')>نشط</option>
                    <option value="0" @selected(request('is_active') === '0')>معطّل</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label class="form-label">الترتيب</label>
                <select name="sort" class="form-select">
                    <option value="">الأحدث</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>الأقدم</option>
                    <option value="name" @selected(request('sort') === 'name')>الاسم (أ-ي)</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">بحث</button>
                @if ($filtered)
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="إلغاء التصفية"><i class="fas fa-times"></i></a>
                @endif
            </div>
        </form>
    </div></div>

    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <span>النتائج: <strong>{{ $users->total() }}</strong> مستخدم</span>
            @if ($users->total() > 0)<small class="text-muted">عرض {{ $users->firstItem() }}–{{ $users->lastItem() }}</small>@endif
        </div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr>
                    <th>المستخدم</th><th>الأدوار</th><th>الرقم</th><th>التخصص</th><th>الحالة</th><th>التسجيل</th><th class="text-end">الإجراءات</th>
                </tr></thead>
                <tbody>
                @forelse ($users as $user)
                    @php
                        $number = $user->studentProfile->number_student ?? $user->student_id ?? $user->employee_id;
                        $roleList = $user->newRoles->isNotEmpty() ? $user->newRoles->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name]) : collect([['slug' => $user->role, 'name' => $user->role_name]]);
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="rounded-circle bg-primary text-white d-inline-flex justify-content-center align-items-center flex-shrink-0" style="width:38px;height:38px">{{ mb_substr($user->name, 0, 1) }}</span>
                                <div>
                                    <div class="fw-semibold">{{ $user->name }}@if ($user->id === auth()->id()) <span class="badge bg-light text-dark border">أنت</span>@endif</div>
                                    <div class="small text-muted" dir="ltr" style="text-align:right">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @foreach ($roleList as $r)
                                <span class="badge {{ $badge($r['slug']) }} {{ in_array($r['slug'], $primary, true) ? '' : 'border' }}">{{ $r['name'] }}</span>
                            @endforeach
                        </td>
                        <td>{{ $number ?: '—' }}</td>
                        <td>{{ $user->specialization->name_ar ?? '—' }}</td>
                        <td>@if ($user->is_active)<span class="badge bg-success">نشط</span>@else<span class="badge bg-secondary">معطّل</span>@endif</td>
                        <td class="text-nowrap">{{ $user->created_at->format('Y-m-d') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary" title="عرض"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary" title="تعديل"><i class="fas fa-edit"></i></a>
                            @if ($user->id !== auth()->id())
                                <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-outline-{{ $user->is_active ? 'warning' : 'success' }}" title="{{ $user->is_active ? 'تعطيل' : 'تفعيل' }}" onclick="return confirm('تغيير حالة المستخدم؟')"><i class="fas fa-{{ $user->is_active ? 'ban' : 'check' }}"></i></button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="حذف" onclick="return confirm('حذف المستخدم نهائيًا؟')"><i class="fas fa-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="fas fa-search fa-2x mb-2 d-block"></i>لا توجد نتائج مطابقة.
                        @if ($filtered)<div><a href="{{ route('admin.users.index') }}">إلغاء التصفية</a></div>@endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
        @if ($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
    </div>
</div>
@endsection
