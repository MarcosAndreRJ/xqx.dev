@extends('admin.layout')

@section('title', 'Editar: '.$product->name)

@section('content')
    @php
        $statusLabels = ['published' => 'Publicado', 'soon' => 'Em breve', 'draft' => 'Rascunho'];
        $statusClasses = ['published' => 'badge-published', 'soon' => 'badge-soon', 'draft' => 'badge-draft'];
    @endphp

    <div class="page-head">
        <div>
            <a href="{{ route('admin.products.index') }}" class="crumb">&larr; Produtos</a>
            <h1 class="page-title">{{ $product->name }}</h1>
            <p class="page-sub">
                <span class="mono">{{ $product->slug }}</span>
                &nbsp;&middot;&nbsp;
                <span class="badge {{ $statusClasses[$product->status] ?? 'badge-draft' }}">{{ $statusLabels[$product->status] ?? $product->status }}</span>
            </p>
        </div>
        <div class="page-actions">
            <a href="#prints" class="btn btn-secondary">Prints</a>
            <a href="#instaladores" class="btn btn-secondary">Instaladores</a>
        </div>
    </div>

    {{-- Dados do produto --}}
    <section class="card">
        <div class="card-head">
            <div>
                <h2>Dados do produto</h2>
                <p class="card-sub">Informações exibidas na página pública do produto.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" class="form">
            @csrf
            @method('PUT')
            @include('admin.products._form', ['product' => $product])
        </form>
    </section>

    {{-- Prints --}}
    <section class="card" id="prints">
        <div class="card-head">
            <div>
                <h2>Prints <span class="count-pill">{{ $product->screenshots->count() }}</span></h2>
                <p class="card-sub">Imagens da galeria do produto. A ordem aqui é a ordem no site.</p>
            </div>
        </div>

        @if ($product->screenshots->isEmpty())
            <div class="empty">
                <p>Nenhum print enviado ainda.</p>
            </div>
        @else
            <div class="shots">
                @foreach ($product->screenshots as $index => $shot)
                    <article class="shot">
                        <div class="shot-thumb">
                            <img src="{{ Storage::disk('public')->url($shot->path) }}"
                                 alt="{{ $shot->caption ?? 'Print do produto' }}" loading="lazy">
                            <span class="shot-order">{{ $index + 1 }}</span>
                        </div>

                        <div class="shot-body">
                            <form method="POST" action="{{ route('admin.products.screenshots.update', [$product->id, $shot->id]) }}"
                                  class="shot-caption">
                                @csrf
                                @method('PUT')
                                <input type="text" name="caption" value="{{ $shot->caption }}" maxlength="255"
                                       placeholder="Legenda do print" aria-label="Legenda do print {{ $index + 1 }}">
                                <button type="submit" class="btn btn-secondary btn-sm">Salvar</button>
                            </form>

                            <div class="shot-actions">
                                <div class="group">
                                    <form method="POST" action="{{ route('admin.products.screenshots.move', [$product->id, $shot->id]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="btn btn-secondary btn-sm btn-icon" title="Subir" aria-label="Subir print {{ $index + 1 }}">&uarr;</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.screenshots.move', [$product->id, $shot->id]) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="btn btn-secondary btn-sm btn-icon" title="Descer" aria-label="Descer print {{ $index + 1 }}">&darr;</button>
                                    </form>
                                </div>

                                <form method="POST" action="{{ route('admin.products.screenshots.destroy', [$product->id, $shot->id]) }}"
                                      onsubmit="return confirm('Excluir este print?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div class="subsection">
            <h3 class="sub-title">Adicionar prints</h3>

            <form method="POST" action="{{ route('admin.products.screenshots.store', $product->id) }}"
                  enctype="multipart/form-data" class="form">
                @csrf
                <label class="dropzone">
                    <span class="dropzone-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                    </span>
                    <span class="dropzone-title">Arraste ou clique para escolher os prints</span>
                    <span class="hint">JPG, PNG ou WebP, até 5 MB cada. Pode escolher vários.</span>
                    <span class="dropzone-file" aria-live="polite"></span>
                    <input type="file" name="screenshots[]" multiple required accept="image/jpeg,image/png,image/webp">
                </label>

                <div class="card-foot">
                    <button type="submit" class="btn btn-primary">Enviar prints</button>
                </div>
            </form>
        </div>
    </section>

    @includeIf('admin.products._downloads', ['product' => $product])
@endsection
