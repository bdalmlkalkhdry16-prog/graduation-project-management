<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TermController extends Controller
{
    public const SEMESTERS = ['first' => 'الفصل الأول', 'second' => 'الفصل الثاني', 'summer' => 'الفصل الصيفي'];

    public function index(): View
    {
        return view('academic.terms.index', [
            'terms' => AcademicTerm::with('academicYear')->withCount('sections')
                ->orderByDesc('academic_year_id')->orderBy('semester')->get(),
        ]);
    }

    public function create(): View
    {
        return view('academic.terms.form', ['term' => new AcademicTerm(), 'years' => AcademicYear::orderByDesc('year')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        AcademicTerm::create($this->validated($request));

        return redirect()->route('academic.terms.index')->with('success', 'تم فتح الفصل الدراسي.');
    }

    public function edit(AcademicTerm $term): View
    {
        return view('academic.terms.form', ['term' => $term, 'years' => AcademicYear::orderByDesc('year')->get()]);
    }

    public function update(Request $request, AcademicTerm $term): RedirectResponse
    {
        $data = $this->validated($request, $term);

        if ($term->sections()->exists() && ((int) $data['academic_year_id'] !== $term->academic_year_id || $data['semester'] !== $term->semester)) {
            return back()->withInput()->withErrors(['semester' => 'لا يمكن تغيير سنة أو نوع فصل له شعب. عدّل التواريخ فقط.']);
        }

        $term->update($data);

        return redirect()->route('academic.terms.index')->with('success', 'تم تحديث الفصل.');
    }

    public function destroy(AcademicTerm $term): RedirectResponse
    {
        if ($term->sections()->exists()) {
            return back()->withErrors(['term' => 'لا يمكن حذف فصل له شعب.']);
        }

        $term->delete();

        return redirect()->route('academic.terms.index')->with('success', 'تم حذف الفصل.');
    }

    private function validated(Request $request, ?AcademicTerm $term = null): array
    {
        return $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester' => ['required', Rule::in(array_keys(self::SEMESTERS)),
                Rule::unique('academic_terms')->where('academic_year_id', $request->input('academic_year_id'))->ignore($term?->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
        ], ['semester.unique' => 'هذا الفصل مفتوح أصلاً لنفس السنة.']);
    }
}
