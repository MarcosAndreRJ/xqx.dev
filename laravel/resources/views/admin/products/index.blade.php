@extends('admin.layout')

@section('title', 'Produtos')

@section('content')
    @php
        $statusLabels = ['published' => 'Publicado', 'soon' => 'Em breve', 'draft' => 'Rascunho'];
        $statusClasses = ['published' => 'badge-published', 'soon' => 'badge-soon', 'draft' => 'badge-draft'];
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Produtos</h1>
            <p class="page-sub">Ordem de exibição, status e arquivos de cada produto do site.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Novo produto
            </a>
        </div>
    </div>

    @if ($products->isEmpty())
        <section class="card">
            <div class="empty">
                <div class="empty-icon" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 20V9"/></svg>
                </div>
                <h3>Nenhum produto cadastrado</h3>
                <p>Cadastre o primeiro produto para começar a enviar prints e instaladores.</p>
                <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Cadastrar produto</a>
            </div>
        </section>
    @else
        <section class="card card-flush">
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead>
                        <tr>
                            <th scope="col">Produto</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="num">Prints</th>
                            <th scope="col" class="num">Instaladores</th>
                            <th scope="col"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="cell-name" data-label="Produto">
                                    <div class="table-name">
                                        <span class="dot" style="background: {{ $product->color }};" aria-hidden="true"></span>
                                        <div style="min-width:0;">
                                            <a href="{{ route('admin.products.edit', $product->id) }}">{{ $product->name }}</a>
                                            <div class="slug">{{ $product->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <span class="badge {{ $statusClasses[$product->status] ?? 'badge-draft' }}">{{ $statusLabels[$product->status] ?? $product->status }}</span>
                                </td>
                                <td class="num" data-label="Prints"><span class="count-pill">{{ $product->screenshots_count }}</span></td>
                                <td class="num" data-label="Instaladores"><span class="count-pill">{{ $product->downloads_count }}</span></td>
                                <td class="cell-actions">
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('admin.products.move', $product->id) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn btn-secondary btn-sm btn-icon" title="Subir na ordem" aria-label="Subir {{ $product->name }}">&uarr;</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.products.move', $product->id) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn btn-secondary btn-sm btn-icon" title="Descer na ordem" aria-label="Descer {{ $product->name }}">&darr;</button>
                                        </form>
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-secondary btn-sm">Editar</a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                                              onsubmit="return confirm('Excluir este produto? Prints e instaladores também serão apagados. Esta ação não pode ser desfeita.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
