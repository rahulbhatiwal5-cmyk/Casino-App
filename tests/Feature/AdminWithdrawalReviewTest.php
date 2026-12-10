<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWithdrawalReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_review_withdrawals(): void
    {
        $withdrawalRequest = WithdrawalRequest::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.withdrawals.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.withdrawals.approve', $withdrawalRequest))->assertForbidden();

        $this->assertTrue($withdrawalRequest->fresh()->isPending());
    }

    public function test_admin_sees_pending_withdrawals_on_the_dashboard_and_list(): void
    {
        $admin = User::factory()->admin()->create();
        WithdrawalRequest::factory()->create(['upi_id' => 'priya@demo']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSeeInOrder(['Pending withdrawals', '1']);
        $this->actingAs($admin)->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('priya@demo')
            ->assertSee('approving a withdrawal sends no real money');
    }

    public function test_admin_sees_the_tax_payout_and_where_to_send_each_withdrawal(): void
    {
        $admin = User::factory()->admin()->create();
        WithdrawalRequest::factory()->create(['amount' => 1000, 'upi_id' => 'priya@demo', 'upi_qr_path' => 'withdrawal-qr/demo.png', 'created_at' => now()->subMinute()]);
        WithdrawalRequest::factory()->toBank()->create(['amount' => 600, 'bank_account_name' => 'Asha Verma', 'bank_account_number' => '123456789012', 'bank_ifsc' => 'DEMO0123456']);

        $this->actingAs($admin)->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSeeInOrder(['Tax', 'Pay out', 'Send to (demo)'])
            ->assertSeeInOrder(['₹1,000', '₹50', '₹950', 'UPI', 'priya@demo', '/storage/withdrawal-qr/demo.png'], false)
            ->assertSeeInOrder(['₹600', '₹30', '₹570', 'Bank account', 'Asha Verma', '123456789012', 'IFSC DEMO0123456']);
    }

    public function test_approving_keeps_the_coins_out_of_the_balance(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(400)->create();
        $withdrawalRequest = WithdrawalRequest::factory()->for($player)->create(['amount' => 600]);

        $this->actingAs($admin)->from(route('admin.withdrawals.index'))->post(route('admin.withdrawals.approve', $withdrawalRequest))
            ->assertRedirect(route('admin.withdrawals.index'));

        $this->assertDatabaseHas('withdrawal_requests', ['id' => $withdrawalRequest->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->assertSame(400, $player->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_rejecting_returns_the_coins_and_saves_the_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(400)->create();
        $withdrawalRequest = WithdrawalRequest::factory()->for($player)->create(['amount' => 600]);

        $this->actingAs($admin)->post(route('admin.withdrawals.reject', $withdrawalRequest), ['admin_note' => 'Try a smaller amount']);

        $this->assertDatabaseHas('withdrawal_requests', ['id' => $withdrawalRequest->id, 'status' => 'rejected', 'admin_note' => 'Try a smaller amount']);
        $this->assertSame(1000, $player->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::WithdrawalRefund,
            'amount' => 600,
            'balance_after' => 1000,
        ]);
    }

    public function test_a_withdrawal_cannot_be_reviewed_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withBalance(400)->create();
        $withdrawalRequest = WithdrawalRequest::factory()->for($player)->approved()->create(['amount' => 600]);

        $this->actingAs($admin)->post(route('admin.withdrawals.reject', $withdrawalRequest))
            ->assertSessionHasErrors(['withdrawal' => 'This request was already reviewed.']);

        $this->assertSame(400, $player->fresh()->balance);
    }
}
