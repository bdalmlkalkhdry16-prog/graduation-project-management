<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\StudyPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudyPlanController extends Controller
{
    /** إضافة مقرر إلى مستوى: مقرر من نفس تخصص البرنامج، ولا يتكرر في أي مستوى من البرنامج. */
    public function store(Request $request, Level $level): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        $program = $level->program;

        if ($course->specialization_id !== $program->specialization_id) {
            return back()->withErrors(['course_id' => 'المقرر ليس من تخصص هذا البرنامج.']);
        }
        if (StudyPlan::where('course_id', $course->id)->whereIn('level_id', $program->levels()->pluck('id'))->exists()) {
            return back()->withErrors(['course_id' => 'المقرر موجود أصلاً في خطة هذا البرنامج.']);
        }

        $level->studyPlans()->create(['course_id' => $course->id, 'is_mandatory' => $request->boolean('is_mandatory', true)]);

        return back()->with('success', 'أُضيف المقرر إلى الخطة.');
    }

    public function update(Request $request, StudyPlan $studyPlan): RedirectResponse
    {
        $studyPlan->update(['is_mandatory' => $request->boolean('is_mandatory')]);

        return back()->with('success', 'تم تحديث نوع المقرر في الخطة.');
    }

    /** لا يُزال مقرر من الخطة إذا سجّل فيه طلاب هذا البرنامج، حتى لا يتغيّر حساب إنجازهم. */
    public function destroy(StudyPlan $studyPlan): RedirectResponse
    {
        $programId = $studyPlan->level->program_id;
        $used = Enrollment::whereHas('section', fn ($q) => $q->where('course_id', $studyPlan->course_id))
            ->whereHas('studentProfile', fn ($q) => $q->where('program_id', $programId))->exists();

        if ($used) {
            return back()->withErrors(['plan' => 'لا يمكن إزالة مقرر سجّل فيه طلاب هذا البرنامج.']);
        }

        $studyPlan->delete();

        return back()->with('success', 'أُزيل المقرر من الخطة.');
    }
}
