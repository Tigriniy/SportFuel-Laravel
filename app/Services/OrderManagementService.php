<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderManagementService
{
    public function updateStatus(Order $order, string $status): void
    {
        DB::transaction(function () use ($order, $status): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($status, $lockedOrder->nextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Из текущего статуса нельзя выполнить этот переход. Проверь актуальный статус заказа.',
                ]);
            }

            if ($status === Order::CANCELLED) {
                $this->restoreStock($lockedOrder);
            }

            $lockedOrder->update(['status' => $status]);
        }, 3);
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== Order::CANCELLED) {
                throw ValidationException::withMessages(['order' => 'Удалить можно только отменённый заказ.']);
            }

            $lockedOrder->delete();
        }, 3);
    }

    private function restoreStock(Order $order): void
    {
        $productIds = $order->items()->whereNotNull('product_id')->pluck('product_id')->unique();
        $products = Product::query()->whereKey($productIds->all())
            ->orderBy('id')->lockForUpdate()->get(['id'])->keyBy('id');

        foreach ($order->items()->lockForUpdate()->get() as $item) {
            $product = $products->get($item->product_id);

            if ($product === null) {
                continue;
            }

            if ($item->variant_id !== null) {
                ProductVariant::query()->whereKey($item->variant_id)
                    ->where('product_id', $product->id)->increment('stock', $item->quantity);
            } elseif ($item->variant_title === null) {
                $product->increment('stock', $item->quantity);
            }
        }
    }
}
