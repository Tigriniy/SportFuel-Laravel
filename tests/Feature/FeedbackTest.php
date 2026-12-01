<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_send_feedback_and_invalid_inputs_are_rejected(): void
    {
        $contacts = route('contacts');
        $post = route('feedback.store');
        $this->get($contacts)->assertOk()->assertSee($post);
        $invalid = $this->from($contacts)->post($post, [
            'name' => ['Клиент'], 'email' => 'bad', 'phone' => '0',
        ])->assertRedirect($contacts)->assertSessionHasErrorsIn('feedback', ['name', 'email', 'phone', 'message']);
        $this->withCookie(config('session.cookie'), $invalid->getCookie(config('session.cookie'))->getValue())
            ->get($contacts)->assertOk()->assertSee('Напиши сообщение.');
        $this->assertDatabaseCount('feedback_messages', 0);

        $this->post($post, $this->message() + ['user_id' => 999])
            ->assertRedirect($contacts.'#contact_form')->assertSessionHas('feedback_status');

        $this->assertDatabaseHas('feedback_messages', [
            'user_id' => null, 'email' => 'sender@example.test', 'phone' => '+79990001122',
            'message' => '<b>Тестовое сообщение</b>',
        ]);
    }

    public function test_the_inbox_is_available_to_staff_and_shows_escaped_messages(): void
    {
        $buyer = $this->user('Buyer');
        $manager = $this->user('Manager', 'manager');
        $admin = $this->user('Admin', 'admin');
        $url = route('admin.feedback.index');

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($buyer)->get($url)->assertForbidden();
        $this->post(route('feedback.store'), array_replace($this->message(), ['phone' => '']) + ['user_id' => $admin->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('feedback_messages', ['user_id' => $buyer->id, 'phone' => null]);

        $this->flushSession();
        $this->actingAs($manager)->get($url)->assertOk()->assertSee('sender@example.test')
            ->assertSee('<b>Тестовое сообщение</b>')->assertDontSee('<b>Тестовое сообщение</b>', false);
        $this->flushSession();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Тестовое сообщение');
    }

    private function message(): array
    {
        return [
            'name' => 'Тестовый покупатель', 'email' => 'sender@example.test',
            'phone' => '+7 (999) 000-11-22', 'message' => '<b>Тестовое сообщение</b>',
        ];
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
