@props(['value' => 0, 'size' => null])
@php($v = round(((float) $value) * 2) / 2)
<span class="stars" @if($size) style="font-size:{{ $size }}" @endif aria-label="Rating {{ number_format((float) $value, 1) }} dari 5">@for($i = 1; $i <= 5; $i++)<i class="bi {{ $v >= $i ? 'bi-star-fill' : ($v >= $i - .5 ? 'bi-star-half' : 'bi-star') }}"></i>@endfor</span>
