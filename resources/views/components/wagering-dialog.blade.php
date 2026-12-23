@props([
    'player',
    'openOnLoad' => false,
])

{{--
    Tells the player they can't withdraw until they finish their wagering.
    Any button with [data-open-wagering-dialog] opens it.
--}}

@php($gameSettings = \App\Models\GameSetting::current())

<x-wallet-dialog id="wageringDialog" title="Wagering Pending" :amount="'₹'.number_format($player->wagering_remaining)" note="Every bet you place lowers your wagering. Once it reaches ₹0 you can withdraw. Demo coins only." :open-on-load="$openOnLoad">
    <li><span>Bet still needed</span><b class="pending">₹{{ number_format($player->wagering_remaining) }}</b></li>
    @if ($gameSettings->wagering_percent > 0)
        <li><span>Rule</span><b>Bet {{ $gameSettings->wagering_percent }}% of money added</b></li>
    @endif
    <li><span>Min withdrawal</span><b>₹{{ number_format($gameSettings->min_withdrawal) }}</b></li>

    <x-slot:actions>
        <button type="button" class="wallet-dialog-secondary" data-close-dialog>Close</button>
        <a class="btn-gold" href="{{ route('jhindi-mindi') }}" style="text-decoration: none"><span>Play Now</span></a>
    </x-slot:actions>
</x-wallet-dialog>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-open-wagering-dialog]').forEach((button) => {
            button.addEventListener('click', () => document.getElementById('wageringDialog').showModal());
        });
    });
</script>
