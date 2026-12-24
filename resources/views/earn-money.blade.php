@php
    $shareMessage = "Join me on Jhindi Mindi! Sign up with my invite link: {$inviteLink}";
@endphp

<x-auth.layout title="Earn Money" heading="Earn Money" subtitle="Invite friends & earn bonus coins" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .earn-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }
            .claim-card { position: relative; margin-bottom: 18px; padding: 18px 14px 14px; overflow: hidden; border-radius: 18px; border: 2px solid rgba(245, 200, 66, .45); background: radial-gradient(circle at 50% 0%, rgba(255, 214, 92, .22), transparent 65%), rgba(0, 0, 0, .4); text-align: center; }
            .claim-card.is-ready { border-color: #ffd65c; box-shadow: 0 0 22px rgba(255, 200, 70, .35); animation: claim-glow 2.2s ease-in-out infinite; }
            .claim-gift { display: block; width: 46px; height: 46px; margin: 0 auto 6px; fill: none; stroke: var(--gold-2); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
            .claim-card.is-ready .claim-gift { animation: claim-bounce 1.6s ease-in-out infinite; }
            .claim-label { display: block; font-size: 13px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--text-soft); }
            .claim-amount { display: block; margin: 2px 0; font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 44px; line-height: 1.1; color: #ffe14d; text-shadow: 0 2px 0 #a5650a, 0 0 18px rgba(255, 200, 70, .5); font-variant-numeric: tabular-nums; }
            .claim-meta { display: block; font-size: 12.5px; color: var(--text-soft); opacity: .85; }
            .claim-card .btn-gold { height: 52px; font-size: 24px; }
            .claim-card .btn-gold:disabled { filter: grayscale(.85) brightness(.7); cursor: not-allowed; }
            @keyframes claim-glow { 50% { box-shadow: 0 0 34px rgba(255, 200, 70, .6); } }
            @keyframes claim-bounce { 50% { transform: translateY(-5px) rotate(-4deg); } }
            @media (prefers-reduced-motion: reduce) { .claim-card.is-ready, .claim-card.is-ready .claim-gift { animation: none; } }
            .earn-rules { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px; margin-bottom: 16px; }
            .earn-off { margin-bottom: 16px; font-size: 13px; text-align: center; color: var(--text-soft); }
            .earn-rule { padding: 12px 8px; border-radius: 12px; border: 1px solid rgba(245, 200, 66, .4); background: rgba(0, 0, 0, .3); text-align: center; }
            .earn-rule .value { display: block; font-size: 22px; font-weight: 800; color: var(--gold-2); }
            .earn-rule .label { font-size: 12px; line-height: 1.35; color: var(--text-soft); }
            .earn-step { margin: 4px 0 8px; font-size: 15px; font-weight: 600; color: var(--cream); }
            .invite-box { display: flex; align-items: center; gap: 8px; padding: 8px 8px 8px 12px; border-radius: 12px; border: 1.5px dashed rgba(245, 200, 66, .6); background: rgba(0, 0, 0, .35); }
            .invite-box input { flex: 1; min-width: 0; border: 0; background: transparent; color: var(--cream); font: inherit; font-size: 13px; }
            .invite-box input:focus { outline: none; }
            .invite-copy { flex-shrink: 0; padding: 7px 12px; border: 0; border-radius: 9px; background: linear-gradient(180deg, #fff2b0 0%, #ffd65c 40%, #e39a14 100%); color: #3a1600; font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
            .invite-copy:focus-visible, .invite-share:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .invite-code { margin: 6px 0 12px; font-size: 12.5px; color: var(--text-soft); text-align: center; }
            .invite-code b { color: var(--gold-2); letter-spacing: .08em; }
            .invite-share { display: block; width: 100%; padding: 11px; border-radius: 12px; border: 2px solid #4fd16b; background: rgba(37, 160, 70, .25); color: #d7ffd9; font: inherit; font-size: 15px; font-weight: 800; text-align: center; text-decoration: none; cursor: pointer; }
            .earn-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 18px 0; }
            .earn-stat { padding: 10px 6px; border-radius: 12px; border: 1px solid rgba(245, 200, 66, .35); background: rgba(0, 0, 0, .3); text-align: center; }
            .earn-stat .value { display: block; font-size: 18px; font-weight: 800; color: var(--gold-2); font-variant-numeric: tabular-nums; }
            .earn-stat .label { font-size: 11.5px; color: var(--text-soft); }
            .earn-section + .earn-section { margin-top: 18px; }
            .earn-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .earn-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
            .earn-list li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .earn-list .meta { display: block; font-size: 11.5px; opacity: .75; }
            .earn-badge { flex-shrink: 0; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
            .earn-badge.done { color: #7dff8a; }
            .earn-badge.waiting { color: #ffd36b; }
            .reward-amount { flex-shrink: 0; text-align: right; font-size: 15px; font-weight: 800; color: var(--gold-2); white-space: nowrap; }
            .reward-amount .earn-badge { display: block; margin-top: 2px; }
            .reward-title { color: var(--cream); font-weight: 600; }
            .earn-empty { font-size: 13px; color: var(--text-soft); opacity: .8; }
            .earn-note { margin-top: 16px; font-size: 12px; line-height: 1.45; text-align: center; color: #ffd9a0; }
            .earn-note b { color: #ffe14d; }
        </style>
    </x-slot:styles>

    @if (session('status'))
        <p class="earn-status" role="status">{{ session('status') }}</p>
    @endif

    <section @class(['claim-card', 'is-ready' => $unclaimedAmount > 0]) aria-labelledby="claim-label">
        <svg class="claim-gift" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8.5h14V12M12 8v12.5M12 8C10.5 4 7 4 7 6s2.5 2 5 2Zm0 0c1.5-4 5-4 5-2s-2.5 2-5 2Z"/></svg>
        <span class="claim-label" id="claim-label">Rewards to claim</span>
        <span class="claim-amount">₹{{ number_format($unclaimedAmount) }}</span>
        <span class="claim-meta">
            @if ($unclaimedCount > 0)
                {{ $unclaimedCount }} {{ Str::plural('reward', $unclaimedCount) }} waiting. Claim to add them to your wallet.
            @else
                Invite friends: your rewards will show up here to claim.
            @endif
        </span>

        <form method="POST" action="{{ route('earn-money.claim') }}" data-claim-form>
            @csrf
            <button type="submit" class="btn-gold" @disabled($unclaimedAmount === 0)>
                <span>{{ $unclaimedAmount > 0 ? 'Claim ₹'.number_format($unclaimedAmount) : 'Nothing to claim yet' }}</span>
            </button>
        </form>
    </section>

    @if ($signupBonus > 0 || $firstDepositPercent > 0)
        <div class="earn-rules">
            @if ($signupBonus > 0)
                <div class="earn-rule">
                    <span class="value">₹{{ number_format($signupBonus) }}</span>
                    <span class="label">for every friend who registers with your link</span>
                </div>
            @endif
            @if ($firstDepositPercent > 0)
                <div class="earn-rule">
                    <span class="value">{{ $firstDepositPercent }}%</span>
                    <span class="label">of your friend's first deposit, once approved</span>
                </div>
            @endif
        </div>
    @else
        <p class="earn-off">Invite rewards are off right now.</p>
    @endif

    <p class="earn-step">Your invite link</p>
    <div class="invite-box">
        <label for="invite-link" class="sr-only">Your invite link</label>
        <input id="invite-link" type="text" value="{{ $inviteLink }}" readonly data-invite-link>
        <button type="button" class="invite-copy" data-copy-invite>Copy</button>
    </div>
    <p class="invite-code">Invite code: <b>{{ $player->referral_code }}</b></p>

    <a class="invite-share" href="https://wa.me/?text={{ rawurlencode($shareMessage) }}" target="_blank" rel="noopener" data-share-invite data-share-text="{{ $shareMessage }}">
        Share invite link
    </a>

    <div class="earn-stats">
        <div class="earn-stat"><span class="value">{{ number_format($invitedCount) }}</span><span class="label">Friends joined</span></div>
        <div class="earn-stat"><span class="value">₹{{ number_format($totalEarned) }}</span><span class="label">Claimed to wallet</span></div>
    </div>

    <section class="earn-section">
        <h3>Your rewards</h3>
        @if ($rewards->isEmpty())
            <p class="earn-empty">No rewards yet. Rewards you earn from invites show up here.</p>
        @else
            <ul class="earn-list">
                @foreach ($rewards as $reward)
                    <li>
                        <span>
                            <span class="reward-title">{{ $reward->reason->label() }}</span>
                            <span class="meta">{{ $reward->description }} · {{ $reward->created_at->format('d M Y') }}</span>
                        </span>
                        <span class="reward-amount">
                            +₹{{ number_format($reward->amount) }}
                            @if ($reward->isClaimed())
                                <span class="earn-badge done">Claimed</span>
                            @else
                                <span class="earn-badge waiting">Ready to claim</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="earn-section">
        <h3>Friends you invited</h3>
        @if ($invitedPlayers->isEmpty())
            <p class="earn-empty">No one has joined with your link yet. Share it to start earning.</p>
        @else
            <ul class="earn-list">
                @foreach ($invitedPlayers as $invitedPlayer)
                    <li>
                        <span>
                            {{ $invitedPlayer->name }}
                            <span class="meta">Joined {{ $invitedPlayer->created_at->format('d M Y') }}</span>
                        </span>
                        @if ($firstDepositPercent <= 0)
                            <span class="earn-badge done">Joined</span>
                        @elseif ($invitedPlayer->has_approved_deposit)
                            <span class="earn-badge done">Deposit bonus earned</span>
                        @else
                            <span class="earn-badge waiting">Waiting for first deposit</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- <p class="earn-note" role="note">
        <b>Educational demo project.</b> Invite bonuses are demo coins: there is no real money to earn or withdraw.
    </p> --}}

    <x-slot:scripts>
        <script>
            (() => {
                const inviteLinkInput = document.querySelector('[data-invite-link]');
                const copyButton = document.querySelector('[data-copy-invite]');
                const shareLink = document.querySelector('[data-share-invite]');

                copyButton.addEventListener('click', async () => {
                    try {
                        await navigator.clipboard.writeText(inviteLinkInput.value);
                    } catch {
                        inviteLinkInput.select();
                        document.execCommand('copy');
                    }

                    copyButton.textContent = 'Copied!';
                    setTimeout(() => { copyButton.textContent = 'Copy'; }, 1500);
                });

                const claimForm = document.querySelector('[data-claim-form]');

                claimForm.addEventListener('submit', () => {
                    claimForm.querySelector('button').disabled = true;
                });

                if (navigator.share) {
                    shareLink.addEventListener('click', async (event) => {
                        event.preventDefault();

                        try {
                            await navigator.share({ title: 'Jhindi Mindi', text: shareLink.dataset.shareText });
                        } catch {
                            /* The player closed the share sheet. */
                        }
                    });
                }
            })();
        </script>
    </x-slot:scripts>
</x-auth.layout>
