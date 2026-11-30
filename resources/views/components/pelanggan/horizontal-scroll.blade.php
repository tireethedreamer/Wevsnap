@props(['id', 'labelledby', 'describedby'])
<div id="{{ $id }}" role="region" tabindex="0" aria-labelledby="{{ $labelledby }}" aria-describedby="{{ $describedby }}"
     {{ $attributes->class(['home-scroll']) }}>
    <ul class="home-scroll-track">{{ $slot }}</ul>
</div>
