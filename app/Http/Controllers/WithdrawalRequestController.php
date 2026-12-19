<?php

namespace App\Http\Controllers;

use App\Enums\WithdrawalMethod;
use App\Enums\WithdrawalStatus;
use App\Game\DemoQrStamper;
use App\Game\RequestWithdrawal;
use App\Http\Requests\StoreWithdrawalRequest;
use App\Models\GameSetting;
use App\Models\WithdrawalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

class WithdrawalRequestController extends Controller
{
    private const RECENT_REQUESTS = 5;

    /**
     * Show the withdraw page, or the coins on hold while a withdrawal waits for the admin.
     *
     * Withdrawing is two steps: first the amount and UPI or bank (the default), then that method's
     * details (?step=details&amount=500&method=upi). A bad choice on the way to step two sends the
     * player back to step one with the error.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $player = $request->user();
        $withdrawStep = 'amount';
        $withdrawAmount = null;
        $withdrawMethod = null;

        if ($request->query('step') === 'details') {
            $stepOneValidator = Validator::make($request->query(), StoreWithdrawalRequest::stepOneRules(), [
                'method.required' => 'Choose UPI or bank account.',
            ]);
            $stepOneValidator->after(function ($validator) use ($player): void {
                if ($player->hasPendingWagering()) {
                    $validator->errors()->add('amount', 'Complete your wagering first: bet ₹'.number_format($player->wagering_remaining).' more to withdraw.');
                } elseif (! $validator->errors()->has('amount') && (int) $validator->getData()['amount'] > $player->balance) {
                    $validator->errors()->add('amount', 'Not enough balance for this withdrawal.');
                }
            });

            if ($stepOneValidator->fails()) {
                return redirect()->route('wallet.withdrawals.create')->withErrors($stepOneValidator)->withInput($request->only('amount', 'method'));
            }

            $withdrawStep = 'details';
            $withdrawAmount = (int) $stepOneValidator->validated()['amount'];
            $withdrawMethod = WithdrawalMethod::from($stepOneValidator->validated()['method']);
        } elseif (is_numeric($request->query('amount'))) {
            /* "Change" from step two keeps what the player picked. */
            $withdrawAmount = (int) $request->query('amount');
            $withdrawMethod = WithdrawalMethod::tryFrom((string) $request->query('method'));
        }

        $settings = GameSetting::current();

        return view('withdraw', [
            'player' => $player,
            'withdrawStep' => $withdrawStep,
            'withdrawAmount' => $withdrawAmount,
            'withdrawMethod' => $withdrawMethod,
            'withdrawalRequests' => $player->withdrawalRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'pendingWithdrawal' => $player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->latest('id')->first(),
            'minWithdrawal' => $settings->min_withdrawal,
            'maxWithdrawal' => $settings->max_withdrawal,
            'taxPercent' => config('game.withdrawal_tax_percent'),
        ]);
    }

    /**
     * Hold the coins and file a demo withdrawal for an admin to review, then show the success popup.
     */
    public function store(StoreWithdrawalRequest $request, RequestWithdrawal $requestWithdrawal, DemoQrStamper $qrStamper): RedirectResponse
    {
        $validated = $request->validated();
        $method = WithdrawalMethod::from($validated['method']);

        $upiQrPath = $method === WithdrawalMethod::Upi && $request->hasFile('upi_qr')
            ? $qrStamper->store($request->file('upi_qr'), DemoQrStamper::WITHDRAWAL_DIRECTORY)
            : null;

        try {
            $withdrawalRequest = $requestWithdrawal->handle($request->user(), (int) $validated['amount'], [
                'method' => $method,
                'upi_id' => $validated['upi_id'] ?? null,
                'upi_qr_path' => $upiQrPath,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc' => $validated['bank_ifsc'] ?? null,
            ]);
        } catch (Throwable $exception) {
            if ($upiQrPath !== null) {
                Storage::disk('public')->delete($upiQrPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('wallet.withdrawals.create')
            ->with('withdrawalSubmitted', $this->submittedSummary($withdrawalRequest));
    }

    /**
     * What the success popup shows.
     *
     * @return array{amount: int, tax_amount: int, payout_amount: int, method: string, payout_target: string}
     */
    private function submittedSummary(WithdrawalRequest $withdrawalRequest): array
    {
        return [
            'amount' => $withdrawalRequest->amount,
            'tax_amount' => $withdrawalRequest->tax_amount,
            'payout_amount' => $withdrawalRequest->payout_amount,
            'method' => $withdrawalRequest->method->label(),
            'payout_target' => $withdrawalRequest->payoutTarget(),
        ];
    }
}
