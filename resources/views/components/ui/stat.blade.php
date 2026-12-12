@props([
    'label' => null,
    'value' => null,
    'delta' => null,        // signed integer percentage
    'hint' => null,
    'icon' => null,
])

<div class="surface-card p-4">
    <div class="flex items-start justify-between">
        <div>
            <p class="stat-label">{{ $label }}</p>
            <p class="stat-value">{{ $value }}</p>
        </div>
        @if ($icon)
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-surface-2 text-ink-muted">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/>
                </svg>
            </span>
        @endif
    </div>
    @if ($delta !== null)
        <p class="mt-1 text-xs {{ $delta >= 0 ? 'text-ok' : 'text-danger' }}">
            @if ($delta >= 0) ▲ @else ▼ @endif {{ abs($delta) }}%
            @if ($hint) <span class="text-ink-subtle font-normal"> · {{ $hint }}</span> @endif
        </p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-ink-subtle">{{ $hint }}</p>
    @endif
</div>
