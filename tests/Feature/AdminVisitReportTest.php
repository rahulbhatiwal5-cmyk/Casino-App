<?php

namespace Tests\Feature;

use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVisitReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_see_the_visit_report(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.visits.index'))->assertForbidden();
    }

    public function test_opening_a_player_page_records_a_visit(): void
    {
        $player = User::factory()->create();

        $this->withoutVite()->actingAs($player)->get(route('wallet'))->assertOk();

        $this->assertDatabaseHas('page_visits', ['page' => 'wallet', 'user_id' => $player->id, 'visitor_key' => 'user:'.$player->id]);
    }

    public function test_guest_visits_store_a_hash_of_the_session_and_never_the_session_id(): void
    {
        $this->withoutVite()->get(route('jhindi-mindi'))->assertOk();

        $visit = PageVisit::query()->sole();

        $this->assertNull($visit->user_id);
        $this->assertSame('guest:'.hash('sha256', session()->getId()), $visit->visitor_key);
    }

    public function test_polls_redirects_admin_pages_and_admins_are_not_recorded(): void
    {
        $this->getJson(route('game.state'))->assertOk();
        $this->get(route('wallet'))->assertRedirect();
        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('jhindi-mindi'))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk();

        $this->assertDatabaseEmpty('page_visits');
    }

    public function test_report_counts_visits_visitors_players_and_guests_per_page(): void
    {
        $player = User::factory()->create(['name' => 'Priya Sharma']);
        PageVisit::factory()->count(3)->byPlayer($player)->create();
        PageVisit::factory()->create(['visitor_key' => 'guest:same-browser']);
        PageVisit::factory()->create(['visitor_key' => 'guest:same-browser']);
        PageVisit::factory()->create(['page' => 'wallet', 'user_id' => $player->id, 'visitor_key' => 'user:'.$player->id]);
        PageVisit::factory()->create(['visited_at' => now()->subHours(25)]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.visits.index'))->assertOk();

        $response->assertViewHas('totals', ['visits' => 6, 'visitors' => 2, 'players' => 1, 'guests' => 1]);
        $response->assertViewHas('pageRows', fn ($pageRows): bool => $pageRows->map(fn (array $row): array => [$row['page'], $row['visits'], $row['players'], $row['guests']])->all() === [
            ['jhindi-mindi', 5, 1, 1],
            ['wallet', 1, 1, 0],
        ]);
        $response->assertViewHas('hourRows', fn (array $hourRows): bool => count($hourRows) === 25 && $hourRows[0]['visits'] === 6 && $hourRows[0]['visitors'] === 2);
        $response->assertSee('Priya Sharma');
        $response->assertSee('Guest');
    }

    public function test_report_can_be_narrowed_to_one_page(): void
    {
        PageVisit::factory()->count(2)->create();
        PageVisit::factory()->create(['page' => 'help']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.visits.index', ['page_name' => 'help']))
            ->assertOk()
            ->assertViewHas('selectedPage', 'help')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['visits'] === 1)
            ->assertViewHas('visits', fn ($visits): bool => $visits->total() === 1);
    }

    public function test_visits_older_than_the_keep_window_are_pruned(): void
    {
        $oldVisit = PageVisit::factory()->create(['visited_at' => now()->subDays(PageVisit::KEEP_DAYS + 1)]);
        $recentVisit = PageVisit::factory()->create();

        $this->artisan('model:prune', ['--model' => PageVisit::class])->assertSuccessful();

        $this->assertModelMissing($oldVisit);
        $this->assertModelExists($recentVisit);
    }
}
