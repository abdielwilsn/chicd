{!! $newsletter->subject !!}

{!! $newsletter->body !!}

--
You are receiving this because you signed up for updates from {!! config('chicd.name') !!}.
@if ($unsubscribeUrl)
Unsubscribe: {!! $unsubscribeUrl !!}
@else
This is a test copy. Subscribers see an unsubscribe link here.
@endif
