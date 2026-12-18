@extends('admin.layout')

@section('title', 'Editar: '.$product->name)

@section('content')
    <h1 class="page-title">Editar produto</h1>

    <div class="panel">
        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" class="form">
            @csrf
            @method('PUT')
            @include('admin.products._form', ['product' => $product])
        </form>
    </div>

    <div class="panel">
        <h2 class="page-title" style="font-size:1.15rem;">Prints ({{ $product->screenshots->count() }})</h2>

        @if ($product->screenshots->isEmpty())
            <p class="muted">Nenhum print enviado.</p>
        @else
            <ul style="list-style:none; padding:0; margin:0 0 1.25rem;">
                @foreach ($product->screenshots as $shot)
                    <li style="display:flex; gap:1rem; align-items:flex-start; padding:.75rem 0; border-bottom:1px solid #e5e7eb; flex-wrap:wrap;">
                        <img src="{{ Storage::disk('public')->url($shot->path) }}" alt="{{ $shot->caption ?? 'Print do produto' }}"
                             loading="lazy" style="width:160px; height:auto; border-radius:4px; border:1px solid #e5e7eb;">

                        <div style="flex:1; min-width:16rem;">
                            <form method="POST" action="{{ route('admin.products.screenshots.update', [$product->id, $shot->id]) }}"
                                  style="display:flex; gap:.5rem; flex-wrap:wrap;">
                                @csrf
                                @method('PUT')
                                <input type="text" name="caption" value="{{ $shot->caption }}" maxlength="255"
                                       placeholder="Legenda" style="flex:1; min-width:12rem;">
                                <button type="submit" class="btn">Salvar legenda</button>
                            </form>
                        </div>

                        <div style="display:flex; gap:.35rem; align-items:center;">
                            <form method="POST" action="{{ route('admin.products.screenshots.move', [$product->id, $shot->id]) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="btn" title="Subir" aria-label="Subir print">↑</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.screenshots.move', [$product->id, $shot->id]) }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="btn" title="Descer" aria-label="Descer print">↓</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.screenshots.destroy', [$product->id, $shot->id]) }}" style="margin:0;"
                                  onsubmit="return confirm('Excluir este print?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn" style="color:#b91c1c;">Excluir</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('admin.products.screenshots.store', $product->id) }}"
              enctype="multipart/form-data" class="form">
            @csrf
            <label class="field">
                <span>Enviar prints (JPG, PNG ou WebP, até 5 MB cada)</span>
                <input type="file" name="screenshots[]" multiple required accept="image/jpeg,image/png,image/webp">
            </label>
            <button type="submit" class="btn btn-primary">Enviar prints</button>
        </form>
    </div>

    @includeIf('admin.products._downloads', ['product' => $product])
@endsection
