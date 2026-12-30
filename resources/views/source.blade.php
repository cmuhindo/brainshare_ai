<p class="source">
    @if (empty($sources))
        From AI general knowledge
    @else
        From the content hub:
        @foreach ($sources as $source)
            {{ $source['title'] }} p.{{ $source['page'] }}@if (! $loop->last), @endif
        @endforeach
    @endif
</p>
