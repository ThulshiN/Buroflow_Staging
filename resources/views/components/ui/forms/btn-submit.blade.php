@props(['label' => 'Submit', 'colour' => 'indigo', 'icon' => null])
<button {{$attributes->merge(['class' => "inline-flex btn {$colour}"])}} type="submit">
    @if ($icon)
        <span class="mr-2">
            {!! $icon !!} <!-- Display the provided SVG icon -->
        </span>
    @endif
    <span>{{$label}}</span>
</button>
