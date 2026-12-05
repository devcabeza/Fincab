@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'type' => 'text',
    'error' => null,
    'hint' => null,
    'size' => 'md',
    'bordered' => true,
])

@php
$inputClasses = 'w-full rounded-xl bg-zinc-950/90 text-zinc-100 placeholder:text-zinc-500 text-sm sm:text-base transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 shadow-inner shadow-black/20 [color-scheme:dark] disabled:opacity-50 disabled:cursor-not-allowed';

$sizeClasses = match ($size) {
    'xs' => 'px-2.5 py-1.5 text-xs min-h-[36px]',
    'sm' => 'px-3 py-1.5 text-sm min-h-[40px]',
    'lg' => 'px-4 py-2.5 text-base min-h-[48px]',
    default => 'px-3.5 py-2 min-h-[44px]',
};

$viewErrors = $errors ?? view()->shared('errors') ?? new \Illuminate\Support\ViewErrorBag();
$hasError = !empty($error) || ($name && $viewErrors->has($name));
$errorMessage = $error ?? ($name && $viewErrors->has($name) ? $viewErrors->first($name) : null);

$borderClass = match (true) {
    $hasError => 'border border-rose-500/80 text-rose-100 focus:border-rose-400 focus:ring-rose-500/25',
    $bordered => 'border border-zinc-700/80 hover:border-zinc-600 focus:border-indigo-500',
    default => 'border border-transparent focus:border-indigo-500',
};

$inputId = $id ?? $name ?? 'input-' . uniqid();
@endphp

<div class="w-full space-y-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="block px-0.5 font-medium text-xs sm:text-sm text-zinc-300">
            {{ $label }}
        </label>
    @endif

    <input
        type="{{ $type }}"
        @if ($name) name="{{ $name }}" @endif
        id="{{ $inputId }}"
        {{ $attributes->class([$inputClasses, $sizeClasses, $borderClass]) }}
    />

    @if ($hasError && $errorMessage)
        <p class="px-0.5 text-rose-400 text-xs font-medium">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="px-0.5 text-zinc-400 text-xs">{{ $hint }}</p>
    @endif
</div>
