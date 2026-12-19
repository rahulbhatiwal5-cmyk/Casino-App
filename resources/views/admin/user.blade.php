@use('App\Http\Requests\Admin\AdjustPlayerBalanceRequest')

@php
    $inputClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
    $staked = (int) ($player->bets_sum_amount ?? 0);
    $won = (int) ($player->bets_sum_payout ?? 0);
@endphp

<x-admin.layout :title="$player->name">
    <div class="flex flex-wrap items-center gap-3 text-sm">
        <a href="{{ route('admin.users.index') }}" class="text-stone-400 hover:text-stone-100">← All users</a>
        <span class="text-stone-600">·</span>
        <span class="text-stone-400">#{{ $player->id }}</span>
        @if ($player->is_admin)
            <span class="rounded-full bg-amber-500/15 px-2 py-0.5 text-xs text-amber-300">Admin</span>
        @endif
        @if ($player->is_active)
            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">Active</span>
        @else
            <span class="rounded-full bg-red-500/15 px-2 py-0.5 text-xs text-red-300">Blocked</span>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Balance" :value="'₹'.number_format($player->balance)" />
        <x-admin.stat label="Wagering left" :value="'₹'.number_format($player->wagering_remaining)" />
        <x-admin.stat label="Bets" :value="number_format($player->bets_count)" />
        <x-admin.stat label="Staked / won" :value="'₹'.number_format($staked).' / ₹'.number_format($won)" />
        <x-admin.stat label="Player profit" :value="($won - $staked < 0 ? '-' : '').'₹'.number_format(abs($won - $staked))" />
        <x-admin.stat label="Approved add money" :value="'₹'.number_format($player->approved_deposits_sum ?? 0)" />
        <x-admin.stat label="Approved withdrawals" :value="'₹'.number_format($player->approved_withdrawals_sum ?? 0)" />
        <x-admin.stat label="Pending withdrawals" :value="number_format($player->pending_withdrawals_count)" :href="route('admin.withdrawals.index')" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.card title="Player details" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.users.update', $player) }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-stone-400">Name</span>
                        <input type="text" name="name" value="{{ old('name', $player->name) }}" maxlength="255" required class="{{ $inputClass }}">
                    </label>

                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-stone-400">Email (optional)</span>
                        <input type="email" name="email" value="{{ old('email', $player->email) }}" maxlength="255" class="{{ $inputClass }}">
                    </label>

                    <div class="flex flex-col gap-1 text-sm">
                        <span class="text-stone-400">Mobile number</span>
                        <div class="flex gap-2">
                            <select name="country_code" aria-label="Country code" class="w-28 rounded-md border border-stone-700 bg-stone-950 px-2 py-2 text-sm">
                                @foreach ($countryCodes as $countryCode => $countryName)
                                    <option value="{{ $countryCode }}" @selected(old('country_code', $player->country_code) === $countryCode)>{{ $countryCode }} {{ $countryName }}</option>
                                @endforeach
                            </select>
                            <input type="tel" name="mobile" value="{{ old('mobile', $player->mobile) }}" required aria-label="Mobile number" class="{{ $inputClass }}">
                        </div>
                    </div>

                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-stone-400">Wagering left before withdrawal (₹)</span>
                        <input type="number" name="wagering_remaining" value="{{ old('wagering_remaining', $player->wagering_remaining) }}" min="0" max="{{ $maxWagering }}" required class="{{ $inputClass }}">
                    </label>
                </div>

                <dl class="grid gap-x-6 gap-y-1 text-sm text-stone-400 sm:grid-cols-2">
                    <div>Joined: <span class="text-stone-200">{{ $player->created_at->format('d M Y, h:i A') }}</span></div>
                    <div>Invite code: <span class="font-mono text-stone-200">{{ $player->referral_code }}</span></div>
                    <div>Invited by:
                        @if ($player->referrer)
                            <a href="{{ route('admin.users.show', $player->referrer->id) }}" class="text-stone-200 hover:text-amber-300">{{ $player->referrer->name }}</a>
                        @else
                            <span class="text-stone-200">—</span>
                        @endif
                    </div>
                    <div>Players invited: <span class="text-stone-200">{{ number_format($player->referred_players_count) }}</span></div>
                </dl>

                <div>
                    <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save details</button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="Change balance">
            <form method="POST" action="{{ route('admin.users.balance', $player) }}" class="flex flex-col gap-3 text-sm">
                @csrf
                <p class="text-stone-400">Demo coins only. Every change shows in the player's wallet history.</p>

                <div class="grid grid-cols-2 gap-2">
                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-stone-700 px-3 py-2 has-checked:border-emerald-600 has-checked:bg-emerald-950/50">
                        <input type="radio" name="direction" value="{{ AdjustPlayerBalanceRequest::DIRECTION_ADD }}" @checked(old('direction', AdjustPlayerBalanceRequest::DIRECTION_ADD) === AdjustPlayerBalanceRequest::DIRECTION_ADD) class="accent-emerald-500">
                        Add
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 rounded-md border border-stone-700 px-3 py-2 has-checked:border-red-700 has-checked:bg-red-950/50">
                        <input type="radio" name="direction" value="{{ AdjustPlayerBalanceRequest::DIRECTION_DEDUCT }}" @checked(old('direction') === AdjustPlayerBalanceRequest::DIRECTION_DEDUCT) class="accent-red-500">
                        Deduct
                    </label>
                </div>

                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">Amount (₹)</span>
                    <input type="number" name="amount" value="{{ old('amount') }}" min="1" max="{{ $maxAdjustment }}" step="1" required placeholder="e.g. 500" class="{{ $inputClass }}">
                </label>

                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">Note for wallet history (optional)</span>
                    <input type="text" name="note" value="{{ old('note') }}" maxlength="150" placeholder="e.g. Bonus for bug report" class="{{ $inputClass }}">
                </label>

                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Update balance</button>
            </form>
        </x-admin.card>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.card title="Reset password">
            <form method="POST" action="{{ route('admin.users.password', $player) }}" class="flex flex-col gap-3 text-sm">
                @csrf
                @method('PUT')
                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">New password</span>
                    <input type="password" name="password" required autocomplete="new-password" class="{{ $inputClass }}">
                </label>
                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">Confirm new password</span>
                    <input type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}">
                </label>
                <button type="submit" class="cursor-pointer rounded-md bg-stone-700 px-4 py-2 hover:bg-stone-600">Set password</button>
            </form>
        </x-admin.card>

        <x-admin.card title="Block account">
            <div class="flex flex-col gap-3 text-sm">
                @if ($player->is_admin)
                    <p class="text-stone-400">Admin accounts cannot be blocked.</p>
                @elseif ($player->is_active)
                    <p class="text-stone-400">A blocked player is signed out straight away and cannot log in (password or OTP) until unblocked. Their balance is kept.</p>
                    <form method="POST" action="{{ route('admin.users.toggle-block', $player) }}" onsubmit="return confirm('Block this player? They will be signed out.')">
                        @csrf
                        <button type="submit" class="w-full cursor-pointer rounded-md border border-red-800 px-4 py-2 text-red-300 hover:bg-red-950">Block player</button>
                    </form>
                @else
                    <p class="text-stone-400">This player is blocked and cannot log in.</p>
                    <form method="POST" action="{{ route('admin.users.toggle-block', $player) }}">
                        @csrf
                        <button type="submit" class="w-full cursor-pointer rounded-md border border-emerald-700 px-4 py-2 text-emerald-300 hover:bg-emerald-950">Unblock player</button>
                    </form>
                @endif
            </div>
        </x-admin.card>

        <x-admin.card title="Delete account" class="border-red-900/70">
            @if ($player->is_admin)
                <p class="text-sm text-stone-400">Admin accounts cannot be deleted.</p>
            @else
                <form method="POST" action="{{ route('admin.users.destroy', $player) }}" class="flex flex-col gap-3 text-sm">
                    @csrf
                    @method('DELETE')
                    <p class="text-stone-400">Removes the account with all its bets, wallet history, add money / withdrawal requests and reports. This cannot be undone.</p>
                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">Type <span class="font-mono text-stone-200">{{ $player->mobile }}</span> to confirm</span>
                        <input type="text" name="confirm_mobile" required autocomplete="off" class="{{ $inputClass }}">
                    </label>
                    <button type="submit" class="cursor-pointer rounded-md bg-red-700 px-4 py-2 font-medium text-white hover:bg-red-600">Delete permanently</button>
                </form>
            @endif
        </x-admin.card>
    </div>

    <x-admin.card title="Recent wallet history">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">When</th>
                        <th class="py-2 pr-4">Type</th>
                        <th class="py-2 pr-4">Details</th>
                        <th class="py-2 pr-4 text-right">Amount</th>
                        <th class="py-2 text-right">Balance after</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($walletTransactions as $walletTransaction)
                        <tr>
                            <td class="py-2 pr-4 text-stone-400">{{ $walletTransaction->created_at->format('d M, h:i A') }}</td>
                            <td class="py-2 pr-4">{{ $walletTransaction->type->label() }}</td>
                            <td class="py-2 pr-4 text-stone-400">{{ $walletTransaction->description }}</td>
                            <td @class(['py-2 pr-4 text-right font-semibold tabular-nums', 'text-emerald-300' => $walletTransaction->amount >= 0, 'text-red-300' => $walletTransaction->amount < 0])>
                                {{ $walletTransaction->amount >= 0 ? '+' : '-' }}₹{{ number_format(abs($walletTransaction->amount)) }}
                            </td>
                            <td class="py-2 text-right tabular-nums">₹{{ number_format($walletTransaction->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-stone-500">No wallet activity yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card title="Recent bets">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">When</th>
                        <th class="py-2 pr-4">Round</th>
                        <th class="py-2 pr-4">Symbol</th>
                        <th class="py-2 pr-4 text-right">Bet</th>
                        <th class="py-2 pr-4 text-right">Matches</th>
                        <th class="py-2 text-right">Payout</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($bets as $bet)
                        <tr>
                            <td class="py-2 pr-4 text-stone-400">{{ $bet->created_at->format('d M, h:i A') }}</td>
                            <td class="py-2 pr-4 tabular-nums">#{{ $bet->round_id }}</td>
                            <td class="py-2 pr-4">{{ $bet->symbol->label() }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($bet->amount) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ $bet->matches ?? '—' }}</td>
                            <td @class(['py-2 text-right tabular-nums', 'text-emerald-300' => $bet->payout > 0])>₹{{ number_format($bet->payout ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-stone-500">No bets yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
</x-admin.layout>
