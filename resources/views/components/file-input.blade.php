@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'error' => null,
    'hint' => null,
    'size' => 'md',
    'bordered' => true,
])

@php
$fileClasses = 'file-input w-full rounded-xl bg-zinc-950/90 text-zinc-200 text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500/25 [color-scheme:dark]';

$sizeClasses = match ($size) {
    'xs' => 'file-input-xs min-h-[36px]',
    'sm' => 'file-input-sm min-h-[40px]',
    'lg' => 'file-input-lg min-h-[48px]',
    default => 'file-input-md min-h-[44px]',
};

$viewErrors = $errors ?? view()->shared('errors') ?? new \Illuminate\Support\ViewErrorBag();
$hasError = !empty($error) || ($name && $viewErrors->has($name));
$errorMessage = $error ?? ($name && $viewErrors->has($name) ? $viewErrors->first($name) : null);

$borderClass = match (true) {
    $hasError => 'file-input-error border border-rose-500/80',
    $bordered => 'border border-zinc-700/80 hover:border-zinc-600 focus:border-indigo-500',
    default => 'border border-transparent',
};

$fileId = $id ?? $name ?? 'file-' . uniqid();
@endphp

<div class="w-full space-y-1.5">
    @if ($label)
        <label for="{{ $fileId }}" class="block px-0.5 font-medium text-xs sm:text-sm text-zinc-300">
            {{ $label }}
        </label>
    @endif

    <input
        type="file"
        @if ($name) name="{{ $name }}" @endif
        id="{{ $fileId }}"
        {{ $attributes->class([$fileClasses, $sizeClasses, $borderClass]) }}
    />

    @if ($hasError && $errorMessage)
        <p class="px-0.5 text-rose-400 text-xs font-medium">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="px-0.5 text-zinc-400 text-xs">{{ $hint }}</p>
    @endif
</div>
