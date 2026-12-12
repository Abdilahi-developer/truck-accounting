@props([
    'title' => null,
    'subtitle' => null,
    'backdropClass' => '',
])

<div
    x-data="{ open: @entangle($attributes->get('wire:model', 'slideOverOpen')) }"
    @keydown.escape.window="open = false"
    x-cloak
>
    <template x-if="open">
        <div>
            <div class="slide-over-backdrop" @click="open = false"></div>
            <div class="slide-over-panel">
                <div class="flex items-start justify-between gap-4 p-5 border-b border-border">
                    <div>
                        @if ($title) <h2 class="text-base font-semibold text-ink">{{ $title }}</h2> @endif
                        @if ($subtitle) <p class="mt-0.5 text-xs text-ink-muted">{{ $subtitle }}</p> @endif
                    </div>
                    <button type="button" @click="open = false" class="btn-icon btn-ghost" aria-label="Close panel">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto scrollbar-thin">
                    {{ $slot }}
                </div>
                @if (isset($footer))
                    <div class="border-t border-border p-4 bg-surface-2/50">{{ $footer }}</div>
                @endif
            </div>
        </div>
    </template>
</div>
