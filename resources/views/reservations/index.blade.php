@extends('layouts.app')
@section('title', 'Reservations')
@section('page-title', 'Reservations')
@section('subtitle', 'Your place in each book queue.')
@section('content')
    <section class="panel">
        @forelse ($reservations as $reservation)
            <div class="reservation-row">
                <div>
                    <strong>{{ $reservation->book->title }}</strong>
                    @if ($reservation->notified_at)
                        <span class="status-pill status-current">Ready for pickup</span>
                        <small>A copy is available. Borrow it from the Books page.</small>
                    @else
                        <small>Queue position #{{ $reservation->queue_position }}</small>
                    @endif
                </div>
                <form method="POST" action="{{ route('reservations.destroy', $reservation) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button-danger" type="submit">Cancel reservation</button>
                </form>
            </div>
        @empty
            <p class="empty-state">You have no active reservations.</p>
        @endforelse
        <a class="button-secondary" href="{{ route('books.index') }}">Browse books</a>
    </section>
@endsection
