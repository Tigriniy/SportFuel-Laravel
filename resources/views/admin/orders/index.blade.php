@extends('admin.layout')
@section('title', 'Заказы')

@section('content')
    @if ($orders->isNotEmpty())
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Заказ</th>
                        <th scope="col">Покупатель</th>
                        <th scope="col">Дата</th>
                        <th scope="col">Статус</th>
                        <th scope="col">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}">Заказ №{{ $order->id }}</a></td>
                            <td>{{ $order->user->login }}</td>
                            <td>{{ $order->created_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            <td>{{ $order->statusLabel() }}</td>
                            <td>{{ number_format($order->total_amount, 2, ',', ' ') }} ₽</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p>Заказов пока нет.</p>
    @endif

    <x-catalog-pagination :items="$orders" />
@endsection
