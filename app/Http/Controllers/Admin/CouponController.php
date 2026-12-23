<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Add money coupons, e.g. "add ₹1,000 or more, get ₹200 bonus". Active coupons are listed on the
 * player's Add Money page; the bonus is credited when the admin approves the request.
 */
class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons', [
            'coupons' => Coupon::query()->withCount('depositRequests')->orderByDesc('is_active')->orderBy('min_amount')->get(),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->validated());

        return back()->with('status', "Coupon {$coupon->code} created: {$coupon->summary()}.");
    }

    /**
     * Show or hide the coupon on the Add Money page. Requests already sent with it keep their bonus.
     */
    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('status', $coupon->is_active
            ? "Coupon {$coupon->code} is on. Players can see it now."
            : "Coupon {$coupon->code} is off. Players can't pick it any more.");
    }

    /**
     * Delete the coupon. Requests already sent with it keep their bonus.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('status', "Coupon {$coupon->code} deleted.");
    }
}
