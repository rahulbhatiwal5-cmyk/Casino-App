<?php

namespace Tests\Feature;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDepositReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_open_the_admin_panel_or_approve_requests(): void
    {
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->create();

        $this->actingAs($player)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.deposits.approve', $depositRequest))->assertForbidden();

        $this->assertSame(DepositStatus::Pending, $depositRequest->fresh()->status);
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        DepositRequest::factory()->create(['utr' => '555566667777']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Pending add money');
        $this->actingAs($admin)->get(route('admin.deposits.index'))->assertOk()->assertSee('555566667777');
        $this->actingAs($admin)->get(route('admin.bots.index'))->assertOk()->assertSee('Bot behaviour');
        $this->actingAs($admin)->get(route('admin.rounds.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Round timer');
    }

    public function test_approving_a_request_adds_the_money_to_the_players_wallet(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(100)->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 700]);

        $response = $this->actingAs($admin)->from(route('admin.deposits.index'))->post(route('admin.deposits.approve', $depositRequest));

        $response->assertRedirect(route('admin.deposits.index'));
        $this->assertSame(800, $player->fresh()->balance);
        $this->assertDatabaseHas('deposit_requests', ['id' => $depositRequest->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::Deposit,
            'amount' => 700,
            'balance_after' => 800,
        ]);
    }

    public function test_approving_a_deposit_adds_half_of_it_as_wagering(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withWagering(20)->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 100]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertSame(70, $player->fresh()->wagering_remaining);
    }

    public function test_rejecting_a_deposit_adds_no_wagering(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 100]);

        $this->actingAs($admin)->post(route('admin.deposits.reject', $depositRequest));

        $this->assertSame(0, $player->fresh()->wagering_remaining);
    }

    public function test_a_request_cannot_be_approved_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->for($player)->approved()->create(['amount' => 700]);

        $response = $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $response->assertSessionHasErrors(['deposit' => 'This request was already reviewed.']);
        $this->assertSame(0, $player->fresh()->balance);
    }

    public function test_rejecting_a_request_saves_the_reason_and_adds_no_money(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->for($player)->create();

        $this->actingAs($admin)->post(route('admin.deposits.reject', $depositRequest), ['admin_note' => 'UTR not found']);

        $this->assertDatabaseHas('deposit_requests', ['id' => $depositRequest->id, 'status' => 'rejected', 'admin_note' => 'UTR not found']);
        $this->assertSame(0, $player->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }
}
