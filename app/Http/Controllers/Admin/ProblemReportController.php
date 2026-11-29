<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProblemReportStatus;
use App\Http\Controllers\Controller;
use App\Models\ProblemReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProblemReportController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * List player reports, open ones first by default.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(ProblemReportStatus::class)],
        ]);
        $status = ProblemReportStatus::tryFrom($validated['status'] ?? ProblemReportStatus::Open->value);

        return view('admin.reports', [
            'status' => $status,
            'statuses' => ProblemReportStatus::cases(),
            'problemReports' => ProblemReport::query()
                ->with(['user', 'resolver'])
                ->where('status', $status)
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }

    /**
     * Mark a report resolved, with an optional reply the player sees on their report page.
     */
    public function resolve(Request $request, ProblemReport $problemReport): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $problemReport->isOpen()) {
            throw ValidationException::withMessages(['report' => 'This report was already resolved.']);
        }

        $problemReport->update([
            'status' => ProblemReportStatus::Resolved,
            'admin_reply' => $validated['admin_reply'] ?? null,
            'resolved_by' => $request->user()->getKey(),
            'resolved_at' => now(),
        ]);

        return back()->with('status', "Resolved the report from {$problemReport->user->name}.");
    }
}
