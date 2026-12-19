<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\Bet;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_user_management(): void
    {
        $player = User::factory()->create();

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->actingAs($player)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.users.balance', $player), ['direction' => 'add', 'amount' => 500])->assertForbidden();

        $this->assertSame(0, $player->fresh()->balance);
    }

    public function test_users_page_lists_real_players_but_not_bots(): void
    {
        $player = User::factory()->withBalance(750)->create(['name' => 'Asha Verma']);
        $bot = User::factory()->bot()->create(['name' => 'Bot Bhai']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee('₹750')
            ->assertSee(route('admin.users.show', $player))
            ->assertDontSee('Bot Bhai');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $bot))->assertNotFound();
    }

    public function test_users_can_be_searched_and_filtered_by_status(): void
    {
        User::factory()->create(['name' => 'Asha Verma', 'mobile' => '9876500001']);
        User::factory()->inactive()->create(['name' => 'Blocked Bunty', 'mobile' => '9876500002']);
        User::factory()->create(['name' => 'Ravi Kumar', 'mobile' => '9123400003']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Person']);

        $this->actingAs($admin)->get(route('admin.users.index', ['search' => '98765']))
            ->assertSee('Asha Verma')
            ->assertSee('Blocked Bunty')
            ->assertDontSee('Ravi Kumar');

        $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'blocked']))
            ->assertSee('Blocked Bunty')
            ->assertDontSee('Asha Verma')
            ->assertDontSee('Ravi Kumar');
    }

    public function test_user_page_shows_profile_wallet_history_and_bets(): void
    {
        $player = User::factory()->withBalance(300)->create(['name' => 'Asha Verma']);
        WalletTransaction::factory()->for($player)->create(['type' => WalletTransactionType::Deposit, 'amount' => 300, 'balance_after' => 300, 'description' => 'UTR check']);
        Bet::factory()->for($player)->create(['amount' => 40]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.show', $player))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee('UTR check')
            ->assertSee('₹40')
            ->assertSee('action="'.route('admin.users.update', $player).'"', false)
            ->assertSee('action="'.route('admin.users.balance', $player).'"', false)
            ->assertSee('action="'.route('admin.users.password', $player).'"', false)
            ->assertSee('action="'.route('admin.users.toggle-block', $player).'"', false)
            ->assertSee('action="'.route('admin.users.destroy', $player).'"', false);
    }

    public function test_admin_edits_player_details(): void
    {
        $player = User::factory()->withWagering(500)->create();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.users.update', $player), [
            'name' => 'New Name',
            'country_code' => '+91',
            'mobile' => '98765 43210',
            'email' => '',
            'wagering_remaining' => 0,
        ])->assertSessionHasNoErrors();

        $player->refresh();
        $this->assertSame(['New Name', '+91', '9876543210', null, 0], [$player->name, $player->country_code, $player->mobile, $player->email, $player->wagering_remaining]);
    }

    public function test_player_mobile_must_stay_unique_and_valid(): void
    {
        User::factory()->create(['mobile' => '9876543210']);
        $player = User::factory()->create(['name' => 'Kept Name']);

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.users.update', $player), [
            'name' => 'Changed',
            'country_code' => '+91',
            'mobile' => '9876543210',
            'wagering_remaining' => -5,
        ])->assertSessionHasErrors([
            'mobile' => 'Another account already uses this mobile number.',
            'wagering_remaining' => 'The wagering left field must be at least 0.',
        ]);

        $this->assertSame('Kept Name', $player->fresh()->name);
    }

    public function test_admin_adds_and_deducts_balance_with_a_wallet_history_line(): void
    {
        $player = User::factory()->withBalance(100)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.balance', $player), ['direction' => 'add', 'amount' => 500, 'note' => 'Festival bonus'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.users.balance', $player), ['direction' => 'deduct', 'amount' => 250])
            ->assertSessionHasNoErrors();

        $this->assertSame(350, $player->fresh()->balance);
        $this->assertSame(
            [['admin_credit', 500, 600, 'Festival bonus'], ['admin_debit', -250, 350, 'Balance deducted by admin']],
            $player->walletTransactions()->orderBy('id')->get()
                ->map(fn (WalletTransaction $line): array => [$line->type->value, $line->amount, $line->balance_after, $line->description])
                ->all(),
        );
    }

    public function test_admin_cannot_deduct_more_than_the_balance(): void
    {
        $player = User::factory()->withBalance(100)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.users.balance', $player), ['direction' => 'deduct', 'amount' => 101])
            ->assertSessionHasErrors(['amount']);

        $this->assertSame(100, $player->fresh()->balance);
        $this->assertSame(0, $player->walletTransactions()->count());
    }

    public function test_admin_resets_a_player_password(): void
    {
        $player = User::factory()->create(['remember_token' => 'old-token']);

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.users.password', $player), [
            'password' => 'new-secret-1',
            'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasNoErrors();

        $player->refresh();
        $this->assertTrue(Hash::check('new-secret-1', $player->password));
        $this->assertNotSame('old-token', $player->remember_token);
    }

    public function test_blocked_player_is_signed_out_and_cannot_log_in_until_unblocked(): void
    {
        $player = User::factory()->create(['mobile' => '9876543210']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle-block', $player))->assertSessionHasNoErrors();
        $this->assertFalse($player->fresh()->is_active);

        $this->actingAs($player->fresh())->get(route('jhindi-mindi'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['mobile' => EnsureAccountIsActive::BLOCKED_MESSAGE]);
        $this->assertGuest();

        $this->post(route('login'), ['mobile' => '9876543210', 'password' => 'password'])
            ->assertSessionHasErrors(['mobile' => EnsureAccountIsActive::BLOCKED_MESSAGE]);
        $this->assertGuest();

        Http::fake();
        $this->post(route('login.otp.send'), ['mobile' => '9876543210'])
            ->assertSessionHasErrors(['mobile' => EnsureAccountIsActive::BLOCKED_MESSAGE]);
        Http::assertNothingSent();

        $this->actingAs($admin)->post(route('admin.users.toggle-block', $player));
        $this->assertTrue($player->fresh()->is_active);

        auth()->logout();
        $this->post(route('login'), ['mobile' => '9876543210', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($player);
    }

    public function test_admin_accounts_cannot_be_blocked_or_deleted(): void
    {
        $otherAdmin = User::factory()->admin()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle-block', $otherAdmin))->assertSessionHasErrors(['player']);
        $this->actingAs($admin)->delete(route('admin.users.destroy', $otherAdmin), ['confirm_mobile' => $otherAdmin->mobile])->assertSessionHasErrors(['player']);

        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_delete_needs_the_mobile_number_typed_to_confirm(): void
    {
        $player = User::factory()->create(['mobile' => '9876543210']);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.users.destroy', $player), ['confirm_mobile' => '9876543211'])
            ->assertSessionHasErrors(['confirm_mobile']);

        $this->assertModelExists($player);
    }

    public function test_admin_deletes_a_player_with_their_bets_and_wallet_history(): void
    {
        $player = User::factory()->create(['mobile' => '9876543210']);
        $invitedPlayer = User::factory()->create(['referred_by' => $player->id]);
        Bet::factory()->for($player)->create();
        WalletTransaction::factory()->for($player)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('admin.users.destroy', $player), ['confirm_mobile' => '9876543210'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($player);
        $this->assertSame(0, Bet::query()->count());
        $this->assertSame(0, WalletTransaction::query()->where('user_id', $player->id)->count());
        $this->assertNull($invitedPlayer->fresh()->referred_by);
    }
}
