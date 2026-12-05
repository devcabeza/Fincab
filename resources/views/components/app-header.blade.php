@props([
    'title' => 'Fincab',
    'active' => null,
    'showRatesBanner' => true,
    'maxWidth' => 'max-w-7xl',
])

@php
    $active = $active ?? match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('budget.sheet') => 'budget',
        request()->routeIs('budget.debts') => 'debts',
        request()->routeIs('budget.accounts') => 'accounts',
        request()->routeIs('goals.*') => 'goals',
        request()->routeIs('profile') => 'profile',
        request()->routeIs('settings') => 'settings',
        default => null,
    };

    $navItems = [
        ['key' => 'dashboard', 'label' => 'Panel General', 'route' => route('dashboard')],
        ['key' => 'budget', 'label' => 'Hoja Presupuestaria', 'route' => route('budget.sheet')],
        ['key' => 'debts', 'label' => 'Centro de Deudas', 'route' => route('budget.debts')],
        ['key' => 'accounts', 'label' => 'Cuentas y Tasas', 'route' => route('budget.accounts')],
        ['key' => 'goals', 'label' => 'Metas y Objetivos', 'route' => route('goals.index')],
    ];
@endphp

<header class="border-b border-zinc-800/80 bg-zinc-900/90 backdrop-blur-xl sticky top-0 z-30 pt-safe">
    <div class="{{ $maxWidth }} mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0 group">
                <img src="{{ asset('favicon.svg') }}" alt="Fincab" class="w-8 h-8 shrink-0 select-none">
                <span class="font-bold text-lg tracking-tight text-white group-hover:text-indigo-300 transition-colors truncate select-none">{{ $title }}</span>
            </a>

            @if (isset($context))
                {{ $context }}
            @endif
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @if (isset($actions))
                {{ $actions }}
            @endif

            @if (Auth::user())
                <x-dropdown align="end" width="w-64">
                    <x-slot:trigger>
                        <div class="flex items-center gap-2.5 p-1 rounded-2xl hover:bg-zinc-800/60 transition-colors cursor-pointer">
                            <x-avatar :initials="Auth::user()->initials()" size="sm" />
                            @if ($active === 'dashboard')
                                <div class="text-left hidden lg:block">
                                    <div class="text-sm font-medium text-white truncate max-w-[130px]">{{ Auth::user()->name }}</div>
                                    <div class="text-xs text-zinc-400 truncate max-w-[130px]">{{ Auth::user()->email }}</div>
                                </div>
                            @endif
                        </div>
                    </x-slot:trigger>

                    <x-dropdown-header>
                        <div class="font-semibold text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-zinc-400 truncate font-normal">{{ Auth::user()->email }}</div>
                    </x-dropdown-header>

                    <x-dropdown-separator />

                    <x-dropdown-item href="{{ route('profile') }}">
                        Perfil
                    </x-dropdown-item>

                    <x-dropdown-item href="{{ route('settings') }}">
                        Configuraciones
                    </x-dropdown-item>

                    <x-dropdown-separator />

                    <x-dropdown-item :action="route('auth.logout')" variant="danger">
                        Cerrar sesión
                    </x-dropdown-item>
                </x-dropdown>
            @endif
        </div>
    </div>

    <div class="{{ $maxWidth }} mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center md:justify-between border-t border-zinc-800/60 text-sm gap-2 py-1 md:py-0">
        <nav aria-label="Navegación principal" class="flex gap-4 overflow-x-auto no-scrollbar">
            @foreach ($navItems as $item)
                @if ($active === $item['key'])
                    <a href="{{ $item['route'] }}" aria-current="page" class="py-2.5 font-semibold text-indigo-400 border-b-2 border-indigo-500 whitespace-nowrap">{{ $item['label'] }}</a>
                @else
                    <a href="{{ $item['route'] }}" class="py-2.5 text-zinc-400 hover:text-white transition-colors whitespace-nowrap">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </nav>

        @if ($showRatesBanner)
            <div class="pb-2 md:pb-0">
                <x-exchange-rates-banner />
            </div>
        @endif
    </div>
</header>
