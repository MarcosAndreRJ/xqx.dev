@extends('admin.layout')

@section('title', 'Painel')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Painel</h1>
            <p class="page-sub">Visão geral dos produtos e dos downloads publicados.</p>
        </div>
    </div>

    <div class="metrics">
        <div class="metric">
            <span class="metric-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 21h8M12 18v3"/></svg>
            </span>
            <div>
                <div class="metric-value">{{ $stats['products'] ?? '—' }}</div>
                <div class="metric-label">Produtos cadastrados</div>
            </div>
        </div>

        <div class="metric">
            <span class="metric-icon is-ok" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.4 2.4 4.6-5"/></svg>
            </span>
            <div>
                <div class="metric-value">{{ $stats['published'] ?? '—' }}</div>
                <div class="metric-label">Publicados no site</div>
            </div>
        </div>

        <div class="metric">
            <span class="metric-icon is-warn" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
            </span>
            <div>
                <div class="metric-value">{{ $stats['downloads'] ?? '—' }}</div>
                <div class="metric-label">Instaladores enviados</div>
            </div>
        </div>
    </div>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Atalhos</h2>
                <p class="card-sub">Tarefas mais comuns da área administrativa.</p>
            </div>
        </div>

        <div class="shortcuts">
            <a class="shortcut" href="{{ route('admin.products.index') }}">
                <span class="metric-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                </span>
                <span>
                    <strong>Gerenciar produtos</strong>
                    <span>Ordem, status, prints e instaladores</span>
                </span>
                <span class="arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="shortcut" href="{{ route('admin.products.create') }}">
                <span class="metric-icon is-ok" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span>
                    <strong>Novo produto</strong>
                    <span>Cadastrar um produto e enviar os arquivos</span>
                </span>
                <span class="arrow" aria-hidden="true">&rarr;</span>
            </a>

            <a class="shortcut" href="{{ route('admin.password.edit') }}">
                <span class="metric-icon is-warn" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
                </span>
                <span>
                    <strong>Trocar senha</strong>
                    <span>Atualize a senha da sua conta</span>
                </span>
                <span class="arrow" aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </section>
@endsection
