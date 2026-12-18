@extends('admin.layout')

@section('title', 'Trocar senha')

@section('content')
    <div class="panel narrow">
        <h1 class="page-title">Trocar senha</h1>

        @if (auth()->user()?->must_change_password)
            <p class="muted">Por segurança, defina uma nova senha antes de continuar.</p>
        @endif

        <form method="POST" action="{{ route('admin.password.update') }}" class="form">
            @csrf

            <label class="field">
                <span>Senha atual</span>
                <input type="password" name="current_password" required autocomplete="current-password">
            </label>

            <label class="field">
                <span>Nova senha (mín. 10 caracteres)</span>
                <input type="password" name="password" required minlength="10" autocomplete="new-password">
            </label>

            <label class="field">
                <span>Confirmar nova senha</span>
                <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password">
            </label>

            <button type="submit" class="btn btn-primary">Salvar nova senha</button>
        </form>
    </div>
@endsection
