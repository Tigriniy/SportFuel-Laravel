<?php

namespace App\Http\Controllers;

use App\Models\FeedbackMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $phone = $request->input('phone');

        if (is_string($phone)) {
            $request->merge(['phone' => str_replace([' ', '(', ')', '-'], '', $phone)]);
        }

        $data = $request->validateWithBag('feedback', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'regex:/\A\+?[0-9]{10,15}\z/'],
            'message' => ['required', 'string', 'max:4000'],
        ], [
            'name.required' => 'Укажи имя.',
            'name.max' => 'Имя должно быть не длиннее 120 символов.',
            'email.*' => 'Укажи корректный email длиной до 254 символов.',
            'phone.*' => 'Введи номер телефона с 10–15 цифрами или оставь поле пустым.',
            'message.required' => 'Напиши сообщение.',
            'message.max' => 'Сообщение должно быть не длиннее 4000 символов.',
        ]);

        FeedbackMessage::create($data + ['user_id' => $request->user()?->id]);

        return redirect()->to(route('contacts').'#contact_form')
            ->with('feedback_status', 'Сообщение отправлено. Спасибо за обратную связь!');
    }
}
