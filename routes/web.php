<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Project\ProjectFileController;
use App\Http\Controllers\Project\ProjectMemberController;

use App\Http\Controllers\Evaluation\EvaluationController;

use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DevelopmentRequestController;

use App\Http\Controllers\PublicPortalController;

use App\Http\Controllers\Staff\StudentProfileController;
use App\Http\Controllers\Staff\ServiceRequestController as StaffServiceRequestController;
use App\Http\Controllers\Student\ServiceRequestController as StudentServiceRequestController;
use App\Http\Controllers\Staff\RoomController;
use App\Http\Controllers\Staff\EnrollmentController as StaffEnrollmentController;
use App\Http\Controllers\Faculty\EnrollmentController as FacultyEnrollmentController;
use App\Http\Controllers\Student\EnrollmentController as StudentEnrollmentController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamDistributionController;
use App\Http\Controllers\GradeEntryController;
use App\Http\Controllers\ExamResultController;
use App\Http\Controllers\Student\ResultController as StudentResultController;
use App\Http\Controllers\Student\AcademicRecordController as StudentAcademicRecordController;
use App\Http\Controllers\Staff\AcademicRecordController as StaffAcademicRecordController;
use App\Http\Controllers\Admin\AcademicSettingController;
use App\Http\Controllers\Staff\ScheduleController as StaffScheduleController;
use App\Http\Controllers\Staff\AttendanceOversightController;

use App\Http\Controllers\Faculty\AttendanceController as FacultyAttendanceController;
use App\Http\Controllers\Faculty\ScheduleController as FacultyScheduleController;

use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/


// =========================================================================
// الصفحات العامة
// =========================================================================

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/help', function () {
    return view('help');
})->name('help')->middleware('auth');


// =========================================================================
// Phase 4 — Public Portal
// بوابة عامة، بلا تسجيل دخول
// =========================================================================

Route::prefix('portal')->name('portal.')->group(function () {

    Route::get('/', [
        PublicPortalController::class,
        'index'
    ])->name('home');

    Route::get('/departments', [
        PublicPortalController::class,
        'departments'
    ])->name('departments');

    Route::get('/departments/{department}', [
        PublicPortalController::class,
        'departmentShow'
    ])->name('departments.show');

    Route::get('/programs/{program}', [
        PublicPortalController::class,
        'programShow'
    ])->name('programs.show');

    Route::get('/admission', [
        PublicPortalController::class,
        'admission'
    ])->name('admission');
});


// =========================================================================
// المصادقة Auth
// =========================================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [
        AuthController::class,
        'showLoginForm'
    ])->name('login');

    Route::post('/login', [
        AuthController::class,
        'login'
    ]);

    // التسجيل الذاتي ملغى بقرار: الحسابات تُنشأ من شؤون الطلاب/المدير بعد القبول الرسمي.
});


Route::post('/logout', [
    AuthController::class,
    'logout'
])
    ->name('logout')
    ->middleware('auth');


// =========================================================================
// لوحة التحكم Dashboard
// =========================================================================

Route::get('/dashboard', [
    DashboardController::class,
    'index'
])
    ->name('dashboard')
    ->middleware('auth');


// =========================================================================
// الملف الشخصي
// =========================================================================

Route::middleware('auth')
    ->prefix('profile')
    ->name('profile.')
    ->group(function () {

        Route::get('/', [
            ProfileController::class,
            'show'
        ])->name('show');

        Route::get('/edit', [
            ProfileController::class,
            'edit'
        ])->name('edit');

        Route::put('/', [
            ProfileController::class,
            'update'
        ])->name('update');

        Route::put('/password', [
            ProfileController::class,
            'updatePassword'
        ])->name('password');
});


// =========================================================================
// المشاريع Projects
// =========================================================================

Route::middleware('auth')
    ->get(
        '/projects/pending-review',
        [ProjectController::class, 'pendingReview']
    )
    ->name('projects.pending_review');


Route::middleware('auth')
    ->get(
        '/projects/archive',
        [ProjectController::class, 'archive']
    )
    ->name('projects.archive');


Route::post(
    '{project}/review',
    [ProjectController::class, 'review']
)->name('projects.review');


Route::middleware('auth')
    ->put(
        '/projects/{project}/set-defense',
        [ProjectController::class, 'setDefenseDate']
    )
    ->name('projects.set_defense');


Route::middleware('auth')
    ->get(
        '/defense-schedule',
        [ProjectController::class, 'defenseSchedule']
    )
    ->name('defense.schedule');


Route::middleware('auth')
    ->prefix('projects')
    ->name('projects.')
    ->group(function () {

        Route::get(
            'idea/{idea}',
            [ProjectController::class, 'showIdea']
        )->name('idea.show');

        Route::get(
            'create-idea',
            [ProjectController::class, 'createIdea']
        )->name('create_idea');

        Route::post(
            'submit-idea',
            [ProjectController::class, 'submitIdea']
        )->name('submit_idea');

        Route::post(
            '{project}/review-idea',
            [ProjectController::class, 'reviewIdea']
        )->name('review_idea');

        Route::post(
            'idea/{idea}/review',
            [ProjectController::class, 'reviewIdea']
        )->name('idea.review');


        // ملفات المشروع
        Route::prefix('{project}/files')
            ->name('files.')
            ->group(function () {

                Route::get(
                    '/',
                    [ProjectFileController::class, 'index']
                )->name('index');

                Route::post(
                    '/',
                    [ProjectFileController::class, 'store']
                )->name('store');
            });


        Route::prefix('files')
            ->name('files.')
            ->group(function () {

                Route::delete(
                    '{file}',
                    [ProjectFileController::class, 'destroy']
                )->name('destroy');

                Route::get(
                    '{file}/download',
                    [ProjectFileController::class, 'download']
                )->name('download');

                Route::post(
                    '{file}/approve',
                    [ProjectFileController::class, 'approve']
                )->name('approve');
            });


        // أعضاء المشروع
        Route::prefix('{project}/members')
            ->name('members.')
            ->group(function () {

                Route::get(
                    '/',
                    [ProjectMemberController::class, 'index']
                )->name('index');

                Route::get(
                    '/create',
                    [ProjectMemberController::class, 'create']
                )->name('create');

                Route::post(
                    '/',
                    [ProjectMemberController::class, 'store']
                )->name('store');

                Route::put(
                    '{member}/role',
                    [ProjectMemberController::class, 'updateRole']
                )->name('update-role');

                Route::delete(
                    '{member}',
                    [ProjectMemberController::class, 'destroy']
                )->name('destroy');

                Route::get(
                    '/invite',
                    [ProjectMemberController::class, 'showInviteForm']
                )->name('invite');

                Route::post(
                    '/invite',
                    [ProjectMemberController::class, 'sendInvite']
                )->name('send-invite');
            });


        Route::post(
            '{project}/submit',
            [ProjectController::class, 'submit']
        )->name('submit');

        Route::post(
            '{project}/review',
            [ProjectController::class, 'review']
        )->name('review');
    });


Route::middleware('auth')
    ->resource('projects', ProjectController::class);


Route::get(
    'projects/invite/{code}',
    [ProjectMemberController::class, 'acceptInvite']
)
    ->name('projects.invite.accept')
    ->middleware('auth');


// =========================================================================
// التقييم Evaluations
// =========================================================================

Route::middleware('auth')
    ->get(
        '/evaluations',
        [EvaluationController::class, 'index']
    )
    ->name('evaluations.index');


Route::middleware('auth')
    ->get(
        '/evaluations/{evaluation}',
        [EvaluationController::class, 'show']
    )
    ->name('evaluations.show');


Route::middleware(['auth', 'supervisor'])
    ->prefix('evaluations')
    ->name('evaluations.')
    ->group(function () {

        Route::get(
            'project/{project}',
            [EvaluationController::class, 'create']
        )->name('create');

        Route::post(
            'project/{project}',
            [EvaluationController::class, 'store']
        )->name('store');

        Route::get(
            '{evaluation}/edit',
            [EvaluationController::class, 'edit']
        )->name('edit');

        Route::put(
            '{evaluation}',
            [EvaluationController::class, 'update']
        )->name('update');

        Route::post(
            '{evaluation}/submit',
            [EvaluationController::class, 'submit']
        )->name('submit');
    });


// =========================================================================
// التعليقات
// =========================================================================

Route::middleware('auth')
    ->prefix('comments')
    ->name('comments.')
    ->group(function () {

        Route::post(
            'project/{project}',
            [CommentController::class, 'store']
        )->name('store');

        Route::put(
            '{comment}',
            [CommentController::class, 'update']
        )->name('update');

        Route::delete(
            '{comment}',
            [CommentController::class, 'destroy']
        )->name('destroy');
    });


// =========================================================================
// الإشعارات
// =========================================================================

Route::middleware('auth')
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function () {

        Route::get(
            '/',
            [NotificationController::class, 'index']
        )->name('index');

        Route::get(
            '{notification}',
            [NotificationController::class, 'show']
        )->name('show');

        Route::post(
            '{notification}/read',
            [NotificationController::class, 'markAsRead']
        )->name('read');

        Route::post(
            'read-all',
            [NotificationController::class, 'markAllAsRead']
        )->name('readAll');

        Route::delete(
            '{notification}',
            [NotificationController::class, 'destroy']
        )->name('destroy');

        Route::get(
            'unread/count',
            [NotificationController::class, 'unreadCount']
        )->name('unread-count');
    });


// =========================================================================
// طلبات تطوير المشاريع
// =========================================================================

Route::middleware('auth')
    ->prefix('development-requests')
    ->name('development-requests.')
    ->group(function () {

        Route::get(
            '/',
            [DevelopmentRequestController::class, 'index']
        )->name('index');

        Route::get(
            'project/{project}/create',
            [DevelopmentRequestController::class, 'create']
        )->name('create');

        Route::post(
            'project/{project}',
            [DevelopmentRequestController::class, 'store']
        )->name('store');

        Route::get(
            '{developmentRequest}',
            [DevelopmentRequestController::class, 'show']
        )->name('show');

        Route::get(
            '{developmentRequest}/edit',
            [DevelopmentRequestController::class, 'edit']
        )->name('edit');

        Route::put(
            '{developmentRequest}',
            [DevelopmentRequestController::class, 'update']
        )->name('update');

        Route::post(
            '{developmentRequest}/approve',
            [DevelopmentRequestController::class, 'approve']
        )->name('approve');

        Route::post(
            '{developmentRequest}/reject',
            [DevelopmentRequestController::class, 'reject']
        )->name('reject');
    });


// =========================================================================
// طلبات تغيير المشرف
// =========================================================================

Route::middleware('auth')
    ->prefix('supervisor-requests')
    ->name('supervisor-requests.')
    ->group(function () {

        Route::get(
            '/',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'index']
        )->name('index');

        Route::get(
            'project/{project}/create',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'create']
        )->name('create');

        Route::post(
            'project/{project}',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'store']
        )->name('store');

        Route::get(
            '{supervisorChangeRequest}',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'show']
        )->name('show');

        Route::post(
            '{supervisorChangeRequest}/approve',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'approve']
        )->name('approve');

        Route::post(
            '{supervisorChangeRequest}/reject',
            [\App\Http\Controllers\Admin\SupervisorChangeRequestController::class, 'reject']
        )->name('reject');
    });


// =========================================================================
// مسارات المدير Admin
// =========================================================================

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::resource(
            'users',
            \App\Http\Controllers\Admin\UserController::class
        );

        Route::post(
            'users/{user}/toggle-status',
            [\App\Http\Controllers\Admin\UserController::class, 'toggleStatus']
        )->name('users.toggle-status');



        Route::resource(
            'departments',
            \App\Http\Controllers\Admin\DepartmentController::class
        );

        Route::post(
            'departments/{department}/toggle-status',
            [\App\Http\Controllers\Admin\DepartmentController::class, 'toggleStatus']
        )->name('departments.toggle-status');


        Route::resource(
            'specializations',
            \App\Http\Controllers\Admin\SpecializationController::class
        );

        Route::post(
            'specializations/{specialization}/toggle-status',
            [\App\Http\Controllers\Admin\SpecializationController::class, 'toggleStatus']
        )->name('specializations.toggle-status');


        Route::resource(
            'academic-years',
            \App\Http\Controllers\Admin\AcademicYearController::class
        )->except(['show']);

        Route::post(
            'academic-years/{academicYear}/set-active',
            [\App\Http\Controllers\Admin\AcademicYearController::class, 'setActive']
        )->name('academic-years.set-active');


        Route::get(
            'reports',
            [\App\Http\Controllers\Admin\ReportController::class, 'index']
        )->name('reports.index');

        Route::post(
            'reports/generate',
            [\App\Http\Controllers\Admin\ReportController::class, 'generate']
        )->name('reports.generate');

        Route::get(
            'reports/export/{type}',
            [\App\Http\Controllers\Admin\ReportController::class, 'export']
        )->name('reports.export');
    });


// =========================================================================
// مسارات API
// للـ AJAX
// =========================================================================

Route::middleware('auth')
    ->prefix('api')
    ->name('api.')
    ->group(function () {

        Route::get(
            'departments/{department}/specializations',
            function ($departmentId) {

                return response()->json(
                    \App\Models\Specialization::where(
                        'department_id',
                        $departmentId
                    )
                        ->where('is_active', true)
                        ->get([
                            'id',
                            'name_ar',
                            'name_en'
                        ])
                );
            }
        )->name('departments.specializations');


        Route::get(
            'specializations/{specialization}/students',
            function ($specializationId) {

                return response()->json(
                    \App\Models\User::where(
                        'role',
                        'student'
                    )
                        ->where(
                            'specialization_id',
                            $specializationId
                        )
                        ->where('is_active', true)
                        ->get([
                            'id',
                            'name',
                            'student_id',
                            'email'
                        ])
                );
            }
        )->name('specializations.students');


        Route::get(
            'specializations/{specialization}/supervisors',
            function ($specializationId) {

                return response()->json(
                    \App\Models\User::where(
                        'role',
                        'supervisor'
                    )
                        ->where(
                            'specialization_id',
                            $specializationId
                        )
                        ->where('is_active', true)
                        ->get([
                            'id',
                            'name',
                            'employee_id',
                            'email'
                        ])
                );
            }
        )->name('specializations.supervisors');
    });




// =========================================================================
// Phase 5 — Student Affairs
// شؤون الطلاب
//
// Authorization بالكامل عبر Roles & Permissions الجديد
// وليس عبر middleware القديم
// =========================================================================

Route::middleware([
        'auth',
        'permission:student-profiles.manage'
    ])
    ->prefix('staff/student-profiles')
    ->name('staff.student-profiles.')
    ->group(function () {

        Route::get(
            '/',
            [StudentProfileController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [StudentProfileController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [StudentProfileController::class, 'store']
        )->name('store');

        Route::get(
            '/{studentProfile}',
            [StudentProfileController::class, 'show']
        )->name('show');

        Route::get(
            '/{studentProfile}/edit',
            [StudentProfileController::class, 'edit']
        )->name('edit');

        Route::put(
            '/{studentProfile}',
            [StudentProfileController::class, 'update']
        )->name('update');
    });


Route::middleware([
        'auth',
        'permission:service-requests.manageAll'
    ])
    ->prefix('staff/service-requests')
    ->name('staff.service-requests.')
    ->group(function () {

        Route::get(
            '/',
            [StaffServiceRequestController::class, 'index']
        )->name('index');

        Route::get(
            '/{serviceRequest}',
            [StaffServiceRequestController::class, 'show']
        )->name('show');

        Route::get(
            '/{serviceRequest}/transcript',
            [StaffServiceRequestController::class, 'transcript']
        )->name('transcript');

        Route::put(
            '/{serviceRequest}/status',
            [StaffServiceRequestController::class, 'updateStatus']
        )->name('update-status');
    });


Route::middleware([
        'auth',
        'permission:service-requests.manageOwn'
    ])
    ->prefix('my/service-requests')
    ->name('student.service-requests.')
    ->group(function () {

        Route::get(
            '/',
            [StudentServiceRequestController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [StudentServiceRequestController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [StudentServiceRequestController::class, 'store']
        )->name('store');

        Route::get(
            '/{serviceRequest}/transcript',
            [StudentServiceRequestController::class, 'transcript']
        )->name('transcript');

        Route::get(
            '/{serviceRequest}',
            [StudentServiceRequestController::class, 'show']
        )->name('show');
    });


Route::middleware([
        'auth',
        'permission:rooms.manage'
    ])
    ->prefix('staff/rooms')
    ->name('staff.rooms.')
    ->group(function () {

        Route::get(
            '/',
            [RoomController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [RoomController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [RoomController::class, 'store']
        )->name('store');

        Route::get(
            '/{room}/edit',
            [RoomController::class, 'edit']
        )->name('edit');

        Route::put(
            '/{room}',
            [RoomController::class, 'update']
        )->name('update');
    });


Route::middleware([
        'auth',
        'permission:schedules.manage'
    ])
    ->prefix('staff/schedules')
    ->name('staff.schedules.')
    ->group(function () {

        Route::get(
            '/',
            [StaffScheduleController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [StaffScheduleController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [StaffScheduleController::class, 'store']
        )->name('store');

        Route::get(
            '/{schedule}/edit',
            [StaffScheduleController::class, 'edit']
        )->name('edit');

        Route::put(
            '/{schedule}',
            [StaffScheduleController::class, 'update']
        )->name('update');
    });


Route::middleware([
        'auth',
        'permission:attendance.viewAll'
    ])
    ->prefix('staff/attendance')
    ->name('staff.attendance.')
    ->group(function () {

        Route::get(
            '/',
            [AttendanceOversightController::class, 'index']
        )->name('index');

        Route::get(
            '/{attendanceSession}',
            [AttendanceOversightController::class, 'show']
        )->name('show');
    });


// =========================================================================
// Phase 6 — Faculty Attendance
// =========================================================================

Route::middleware([
        'auth',
        'permission:attendance.manageOwn'
    ])
    ->prefix('faculty/attendance')
    ->name('faculty.attendance.')
    ->group(function () {

        Route::get(
            '/',
            [FacultyAttendanceController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [FacultyAttendanceController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [FacultyAttendanceController::class, 'store']
        )->name('store');

        Route::get(
            '/{attendanceSession}',
            [FacultyAttendanceController::class, 'show']
        )->name('show');

        Route::put(
            '/{attendanceSession}',
            [FacultyAttendanceController::class, 'update']
        )->name('update');
    });


// =========================================================================
// Phase 6 — Faculty Schedule
// جدول عضو هيئة التدريس
// =========================================================================

Route::middleware([
        'auth',
        'permission:schedules.viewOwn'
    ])
    ->prefix('faculty/schedule')
    ->name('faculty.schedule.')
    ->group(function () {

        Route::get(
            '/',
            [FacultyScheduleController::class, 'index']
        )->name('index');
    });


// =========================================================================
// Phase 6 — Student Schedule
// جدول الطالب
// =========================================================================

Route::middleware([
        'auth',
        'permission:schedules.viewOwn'
    ])
    ->prefix('my/schedule')
    ->name('student.schedule.')
    ->group(function () {

        Route::get(
            '/',
            [StudentScheduleController::class, 'index']
        )->name('index');
    });


// =========================================================================
// Phase 6 — Student Attendance
// =========================================================================

Route::middleware([
        'auth',
        'permission:attendance.viewOwn'
    ])
    ->prefix('my/attendance')
    ->name('student.attendance.')
    ->group(function () {

        Route::get(
            '/',
            [StudentAttendanceController::class, 'index']
        )->name('index');
    });


// =========================================================================
// صفحة الخطأ 404
// =========================================================================


// إدارة الهيكل الدراسي: المقررات، البرامج والمستويات والخطة الدراسية، الفصول والشعب.
Route::middleware(['auth', 'permission:academic-structure.manage'])->prefix('academic')->name('academic.')->group(function () {
    Route::resource('courses', \App\Http\Controllers\Academic\CourseController::class)->except('show');
    Route::resource('programs', \App\Http\Controllers\Academic\ProgramController::class);
    Route::post('programs/{program}/levels', [\App\Http\Controllers\Academic\LevelController::class, 'store'])->name('levels.store');
    Route::put('levels/{level}', [\App\Http\Controllers\Academic\LevelController::class, 'update'])->name('levels.update');
    Route::delete('levels/{level}', [\App\Http\Controllers\Academic\LevelController::class, 'destroy'])->name('levels.destroy');
    Route::post('levels/{level}/plan', [\App\Http\Controllers\Academic\StudyPlanController::class, 'store'])->name('plan.store');
    Route::put('study-plans/{studyPlan}', [\App\Http\Controllers\Academic\StudyPlanController::class, 'update'])->name('plan.update');
    Route::delete('study-plans/{studyPlan}', [\App\Http\Controllers\Academic\StudyPlanController::class, 'destroy'])->name('plan.destroy');
    Route::get('plan-import', [\App\Http\Controllers\Academic\PlanImportController::class, 'create'])->name('import.create');
    Route::get('plan-import/template', [\App\Http\Controllers\Academic\PlanImportController::class, 'template'])->name('import.template');
    Route::post('plan-import', [\App\Http\Controllers\Academic\PlanImportController::class, 'store'])->name('import.store');
    Route::resource('terms', \App\Http\Controllers\Academic\TermController::class)->except('show');
    Route::resource('sections', \App\Http\Controllers\Academic\SectionController::class)->except('show');
});

// الموارد البشرية: ملفات الموظفين والمسميات الوظيفية.
Route::middleware(['auth', 'permission:hr.manage'])->prefix('hr')->name('hr.')->group(function () {
    Route::get('employees', [\App\Http\Controllers\Hr\EmployeeController::class, 'index'])->name('employees.index');
    Route::get('employees/{user}', [\App\Http\Controllers\Hr\EmployeeController::class, 'show'])->name('employees.show');
    Route::get('employees/{user}/edit', [\App\Http\Controllers\Hr\EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('employees/{user}', [\App\Http\Controllers\Hr\EmployeeController::class, 'update'])->name('employees.update');
    Route::resource('jobs', \App\Http\Controllers\Hr\JobTitleController::class)->except('show')->parameters(['jobs' => 'job']);
    Route::resource('leave-types', \App\Http\Controllers\Hr\LeaveTypeController::class)->except('show')->parameters(['leave-types' => 'leaveType']);
    Route::get('leaves', [\App\Http\Controllers\Hr\LeaveManagementController::class, 'index'])->name('leaves.index');
    Route::post('leaves/{leave}/decide', [\App\Http\Controllers\Hr\LeaveManagementController::class, 'decide'])->name('leaves.decide');
    Route::get('attendance', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'sheet'])->name('attendance.sheet');
    Route::post('attendance', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'save'])->name('attendance.save');
    Route::get('attendance/report', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'report'])->name('attendance.report');
});

// رواتب المحاضرين (الموارد البشرية/المدير).
Route::middleware(['auth', 'permission:hr.payroll.manage'])->prefix('hr/payroll')->name('hr.payroll.')->group(function () {
    $c = \App\Http\Controllers\Hr\PayrollController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::post('/', [$c, 'store'])->name('store');
    Route::get('{run}', [$c, 'show'])->name('show');
    Route::get('{run}/export', [$c, 'export'])->name('export');
    Route::post('{run}/approve', [$c, 'approve'])->name('approve');
    Route::delete('{run}', [$c, 'destroy'])->name('destroy');
    Route::put('lines/{line}', [$c, 'updateLine'])->name('lines.update');
});

Route::middleware(['auth', 'employee'])->get('my/payroll', [\App\Http\Controllers\Hr\MyPayrollController::class, 'index'])->name('hr.my-payroll');

// إجازات الموظف نفسه.
Route::middleware(['auth', 'employee'])->prefix('my/leaves')->name('hr.my-leaves.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Hr\MyLeaveController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\Hr\MyLeaveController::class, 'store'])->name('store');
    Route::post('{leave}/cancel', [\App\Http\Controllers\Hr\MyLeaveController::class, 'cancel'])->name('cancel');
});

Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});


// =========================================================================
// Phase 6.1 — Enrollment Management
// إدارة التسجيل حصرية لشؤون الطلاب (enrollments.manage). الفحص عبر
// middleware الصلاحيات + FormRequests مباشرة (لا Policies، لأن Gate::before
// يمنح مدير النظام كل شيء).
// =========================================================================

Route::middleware(['auth', 'permission:enrollments.manage'])
    ->prefix('staff/enrollments')
    ->name('staff.enrollments.')
    ->group(function () {
        Route::get('/', [StaffEnrollmentController::class, 'index'])->name('index');
        Route::get('/students', [StaffEnrollmentController::class, 'students'])->name('students');
        Route::get('/students/{studentProfile}', [StaffEnrollmentController::class, 'history'])->name('history');
        Route::get('/sections/{section}', [StaffEnrollmentController::class, 'show'])->name('show');
        Route::post('/sections/{section}', [StaffEnrollmentController::class, 'store'])->name('store');
        Route::patch('/{enrollment}/status', [StaffEnrollmentController::class, 'updateStatus'])->name('status');
    });

Route::middleware(['auth', 'permission:enrollments.viewOwn'])
    ->prefix('my/enrollments')
    ->name('student.enrollments.')
    ->group(function () {
        Route::get('/', [StudentEnrollmentController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'permission:enrollments.viewOwnSections'])
    ->prefix('faculty/enrollments')
    ->name('faculty.enrollments.')
    ->group(function () {
        Route::get('/', [FacultyEnrollmentController::class, 'index'])->name('index');
        Route::get('/sections/{section}', [FacultyEnrollmentController::class, 'show'])->name('show');
    });


// =========================================================================
// Phase 7 — Exams, Grades & Academic Records
// الحماية: auth على المسار + Policies داخل المتحكمات/الـ FormRequests
// (تُطبَّق Gate::before للمدير)، وقواعد حالة الاختبار في الخدمات.
// =========================================================================

Route::middleware('auth')->group(function () {

    Route::post('exams/distribution', [ExamDistributionController::class, 'store'])->name('exams.distribution.store');
    Route::put('exams/{exam}/distribution', [ExamDistributionController::class, 'update'])->name('exams.distribution.update');
    Route::delete('exams/{exam}/distribution', [ExamDistributionController::class, 'destroy'])->name('exams.distribution.destroy');
    Route::resource('exams', ExamController::class);

    Route::get('exams/{exam}/grades', [GradeEntryController::class, 'edit'])->name('exams.grades.edit');
    Route::put('exams/{exam}/grades', [GradeEntryController::class, 'update'])->name('exams.grades.update');
    Route::post('exams/{exam}/grades/{grade}/correct', [GradeEntryController::class, 'correct'])->name('exams.grades.correct');

    Route::post('exams/{exam}/submit', [ExamResultController::class, 'submit'])->name('exams.submit');
    Route::post('exams/{exam}/approve', [ExamResultController::class, 'approve'])->name('exams.approve');
    Route::post('exams/{exam}/reject', [ExamResultController::class, 'reject'])->name('exams.reject');
    Route::post('exams/{exam}/publish', [ExamResultController::class, 'publish'])->name('exams.publish');

    Route::get('results/review', [ExamResultController::class, 'review'])->name('results.review');
    Route::get('results/publish', [ExamResultController::class, 'publishIndex'])->name('results.publish');

    Route::get('staff/students/{studentProfile}/academic-record', [StaffAcademicRecordController::class, 'show'])->name('staff.academic-record');

    Route::resource('manage/announcements', \App\Http\Controllers\AnnouncementController::class)->except('show')->names('announcements')->parameters(['announcements' => 'announcement']);
    Route::resource('fee-schedules', \App\Http\Controllers\FeeScheduleController::class)->except('show');

    Route::get('academic-settings', [AcademicSettingController::class, 'edit'])->name('academic-settings.edit');
    Route::put('academic-settings', [AcademicSettingController::class, 'update'])->name('academic-settings.update');
    Route::post('academic-settings/recommended-project-rules', [AcademicSettingController::class, 'applyRecommendedProjectRules'])->name('academic-settings.recommended-project-rules');
});

Route::middleware('auth')->group(function () {
    Route::get('news', [\App\Http\Controllers\AnnouncementController::class, 'news'])->name('news.index');
    Route::get('academic-stats', [\App\Http\Controllers\AcademicStatsController::class, 'index'])->name('academic-stats');
    Route::get('accounting/reports/fees', [\App\Http\Controllers\Accounting\FeeReportController::class, 'index'])->name('accounting.reports.fees');
    Route::get('accounting/reports/fees/export', [\App\Http\Controllers\Accounting\FeeReportController::class, 'export'])->name('accounting.reports.fees.export');
    Route::get('accounting/fees', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'index'])->name('accounting.fees.index');
    Route::post('accounting/fees/generate', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'generate'])->name('accounting.fees.generate');
    Route::post('accounting/fees/{studentFee}/discounts', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'addDiscount'])->name('accounting.discounts.store');
    Route::post('accounting/discounts/{discount}/revoke', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'revokeDiscount'])->name('accounting.discounts.revoke');
    Route::post('accounting/fees/{studentFee}/release-results', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'releaseResults'])->name('accounting.fees.release-results');
    Route::get('accounting/fees/{studentFee}', [\App\Http\Controllers\Accounting\StudentFeeController::class, 'show'])->name('accounting.fees.show');
    Route::post('accounting/fees/{studentFee}/payments', [\App\Http\Controllers\Accounting\PaymentController::class, 'store'])->name('accounting.payments.store');
    Route::post('payments/{payment}/void', [\App\Http\Controllers\Accounting\PaymentController::class, 'void'])->name('payments.void');
    Route::get('payments/{payment}/receipt', [\App\Http\Controllers\Accounting\PaymentController::class, 'receipt'])->name('payments.receipt');
});

Route::middleware(['auth', 'permission:fees.viewOwn'])->get('my/fees', [\App\Http\Controllers\Student\FeeController::class, 'index'])->name('student.fees.index');

Route::middleware(['auth', 'permission:results.viewOwn'])->prefix('my')->name('student.')->group(function () {
    Route::get('results', [StudentResultController::class, 'index'])->name('results.index');
    Route::get('academic-record', [StudentAcademicRecordController::class, 'record'])->name('academic-record');
    Route::get('transcript', [StudentAcademicRecordController::class, 'transcript'])->name('transcript');
    Route::get('transcript/pdf', [StudentAcademicRecordController::class, 'pdf'])->name('transcript.pdf');
});

