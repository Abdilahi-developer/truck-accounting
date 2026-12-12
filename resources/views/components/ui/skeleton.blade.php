@props(['lines' => 3, 'class' => ''])

<div class="{{ $class }}" aria-hidden="true">
    @foreach (range(1, $lines) as $i)
        <div class="skeleton h-3.5 mb-2 {{ $i === $lines ? 'w-1/2' : 'w-full' }}"></div>
    @endforeach
</div>
