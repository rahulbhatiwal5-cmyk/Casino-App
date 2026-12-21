<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyAddedNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_ask_for_notices(): void
    {
        $this->postJson(route('wallet.deposits.credited-notice'))->assertUnauthorized();
    }

    public function test_approved_request_is_shown_once_with_its_bonus_and_balance(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(50)->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 1000, 'coupon_code' => 'BONUS200', 'bonus_amount' => 200]);

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertExactJson(['notice' => null, 'keep_checking' => true]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertExactJson([
                'notice' => ['amount' => 1000, 'bonus_amount' => 200, 'coupon_code' => 'BONUS200', 'total' => 1200, 'balance' => 1250],
                'keep_checking' => false,
            ]);
        $this->assertNotNull($depositRequest->fresh()->player_notified_at);

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertExactJson(['notice' => null, 'keep_checking' => false]);
    }

    public function test_approved_request_without_a_coupon_has_no_bonus(): void
    {
        $player = User::factory()->withBalance(700)->create();
        DepositRequest::factory()->for($player)->approved()->create(['amount' => 700]);

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertJsonPath('notice.amount', 700)
            ->assertJsonPath('notice.bonus_amount', 0)
            ->assertJsonPath('notice.coupon_code', null)
            ->assertJsonPath('notice.total', 700);
    }

    public function test_rejected_requests_and_other_players_requests_are_never_shown(): void
    {
        $player = User::factory()->create();
        DepositRequest::factory()->for($player)->create(['status' => 'rejected']);
        DepositRequest::factory()->approved()->create();

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertExactJson(['notice' => null, 'keep_checking' => false]);
    }

    public function test_several_approvals_are_shown_one_after_another(): void
    {
        $player = User::factory()->create();
        DepositRequest::factory()->for($player)->approved()->create(['amount' => 100, 'reviewed_at' => now()->subMinute()]);
        DepositRequest::factory()->for($player)->approved()->create(['amount' => 200]);

        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertJsonPath('notice.amount', 100)
            ->assertJsonPath('keep_checking', true);
        $this->actingAs($player)->postJson(route('wallet.deposits.credited-notice'))
            ->assertJsonPath('notice.amount', 200)
            ->assertJsonPath('keep_checking', false);
    }

    public function test_player_pages_check_for_the_popup_only_while_a_request_is_waiting(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->get(route('wallet'))
            ->assertSee('data-money-added', false)
            ->assertDontSee('data-check-now', false);

        DepositRequest::factory()->for($player)->create();

        $this->actingAs($player)->get(route('wallet'))->assertSee('data-check-now', false);
        $this->actingAs($player)->get(route('jhindi-mindi'))->assertSee('data-check-now', false);
    }

    public function test_guests_on_the_game_page_get_no_popup(): void
    {
        $this->get(route('jhindi-mindi'))->assertOk()->assertDontSee('data-money-added', false);
    }
}
