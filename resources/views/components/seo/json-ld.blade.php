@props(['data'])

@push('head')
    @php($json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
    @if (is_string($json))
        <script type="application/ld+json">{!! $json !!}</script>
    @endif
@endpush
