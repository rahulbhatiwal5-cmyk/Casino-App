@php
    $inputClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
@endphp

<x-admin.layout title="Coupons">
    <p class="rounded-lg border border-amber-700/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
        Make add money offers like "add ₹1,000 or more, get ₹200 bonus". Coupons that are on show on the player's Add Money page,
        and the player picks one before paying. The bonus is added to their wallet together with the money when you approve the request.
        Turning a coupon off or deleting it does not take the bonus away from requests already sent with it.
    </p>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-admin.card title="New coupon">
            <form method="POST" action="{{ route('admin.coupons.store') }}" class="flex flex-col gap-3 text-sm" data-coupon-form>
                @csrf

                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">Coupon code (letters and numbers)</span>
                    <input type="text" name="code" value="{{ old('code') }}" maxlength="20" required placeholder="BONUS200" autocomplete="off" class="{{ $inputClass }} font-mono uppercase" data-coupon-code>
                </label>

                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">When player adds at least (₹{{ number_format($minDeposit) }}–₹{{ number_format($maxDeposit) }})</span>
                    <input type="number" name="min_amount" value="{{ old('min_amount') }}" min="{{ $minDeposit }}" max="{{ $maxDeposit }}" required placeholder="1000" class="{{ $inputClass }}" data-coupon-min>
                </label>

                <label class="flex flex-col gap-1">
                    <span class="text-stone-400">Bonus to give (₹)</span>
                    <input type="number" name="bonus_amount" value="{{ old('bonus_amount') }}" min="1" max="{{ $maxDeposit }}" required placeholder="200" class="{{ $inputClass }}" data-coupon-bonus>
                </label>

                <p class="rounded-md border border-stone-800 bg-stone-950 px-3 py-2 text-xs text-stone-400">
                    Players will see: <span class="text-amber-300" data-coupon-preview>Add ₹1,000 or more, get ₹200 bonus</span>
                </p>

                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Create coupon</button>
            </form>
        </x-admin.card>

        <x-admin.card title="All coupons" class="lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-stone-400">
                        <tr>
                            <th class="py-2 pr-4">Code</th>
                            <th class="py-2 pr-4">Offer</th>
                            <th class="py-2 pr-4 text-right">Used</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-800">
                        @forelse ($coupons as $coupon)
                            <tr class="align-middle">
                                <td class="py-3 pr-4 font-mono font-semibold text-amber-300">{{ $coupon->code }}</td>
                                <td class="py-3 pr-4">
                                    Add <b class="tabular-nums">₹{{ number_format($coupon->min_amount) }}+</b>
                                    → <b class="tabular-nums text-emerald-400">+₹{{ number_format($coupon->bonus_amount) }}</b> bonus
                                </td>
                                <td class="py-3 pr-4 text-right tabular-nums text-stone-400">{{ number_format($coupon->deposit_requests_count) }}</td>
                                <td class="py-3 pr-4">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-emerald-500/15 text-emerald-300' => $coupon->is_active,
                                        'bg-stone-700/40 text-stone-400' => ! $coupon->is_active,
                                    ])>{{ $coupon->is_active ? 'On' : 'Off' }}</span>
                                </td>
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}">
                                            @csrf
                                            <button type="submit" class="cursor-pointer rounded-md border border-stone-700 px-3 py-1.5 hover:bg-stone-800">{{ $coupon->is_active ? 'Turn off' : 'Turn on' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer rounded-md bg-red-700 px-3 py-1.5 font-medium text-white hover:bg-red-600">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-stone-500">No coupons yet. Create one on the left.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>

    <script>
        (() => {
            const form = document.querySelector('[data-coupon-form]');
            const minInput = form.querySelector('[data-coupon-min]');
            const bonusInput = form.querySelector('[data-coupon-bonus]');
            const preview = form.querySelector('[data-coupon-preview]');
            const rupees = (value) => '₹' + Number(value || 0).toLocaleString('en-IN');

            const updatePreview = () => {
                preview.textContent = 'Add ' + rupees(minInput.value || 1000) + ' or more, get ' + rupees(bonusInput.value || 200) + ' bonus';
            };

            minInput.addEventListener('input', updatePreview);
            bonusInput.addEventListener('input', updatePreview);
            updatePreview();
        })();
    </script>
</x-admin.layout>
