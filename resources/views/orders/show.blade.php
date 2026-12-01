@extends('orders.layout')

@section('title', 'Заказ №'.$order->id)

@section('content')
  <a class="checkout__back" href="{{ route('orders.index') }}">← К моим заказам</a>
  <h1>Заказ №{{ $order->id }}</h1>

  @include('orders.details')
@endsection
