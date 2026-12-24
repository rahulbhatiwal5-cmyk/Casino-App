@php
    $multipliers = config('game.payout_multipliers');
    $gameSettings = \App\Models\GameSetting::current();
    $wageringPercent = $gameSettings->wagering_percent;
    $inviteRewards = collect([
        $gameSettings->referral_signup_bonus > 0 ? '₹'.number_format($gameSettings->referral_signup_bonus).' when a friend registers with it' : null,
        $gameSettings->referral_deposit_percent > 0 ? "{$gameSettings->referral_deposit_percent}% of their first deposit once an admin approves it" : null,
    ])->filter()->implode(' and ');

    /** @var list<array{id: string, title: string, items: list<array{question: string, answer: string}>}> $helpSections */
    $helpSections = [
        [
            'id' => 'how-to-play',
            'title' => 'How to play',
            'items' => [
                ['question' => 'How does a round work?', 'answer' => 'Each round has a countdown. Tap PLACE BET, pick one of the six symbols (Chidi, Taj, Lal Paan, Hukum, Flag, Eent) and enter an amount. Bets close '.config('game.timing.betting_lock').' seconds before the end, then three dice are rolled.'],
                ['question' => 'How much can I win?', 'answer' => 'If your symbol shows on 1 die you get '.$multipliers[1].'× your bet back, on 2 dice '.$multipliers[2].'×, and on all 3 dice '.$multipliers[3].'×. If it shows on no die, the bet is lost.'],
                ['question' => 'What are the betting limits?', 'answer' => 'The smallest bet is ₹'.config('game.min_bet').' and you can place up to '.config('game.max_bets_per_round').' bets in one round.'],
                ['question' => 'Where can I see old results?', 'answer' => 'Tap History on the game screen for the latest results, or open My Bets to see every bet you placed and whether it won.'],
            ],
        ],
        [
            'id' => 'wallet',
            'title' => 'Wallet: add money & withdraw',
            'items' => [
                ['question' => 'How do I add money?', 'answer' => 'Open Wallet → Add Money, enter an amount between ₹'.number_format(config('game.min_deposit')).' and ₹'.number_format(config('game.max_deposit')).' and any 12 digit number as the UTR. An admin approves the request and the coins appear in your balance. This is a demo: never pay anyone.'],
                ['question' => 'How do withdrawals work?', 'answer' => 'Open Wallet → Withdraw. The coins are held while an admin reviews the request. Approving is only a demo and no real money is ever sent; rejecting gives the coins back.'],
                ['question' => 'What is wagering?', 'answer' => $wageringPercent > 0
                    ? 'When your add money request is approved, you must bet '.$wageringPercent.'% of it (coupon bonus included) before you can withdraw. For example, adding ₹1,000 means betting ₹'.number_format($gameSettings->wageringFor(1000)).' first. Every bet you place lowers the wagering left, shown on the game screen and in your wallet.'
                    : 'Wagering is off right now, so money you add does not need to be bet before you withdraw. If your wallet still shows wagering left from before, bet that amount first.'],
                ['question' => 'My request is still pending', 'answer' => 'Requests are reviewed by hand by an admin. If one stays pending for long, send a report with the UTR or amount.'],
            ],
        ],
        [
            'id' => 'invite',
            'title' => 'Invite & earn',
            'items' => [
                ['question' => 'How do invite bonuses work?', 'answer' => 'Share your invite link from Earn Money. '.($inviteRewards === '' ? 'Invite rewards are off right now.' : "You earn {$inviteRewards}.").' Rewards wait on the Earn Money page: tap Claim to add them to your wallet.'],
            ],
        ],
        [
            'id' => 'demo',
            'title' => 'About this app',
            'items' => [
                ['question' => 'Is this real money?', 'answer' => 'No. This is an educational demo project. All amounts are demo coins: there is no real money to win, add or withdraw.'],
                ['question' => 'Who are the other players?', 'answer' => 'Some players are simulated bots. They are included in the live player counts, totals and name lists. Results are not guaranteed to be random: the admin can decide the dice of any round, for example by hand, with presets saved in advance, or with modes such as house mode (the dice that pay real players the least), new player win (new players win their first rounds) or fever mode (real players win every round).'],
            ],
        ],
    ];
@endphp

<x-auth.layout title="Help Center" heading="Help Center" subtitle="Answers to common questions" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .help-jump { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin-bottom: 14px; }
            .help-jump a { padding: 4px 10px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .5); background: rgba(0, 0, 0, .3); color: var(--gold-2); font-size: 12px; text-decoration: none; }
            .help-section { margin-top: 16px; scroll-margin-top: 16px; }
            .help-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .help-item { margin-bottom: 6px; border-radius: 10px; background: rgba(0, 0, 0, .3); }
            .help-item summary { padding: 10px 12px; font-size: 13.5px; font-weight: 600; color: var(--cream); cursor: pointer; }
            .help-item summary:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; border-radius: 10px; }
            .help-item p { padding: 0 12px 10px; font-size: 13px; line-height: 1.5; color: var(--text-soft); }
            .help-contact { margin-top: 20px; padding: 12px; border-radius: 12px; border: 1px dashed rgba(245, 200, 66, .55); text-align: center; font-size: 13.5px; color: var(--text-soft); }
            .help-contact .btn-gold { margin-top: 10px; font-size: 20px; text-decoration: none; }
        </style>
    </x-slot:styles>

    <nav class="help-jump" aria-label="Help topics">
        @foreach ($helpSections as $helpSection)
            <a href="#{{ $helpSection['id'] }}">{{ $helpSection['title'] }}</a>
        @endforeach
    </nav>

    @foreach ($helpSections as $helpSection)
        <section class="help-section" id="{{ $helpSection['id'] }}">
            <h3>{{ $helpSection['title'] }}</h3>
            @foreach ($helpSection['items'] as $helpItem)
                <details class="help-item">
                    <summary>{{ $helpItem['question'] }}</summary>
                    <p>{{ $helpItem['answer'] }}</p>
                </details>
            @endforeach
        </section>
    @endforeach

    <div class="help-contact">
        Still need help? Send the admin a report.
        <a class="btn-gold" href="{{ route('report.create') }}"><span>Report a problem</span></a>
    </div>
</x-auth.layout>
