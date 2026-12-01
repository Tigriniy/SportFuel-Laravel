<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::query()->latest('id')->paginate(20),
            'roles' => User::ROLES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $adminId = $request->user()->id;
        abort_if($adminId === $user->id, 403, 'Свой доступ изменить нельзя.');

        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
            'is_blocked' => ['required', 'boolean'],
        ], [
            'role.*' => 'Выбери роль из списка.',
            'is_blocked.*' => 'Выбери состояние учётной записи.',
        ]);

        DB::transaction(function () use ($adminId, $user, $data): void {
            $accounts = User::query()->whereKey([$adminId, $user->id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $admin = $accounts->get($adminId);
            abort_if($admin === null, 403);
            Gate::forUser($admin)->authorize('manage-users');

            $account = $accounts->get($user->id);
            abort_if($account === null, 404);
            $account->forceFill($data)->save();
        }, 3);

        return back()->with('status', 'Доступ пользователя обновлён.');
    }
}
