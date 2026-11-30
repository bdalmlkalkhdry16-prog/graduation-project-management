<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::with('specialization')
            ->withCount(['studyPlans', 'sections'])
            ->when($request->filled('specialization_id'), fn ($q) => $q->where('specialization_id', $request->specialization_id))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', '%'.$request->search.'%')
                ->orWhere('name_ar', 'like', '%'.$request->search.'%')
                ->orWhere('name_en', 'like', '%'.$request->search.'%')))
            ->orderBy('specialization_id')->orderBy('code')
            ->paginate(20)->withQueryString();

        return view('academic.courses.index', ['courses' => $courses, 'specializations' => Specialization::orderBy('name_ar')->get()]);
    }

    public function create(): View
    {
        return view('academic.courses.form', ['course' => new Course(), 'specializations' => Specialization::orderBy('name_ar')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Course::create($this->validated($request));

        return redirect()->route('academic.courses.index')->with('success', 'تمت إضافة المقرر.');
    }

    public function edit(Course $course): View
    {
        return view('academic.courses.form', ['course' => $course, 'specializations' => Specialization::orderBy('name_ar')->get(), 'locked' => $this->inUse($course)]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $data = $this->validated($request, $course);

        // نقل المقرر إلى تخصص آخر وهو في خطة دراسية أو شعبة يفسد الخطط والسجلات.
        if ((int) $data['specialization_id'] !== $course->specialization_id && $this->inUse($course)) {
            return back()->withInput()->withErrors(['specialization_id' => 'لا يمكن تغيير تخصص مقرر مرتبط بخطة دراسية أو شعبة.']);
        }

        $course->update($data);

        return redirect()->route('academic.courses.index')->with('success', 'تم تحديث المقرر.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($this->inUse($course)) {
            return back()->withErrors(['course' => 'لا يمكن حذف مقرر مرتبط بخطة دراسية أو شعبة. أزله من الخطة أولاً.']);
        }

        $course->delete();

        return redirect()->route('academic.courses.index')->with('success', 'تم حذف المقرر.');
    }

    private function inUse(Course $course): bool
    {
        return $course->studyPlans()->exists() || $course->sections()->exists();
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'specialization_id' => ['required', 'exists:specializations,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course?->id)],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'credit_hours' => ['required', 'integer', 'min:1', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
