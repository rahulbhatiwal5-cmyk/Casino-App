<?php

namespace App\Http\Controllers\Admin;

use App\Game\RoundManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkStorePresetResultsRequest;
use App\Http\Requests\Admin\SchedulePresetResultsRequest;
use App\Http\Requests\Admin\StorePresetResultsRequest;
use App\Models\PresetResult;
use App\Models\Round;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Preset results: dice saved ahead of time for future rounds, either pinned to a particular round
 * number or waiting in a queue. Each new round takes the preset pinned to its number, otherwise the
 * first one in the queue (see RoundManager), so there is no limit on how many rounds ahead can be set.
 */
class PresetResultController extends Controller
{
    private const PER_PAGE = 50;

    private const HISTORY_SIZE = 20;

    public const MOVE_UP = 'up';

    public const MOVE_DOWN = 'down';

    public const MOVE_TOP = 'top';

    public const CLEAR_QUEUE = 'queue';

    public const CLEAR_SCHEDULED = 'scheduled';

    /**
     * The presets pinned to round numbers, the waiting queue with each preset's expected round number,
     * and the presets used lately.
     */
    public function index(RoundManager $roundManager): View
    {
        $currentRound = $roundManager->sync();
        $latestRoundNumber = (int) Round::query()->max('id');
        $scheduledPresetResults = PresetResult::query()->scheduled()->get();
        $upcomingPinnedRoundNumbers = $scheduledPresetResults->pluck('round_number')->filter(fn (int $roundNumber): bool => $roundNumber > $latestRoundNumber)->values()->all();
        $waitingCount = PresetResult::query()->waiting()->count();

        return view('admin.presets', [
            'currentRound' => $currentRound,
            'latestRoundNumber' => $latestRoundNumber,
            'roundLength' => $roundManager->roundLength(),
            'waitingCount' => $waitingCount,
            'queueEndsAtRound' => $waitingCount === 0 ? null : $this->roundNumberForQueuePlace($waitingCount, $latestRoundNumber, $upcomingPinnedRoundNumbers),
            'queueRoundNumber' => fn (int $queuePlace): int => $this->roundNumberForQueuePlace($queuePlace, $latestRoundNumber, $upcomingPinnedRoundNumbers),
            'scheduledPresetResults' => $scheduledPresetResults,
            'presetResults' => PresetResult::query()->waiting()->paginate(self::PER_PAGE),
            'usedPresetResults' => PresetResult::query()
                ->whereNotNull('used_at')
                ->with('round:id,status,dice,admin_dice')
                ->latest('used_at')
                ->latest('id')
                ->limit(self::HISTORY_SIZE)
                ->get(),
            'maxCopies' => StorePresetResultsRequest::MAX_COPIES,
            'maxBulkLines' => BulkStorePresetResultsRequest::MAX_LINES,
        ]);
    }

    /**
     * Add the same dice for one or more rounds to the end of the queue.
     */
    public function store(StorePresetResultsRequest $request): RedirectResponse
    {
        $addedCount = $this->append($request->diceForEachRound(), $request->user()->id);

        return back()->with('status', "Added {$addedCount} preset ".str('round')->plural($addedCount).' to the end of the queue.');
    }

    /**
     * Pin dice to a particular round number (and the rounds right after it, if asked). A round that
     * already had a pinned preset gets the new dice instead.
     */
    public function schedule(SchedulePresetResultsRequest $request): RedirectResponse
    {
        $roundNumbers = $request->roundNumbers();

        DB::transaction(function () use ($request, $roundNumbers): void {
            foreach ($roundNumbers as $roundNumber) {
                PresetResult::query()->updateOrCreate(
                    ['round_number' => $roundNumber],
                    ['dice' => $request->dice(), 'position' => 0, 'created_by' => $request->user()->id, 'round_id' => null, 'used_at' => null],
                );
            }
        });

        $rounds = count($roundNumbers) === 1 ? "round #{$roundNumbers[0]}" : 'rounds #'.$roundNumbers[0].' to #'.end($roundNumbers);

        return back()->with('status', "Saved the preset for {$rounds}.");
    }

    /**
     * Add a list of different dice, one round per line, to the end of the queue.
     */
    public function bulkStore(BulkStorePresetResultsRequest $request): RedirectResponse
    {
        $addedCount = $this->append($request->diceForEachRound(), $request->user()->id);

        return back()->with('status', "Added {$addedCount} preset ".str('round')->plural($addedCount).' to the end of the queue.');
    }

    /**
     * Move a waiting preset one place up or down, or to the front of the queue.
     */
    public function move(Request $request, PresetResult $presetResult): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in([self::MOVE_UP, self::MOVE_DOWN, self::MOVE_TOP])],
        ]);

        return DB::transaction(function () use ($presetResult, $validated): RedirectResponse {
            /* Positions are unique: new presets go after the highest one and "top" goes before the lowest. */
            $presetResult = PresetResult::query()->lockForUpdate()->find($presetResult->id);

            if ($presetResult === null || $presetResult->used_at !== null) {
                return back()->withErrors(['preset' => 'That preset was already used by a round.']);
            }

            if ($presetResult->isScheduled()) {
                return back()->withErrors(['preset' => "That preset is pinned to round #{$presetResult->round_number}; only queued presets can be moved."]);
            }

            if ($validated['direction'] === self::MOVE_TOP) {
                $first = PresetResult::query()->waiting()->first();

                if ($first !== null && ! $first->is($presetResult)) {
                    $presetResult->update(['position' => $first->position - 1]);
                }

                return back()->with('status', 'Moved the preset to the front of the queue.');
            }

            $movingUp = $validated['direction'] === self::MOVE_UP;
            $neighbour = PresetResult::query()
                ->whereNull('used_at')
                ->where('position', $movingUp ? '<' : '>', $presetResult->position)
                ->orderBy('position', $movingUp ? 'desc' : 'asc')
                ->first();

            if ($neighbour === null) {
                return back();
            }

            [$ownPosition, $neighbourPosition] = [$presetResult->position, $neighbour->position];
            $presetResult->update(['position' => $neighbourPosition]);
            $neighbour->update(['position' => $ownPosition]);

            return back()->with('status', 'Moved the preset '.$validated['direction'].'.');
        });
    }

    /**
     * Take one waiting preset out of the queue.
     */
    public function destroy(PresetResult $presetResult): RedirectResponse
    {
        $deleted = PresetResult::query()->whereKey($presetResult->id)->whereNull('used_at')->delete();

        return $deleted === 0
            ? back()->withErrors(['preset' => 'That preset was already used by a round.'])
            : back()->with('status', 'Removed the preset from the queue.');
    }

    /**
     * Remove every queued preset, or every preset pinned to a round number. Presets rounds already
     * used stay in the history.
     */
    public function clear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'which' => ['required', Rule::in([self::CLEAR_QUEUE, self::CLEAR_SCHEDULED])],
        ]);

        if ($validated['which'] === self::CLEAR_SCHEDULED) {
            $deletedCount = PresetResult::query()->scheduled()->delete();

            return back()->with('status', "Removed {$deletedCount} ".str('preset')->plural($deletedCount).' set for particular rounds.');
        }

        $deletedCount = PresetResult::query()->waiting()->delete();

        return back()->with('status', "Removed {$deletedCount} queued ".str('preset')->plural($deletedCount).'.');
    }

    /**
     * The round number the queued preset at $queuePlace (1 = next) is expected to land on. Rounds
     * pinned to their own preset don't use the queue, so they are skipped.
     *
     * @param  list<int>  $upcomingPinnedRoundNumbers  sorted, all above $latestRoundNumber
     */
    private function roundNumberForQueuePlace(int $queuePlace, int $latestRoundNumber, array $upcomingPinnedRoundNumbers): int
    {
        $roundNumber = $latestRoundNumber + $queuePlace;

        foreach ($upcomingPinnedRoundNumbers as $pinnedRoundNumber) {
            if ($pinnedRoundNumber > $roundNumber) {
                break;
            }

            $roundNumber++;
        }

        return $roundNumber;
    }

    /**
     * @param  list<list<string>>  $diceForEachRound
     * @return int how many presets were added
     */
    private function append(array $diceForEachRound, int $adminId): int
    {
        return DB::transaction(function () use ($diceForEachRound, $adminId): int {
            $position = PresetResult::query()->lockForUpdate()->max('position') ?? 0;
            $now = now();

            $rows = [];

            foreach ($diceForEachRound as $dice) {
                $rows[] = [
                    'dice' => json_encode($dice),
                    'position' => ++$position,
                    'created_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                PresetResult::query()->insert($chunk);
            }

            return count($rows);
        });
    }
}
