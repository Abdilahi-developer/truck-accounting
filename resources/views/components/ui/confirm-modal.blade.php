@props([
    'title' => 'Confirm',
    'message' => null,
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'variant' => 'danger', // danger | primary | secondary
])

<div
    x-data="{ open: false }"
    @confirm.window="if ($event.detail.id === '{{ $attributes->get('id') }}') open = true"
    @keydown.escape.window="open = false"
>
    <span x-on:click="open = true" class="contents">{{ $slot }}</span>

    <template x-if="open">
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" @click.self="open = false">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm animate-fade-in"></div>
            <div class="relative w-full max-w-sm surface-card p-5 shadow-pop animate-scale-in">
                <h3 class="text-base font-semibold text-ink">{{ $title }}</h3>
                @if ($message)
                    <p class="mt-2 text-sm text-ink-muted">{{ $message }}</p>
                @endif
                <div class="mt-5 flex items-center justify-end gap-2">
                    <button type="button" @click="open = false" class="btn-secondary btn-sm">{{ $cancelLabel }}</button>
                    <button
                        type="button"
                        @click="$dispatch('confirmed', { id: '{{ $attributes->get('id') }}' }); open = false"
                        class="btn-sm {{ $variant === 'danger' ? 'btn-danger' : ($variant === 'primary' ? 'btn-primary' : 'btn-secondary') }}"
                    >{{ $confirmLabel }}</button>
                </div>
            </div>
        </div>
    </template>
</div>
