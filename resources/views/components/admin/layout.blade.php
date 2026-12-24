@props(['title'])

@php
    $navigation = [
        'admin.dashboard' => 'Dashboard',
        'admin.users.*' => 'Users',
        'admin.deposits.index' => 'Add Money Requests',
        'admin.coupons.index' => 'Coupons',
        'admin.earn-money.edit' => 'Earn Money',
        'admin.withdrawals.index' => 'Withdrawals',
        'admin.reports.index' => 'Reports',
        'admin.bots.index' => 'Bots',
        'admin.control.show' => 'Control',
        'admin.modes.index' => 'Modes',
        'admin.presets.index' => 'Presets',
        'admin.rounds.index' => 'Rounds',
        'admin.visits.index' => 'Visit reports',
        'admin.settings.edit' => 'Game Settings',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Admin · Jhindi Mindi</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-stone-950 font-sans text-stone-200 antialiased">
    <header class="border-b border-amber-900/60 bg-stone-900">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="text-lg font-semibold text-amber-400">Jhindi Mindi Admin</a>

            <nav class="flex flex-wrap gap-1 text-sm">
                @foreach ($navigation as $routeName => $label)
                    <a href="{{ route(str_replace('.*', '.index', $routeName)) }}" @class([
                        'rounded-md px-3 py-1.5',
                        'bg-amber-500/15 text-amber-300' => request()->routeIs($routeName),
                        'text-stone-400 hover:bg-stone-800 hover:text-stone-100' => ! request()->routeIs($routeName),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-3 text-sm">
                <a href="{{ route('jhindi-mindi') }}" class="text-stone-400 hover:text-stone-100">Open game</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="cursor-pointer rounded-md border border-stone-700 px-3 py-1.5 hover:bg-stone-800">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h1 class="text-2xl font-semibold text-stone-50">{{ $title }}</h1>
            <p class="text-xs text-amber-300/80">Educational demo · no real money</p>
        </div>

        @if (session('status'))
            <p class="rounded-lg border border-emerald-700 bg-emerald-950/60 px-4 py-2 text-sm text-emerald-200" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul class="rounded-lg border border-red-800 bg-red-950/60 px-4 py-2 text-sm text-red-200" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
