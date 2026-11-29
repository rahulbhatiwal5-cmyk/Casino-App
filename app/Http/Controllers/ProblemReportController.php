<?php

namespace App\Http\Controllers;

use App\Enums\ProblemReportCategory;
use App\Enums\ProblemReportStatus;
use App\Http\Requests\StoreProblemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProblemReportController extends Controller
{
    private const RECENT_REPORTS = 10;

    /**
     * Show the "report a problem" form and the player's latest reports with the admin's replies.
     */
    public function create(Request $request): View
    {
        return view('report', [
            'categories' => ProblemReportCategory::cases(),
            'reports' => $request->user()->problemReports()->latest('id')->limit(self::RECENT_REPORTS)->get(),
        ]);
    }

    public function store(StoreProblemReport $request): RedirectResponse
    {
        $request->user()->problemReports()->create([
            ...$request->validated(),
            'status' => ProblemReportStatus::Open,
        ]);

        return to_route('report.create')->with('status', 'Thanks! Your report was sent to the admin.');
    }
}
