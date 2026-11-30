<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Program;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public const LEVELS = ['diploma' => 'دبلوم', 'bachelor' => 'بكالوريوس'];

    public function index(): View
    {
        $programs = Program::with('specialization')->withCount(['levels', 'studentProfiles'])->orderBy('specialization_id')->get();

        return view('academic.programs.index', compact('programs'));
    }

    public function create(): View
    {
        return view('academic.programs.form', ['program' => new Program(), 'specializations' => Specialization::orderBy('name_ar')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $program = Program::create($this->validated($request));

        return redirect()->route('academic.programs.show', $program)->with('success', 'تم إنشاء البرنامج. أضف المستويات ثم مقررات الخطة.');
    }

    /** صفحة البرنامج: المستويات والخطة الدراسية لكل مستوى. */
    public function show(Program $program): View
    {
        $program->load(['specialization', 'levels' => fn ($q) => $q->orderBy('level_number'), 'levels.studyPlans.course']);

        $plannedIds = $program->levels->flatMap->studyPlans->pluck('course_id');
        $available = Course::where('specialization_id', $program->specialization_id)
            ->whereNotIn('id', $plannedIds)->orderBy('code')->get();

        $planHours = $program->levels->flatMap->studyPlans->sum(fn ($p) => $p->course->credit_hours);

        return view('academic.programs.show', compact('program', 'available', 'planHours'));
    }

    public function edit(Program $program): View
    {
        return view('academic.programs.form', ['program' => $program, 'specializations' => Specialization::orderBy('name_ar')->get(), 'locked' => $program->levels()->exists() || $program->studentProfiles()->exists()]);
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $data = $this->validated($request, $program);

        $changedIdentity = (int) $data['specialization_id'] !== $program->specialization_id || $data['level'] !== $program->level;
        if ($changedIdentity && ($program->levels()->exists() || $program->studentProfiles()->exists())) {
            return back()->withInput()->withErrors(['specialization_id' => 'لا يمكن تغيير تخصص أو نوع برنامج له مستويات أو طلاب.']);
        }

        $program->update($data);

        return redirect()->route('academic.programs.show', $program)->with('success', 'تم تحديث البرنامج.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->levels()->exists() || $program->studentProfiles()->exists()) {
            return back()->withErrors(['program' => 'لا يمكن حذف برنامج له مستويات أو طلاب.']);
        }

        $program->delete();

        return redirect()->route('academic.programs.index')->with('success', 'تم حذف البرنامج.');
    }

    private function validated(Request $request, ?Program $program = null): array
    {
        $data = $request->validate([
            'specialization_id' => ['required', 'exists:specializations,id'],
            'level' => ['required', Rule::in(array_keys(self::LEVELS))],
            'total_credit_hours' => ['nullable', 'integer', 'min:1', 'max:400'],
        ]);

        $exists = Program::where('specialization_id', $data['specialization_id'])->where('level', $data['level'])
            ->when($program, fn ($q) => $q->where('id', '!=', $program->id))->exists();
        if ($exists) {
            abort(back()->withInput()->withErrors(['level' => 'يوجد برنامج بنفس التخصص والنوع.']));
        }

        return $data;
    }
}
