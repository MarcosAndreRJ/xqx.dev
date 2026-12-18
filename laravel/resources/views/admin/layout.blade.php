<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | XQX</title>
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}">
</head>
<body class="admin-body">
    @php
        $user = auth()->user();
        $productsUrl = Route::has('admin.products.index') ? route('admin.products.index') : null;
    @endphp

    <header class="admin-header">
        <div class="admin-header-inner">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">XQX</a>

            <nav class="admin-nav" aria-label="Menu administrativo">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Painel</a>
                @if ($productsUrl)
                    <a href="{{ $productsUrl }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">Produtos</a>
                @else
                    <span class="nav-disabled">Produtos</span>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}" class="nav-form">
                    @csrf
                    <button type="submit" class="nav-link-button">Sair</button>
                </form>
            </nav>

            @if ($user)
                <div class="admin-user">{{ $user->name }}</div>
            @endif
        </div>
    </header>

    <main class="admin-main">
        @if (session('status'))
            <div class="flash flash-success" role="status">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="flash flash-error" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="flash flash-error" role="alert">
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
