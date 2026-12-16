<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(Request $request): View
    {
        $sections = Section::with(['course', 'academicTerm.academicYear', 'faculty.user'])
            ->withCount(['enrollments as active_count' => fn ($q) => $q->where('status', Enrollment::STATUS_ACTIVE)])
            ->when($request->filled('term'), fn ($q) => $q->where('academic_term_id', $request->term))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('course', fn ($c) => $c
                ->where('code', 'like', '%'.$request->search.'%')->orWhere('name_ar', 'like', '%'.$request->search.'%')))
            ->orderByDesc('academic_term_id')->orderBy('course_id')->orderBy('code')
            ->paginate(20)->withQueryString();

        return view('academic.sections.index', ['sections' => $sections, 'terms' => $this->terms()]);
    }

    public function create(): View
    {
        return view('academic.sections.form', ['section' => new Section()] + $this->lookups());
    }

    public function store(Request $request): RedirectResponse
    {
        Section::create($this->validated($request));

        return redirect()->route('academic.sections.index')->with('success', 'تم فتح الشعبة.');
    }

    public function edit(Section $section): View
    {
        return view('academic.sections.form', ['section' => $section, 'locked' => $section->enrollments()->exists()] + $this->lookups());
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $data = $this->validated($request, $section);

        if ($section->enrollments()->exists() && ((int) $data['course_id'] !== $section->course_id || (int) $data['academic_term_id'] !== $section->academic_term_id)) {
            return back()->withInput()->withErrors(['course_id' => 'لا يمكن تغيير مقرر أو فصل شعبة سُجّل فيها طلاب.']);
        }

        $active = $section->enrollments()->where('status', Enrollment::STATUS_ACTIVE)->count();
        if (isset($data['capacity']) && $data['capacity'] < $active) {
            return back()->withInput()->withErrors(['capacity' => "السعة أقل من عدد الطلاب المسجلين حالياً ({$active})."]);
        }

        $section->update($data);

        return redirect()->route('academic.sections.index')->with('success', 'تم تحديث الشعبة.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        if ($section->enrollments()->exists() || $section->exams()->exists() || $section->schedules()->exists()) {
            return back()->withErrors(['section' => 'لا يمكن حذف شعبة لها تسجيلات أو اختبارات أو جدول محاضرات.']);
        }

        $section->delete();

        return redirect()->route('academic.sections.index')->with('success', 'تم حذف الشعبة.');
    }

    private function terms()
    {
        return AcademicTerm::with('academicYear')->orderByDesc('academic_year_id')->orderBy('semester')->get();
    }

    private function lookups(): array
    {
        return [
            'courses' => Course::orderBy('code')->get(),
            'terms' => $this->terms(),
            'faculty' => FacultyProfile::with('user')->get()->sortBy(fn ($f) => $f->user->name ?? '')->values(),
        ];
    }

    private function validated(Request $request, ?Section $section = null): array
    {
        $request->merge(['code' => trim((string) $request->input('code'))]);

        return $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'academic_term_id' => ['required', 'exists:academic_terms,id'],
            'faculty_profile_id' => ['nullable', 'exists:faculty_profiles,id'],
            'code' => ['required', 'string', 'max:20',
                Rule::unique('sections')->where(fn ($q) => $q->where('course_id', $request->input('course_id'))
                    ->where('academic_term_id', $request->input('academic_term_id')))->ignore($section?->id)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ], ['code.unique' => 'توجد شعبة بنفس الرمز لهذا المقرر في هذا الفصل.']);
    }
}
