<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Services\StudyPlanImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PlanImportController extends Controller
{
    public function create(): View
    {
        return view('academic.import');
    }

    public function template(): Response
    {
        return response(StudyPlanImporter::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="study-plan-template.csv"',
        ]);
    }

    public function store(Request $request, StudyPlanImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);

        try {
            $result = $importer->import($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->with('import_errors', [$e->getMessage()]);
        }

        if ($result['errors']) {
            return back()->with('import_errors', $result['errors']);
        }

        return redirect()->route('academic.import.create')
            ->with('success', "تم الاستيراد: {$result['created_courses']} مقرر جديد و{$result['linked']} ربط جديد بالخطط.");
    }
}
