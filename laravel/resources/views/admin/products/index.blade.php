@extends('admin.layout')

@section('title', 'Produtos')

@section('content')
    @php
        $statusLabels = ['published' => 'Publicado', 'soon' => 'Em breve', 'draft' => 'Rascunho'];
    @endphp

    <style>
        .product-table { width: 100%; border-collapse: collapse; background: #fff; }
        .product-table th, .product-table td { text-align: left; padding: .6rem .7rem; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        .product-table th { font-size: .85rem; color: #6b7280; font-weight: 600; }
        .product-table td.num { text-align: center; }
        .product-actions { display: flex; gap: .35rem; align-items: center; flex-wrap: wrap; }
        .product-actions form { display: inline; margin: 0; }
        .product-actions button { cursor: pointer; }
        .swatch { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: middle; margin-right: .4rem; border: 1px solid rgba(0,0,0,.15); }
        .btn-danger { color: #b91c1c; }
    </style>

    <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
        <h1 class="page-title">Produtos</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Novo produto</a>
    </div>

    @if ($products->isEmpty())
        <div class="panel">
            <p class="muted">Nenhum produto cadastrado ainda.</p>
        </div>
    @else
        <div class="panel" style="padding:0; overflow-x:auto;">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Status</th>
                        <th class="num">Prints</th>
                        <th class="num">Instaladores</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td>
                                <span class="swatch" style="background: {{ $product->color }};"></span>
                                <a href="{{ route('admin.products.edit', $product->id) }}">{{ $product->name }}</a>
                                <div class="muted" style="font-size:.8rem;">{{ $product->slug }}</div>
                            </td>
                            <td>{{ $statusLabels[$product->status] ?? $product->status }}</td>
                            <td class="num">{{ $product->screenshots_count }}</td>
                            <td class="num">{{ $product->downloads_count }}</td>
                            <td>
                                <div class="product-actions">
                                    <form method="POST" action="{{ route('admin.products.move', $product->id) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn" title="Subir" aria-label="Subir">↑</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.move', $product->id) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn" title="Descer" aria-label="Descer">↓</button>
                                    </form>
                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn">Editar</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                                          onsubmit="return confirm('Excluir este produto? Prints e instaladores também serão apagados. Esta ação não pode ser desfeita.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
