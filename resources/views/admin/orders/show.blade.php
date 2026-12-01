@extends('admin.layout')
@section('title', 'Заказ №'.$order->id)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/cart.css') }}">
@endpush

@section('content')
    <a href="{{ route('admin.orders.index') }}">← К списку заказов</a>
    <p>Покупатель: {{ $order->user->login }}</p>

    <div class="order-history">
        @include('orders.details')
    </div>

    @if ($nextStatuses)
        <form class="editor" method="POST" action="{{ route('admin.orders.update', $order) }}">
            @csrf
            @method('PATCH')
            <label for="order-status">Новый статус</label>
            <select id="order-status" name="status" required>
                <option value="">Выбери статус</option>
                @foreach ($nextStatuses as $status)
                    <option value="{{ $status }}" @selected(old('status') === $status)>
                        {{ \App\Models\Order::STATUS_LABELS[$status] }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="button">Сохранить статус</button>
        </form>
    @endif

    @if ($order->status === \App\Models\Order::CANCELLED)
        <details class="table-wrap">
            <summary>Удалить заказ</summary>
            <p>Заказ и его позиции будут удалены из панели и истории покупателя.</p>
            <form method="POST" action="{{ route('admin.orders.destroy', $order) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button">Подтвердить удаление заказа</button>
            </form>
        </details>
    @endif
@endsection
