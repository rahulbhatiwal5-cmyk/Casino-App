<x-auth.layout title="Profile" heading="Profile" :subtitle="$player->name" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .profile-details { list-style: none; padding: 0; margin: 0 0 16px; display: grid; gap: 6px; }
            .profile-details li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 12px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13.5px; color: var(--text-soft); }
            .profile-details b { color: var(--cream); font-weight: 600; text-align: right; overflow-wrap: anywhere; }
            .profile-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 18px; }
            .profile-stat { padding: 10px 6px; border-radius: 12px; border: 1px solid rgba(245, 200, 66, .35); background: rgba(0, 0, 0, .3); text-align: center; }
            .profile-stat .value { display: block; font-size: 17px; font-weight: 800; color: var(--gold-2); font-variant-numeric: tabular-nums; }
            .profile-stat .label { font-size: 11px; color: var(--text-soft); }
            .profile-actions { display: grid; gap: 10px; }
            .profile-actions .btn-gold { margin-top: 0; font-size: 24px; text-decoration: none; }
            .profile-logout { width: 100%; padding: 12px; border-radius: 12px; border: 2px solid rgba(255, 138, 138, .6); background: rgba(0, 0, 0, .35); color: #ffb3b3; font: inherit; font-weight: 800; cursor: pointer; }
            .profile-logout:focus-visible { outline: 2px solid #ffe14d; outline-offset: 3px; }
        </style>
    </x-slot:styles>

    <ul class="profile-details">
        <li><span>Name</span><b>{{ $player->name }}</b></li>
        @if ($player->mobile)
            <li><span>Mobile</span><b>{{ $player->country_code }} {{ $player->mobile }}</b></li>
        @endif
        @if ($player->email)
            <li><span>Email</span><b>{{ $player->email }}</b></li>
        @endif
        <li><span>Member since</span><b>{{ $player->created_at->format('d M Y') }}</b></li>
        <li><span>Balance</span><b>₹{{ number_format($player->balance) }} <small>(demo coins)</small></b></li>
    </ul>

    <div class="profile-stats">
        <div class="profile-stat"><span class="value">{{ number_format($betsCount) }}</span><span class="label">Bets placed</span></div>
        <div class="profile-stat"><span class="value">₹{{ number_format($totalStaked) }}</span><span class="label">Total bet</span></div>
        <div class="profile-stat"><span class="value">₹{{ number_format($totalWon) }}</span><span class="label">Total won</span></div>
    </div>

    <div class="profile-actions">
        <a class="btn-gold" href="{{ route('my-bets') }}">
            <span>View my bets</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="profile-logout">Logout</button>
        </form>
    </div>
</x-auth.layout>
