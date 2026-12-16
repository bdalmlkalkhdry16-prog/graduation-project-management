<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobTitleController extends Controller
{
    public function index(): View
    {
        return view('hr.jobs.index', ['jobs' => JobTitle::withCount('employees')->orderBy('category')->orderBy('name_ar')->get()]);
    }

    public function create(): View
    {
        return view('hr.jobs.form', ['job' => new JobTitle(['category' => 'administrative', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        JobTitle::create($this->validated($request));

        return redirect()->route('hr.jobs.index')->with('success', 'تمت إضافة المسمى الوظيفي.');
    }

    public function edit(JobTitle $job): View
    {
        return view('hr.jobs.form', compact('job'));
    }

    public function update(Request $request, JobTitle $job): RedirectResponse
    {
        $job->update($this->validated($request, $job));

        return redirect()->route('hr.jobs.index')->with('success', 'تم تحديث المسمى الوظيفي.');
    }

    public function destroy(JobTitle $job): RedirectResponse
    {
        if ($job->employees()->exists()) {
            return back()->withErrors(['job' => 'لا يمكن حذف مسمى مرتبط بموظفين؛ عطّله بدلًا من حذفه.']);
        }
        $job->delete();

        return redirect()->route('hr.jobs.index')->with('success', 'تم حذف المسمى الوظيفي.');
    }

    private function validated(Request $request, ?JobTitle $job = null): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150', Rule::unique('job_titles', 'name_ar')->ignore($job?->id)],
            'category' => ['required', Rule::in(array_keys(JobTitle::CATEGORIES))],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
