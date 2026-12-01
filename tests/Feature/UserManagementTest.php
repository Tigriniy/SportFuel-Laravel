<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_administrator_can_list_users_and_change_access(): void
    {
        $customer = $this->user('Customer');
        $manager = $this->user('Manager', 'manager');
        $admin = $this->user('Admin', 'admin');
        $index = route('admin.users.index');
        $update = route('admin.users.update', $customer);
        $data = ['role' => 'manager', 'is_blocked' => '0'];

        $this->get($index)->assertRedirect(route('login'));
        $this->actingAs($customer)->get($index)->assertForbidden();
        $this->patch($update, $data)->assertForbidden();
        $this->flushSession();
        $this->actingAs($manager)->get($index)->assertForbidden();
        $this->patch($update, $data)->assertForbidden();
        $this->assertSame('user', $customer->fresh()->role);

        $this->flushSession();
        $this->actingAs($admin)->get($index)->assertOk()->assertSee('Customer')->assertSee($update);
        $this->from($index)->patch($update, ['role' => 'unknown', 'is_blocked' => '2'])
            ->assertSessionHasErrors(['role', 'is_blocked']);
        $this->from($index)->patch($update, $data + ['email' => 'other@example.test'])
            ->assertRedirect($index)->assertSessionHasNoErrors();

        $this->assertSame('manager', $customer->fresh()->role);
        $this->assertSame($customer->email, $customer->fresh()->email);
        $this->patch(route('admin.users.update', $admin), ['role' => 'user', 'is_blocked' => '1'])
            ->assertForbidden();
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertFalse($admin->fresh()->is_blocked);
    }

    public function test_an_administrator_can_block_and_unblock_an_account(): void
    {
        $customer = $this->user('Customer');
        $admin = $this->user('Admin', 'admin');
        $update = route('admin.users.update', $customer);
        $this->actingAs($admin);

        $this->patch($update, ['role' => 'user', 'is_blocked' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($customer->fresh()->is_blocked);
        $this->patch($update, ['role' => 'user', 'is_blocked' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($customer->fresh()->is_blocked);
    }

    public function test_a_blocked_user_loses_the_open_session_and_cannot_sign_in(): void
    {
        $customer = $this->user('Customer');
        $credentials = ['login' => $customer->login, 'password' => 'TestPassword!42'];
        $this->post(route('login.store'), $credentials)->assertRedirect(route('profile'));
        $this->get(route('profile'))->assertOk();

        User::query()->whereKey($customer->id)->update(['is_blocked' => true]);
        Auth::forgetGuards();

        $this->get(route('profile'))->assertForbidden();
        $this->assertGuest();
        $this->post(route('login.store'), $credentials)->assertSessionHasErrors('login');

        User::query()->whereKey($customer->id)->update(['is_blocked' => false]);
        $this->get(route('profile'))->assertRedirect(route('login'));
        $this->post(route('login.store'), $credentials)->assertRedirect(route('profile'));
    }

    private function user(string $login, string $role = 'user'): User
    {
        $user = User::create([
            'login' => $login, 'email' => strtolower($login).'@example.test', 'phone' => '79990001122',
            'first_name' => 'Иван', 'last_name' => 'Иванов', 'patronymic' => 'Иванович',
            'password' => 'TestPassword!42',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}
