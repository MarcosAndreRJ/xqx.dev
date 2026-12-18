<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar | XQX Admin</title>
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
</head>
<body class="auth-body">
    <main class="auth-card">
        <div class="auth-brand">
            <span class="brand-mark">XQX</span>
            <div class="auth-brand-text">
                <strong>Área administrativa</strong>
                <span>Acesso restrito</span>
            </div>
        </div>

        <h1>Entrar</h1>
        <p class="lead">Use o e-mail e a senha da sua conta.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status">
                <span class="alert-icon" aria-hidden="true">&#10003;</span>
                <div class="alert-body"><p>{{ session('status') }}</p></div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <span class="alert-icon" aria-hidden="true">!</span>
                <div class="alert-body"><p>{{ $errors->first() }}</p></div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="form">
            @csrf

            <label class="field">
                <span>E-mail</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>

            <label class="field">
                <span>Senha</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>

            <button type="submit" class="btn btn-primary btn-block">Entrar</button>
        </form>

        <p class="auth-foot">Acesso exclusivo para a equipe XQX.</p>
    </main>
</body>
</html>
