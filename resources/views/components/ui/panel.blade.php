@props([
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'class' => '',
])

<div class="surface-card {{ $class }}">
    @if ($title || $actions)
        <div class="flex items-start justify-between gap-4 px-5 pt-4 pb-3 border-b border-border/60">
            <div>
                @if ($title) <h3 class="section-title">{{ $title }}</h3> @endif
                @if ($subtitle) <p class="section-sub mt-0.5">{{ $subtitle }}</p> @endif
            </div>
            @if ($actions) <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div> @endif
        </div>
    @endif
    <div class="p-5">
        {{ $slot }}
    </div>
</div>
