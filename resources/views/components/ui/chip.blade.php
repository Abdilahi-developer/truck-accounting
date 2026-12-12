@props([
    'variant' => 'neutral', // neutral | ok | warn | danger | info | brand
    'dot' => false,
])

@php
    $classes = [
        'neutral' => 'chip-neutral',
        'ok'      => 'chip-ok',
        'warn'    => 'chip-warn',
        'danger'  => 'chip-danger',
        'info'    => 'chip-info',
        'brand'   => 'chip-brand',
    ][$variant] ?? 'chip-neutral';
    $dotColor = [
        'neutral' => 'bg-ink-subtle',
        'ok'      => 'bg-ok',
        'warn'    => 'bg-warn',
        'danger'  => 'bg-danger',
        'info'    => 'bg-info',
        'brand'   => 'bg-brand-500',
    ][$variant] ?? 'bg-ink-subtle';
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot) <span class="chip-dot {{ $dotColor }}"></span> @endif
    {{ $slot }}
</span>
