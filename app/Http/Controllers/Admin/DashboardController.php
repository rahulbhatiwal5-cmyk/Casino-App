<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepositStatus;
use App\Enums\ProblemReportStatus;
use App\Enums\WithdrawalStatus;
use App\Game\OnlinePresence;
use App\Http\Controllers\Controller;
use App\Models\Bet;
use App\Models\DepositRequest;
use App\Models\ProblemReport;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Headline numbers for the admin home page.
     */
    public function __invoke(OnlinePresence $onlinePresence): View
    {
        $online = $onlinePresence->counts();

        $todaysPlayerBets = Bet::query()
            ->whereRelation('user', 'is_bot', false)
            ->where('created_at', '>=', today());

        return view('admin.dashboard', [
            'pendingDeposits' => DepositRequest::query()->where('status', DepositStatus::Pending)->count(),
            'pendingWithdrawals' => WithdrawalRequest::query()->where('status', WithdrawalStatus::Pending)->count(),
            'openReports' => ProblemReport::query()->where('status', ProblemReportStatus::Open)->count(),
            'onlinePlayers' => $online['players'],
            'onlineGuests' => $online['guests'],
            'playerCount' => User::query()->players()->count(),
            'activeBotCount' => User::query()->bots()->active()->count(),
            'botCount' => User::query()->bots()->count(),
            'playerStakeToday' => (int) (clone $todaysPlayerBets)->sum('amount'),
            'playerPayoutToday' => (int) (clone $todaysPlayerBets)->sum('payout'),
            'playerBalances' => (int) User::query()->players()->sum('balance'),
            'botBalances' => (int) User::query()->bots()->sum('balance'),
            'latestPlayers' => User::query()
                ->players()
                ->withCount(['depositRequests as pending_deposits_count' => fn (Builder $query) => $query->where('status', DepositStatus::Pending)])
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
