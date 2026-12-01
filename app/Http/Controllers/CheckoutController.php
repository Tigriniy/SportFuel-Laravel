<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if($user->is_blocked, 403);

        try {
            $preview = $this->checkout->preview($user);
        } catch (ValidationException $exception) {
            return $this->backToCart($exception);
        }

        return view('checkout', ['user' => $user] + $preview);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->is_blocked, 403);

        $data = $request->validate([
            'delivery_method' => ['required', 'string', Rule::in(array_keys(Order::DELIVERY))],
            'payment_method' => ['required', 'string', Rule::in(array_keys(Order::PAYMENT))],
            'delivery_address' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/\A[0-9]{10,11}\z/'],
            'comment' => ['nullable', 'string', 'max:500'],
            'quote' => ['required', 'string', 'size:64'],
        ], [
            'delivery_method.*' => 'Выбери способ доставки.',
            'payment_method.*' => 'Выбери способ оплаты.',
            'delivery_address.required' => 'Укажи адрес доставки или пункта выдачи.',
            'delivery_address.max' => 'Адрес должен быть не длиннее 255 символов.',
            'contact_phone.*' => 'Введи номер из 10 или 11 цифр.',
            'comment.max' => 'Комментарий должен быть не длиннее 500 символов.',
            'quote.*' => 'Заново открой страницу оформления заказа.',
        ]);

        try {
            $order = $this->checkout->placeOrder($request->user(), $data);
        } catch (ValidationException $exception) {
            return $this->backToCart($exception);
        }

        return redirect()->route('cart.index')
            ->with('cart_status', "Заказ №{$order->id} оформлен. Сумма к оплате при получении: "
                .number_format($order->total_amount, 2, ',', ' ').' ₽.');
    }

    private function backToCart(ValidationException $exception): RedirectResponse
    {
        return redirect()->route('cart.index')->withErrors($exception->errors(), 'cart');
    }
}
