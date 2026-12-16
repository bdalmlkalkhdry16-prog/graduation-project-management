<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\PayrollLine;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** المحاضر يرى مستحقاته المعتمدة فقط. */
class MyPayrollController extends Controller
{
    public function index(Request $request): View
    {
        $lines = PayrollLine::with('run')->where('user_id', $request->user()->id)
            ->whereHas('run', fn ($q) => $q->where('status', 'approved'))->get()
            ->sortByDesc(fn ($l) => $l->run->year * 100 + $l->run->month);

        return view('hr.my-payroll', compact('lines'));
    }
}
