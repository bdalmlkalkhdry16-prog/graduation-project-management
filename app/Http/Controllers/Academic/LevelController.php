<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LevelController extends Controller
{
    public function store(Request $request, Program $program): RedirectResponse
    {
        $data = $request->validate([
            'level_number' => ['required', 'integer', 'min:1', 'max:12', Rule::unique('levels')->where('program_id', $program->id)],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $program->levels()->create($data);

        return back()->with('success', 'تمت إضافة المستوى.');
    }

    public function update(Request $request, Level $level): RedirectResponse
    {
        $data = $request->validate(['name' => ['nullable', 'string', 'max:100']]);
        $level->update($data);

        return back()->with('success', 'تم تحديث المستوى.');
    }

    public function destroy(Level $level): RedirectResponse
    {
        if ($level->studentProfiles()->exists() || $level->studyPlans()->exists()) {
            return back()->withErrors(['level' => 'لا يمكن حذف مستوى فيه مقررات في الخطة أو طلاب. أفرغه أولاً.']);
        }

        $level->delete();

        return back()->with('success', 'تم حذف المستوى.');
    }
}
