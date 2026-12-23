<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_manage_coupons(): void
    {
        $player = User::factory()->create();
        $coupon = Coupon::factory()->create();

        $this->actingAs($player)->get(route('admin.coupons.index'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.coupons.store'), ['code' => 'FREE', 'min_amount' => 100, 'bonus_amount' => 100])->assertForbidden();
        $this->actingAs($player)->post(route('admin.coupons.toggle', $coupon))->assertForbidden();
        $this->actingAs($player)->delete(route('admin.coupons.destroy', $coupon))->assertForbidden();

        $this->assertDatabaseCount('coupons', 1);
        $this->assertTrue($coupon->fresh()->is_active);
    }

    public function test_coupons_page_lists_coupons_with_how_often_they_were_used(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);
        DepositRequest::factory()->count(2)->create(['coupon_id' => $coupon->id, 'coupon_code' => 'BONUS200', 'amount' => 1000, 'bonus_amount' => 200]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.coupons.index'));

        $response->assertOk();
        $response->assertSee('href="'.route('admin.coupons.index').'"', false);
        $response->assertSeeInOrder(['BONUS200', '₹1,000+', '+₹200', '2', 'On', 'Turn off', 'Delete']);
    }

    public function test_admin_creates_a_coupon_with_a_capital_code(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.coupons.index'))
            ->post(route('admin.coupons.store'), ['code' => 'bonus 200', 'min_amount' => 1000, 'bonus_amount' => 200]);

        $response->assertRedirect(route('admin.coupons.index'));
        $response->assertSessionHas('status', 'Coupon BONUS200 created: Add ₹1,000 or more, get ₹200 bonus.');
        $this->assertDatabaseHas('coupons', ['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200, 'is_active' => true]);
    }

    public function test_coupon_needs_a_unique_code_and_amounts_within_the_deposit_limits(): void
    {
        Coupon::factory()->create(['code' => 'BONUS200']);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.coupons.store'), ['code' => 'bonus200', 'min_amount' => 50, 'bonus_amount' => 0]);

        $response->assertSessionHasErrors(['code', 'min_amount', 'bonus_amount']);
        $this->assertDatabaseCount('coupons', 1);
    }

    public function test_admin_turns_a_coupon_off_and_on(): void
    {
        $admin = User::factory()->admin()->create();
        $coupon = Coupon::factory()->create(['code' => 'BONUS200']);

        $this->actingAs($admin)->post(route('admin.coupons.toggle', $coupon))
            ->assertSessionHas('status', "Coupon BONUS200 is off. Players can't pick it any more.");
        $this->assertFalse($coupon->fresh()->is_active);

        $this->actingAs($admin)->post(route('admin.coupons.toggle', $coupon));
        $this->assertTrue($coupon->fresh()->is_active);
    }

    public function test_deleting_a_coupon_keeps_the_bonus_on_requests_already_sent(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'BONUS200']);
        $depositRequest = DepositRequest::factory()->create(['coupon_id' => $coupon->id, 'coupon_code' => 'BONUS200', 'amount' => 1000, 'bonus_amount' => 200]);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.coupons.destroy', $coupon))
            ->assertSessionHas('status', 'Coupon BONUS200 deleted.');

        $this->assertModelMissing($coupon);
        $this->assertDatabaseHas('deposit_requests', ['id' => $depositRequest->id, 'coupon_id' => null, 'coupon_code' => 'BONUS200', 'bonus_amount' => 200]);
    }
}
