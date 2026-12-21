<span class="profile-book-thumbnail favorites-review-cover">
    @if ($book->cover)
        <img src="{{ \Illuminate\Support\Str::startsWith($book->cover, ['http://', 'https://']) ? $book->cover : asset('storage/'.$book->cover) }}"
            alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
        <span class="profile-cover-fallback" hidden aria-hidden="true">{{ strtoupper(substr($book->title, 0, 1)) }}</span>
    @else
        <span aria-hidden="true">{{ strtoupper(substr($book->title, 0, 1)) }}</span>
    @endif
</span>
