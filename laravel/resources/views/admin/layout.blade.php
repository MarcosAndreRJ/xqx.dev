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

    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('admin.dashboard') }}" class="brand" aria-label="XQX, painel administrativo">
                <span class="brand-mark">XQX</span>
                <span class="brand-sub">Administração</span>
            </a>

            <nav class="nav" aria-label="Menu administrativo">
                <a href="{{ route('admin.dashboard') }}"
                   class="nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                   @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Painel</a>
                @if ($productsUrl)
                    <a href="{{ $productsUrl }}"
                       class="nav-link {{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}"
                       @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>Produtos</a>
                @else
                    <span class="nav-disabled">Produtos</span>
                @endif
            </nav>

            <div class="topbar-end">
                @if ($user)
                    <span class="topbar-user">{{ $user->name }}</span>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">Sair</button>
                </form>
            </div>
        </div>
    </header>

    <main class="page">
        <div class="stack">
            @if (session('status'))
                <div class="alert alert-success" role="status">
                    <span class="alert-icon" aria-hidden="true">&#10003;</span>
                    <div class="alert-body"><p>{{ session('status') }}</p></div>
                    <button type="button" class="alert-close" aria-label="Fechar aviso" onclick="this.closest('.alert').remove()">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <div class="alert-body"><p>{{ session('error') }}</p></div>
                    <button type="button" class="alert-close" aria-label="Fechar aviso" onclick="this.closest('.alert').remove()">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <span class="alert-icon" aria-hidden="true">!</span>
                    <div class="alert-body">
                        <ul>
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="alert-close" aria-label="Fechar aviso" onclick="this.closest('.alert').remove()">&times;</button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        (function () {
            // Input de arquivo dentro de .dropzone: mostra o(s) nome(s) e destaca ao arrastar.
            document.querySelectorAll('.dropzone input[type="file"]').forEach(function (input) {
                var zone = input.closest('.dropzone');
                var label = zone.querySelector('.dropzone-file');

                function show() {
                    if (!label) { return; }
                    var n = input.files ? input.files.length : 0;
                    label.textContent = n === 0 ? '' : (n === 1 ? input.files[0].name : n + ' arquivos selecionados');
                }

                input.addEventListener('change', show);

                ['dragenter', 'dragover'].forEach(function (type) {
                    zone.addEventListener(type, function (event) {
                        event.preventDefault();
                        zone.classList.add('is-dragover');
                    });
                });

                ['dragleave', 'dragend'].forEach(function (type) {
                    zone.addEventListener(type, function () { zone.classList.remove('is-dragover'); });
                });

                zone.addEventListener('drop', function (event) {
                    event.preventDefault();
                    zone.classList.remove('is-dragover');
                    if (event.dataTransfer && event.dataTransfer.files.length) {
                        input.files = event.dataTransfer.files;
                        input.dispatchEvent(new Event('change'));
                    }
                });
            });

            // Swatch de cor: espelha o valor escolhido no campo hex ao lado.
            document.querySelectorAll('input[type="color"][data-sync]').forEach(function (picker) {
                var target = document.getElementById(picker.getAttribute('data-sync'));
                if (!target) { return; }
                picker.addEventListener('input', function () { target.value = picker.value.toUpperCase(); });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
