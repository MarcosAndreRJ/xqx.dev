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
        <div class="auth-brand">XQX</div>
        <h1>Área administrativa</h1>

        @if (session('status'))
            <div class="flash flash-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="flash flash-error" role="alert">{{ $errors->first() }}</div>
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
    </main>
</body>
</html>
