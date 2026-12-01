<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackMessage;
use Illuminate\Contracts\View\View;

class FeedbackController extends Controller
{
    public function index(): View
    {
        return view('admin.feedback', [
            'messages' => FeedbackMessage::query()->latest('id')->paginate(20),
        ]);
    }
}
