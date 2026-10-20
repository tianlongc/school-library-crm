<x-mail::message>
# Hello {{ $loan->member->user->name }},

Our records show that **{{ $loan->book->title }}** was due on
**{{ $loan->due_at->format('d M Y') }}**.

Please return the book to the library. If you have already returned it,
contact library staff so they can check your loan record.

<x-mail::button :url="route('member.dashboard')">
View your library account
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>