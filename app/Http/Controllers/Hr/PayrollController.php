<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\EmployeeRecord;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Services\LecturePayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function index(): View
    {
        return view('hr.payroll.index', ['runs' => PayrollRun::withCount('lines')->orderByDesc('year')->orderByDesc('month')->get()]);
    }

    public function store(Request $request, LecturePayrollService $svc): RedirectResponse
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        [$y, $m] = array_map('intval', explode('-', $data['month']));

        if ($y.sprintf('%02d', $m) > now()->format('Ym')) {
            return back()->withErrors(['month' => 'لا يمكن احتساب شهر لم يبدأ بعد.']);
        }
        if (PayrollRun::where('year', $y)->where('month', $m)->exists()) {
            return back()->withErrors(['month' => 'كشف هذا الشهر موجود مسبقًا.']);
        }
        if ($svc->eligible()->isEmpty()) {
            return back()->withErrors(['month' => 'لا يوجد محاضرون لهم سعر محاضرة. حدد السعر من «ملفات الموظفين» أولًا.']);
        }

        $run = $svc->generate($y, $m, $request->user()->id);

        return redirect()->route('hr.payroll.show', $run)->with('success', 'تم احتساب الكشف (مسودة). راجعه ثم اعتمده.');
    }

    public function show(PayrollRun $run): View
    {
        $withoutRate = EmployeeRecord::with('user')->whereNull('lecture_rate')->where('status', 'active')
            ->whereHas('user.facultyProfile')->get();

        return view('hr.payroll.show', ['run' => $run->load('lines.user'), 'withoutRate' => $withoutRate]);
    }

    public function updateLine(Request $request, PayrollLine $line): RedirectResponse
    {
        abort_unless($line->run->status === 'draft', 403);
        $data = $request->validate(['lectures' => ['required', 'integer', 'min:0', 'max:1000'], 'note' => ['nullable', 'string', 'max:255']]);
        $line->update(['lectures' => $data['lectures'], 'amount' => $data['lectures'] * $line->rate, 'note' => $data['note'] ?? null]);

        return back()->with('success', 'تم تعديل عدد المحاضرات.');
    }

    public function approve(Request $request, PayrollRun $run): RedirectResponse
    {
        if ($run->status !== 'draft') {
            return back()->withErrors(['run' => 'الكشف معتمد مسبقًا.']);
        }
        $run->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);

        return back()->with('success', 'تم اعتماد الكشف وإقفاله.');
    }

    public function destroy(PayrollRun $run): RedirectResponse
    {
        if ($run->status !== 'draft') {
            return back()->withErrors(['run' => 'لا يمكن حذف كشف معتمد.']);
        }
        $run->delete();

        return redirect()->route('hr.payroll.index')->with('success', 'تم حذف المسودة.');
    }

    public function export(PayrollRun $run): StreamedResponse
    {
        return response()->streamDownload(function () use ($run) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");
            fputcsv($h, ['المحاضر', 'عدد المحاضرات', 'سعر المحاضرة ('.LecturePayrollService::CURRENCY.')', 'المبلغ ('.LecturePayrollService::CURRENCY.')', 'ملاحظة']);
            foreach ($run->lines()->with('user')->get() as $l) {
                fputcsv($h, [$l->user->name, $l->lectures, $l->rate, $l->amount, $l->note]);
            }
            fputcsv($h, ['الإجمالي', '', '', $run->total(), '']);
            fclose($h);
        }, 'payroll-'.$run->label().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
