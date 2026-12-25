<x-mail::message>
<h1>{{ $newsletter->subject }}</h1>

{!! $newsletter->bodyHtml() !!}

<x-mail::subcopy>
You are receiving this because you signed up for updates from {{ config('chicd.name') }}.

@if ($unsubscribeUrl)
<a href="{{ $unsubscribeUrl }}">Unsubscribe</a>
@else
This is a test copy. Subscribers see an unsubscribe link here.
@endif
</x-mail::subcopy>
</x-mail::message>
