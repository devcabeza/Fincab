@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'error' => null,
    'hint' => null,
    'rows' => 3,
    'bordered' => true,
])

@php
$textareaClasses = 'w-full rounded-xl bg-zinc-950/90 text-zinc-100 placeholder:text-zinc-500 text-sm sm:text-base px-3.5 py-2.5 min-h-[44px] transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 shadow-inner shadow-black/20 [color-scheme:dark] disabled:opacity-50 disabled:cursor-not-allowed';

$viewErrors = $errors ?? view()->shared('errors') ?? new \Illuminate\Support\ViewErrorBag();
$hasError = !empty($error) || ($name && $viewErrors->has($name));
$errorMessage = $error ?? ($name && $viewErrors->has($name) ? $viewErrors->first($name) : null);

$borderClass = match (true) {
    $hasError => 'border border-rose-500/80 text-rose-100 focus:border-rose-400 focus:ring-rose-500/25',
    $bordered => 'border border-zinc-700/80 hover:border-zinc-600 focus:border-indigo-500',
    default => 'border border-transparent focus:border-indigo-500',
};

$textareaId = $id ?? $name ?? 'textarea-' . uniqid();
@endphp

<div class="w-full space-y-1.5">
    @if ($label)
        <label for="{{ $textareaId }}" class="block px-0.5 font-medium text-xs sm:text-sm text-zinc-300">
            {{ $label }}
        </label>
    @endif

    <textarea
        @if ($name) name="{{ $name }}" @endif
        id="{{ $textareaId }}"
        rows="{{ $rows }}"
        {{ $attributes->class([$textareaClasses, $borderClass]) }}
    >{{ $slot }}</textarea>

    @if ($hasError && $errorMessage)
        <p class="px-0.5 text-rose-400 text-xs font-medium">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="px-0.5 text-zinc-400 text-xs">{{ $hint }}</p>
    @endif
</div>
