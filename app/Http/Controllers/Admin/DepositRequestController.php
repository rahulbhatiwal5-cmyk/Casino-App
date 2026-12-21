<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepositStatus;
use App\Game\ReviewDepositRequest;
use App\Http\Controllers\Controller;
use App\Models\DepositRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepositRequestController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * List deposit requests, pending first by default.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(DepositStatus::class)],
        ]);
        $status = DepositStatus::tryFrom($validated['status'] ?? DepositStatus::Pending->value);

        return view('admin.deposits', [
            'status' => $status,
            'statuses' => DepositStatus::cases(),
            'depositRequests' => DepositRequest::query()
                ->with(['user', 'reviewer'])
                ->where('status', $status)
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }

    public function approve(Request $request, DepositRequest $depositRequest, ReviewDepositRequest $review): RedirectResponse
    {
        $review->approve($depositRequest, $request->user());

        $bonusNote = $depositRequest->bonus_amount > 0 ? " + ₹{$depositRequest->bonus_amount} coupon bonus" : '';

        return back()->with('status', "Approved ₹{$depositRequest->amount}{$bonusNote} for {$depositRequest->user->name}.");
    }

    public function reject(Request $request, DepositRequest $depositRequest, ReviewDepositRequest $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        $review->reject($depositRequest, $request->user(), $validated['admin_note'] ?? null);

        return back()->with('status', "Rejected the request from {$depositRequest->user->name}.");
    }
}
