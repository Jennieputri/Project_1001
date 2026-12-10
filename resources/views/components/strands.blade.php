@php
    $paths = [
        'M-40 92 C 240 92 320 14 640 26 S 1160 106 1640 30',
        'M-40 120 C 240 120 320 42 640 54 S 1160 134 1640 58',
        'M-40 148 C 240 148 320 70 640 82 S 1160 162 1640 86',
        'M-40 176 C 240 176 320 98 640 110 S 1160 190 1640 114',
    ];
@endphp
<svg {{ $attributes->class('strands') }} viewBox="0 0 1600 200" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    @foreach ($paths as $path)
        <g data-strand="{{ $loop->iteration }}">
            <path class="strands__core" d="{{ $path }}"/>
            <path class="strands__light" d="{{ $path }}" pathLength="100"/>
        </g>
    @endforeach
</svg>
