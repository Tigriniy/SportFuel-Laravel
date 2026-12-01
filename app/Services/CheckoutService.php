<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function preview(User $user): array
    {
        $items = $this->loadItems($user);
        $this->ensureCartCanBeOrdered($items);

        $subtotal = $this->subtotal($items);
        $deliveryOptions = [];

        foreach (Order::DELIVERY as $method => $option) {
            $deliveryOptions[$method] = [
                'label' => $option['label'],
                'fee' => Order::deliveryFee($method, $subtotal),
            ];
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'deliveryOptions' => $deliveryOptions,
            'quote' => $this->quote($items),
        ];
    }

    public function placeOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data): Order {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($lockedUser->is_blocked, 403);

            $productIds = $lockedUser->cartItems()->lockForUpdate()->pluck('product_id')->unique();
            Product::query()->whereKey($productIds->all())->orderBy('id')->lockForUpdate()->get();

            $items = $this->loadItems($lockedUser);
            $this->ensureCartCanBeOrdered($items);

            if (! hash_equals($this->quote($items), $data['quote'])) {
                throw ValidationException::withMessages([
                    'checkout' => 'Состав корзины или цены изменились. Проверь итог и начни оформление заново.',
                ]);
            }

            $subtotal = $this->subtotal($items);
            $fee = Order::deliveryFee($data['delivery_method'], $subtotal);
            $order = $lockedUser->orders()->create([
                'status' => Order::PENDING,
                'delivery_method' => $data['delivery_method'],
                'payment_method' => $data['payment_method'],
                'delivery_address' => $data['delivery_address'],
                'contact_phone' => $data['contact_phone'],
                'comment' => $data['comment'] ?? null,
                'delivery_fee' => $this->toDecimal($fee),
                'total_amount' => $this->toDecimal($subtotal + $fee),
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                    'product_name' => $item->product->name,
                    'variant_title' => $item->variant?->title,
                    'unit_price' => $item->unitPrice(),
                    'quantity' => $item->quantity,
                    'total' => $this->toDecimal($item->subtotalInKopecks()),
                ]);
                ($item->variant ?? $item->product)->decrement('stock', $item->quantity);
            }

            $lockedUser->cartItems()->delete();

            return $order;
        }, 3);
    }

    private function loadItems(User $user): Collection
    {
        return $user->cartItems()
            ->with(['product' => fn ($query) => $query->withExists('variants'), 'variant'])
            ->orderBy('id')->get();
    }

    private function subtotal(Collection $items): int
    {
        return $items->sum(fn (CartItem $item): int => $item->subtotalInKopecks());
    }

    private function quote(Collection $items): string
    {
        $positions = $items->map(fn (CartItem $item): array => [
            $item->id, $item->quantity, $item->unitPrice(),
        ])->all();

        return hash('sha256', json_encode($positions, JSON_THROW_ON_ERROR));
    }

    private function ensureCartCanBeOrdered(Collection $items): void
    {
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['checkout' => 'Корзина пуста. Добавь товары, чтобы оформить заказ.']);
        }

        foreach ($items as $item) {
            if ($item->quantity > $item->availableQuantity()) {
                throw ValidationException::withMessages([
                    'checkout' => 'Некоторые позиции недоступны в выбранном количестве. Проверь корзину.',
                ]);
            }
        }
    }

    private function toDecimal(int $kopecks): string
    {
        return sprintf('%d.%02d', intdiv($kopecks, 100), $kopecks % 100);
    }
}
