<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RegistrationOtpController;
use App\Http\Controllers\BetController;
use App\Http\Controllers\ClaimReferralRewardsController;
use App\Http\Controllers\CreditedDepositNoticeController;
use App\Http\Controllers\DepositRequestController;
use App\Http\Controllers\EarnMoneyController;
use App\Http\Controllers\GameStateController;
use App\Http\Controllers\LiveLeaderboardController;
use App\Http\Controllers\MyBetsController;
use App\Http\Controllers\ProblemReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SymbolBettorsController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WithdrawalRequestController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::view('/jhindi-mindi', 'jhindi-mindi')->name('jhindi-mindi');
Route::get('/game/state', GameStateController::class)->name('game.state');
Route::get('/game/symbols/{symbol}/bettors', SymbolBettorsController::class)->name('game.symbols.bettors');
Route::get('/game/leaderboard', LiveLeaderboardController::class)->name('game.leaderboard');
Route::view('/help', 'help')->name('help');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1,register.store')->name('register.store');
    Route::get('/register/verify', [RegistrationOtpController::class, 'show'])->name('register.otp');
    Route::post('/register/verify', [RegistrationOtpController::class, 'store'])->middleware('throttle:10,1,register.otp.store')->name('register.otp.store');
    Route::post('/register/verify/resend', [RegistrationOtpController::class, 'resend'])->middleware('throttle:3,1,register.otp.resend')->name('register.otp.resend');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/login/otp', [OtpLoginController::class, 'create'])->name('login.otp');
    Route::post('/login/otp', [OtpLoginController::class, 'store'])->middleware('throttle:5,1,login.otp.send')->name('login.otp.send');
    Route::get('/login/otp/verify', [OtpLoginController::class, 'show'])->name('login.otp.code');
    Route::post('/login/otp/verify', [OtpLoginController::class, 'verify'])->middleware('throttle:10,1,login.otp.verify')->name('login.otp.verify');
    Route::post('/login/otp/resend', [OtpLoginController::class, 'resend'])->middleware('throttle:3,1,login.otp.resend')->name('login.otp.resend');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::post('/game/bets', [BetController::class, 'store'])->name('game.bets.store');

    Route::get('/wallet', [WalletController::class, 'show'])->name('wallet');
    Route::get('/wallet/add-money', [DepositRequestController::class, 'create'])->name('wallet.deposits.create');
    Route::get('/wallet/withdraw', [WithdrawalRequestController::class, 'create'])->name('wallet.withdrawals.create');
    Route::post('/wallet/deposits', [DepositRequestController::class, 'store'])->name('wallet.deposits.store');
    Route::post('/wallet/withdrawals', [WithdrawalRequestController::class, 'store'])->middleware('throttle:10,1,wallet.withdrawals.store')->name('wallet.withdrawals.store');
    Route::post('/wallet/deposits/credited-notice', CreditedDepositNoticeController::class)->middleware('throttle:30,1,wallet.deposits.credited-notice')->name('wallet.deposits.credited-notice');

    Route::get('/my-bets', MyBetsController::class)->name('my-bets');
    Route::get('/profile', ProfileController::class)->name('profile');
    Route::get('/earn-money', EarnMoneyController::class)->name('earn-money');
    Route::post('/earn-money/claim', ClaimReferralRewardsController::class)->middleware('throttle:10,1,earn-money.claim')->name('earn-money.claim');

    Route::get('/report', [ProblemReportController::class, 'create'])->name('report.create');
    Route::post('/report', [ProblemReportController::class, 'store'])->middleware('throttle:5,1,report.store')->name('report.store');
});

Route::bind('bot', fn (string $value): User => User::query()->bots()->findOrFail($value));
Route::bind('player', fn (string $value): User => User::query()->players()->findOrFail($value));

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{player}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::put('/users/{player}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::post('/users/{player}/balance', [Admin\UserController::class, 'adjustBalance'])->name('users.balance');
    Route::put('/users/{player}/password', [Admin\UserController::class, 'updatePassword'])->name('users.password');
    Route::post('/users/{player}/toggle-block', [Admin\UserController::class, 'toggleBlock'])->name('users.toggle-block');
    Route::delete('/users/{player}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/deposits', [Admin\DepositRequestController::class, 'index'])->name('deposits.index');
    Route::post('/deposits/{depositRequest}/approve', [Admin\DepositRequestController::class, 'approve'])->name('deposits.approve');
    Route::post('/deposits/{depositRequest}/reject', [Admin\DepositRequestController::class, 'reject'])->name('deposits.reject');

    Route::get('/coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::post('/coupons/{coupon}/toggle', [Admin\CouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

    Route::get('/earn-money', [Admin\EarnMoneySettingController::class, 'edit'])->name('earn-money.edit');
    Route::put('/earn-money', [Admin\EarnMoneySettingController::class, 'update'])->name('earn-money.update');

    Route::get('/withdrawals', [Admin\WithdrawalRequestController::class, 'index'])->name('withdrawals.index');
    Route::post('/withdrawals/{withdrawalRequest}/approve', [Admin\WithdrawalRequestController::class, 'approve'])->name('withdrawals.approve');
    Route::post('/withdrawals/{withdrawalRequest}/reject', [Admin\WithdrawalRequestController::class, 'reject'])->name('withdrawals.reject');

    Route::get('/reports', [Admin\ProblemReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/{problemReport}/resolve', [Admin\ProblemReportController::class, 'resolve'])->name('reports.resolve');

    Route::get('/bots', [Admin\BotController::class, 'index'])->name('bots.index');
    Route::post('/bots', [Admin\BotController::class, 'store'])->name('bots.store');
    Route::put('/bots/settings', [Admin\BotController::class, 'updateSettings'])->name('bots.settings.update');
    Route::post('/bots/toggle-all', [Admin\BotController::class, 'toggleAll'])->name('bots.toggle-all');
    Route::post('/bots/credit-all', [Admin\BotController::class, 'creditAll'])->name('bots.credit-all');
    Route::post('/bots/{bot}/toggle', [Admin\BotController::class, 'toggle'])->name('bots.toggle');
    Route::post('/bots/{bot}/credit', [Admin\BotController::class, 'credit'])->name('bots.credit');
    Route::patch('/bots/{bot}/name', [Admin\BotController::class, 'rename'])->name('bots.rename');

    Route::get('/rounds', [Admin\RoundController::class, 'index'])->name('rounds.index');

    Route::get('/visits', Admin\VisitReportController::class)->name('visits.index');

    Route::get('/control', [Admin\ControlController::class, 'show'])->name('control.show');
    Route::get('/control/live', [Admin\ControlController::class, 'live'])->name('control.live');
    Route::put('/control/rounds/{round}/result', [Admin\ControlController::class, 'setResult'])->name('control.result.update');
    Route::delete('/control/rounds/{round}/result', [Admin\ControlController::class, 'clearResult'])->name('control.result.destroy');

    Route::get('/presets', [Admin\PresetResultController::class, 'index'])->name('presets.index');
    Route::post('/presets', [Admin\PresetResultController::class, 'store'])->name('presets.store');
    Route::post('/presets/bulk', [Admin\PresetResultController::class, 'bulkStore'])->name('presets.bulk-store');
    Route::post('/presets/schedule', [Admin\PresetResultController::class, 'schedule'])->name('presets.schedule');
    Route::delete('/presets', [Admin\PresetResultController::class, 'clear'])->name('presets.clear');
    Route::post('/presets/{presetResult}/move', [Admin\PresetResultController::class, 'move'])->name('presets.move');
    Route::delete('/presets/{presetResult}', [Admin\PresetResultController::class, 'destroy'])->name('presets.destroy');

    Route::get('/modes', [Admin\GameModeController::class, 'index'])->name('modes.index');
    Route::put('/modes', [Admin\GameModeController::class, 'update'])->name('modes.update');

    Route::get('/settings', [Admin\GameSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\GameSettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/deposit-qr', [Admin\DepositQrController::class, 'update'])->name('settings.deposit-qr.update');
    Route::delete('/settings/deposit-qr', [Admin\DepositQrController::class, 'destroy'])->name('settings.deposit-qr.destroy');
    Route::put('/settings/withdrawal-limits', [Admin\WithdrawalLimitController::class, 'update'])->name('settings.withdrawal-limits.update');
    Route::put('/settings/welcome-bonus', [Admin\WelcomeBonusController::class, 'update'])->name('settings.welcome-bonus.update');
    Route::put('/settings/wagering', [Admin\WageringPercentController::class, 'update'])->name('settings.wagering.update');
});
