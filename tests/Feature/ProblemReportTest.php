<?php

namespace Tests\Feature;

use App\Enums\ProblemReportStatus;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('report.create'))->assertRedirect(route('login'));
        $this->post(route('report.store'))->assertRedirect(route('login'));
    }

    public function test_player_can_send_a_report(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)
            ->post(route('report.store'), ['category' => 'add_money', 'message' => 'My deposit with UTR 123456789012 is still pending.'])
            ->assertRedirect(route('report.create'))
            ->assertSessionHas('status', 'Thanks! Your report was sent to the admin.');

        $this->assertDatabaseHas('problem_reports', [
            'user_id' => $player->id,
            'category' => 'add_money',
            'message' => 'My deposit with UTR 123456789012 is still pending.',
            'status' => 'open',
        ]);
    }

    public function test_report_needs_a_known_type_and_a_real_description(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('report.store'), ['category' => 'refund_me', 'message' => 'help'])
            ->assertSessionHasErrors([
                'category' => 'The selected problem type is invalid.',
                'message' => 'The description field must be at least 10 characters.',
            ]);

        $this->assertDatabaseCount('problem_reports', 0);
    }

    public function test_report_page_lists_only_the_players_own_reports_with_admin_replies(): void
    {
        $player = User::factory()->create();
        ProblemReport::factory()->for($player)->resolved('Your deposit is approved now.')->create(['message' => 'Deposit stuck since morning']);
        ProblemReport::factory()->create(['message' => 'Someone else entirely']);

        $this->withoutVite()->actingAs($player)->get(route('report.create'))
            ->assertOk()
            ->assertSee('Deposit stuck since morning')
            ->assertSee('Resolved')
            ->assertSee('Your deposit is approved now.')
            ->assertDontSee('Someone else entirely');
    }

    public function test_players_cannot_open_or_resolve_admin_reports(): void
    {
        $problemReport = ProblemReport::factory()->create();
        $player = User::factory()->create();

        $this->actingAs($player)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.reports.resolve', $problemReport))->assertForbidden();

        $this->assertTrue($problemReport->fresh()->isOpen());
    }

    public function test_admin_sees_open_reports_and_resolves_one_with_a_reply(): void
    {
        $admin = User::factory()->admin()->create();
        $problemReport = ProblemReport::factory()->create(['message' => 'Withdrawal not reviewed yet']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSeeInOrder(['Open reports', '1']);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('Withdrawal not reviewed yet');

        $this->actingAs($admin)
            ->from(route('admin.reports.index'))
            ->post(route('admin.reports.resolve', $problemReport), ['admin_reply' => 'Done, please check.'])
            ->assertRedirect(route('admin.reports.index'));

        $problemReport->refresh();
        $this->assertSame(ProblemReportStatus::Resolved, $problemReport->status);
        $this->assertSame('Done, please check.', $problemReport->admin_reply);
        $this->assertTrue($problemReport->resolver->is($admin));
    }

    public function test_a_report_cannot_be_resolved_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $problemReport = ProblemReport::factory()->resolved('First reply')->create();

        $this->actingAs($admin)->post(route('admin.reports.resolve', $problemReport), ['admin_reply' => 'Second reply'])
            ->assertSessionHasErrors(['report' => 'This report was already resolved.']);

        $this->assertSame('First reply', $problemReport->fresh()->admin_reply);
    }
}
