<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /** الأدوار الرئيسية التي تحدَّد من قائمة «الدور». */
    public const PRIMARY_ROLES = ['admin', 'supervisor', 'student', 'faculty', 'staff'];

    /** أدوار إضافية يمنحها المدير فوق الدور الرئيسي (حتى للطالب). */
    public const EXTRA_ROLES = ['media', 'academic_affairs', 'student_affairs', 'accountant', 'control', 'eservices_officer', 'hr_officer'];

    /** users.role القديم (enum: student,supervisor,admin,staff): عضو هيئة التدريس يُخزَّن مشرفًا، والموظف موظفًا (لا مديرًا). */
    public static function legacyRoleFor(string $role): string
    {
        return match ($role) {
            'faculty' => 'supervisor',
            default => $role,
        };
    }

    /** يزامن الأدوار الإضافية إن أُرسلت القائمة في النموذج، وإلا تبقى كما هي. */
    private function syncExtraRoles(User $user, Request $request): void
    {
        if (! $request->boolean('extra_roles_present')) {
            return;
        }

        $extraIds = Role::whereIn('slug', self::EXTRA_ROLES)->pluck('id');
        $user->userRoles()->whereIn('role_id', $extraIds)->delete();

        foreach (Role::whereIn('slug', (array) $request->input('extra_roles', []))->get() as $role) {
            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'department_id' => null,
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
            ]);
        }
    }

    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $slug = $request->role;
            $query->where(function ($q) use ($slug) {
                $q->whereHas('newRoles', fn ($r) => $r->where('slug', $slug));
                // مستخدمون قدامى بلا أدوار جديدة: نطابق حقل role القديم
                if (in_array($slug, ['student', 'supervisor', 'admin', 'staff'], true)) {
                    $q->orWhere('role', $slug);
                }
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        // البحث: كل كلمة يجب أن تظهر في (الاسم/البريد/الرقم الجامعي/الوظيفي/الجوال/رقم القيد)، مع تجاهل الفروق بين أ/إ/آ وة/ه وى/ي
        foreach (preg_split('/\s+/u', trim((string) $request->search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['%', '_'], '', self::normalizeArabic($word)).'%';
            $norm = fn (string $col) => "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER($col),'أ','ا'),'إ','ا'),'آ','ا'),'ة','ه'),'ى','ي') LIKE ?";

            $query->where(function ($q) use ($like, $norm) {
                $q->whereRaw($norm('name'), [$like])
                    ->orWhereRaw($norm('email'), [$like])
                    ->orWhereRaw($norm("COALESCE(student_id,'')"), [$like])
                    ->orWhereRaw($norm("COALESCE(employee_id,'')"), [$like])
                    ->orWhereRaw($norm("COALESCE(phone,'')"), [$like])
                    ->orWhereHas('studentProfile', fn ($p) => $p->whereRaw($norm('number_student'), [$like]));
            });
        }

        match ($request->sort) {
            'name' => $query->orderBy('name'),
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };

        $users = $query
            ->with(['specialization', 'newRoles', 'studentProfile'])
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => User::count(),
            'active' => User::where('is_active', true)->count(),
            'inactive' => User::where('is_active', false)->count(),
            'students' => User::whereHas('newRoles', fn ($r) => $r->where('slug', 'student'))->count(),
            'faculty' => User::whereHas('newRoles', fn ($r) => $r->whereIn('slug', ['faculty', 'supervisor']))->count(),
        ];
        $stats['staff'] = max(0, $stats['total'] - $stats['students'] - $stats['faculty']);

        $roles = Role::orderBy('id')->get(['slug', 'name']);

        return view('admin.users.index', compact('users', 'stats', 'roles'));
    }

    /** يوحّد الحروف العربية المتشابهة لتساوي البحث (يطابق REPLACE في الاستعلام). */
    private static function normalizeArabic(string $text): string
    {
        return mb_strtolower(strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']));
    }

    public function create()
    {
        $specializations = Specialization::active()->get();

        return view('admin.users.create', compact('specializations'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',

            // يشمل الأدوار القديمة والجديدة
            'role' => 'required|in:student,supervisor,admin,faculty,staff',

            'student_id' => 'required_if:role,student|nullable|unique:users,student_id',
            'employee_id' => 'required_if:role,supervisor,faculty,staff|nullable|unique:users,employee_id',

            'phone' => 'nullable|string|max:20',
            'specialization_id' => 'nullable|exists:specializations,id',
            'is_active' => 'boolean',
            'extra_roles' => 'nullable|array',
            'extra_roles.*' => 'in:'.implode(',', self::EXTRA_ROLES),
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        DB::transaction(function () use ($request) {

            /*
             * users.role نظام قديم.
             *
             * بالنسبة للأدوار الجديدة faculty/staff لا نعتمد عليه
             * في الصلاحيات. نخزن قيمة متوافقة فقط حتى لا نكسر
             * أجزاء المشروع القديمة.
             */
            $legacyRole = self::legacyRoleFor($request->role);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $legacyRole,
                'student_id' => $request->role === 'student'
                    ? $request->student_id
                    : null,
                'employee_id' => in_array($request->role, ['supervisor', 'faculty', 'staff'])
                    ? $request->employee_id
                    : null,
                'phone' => $request->phone,
                'specialization_id' => in_array($request->role, ['student', 'supervisor', 'faculty'])
                    ? $request->specialization_id
                    : null,
                'is_active' => $request->boolean('is_active'),
            ]);

            $role = Role::where('slug', $request->role)->firstOrFail();

            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'department_id' => null,
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
            ]);

            /*
             * supervisor في النظام القديم = عضو هيئة تدريس أيضًا.
             */
            if ($request->role === 'supervisor') {
                $facultyRole = Role::where('slug', 'faculty')->first();

                if ($facultyRole) {
                    UserRole::firstOrCreate(
                        [
                            'user_id' => $user->id,
                            'role_id' => $facultyRole->id,
                            'department_id' => null,
                        ],
                        [
                            'assigned_at' => now(),
                            'assigned_by' => auth()->id(),
                        ]
                    );
                }
            }

            $this->syncExtraRoles($user, $request);

            $this->logActivity('create', 'User', $user->id);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم إنشاء المستخدم وربط صلاحياته بنجاح');
    }

    public function show($id)
    {
        $user = User::with([
            'specialization',
            'projects',
            'supervisedProjects',
            'newRoles',
        ])->findOrFail($id);

        return view('admin.users.show', compact('user'));
    }

    public function edit($id)
    {
        $user = User::with('newRoles')->findOrFail($id);
        $specializations = Specialization::active()->get();

        return view('admin.users.edit', compact('user', 'specializations'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,

            'role' => 'required|in:student,supervisor,admin,faculty,staff',

            'student_id' => 'required_if:role,student|nullable|unique:users,student_id,' . $id,
            'employee_id' => 'required_if:role,supervisor,faculty,staff|nullable|unique:users,employee_id,' . $id,

            'phone' => 'nullable|string|max:20',
            'specialization_id' => 'nullable|exists:specializations,id',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:6|confirmed',
            'extra_roles' => 'nullable|array',
            'extra_roles.*' => 'in:'.implode(',', self::EXTRA_ROLES),
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        DB::transaction(function () use ($request, $user) {

            $oldValues = $user->toArray();

            $legacyRole = self::legacyRoleFor($request->role);

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'role' => $legacyRole,
                'student_id' => $request->role === 'student'
                    ? $request->student_id
                    : null,
                'employee_id' => in_array($request->role, ['supervisor', 'faculty', 'staff'])
                    ? $request->employee_id
                    : null,
                'phone' => $request->phone,
                'specialization_id' => in_array($request->role, ['student', 'supervisor', 'faculty'])
                    ? $request->specialization_id
                    : null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($request->filled('password')) {
                $user->update([
                    'password' => Hash::make($request->password),
                ]);
            }

            /*
             * هذه الشاشة تدير الدور الرئيسي للمستخدم.
             * نحافظ على إمكانية تعدد الأدوار الخاصة بالمشرف
             * بإضافة faculty له تلقائيًا.
             */
            $selectedRole = Role::where('slug', $request->role)->firstOrFail();

            // نحذف الأدوار الرئيسية فقط؛ الأدوار الإضافية (إعلامي، محاسب، كنترول…) تُدار من syncExtraRoles
            $user->userRoles()->whereIn('role_id', Role::whereIn('slug', self::PRIMARY_ROLES)->pluck('id'))->delete();

            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $selectedRole->id,
                'department_id' => null,
                'assigned_at' => now(),
                'assigned_by' => auth()->id(),
            ]);

            if ($request->role === 'supervisor') {
                $facultyRole = Role::where('slug', 'faculty')->first();

                if ($facultyRole) {
                    UserRole::create([
                        'user_id' => $user->id,
                        'role_id' => $facultyRole->id,
                        'department_id' => null,
                        'assigned_at' => now(),
                        'assigned_by' => auth()->id(),
                    ]);
                }
            }

            $this->syncExtraRoles($user, $request);

            $this->logActivity(
                'update',
                'User',
                $user->id,
                $oldValues,
                $user->fresh()->toArray()
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم تحديث المستخدم وصلاحياته بنجاح');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك حذف حسابك الحالي');
        }

        $this->logActivity('delete', 'User', $user->id);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم حذف المستخدم بنجاح');
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك تغيير حالة حسابك الحالي');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $status = $user->is_active ? 'مفعل' : 'معطل';

        return back()->with('success', "تم {$status} المستخدم بنجاح");
    }
}