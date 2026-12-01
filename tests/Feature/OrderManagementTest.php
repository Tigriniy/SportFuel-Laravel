<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_management_requires_an_unblocked_admin_or_manager(): void
    {
        $customer = $this->user('Customer');
        $order = $this->order($customer);
        $index = route('admin.orders.index');
        $show = route('admin.orders.show', $order);
        $update = route('admin.orders.update', $order);
        $delete = route('admin.orders.destroy', $order);

        $this->get($index)->assertRedirect(route('login'));
        $this->actingAs($customer)->get($index)->assertForbidden();
        $this->get($show)->assertForbidden();
        $this->patch($update, ['status' => Order::CANCELLED])->assertForbidden();
        $this->delete($delete)->assertForbidden();

        $manager = $this->user('Manager', 'manager');
        $this->flushSession();
        $this->actingAs($manager)->get($index)->assertOk()->assertSee($show);
        $this->get($show)->assertOk()->assertSee('Адрес заказа');
        $this->patch($update, ['status' => Order::PROCESSING])->assertRedirect($show);

        $admin = $this->user('Admin', 'admin');
        $this->flushSession();
        $this->actingAs($admin)->get($index)->assertOk()->assertSee('В обработке');
        $admin->forceFill(['is_blocked' => true])->save();
        $this->patch($update, ['status' => Order::SHIPPED])->assertForbidden();

        $this->assertSame(Order::PROCESSING, $order->fresh()->status);
        $this->flushSession();
        $this->actingAs($customer)->get(route('orders.show', $order))->assertSee('В обработке');
    }

    public function test_cancellation_restores_only_the_original_stock_and_allows_deletion(): void
    {
        $order = $this->order($this->user('Customer'));
        $product = $this->product();
        $variant = $product->variants()->create(['title' => '500 г', 'sku' => 'PACK-500', 'price' => '500.00', 'stock' => 3]);
        $removedVariant = $product->variants()->create(['title' => '1 кг', 'sku' => 'PACK-1000', 'price' => '500.00', 'stock' => 1]);
        $order->items()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'product_name' => 'Протеин', 'variant_title' => $variant->title, 'quantity' => 2, 'unit_price' => '500.00', 'total' => '1000.00']);
        $order->items()->create(['product_id' => $product->id, 'variant_id' => $removedVariant->id, 'product_name' => 'Протеин', 'variant_title' => $removedVariant->title, 'quantity' => 1, 'unit_price' => '500.00', 'total' => '500.00']);
        $removedVariant->delete();
        $plainProduct = $this->product();
        $order->items()->create(['product_id' => $plainProduct->id, 'product_name' => 'Креатин', 'quantity' => 1, 'unit_price' => '500.00', 'total' => '500.00']);

        $this->actingAs($this->user('Admin', 'admin'));
        $show = route('admin.orders.show', $order);
        $update = route('admin.orders.update', $order);
        $delete = route('admin.orders.destroy', $order);

        $this->from($show)->delete($delete)->assertRedirect($show)->assertSessionHasErrors('order');
        $this->patch($update, ['status' => Order::CANCELLED])->assertRedirect($show)->assertSessionHasNoErrors();
        $this->from($show)->patch($update, ['status' => Order::CANCELLED])->assertSessionHasErrors('status');

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(9, $plainProduct->fresh()->stock);
        $this->assertSame(8, $product->fresh()->stock);

        $this->delete($delete)->assertRedirect(route('admin.orders.index'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(9, $plainProduct->fresh()->stock);
    }

    public function test_delivery_follows_the_status_sequence_and_keeps_the_order_in_history(): void
    {
        $customer = $this->user('Customer');
        $order = $this->order($customer);
        $show = route('admin.orders.show', $order);
        $update = route('admin.orders.update', $order);
        $this->actingAs($this->user('Admin', 'admin'));

        $this->from($show)->patch($update, ['status' => Order::DELIVERED])->assertSessionHasErrors('status');
        foreach ([Order::PROCESSING, Order::SHIPPED, Order::DELIVERED] as $status) {
            $this->patch($update, ['status' => $status])->assertRedirect($show)->assertSessionHasNoErrors();
        }
        $this->from($show)->patch($update, ['status' => Order::CANCELLED])->assertSessionHasErrors('status');
        $this->from($show)->delete(route('admin.orders.destroy', $order))->assertSessionHasErrors('order');

        $this->flushSession();
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('Доставлен');
    }

    private function order(User $user): Order
    {
        return $user->orders()->create([
            'status' => Order::PENDING, 'delivery_method' => 'courier', 'payment_method' => 'cash',
            'delivery_address' => 'Адрес заказа', 'contact_phone' => '79990001122', 'total_amount' => '2000.00',
        ]);
    }

    private function user(string $login, string $role = 'customer'): User
    {
        $user = User::create([
            'login' => $login, 'email' => strtolower($login).'@example.test', 'phone' => '79990001122',
            'first_name' => 'Иван', 'last_name' => 'Иванов', 'patronymic' => 'Иванович',
            'password' => 'TestPassword!42',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function product(): Product
    {
        $category = Category::firstOrCreate(['slug' => 'protein'], ['name' => 'Протеин']);
        $brand = Brand::firstOrCreate(['slug' => 'sportfuel'], ['name' => 'SportFuel']);

        return Product::create([
            'name' => 'Тестовый товар', 'slug' => fake()->unique()->uuid(), 'category_id' => $category->id,
            'brand_id' => $brand->id, 'stock' => 8, 'price' => '500.00',
        ]);
    }
}
