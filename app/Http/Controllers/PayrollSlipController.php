<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use App\Models\InstitutionSetting;
use Illuminate\Http\Request;

class PayrollSlipController extends Controller
{
    public function index(Request $request)
    {
        return view('payroll.index', [
            'items' => $request->user()->payrollItems()->whereHas('period', fn ($query) => $query->where('status', 'finalized'))
                ->with('period')->latest('id')->paginate(12),
        ]);
    }

    public function show(Request $request, PayrollItem $payrollItem)
    {
        abort_unless($payrollItem->user_id === $request->user()->id && $payrollItem->period->status === 'finalized', 404);

        return view('payroll.show', [
            'item' => $payrollItem->load('period'),
            'institution' => InstitutionSetting::current(),
        ]);
    }
}
