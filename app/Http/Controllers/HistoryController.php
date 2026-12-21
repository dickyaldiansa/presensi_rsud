<?php

namespace App\Http\Controllers;

use App\Services\MonthlyAttendanceReport;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HistoryController extends Controller
{
    public function __invoke(Request $request, MonthlyAttendanceReport $service)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        if ($request->filled('month')) {
            return redirect()->route('attendance.history.month', ['month' => $request->input('month')]);
        }
        $months = $service->months($request->user());
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('attendance.history', [
            'report' => $service->forEmployee($request->user(), now()->format('Y-m')),
            'months' => new LengthAwarePaginator($months->forPage($page, 12)->values(), $months->count(), 12, $page, ['path' => $request->url()]),
        ]);
    }
}
