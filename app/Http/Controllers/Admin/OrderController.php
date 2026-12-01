<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderManagementService $orders) {}

    public function index(): View
    {
        return view('admin.orders.index', [
            'orders' => Order::with('user:id,login')->latest('id')->paginate(20),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'user:id,login']),
            'nextStatuses' => $order->nextStatuses(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::STATUS_LABELS))],
        ], [
            'status.*' => 'Выбери доступный статус заказа.',
        ]);

        $this->orders->updateStatus($order, $data['status']);

        return redirect()->route('admin.orders.show', $order)->with('status', 'Статус заказа обновлён.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->orders->delete($order);

        return redirect()->route('admin.orders.index')->with('status', 'Заказ удалён.');
    }
}
