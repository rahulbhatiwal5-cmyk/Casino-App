<?php

namespace App\Game;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Counts who has the game page open: signed-in players and guests, separately.
 *
 * The game page polls GET /game/state every second, and each poll is recorded here. Time is cut
 * into fixed windows; a visitor is counted once per window, with an atomic Cache::add for the
 * visitor plus a counter increment, so the every-second poll costs one cache write. The admin is
 * shown the last complete window, so a count never drops while the current window fills up.
 *
 * A signed-in player is counted once however many tabs they have open; a guest is counted by
 * browser session. Admins are left out: they are not players.
 */
class OnlinePresence
{
    public const WINDOW_SECONDS = 20;

    private const KIND_PLAYER = 'player';

    private const KIND_GUEST = 'guest';

    /**
     * Note that whoever sent this request has the game page open.
     */
    public function record(Request $request): void
    {
        $user = $request->user();

        if ($user?->is_admin || $user?->is_bot) {
            return;
        }

        if ($user === null && ! $request->hasSession()) {
            return;
        }

        $kind = $user ? self::KIND_PLAYER : self::KIND_GUEST;
        $visitorId = $user ? (string) $user->id : $request->session()->getId();
        $window = $this->currentWindow();
        $expiresAfterSeconds = self::WINDOW_SECONDS * 3;

        if (! Cache::add($this->visitorKey($kind, $window, $visitorId), true, $expiresAfterSeconds)) {
            return;
        }

        $counterKey = $this->counterKey($kind, $window);
        Cache::add($counterKey, 0, $expiresAfterSeconds);
        Cache::increment($counterKey);
    }

    /**
     * How many signed-in players and guests had the game page open in the last complete window.
     *
     * @return array{players: int, guests: int}
     */
    public function counts(): array
    {
        $lastCompleteWindow = $this->currentWindow() - self::WINDOW_SECONDS;

        return [
            'players' => (int) Cache::get($this->counterKey(self::KIND_PLAYER, $lastCompleteWindow), 0),
            'guests' => (int) Cache::get($this->counterKey(self::KIND_GUEST, $lastCompleteWindow), 0),
        ];
    }

    private function currentWindow(): int
    {
        $now = now()->getTimestamp();

        return $now - ($now % self::WINDOW_SECONDS);
    }

    private function visitorKey(string $kind, int $window, string $visitorId): string
    {
        return "presence:{$kind}:{$window}:{$visitorId}";
    }

    private function counterKey(string $kind, int $window): string
    {
        return "presence:{$kind}:{$window}:count";
    }
}
