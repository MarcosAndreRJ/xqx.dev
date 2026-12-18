@extends('admin.layout')

@section('title', 'Painel')

@section('content')
    <h1 class="page-title">Painel</h1>

    <div class="stats">
        <div class="stat-card">
            <span class="stat-label">Produtos</span>
            <strong class="stat-value">{{ $stats['products'] ?? '—' }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Publicados</span>
            <strong class="stat-value">{{ $stats['published'] ?? '—' }}</strong>
        </div>
        <div class="stat-card">
            <span class="stat-label">Downloads</span>
            <strong class="stat-value">{{ $stats['downloads'] ?? '—' }}</strong>
        </div>
    </div>
@endsection
