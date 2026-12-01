@extends('admin.layout')
@section('title', 'Обратная связь')

@section('content')
    @forelse ($messages as $message)
        <article class="table-wrap">
            <h2>{{ $message->name }}</h2>
            <p>
                <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d.m.Y H:i') }}</time>
            </p>
            <p>
                {{ $message->email }}
                @if ($message->phone)
                    · {{ $message->phone }}
                @endif
            </p>
            <p class="review-comment">{{ $message->message }}</p>
        </article>
    @empty
        <p>Сообщений пока нет.</p>
    @endforelse

    <x-catalog-pagination :items="$messages" />
@endsection
