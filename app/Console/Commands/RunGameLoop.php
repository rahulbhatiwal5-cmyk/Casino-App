<?php

namespace App\Console\Commands;

use App\Game\BotBettor;
use App\Game\RoundManager;
use App\Models\Round;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('game:run {--once : Run a single tick and exit}')]
#[Description('Run the Jhindi Mindi game loop: open rounds, place bot bets and roll the dice on time')]
class RunGameLoop extends Command
{
    private const TICK_MICROSECONDS = 500_000;

    /**
     * Execute the console command.
     */
    public function handle(RoundManager $roundManager, BotBettor $botBettor): int
    {
        $this->components->info('Game loop running. Press Ctrl+C to stop.');

        do {
            $this->tick($roundManager, $botBettor);

            if ($this->option('once')) {
                break;
            }

            usleep(self::TICK_MICROSECONDS);
        } while (true);

        return self::SUCCESS;
    }

    private function tick(RoundManager $roundManager, BotBettor $botBettor): void
    {
        $roundManager->settleDueRounds()->each(
            fn (Round $round) => $this->line(sprintf(
                '[%s] Round #%d rolled: %s',
                now()->format('H:i:s'),
                $round->id,
                $round->dice->map->label()->implode(' · '),
            )),
        );

        $botBettor->placeBets($roundManager->current());
    }
}
