<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WithdrawalStatus;
use App\Game\ReviewWithdrawalRequest;
use App\Http\Controllers\Controller;
use App\Models\WithdrawalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WithdrawalRequestController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * List withdrawal requests, pending first by default.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(WithdrawalStatus::class)],
        ]);
        $status = WithdrawalStatus::tryFrom($validated['status'] ?? WithdrawalStatus::Pending->value);

        return view('admin.withdrawals', [
            'status' => $status,
            'statuses' => WithdrawalStatus::cases(),
            'withdrawalRequests' => WithdrawalRequest::query()
                ->with(['user', 'reviewer'])
                ->where('status', $status)
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }

    public function approve(Request $request, WithdrawalRequest $withdrawalRequest, ReviewWithdrawalRequest $review): RedirectResponse
    {
        $review->approve($withdrawalRequest, $request->user());

        return back()->with('status', "Approved the ₹{$withdrawalRequest->amount} demo withdrawal for {$withdrawalRequest->user->name}. No real money is sent.");
    }

    public function reject(Request $request, WithdrawalRequest $withdrawalRequest, ReviewWithdrawalRequest $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $review->reject($withdrawalRequest, $request->user(), $validated['admin_note'] ?? null);

        return back()->with('status', "Rejected the withdrawal from {$withdrawalRequest->user->name} and returned ₹{$withdrawalRequest->amount}.");
    }
}
