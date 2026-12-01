@extends('admin.layout')
@section('title', 'Пользователи')

@section('content')
    @forelse ($users as $user)
        <article class="editor">
            <h2>{{ $user->last_name }} {{ $user->first_name }} {{ $user->patronymic }}</h2>
            <p>{{ $user->login }} · {{ $user->email }}</p>

            @if ($user->id === auth()->id())
                <p>{{ $roles[$user->role] ?? $user->role }} · Твоя учётная запись</p>
            @else
                <form method="POST" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PATCH')

                    <p>
                        <label for="role-{{ $user->id }}">Роль</label>
                        <select id="role-{{ $user->id }}" name="role" required>
                            @foreach ($roles as $role => $label)
                                <option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </p>

                    <p>
                        <label for="access-{{ $user->id }}">Доступ</label>
                        <select id="access-{{ $user->id }}" name="is_blocked" required>
                            <option value="0" @selected(! $user->is_blocked)>Активен</option>
                            <option value="1" @selected($user->is_blocked)>Заблокирован</option>
                        </select>
                    </p>

                    <button class="button" type="submit">Сохранить</button>
                </form>
            @endif
        </article>
    @empty
        <p>Пользователей пока нет.</p>
    @endforelse

    <x-catalog-pagination :items="$users" />
@endsection
