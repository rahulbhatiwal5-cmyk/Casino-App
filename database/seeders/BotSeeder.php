<?php

namespace Database\Seeders;

use App\Models\BotSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class BotSeeder extends Seeder
{
    /**
     * Top the bot pool up to the configured size and make sure the settings row exists.
     */
    public function run(): void
    {
        BotSetting::current();

        $missingBots = config('game.bots.count') - User::query()->bots()->count();

        if ($missingBots > 0) {
            User::factory()->bot()->count($missingBots)->create();
        }
    }
}
