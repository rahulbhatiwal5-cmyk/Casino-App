<?php

namespace Tests\Feature;

use App\Enums\ResultMode;
use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\GameMode;
use App\Models\PresetResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPresetResultsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-21 10:00:00');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_players_can_not_see_or_add_presets(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->get(route('admin.presets.index'))->assertForbidden();
        $this->actingAs($player)->post(route('admin.presets.store'), ['dice' => ['taj', 'taj', 'taj'], 'copies' => 1])->assertForbidden();

        $this->assertSame(0, PresetResult::query()->count());
    }

    public function test_admin_adds_the_same_dice_for_several_rounds(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.presets.store'), ['dice' => ['chidi', 'taj', 'flag'], 'copies' => 3])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Added 3 preset rounds to the end of the queue.');

        $presets = PresetResult::query()->waiting()->get();
        $this->assertSame([1, 2, 3], $presets->pluck('position')->all());
        $this->assertSame([Symbol::Chidi, Symbol::Taj, Symbol::Flag], $presets->first()->dice->all());
        $this->assertSame($this->admin->id, $presets->first()->created_by);
    }

    public function test_preset_needs_three_known_symbols_and_a_sensible_count(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.presets.store'), ['dice' => ['chidi', 'joker'], 'copies' => 0])
            ->assertSessionHasErrors(['dice', 'dice.1', 'copies']);

        $this->assertSame(0, PresetResult::query()->count());
    }

    public function test_admin_adds_many_different_presets_one_per_line(): void
    {
        $this->actingAs($this->admin)->post(route('admin.presets.bulk-store'), [
            'lines' => "Chidi, Taj, Lal Paan\n\n  hukum,HUKUM , flag \nlal-paan, eent, lalpaan",
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            [['chidi', 'taj', 'lal-paan'], ['hukum', 'hukum', 'flag'], ['lal-paan', 'eent', 'lal-paan']],
            PresetResult::query()->waiting()->get()->map(fn (PresetResult $preset): array => $preset->dice->map->value->all())->all(),
        );
    }

    public function test_bulk_add_points_at_the_first_bad_line_and_adds_nothing(): void
    {
        $this->actingAs($this->admin)->post(route('admin.presets.bulk-store'), [
            'lines' => "Chidi, Taj, Flag\nChidi, Joker, Flag",
        ])->assertSessionHasErrors(['lines' => 'Line 2 ("Chidi, Joker, Flag") needs exactly 3 symbols from: Chidi, Taj, Lal Paan, Hukum, Flag, Eent.']);

        $this->assertSame(0, PresetResult::query()->count());
    }

    public function test_there_is_no_limit_on_how_many_rounds_are_queued(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->actingAs($this->admin)->post(route('admin.presets.store'), ['dice' => ['taj', 'taj', 'taj'], 'copies' => 500])->assertSessionHasNoErrors();
        }

        $this->assertSame(1500, PresetResult::query()->waiting()->count());

        /* Opening the page starts the first round, which takes the first preset. */
        $this->actingAs($this->admin)->get(route('admin.presets.index'))->assertOk()->assertSee('1,499');
    }

    public function test_each_new_round_takes_the_next_preset_in_order_and_lands_on_it(): void
    {
        PresetResult::factory()->create(['dice' => ['flag', 'flag', 'eent'], 'created_by' => $this->admin->id]);
        PresetResult::factory()->create(['dice' => ['chidi', 'taj', 'hukum'], 'created_by' => $this->admin->id]);
        $roundManager = app(RoundManager::class);

        $firstRound = $roundManager->current();
        $this->assertSame([Symbol::Flag, Symbol::Flag, Symbol::Eent], $firstRound->admin_dice->all());
        $this->assertSame($this->admin->id, $firstRound->admin_dice_set_by);

        $this->travelTo($firstRound->ends_at);
        $secondRound = $roundManager->sync();

        $this->assertSame([Symbol::Flag, Symbol::Flag, Symbol::Eent], $firstRound->fresh()->dice->all());
        $this->assertTrue($firstRound->fresh()->hasResultSetByAdmin());
        $this->assertSame([Symbol::Chidi, Symbol::Taj, Symbol::Hukum], $secondRound->admin_dice->all());
        $this->assertSame([$firstRound->id, $secondRound->id], PresetResult::query()->orderBy('position')->pluck('round_id')->all());
        $this->assertSame(0, PresetResult::query()->waiting()->count());

        $this->travelTo($secondRound->ends_at);
        $thirdRound = $roundManager->sync();
        $this->assertNull($thirdRound->admin_dice);
    }

    public function test_a_preset_wins_over_every_mode(): void
    {
        GameMode::allInPriorityOrder();
        GameMode::query()->where('mode', ResultMode::House)->update(['is_enabled' => true, 'priority' => 1]);
        PresetResult::factory()->create(['dice' => ['taj', 'taj', 'taj']]);
        $player = User::factory()->withBalance(1000)->create();

        $round = app(RoundManager::class)->current();
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 100]);
        app(RoundManager::class)->settle($round);

        $settledRound = $round->fresh();
        $this->assertSame([Symbol::Taj, Symbol::Taj, Symbol::Taj], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
    }

    public function test_a_preset_added_mid_round_waits_for_the_next_round(): void
    {
        $runningRound = app(RoundManager::class)->current();

        $this->actingAs($this->admin)->post(route('admin.presets.store'), ['dice' => ['eent', 'eent', 'eent'], 'copies' => 1]);

        $this->assertNull($runningRound->fresh()->admin_dice);
        $this->actingAs($this->admin)->get(route('admin.presets.index'))
            ->assertOk()
            ->assertSee('≈ #'.($runningRound->id + 1))
            ->assertSee('Eent · Eent · Eent');
    }

    public function test_admin_reorders_the_queue(): void
    {
        [$first, $second, $third] = PresetResult::factory()->count(3)->create();

        $this->actingAs($this->admin)->post(route('admin.presets.move', $third), ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->assertSame([$first->id, $third->id, $second->id], PresetResult::query()->waiting()->pluck('id')->all());

        $this->actingAs($this->admin)->post(route('admin.presets.move', $first), ['direction' => 'down']);
        $this->assertSame([$third->id, $first->id, $second->id], PresetResult::query()->waiting()->pluck('id')->all());

        $this->actingAs($this->admin)->post(route('admin.presets.move', $second), ['direction' => 'top']);
        $this->assertSame([$second->id, $third->id, $first->id], PresetResult::query()->waiting()->pluck('id')->all());

        $this->assertSame($second->id, app(RoundManager::class)->current()->presetResult->id);
    }

    public function test_admin_removes_one_preset_or_clears_the_queue_but_used_presets_stay(): void
    {
        $used = PresetResult::factory()->used()->create();
        [$first, $second, $third] = PresetResult::factory()->count(3)->create();

        $this->actingAs($this->admin)->delete(route('admin.presets.destroy', $second))->assertSessionHasNoErrors();
        $this->assertSame([$first->id, $third->id], PresetResult::query()->waiting()->pluck('id')->all());

        $this->actingAs($this->admin)->delete(route('admin.presets.destroy', $used))->assertSessionHasErrors('preset');
        $this->actingAs($this->admin)->post(route('admin.presets.move', $used), ['direction' => 'up'])->assertSessionHasErrors('preset');

        $this->actingAs($this->admin)->delete(route('admin.presets.clear'), ['which' => 'queue'])->assertSessionHas('status', 'Removed 2 queued presets.');
        $this->assertSame([$used->id], PresetResult::query()->pluck('id')->all());
    }

    public function test_admin_sets_dice_for_a_particular_round_number(): void
    {
        $runningRound = app(RoundManager::class)->current();
        $targetRoundNumber = $runningRound->id + 2;

        $this->actingAs($this->admin)
            ->post(route('admin.presets.schedule'), ['round_number' => $targetRoundNumber, 'dice' => ['hukum', 'hukum', 'hukum'], 'copies' => 1])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', "Saved the preset for round #{$targetRoundNumber}.");
        $this->actingAs($this->admin)->post(route('admin.presets.store'), ['dice' => ['taj', 'taj', 'taj'], 'copies' => 2]);

        $this->actingAs($this->admin)->get(route('admin.presets.index'))
            ->assertOk()
            ->assertSeeInOrder(['Set for particular rounds', '#'.$targetRoundNumber, 'Hukum · Hukum · Hukum'])
            ->assertSee('≈ #'.($runningRound->id + 1))
            ->assertSee('≈ #'.($runningRound->id + 3));

        $roundManager = app(RoundManager::class);
        $openedRounds = [];
        $round = $runningRound;

        foreach (range(1, 4) as $step) {
            $this->travelTo($round->ends_at);
            $round = $roundManager->sync();
            $openedRounds[$round->id] = $round->admin_dice?->map->value->implode(',');
        }

        $this->assertSame([
            $runningRound->id + 1 => 'taj,taj,taj',
            $runningRound->id + 2 => 'hukum,hukum,hukum',
            $runningRound->id + 3 => 'taj,taj,taj',
            $runningRound->id + 4 => null,
        ], $openedRounds);
        $this->assertSame(0, PresetResult::query()->whereNull('used_at')->count());
    }

    public function test_a_particular_round_can_cover_several_rounds_in_a_row_and_be_replaced(): void
    {
        $runningRound = app(RoundManager::class)->current();
        $firstRoundNumber = $runningRound->id + 5;

        $this->actingAs($this->admin)
            ->post(route('admin.presets.schedule'), ['round_number' => $firstRoundNumber, 'dice' => ['flag', 'flag', 'flag'], 'copies' => 3])
            ->assertSessionHas('status', "Saved the preset for rounds #{$firstRoundNumber} to #".($firstRoundNumber + 2).'.');
        $this->actingAs($this->admin)
            ->post(route('admin.presets.schedule'), ['round_number' => $firstRoundNumber + 1, 'dice' => ['eent', 'chidi', 'taj'], 'copies' => 1])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            [$firstRoundNumber => 'flag,flag,flag', $firstRoundNumber + 1 => 'eent,chidi,taj', $firstRoundNumber + 2 => 'flag,flag,flag'],
            PresetResult::query()->scheduled()->get()->mapWithKeys(fn (PresetResult $preset): array => [$preset->round_number => $preset->dice->map->value->implode(',')])->all(),
        );
    }

    public function test_a_particular_round_must_not_have_started_yet(): void
    {
        $runningRound = app(RoundManager::class)->current();

        $this->actingAs($this->admin)
            ->post(route('admin.presets.schedule'), ['round_number' => $runningRound->id, 'dice' => ['flag', 'flag', 'flag'], 'copies' => 1])
            ->assertSessionHasErrors(['round_number' => 'Pick a round that has not started yet: #'.($runningRound->id + 1).' or later. Use the Control page for the running round.']);

        $this->assertSame(0, PresetResult::query()->count());
    }

    public function test_presets_for_particular_rounds_can_not_be_moved_and_are_cleared_on_their_own(): void
    {
        $runningRound = app(RoundManager::class)->current();
        $queued = PresetResult::factory()->create();
        $scheduled = PresetResult::factory()->create(['round_number' => $runningRound->id + 3]);

        $this->actingAs($this->admin)->post(route('admin.presets.move', $scheduled), ['direction' => 'up'])->assertSessionHasErrors('preset');

        $this->actingAs($this->admin)->delete(route('admin.presets.clear'), ['which' => 'scheduled'])
            ->assertSessionHas('status', 'Removed 1 preset set for particular rounds.');
        $this->assertSame([$queued->id], PresetResult::query()->pluck('id')->all());
    }
}
