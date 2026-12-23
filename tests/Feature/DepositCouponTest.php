<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\Coupon;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_money_page_shows_only_active_coupons_with_their_offer(): void
    {
        Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);
        Coupon::factory()->create(['code' => 'BONUS100', 'min_amount' => 500, 'bonus_amount' => 100]);
        Coupon::factory()->inactive()->create(['code' => 'OLDDEAL']);

        $response = $this->actingAs(User::factory()->create())->get(route('wallet.deposits.create'));

        $response->assertOk();
        $response->assertSeeInOrder(['Bonus coupons', '+₹100', 'Add ₹500 or more', 'BONUS100', '+₹200', 'Add ₹1,000 or more', 'BONUS200', 'Next']);
        $response->assertSee('name="coupon"', false);
        $response->assertDontSee('OLDDEAL');
    }

    public function test_add_money_page_has_no_coupon_section_without_coupons(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('wallet.deposits.create'));

        $response->assertOk();
        $response->assertDontSee('id="couponOffersTitle"', false);
        $response->assertDontSee('name="coupon"', false);
    }

    public function test_pay_step_shows_the_bonus_and_carries_the_coupon_to_the_request(): void
    {
        Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 1500, 'coupon' => 'bonus200']));

        $response->assertOk();
        $response->assertSeeInOrder(['₹1,500', '+₹200 bonus (BONUS200)', 'You get ₹1,700', 'name="coupon" value="BONUS200"', 'name="utr"'], false);
        $response->assertSee('href="'.e(route('wallet.deposits.create', ['amount' => 1500, 'coupon' => 'BONUS200'])).'"', false);
    }

    public function test_pay_step_rejects_an_amount_below_the_coupon_minimum(): void
    {
        Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 500, 'coupon' => 'BONUS200']));

        $response->assertRedirect(route('wallet.deposits.create'));
        $response->assertSessionHasErrors(['coupon' => 'Coupon BONUS200 needs at least ₹1,000. Add more or remove the coupon.']);
    }

    public function test_pay_step_rejects_a_coupon_that_is_switched_off(): void
    {
        Coupon::factory()->inactive()->create(['code' => 'OLDDEAL', 'min_amount' => 100]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 500, 'coupon' => 'OLDDEAL']));

        $response->assertSessionHasErrors(['coupon' => 'This coupon is not available any more.']);
    }

    public function test_request_saves_the_coupon_and_its_bonus(): void
    {
        $player = User::factory()->create();
        $coupon = Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);

        $response = $this->actingAs($player)->post(route('wallet.deposits.store'), ['amount' => 1000, 'utr' => '123456789012', 'coupon' => 'BONUS200']);

        $response->assertRedirect(route('wallet', ['history' => 'deposits']));
        $response->assertSessionHas('depositSubmitted', ['amount' => 1000, 'utr' => '123456789012', 'coupon_code' => 'BONUS200', 'bonus_amount' => 200]);
        $this->assertDatabaseHas('deposit_requests', [
            'user_id' => $player->id,
            'amount' => 1000,
            'coupon_id' => $coupon->id,
            'coupon_code' => 'BONUS200',
            'bonus_amount' => 200,
        ]);

        $this->actingAs($player)->get(route('wallet', ['history' => 'deposits']))->assertSee('+₹200 bonus (BONUS200)');
    }

    public function test_request_without_a_coupon_has_no_bonus(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->post(route('wallet.deposits.store'), ['amount' => 1000, 'utr' => '123456789012']);

        $this->assertDatabaseHas('deposit_requests', ['user_id' => $player->id, 'coupon_id' => null, 'bonus_amount' => 0]);
    }

    public function test_request_below_the_coupon_minimum_is_not_saved(): void
    {
        Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);

        $response = $this->actingAs(User::factory()->create())
            ->post(route('wallet.deposits.store'), ['amount' => 999, 'utr' => '123456789012', 'coupon' => 'BONUS200']);

        $response->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_approving_adds_the_bonus_as_its_own_wallet_line_and_to_wagering(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(100)->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 1000, 'coupon_code' => 'BONUS200', 'bonus_amount' => 200]);

        $response = $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $response->assertSessionHas('status', "Approved ₹1000 + ₹200 coupon bonus for {$player->name}.");
        $this->assertSame(1300, $player->fresh()->balance);
        $this->assertSame(600, $player->fresh()->wagering_remaining);
        $this->assertDatabaseHas('wallet_transactions', ['user_id' => $player->id, 'type' => WalletTransactionType::Deposit, 'amount' => 1000, 'balance_after' => 1100]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::DepositBonus,
            'amount' => 200,
            'balance_after' => 1300,
            'description' => 'Coupon BONUS200 bonus',
        ]);
    }

    public function test_approving_without_a_bonus_writes_no_bonus_line(): void
    {
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 500]);

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.deposits.approve', $depositRequest));

        $this->assertDatabaseMissing('wallet_transactions', ['type' => WalletTransactionType::DepositBonus]);
    }
}
