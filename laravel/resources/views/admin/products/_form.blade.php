{{-- Campos compartilhados entre create e edit. Espera $product (Product ou null) e é chamada dentro de um <form>. --}}
@php
    $statuses = [
        'published' => 'Publicado',
        'soon' => 'Em breve',
        'draft' => 'Rascunho',
    ];
    $colorValue = old('color', $product?->color ?? '#2563eb');
    $statusValue = old('status', $product?->status ?? 'draft');
    $descriptionValue = old('description', $product?->description ?? '');
@endphp

<div class="grid">
    <label class="field col-6">
        <span>Nome</span>
        <input type="text" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255" placeholder="Ex.: XQX Studio">
    </label>

    <label class="field col-6">
        <span>Slug (endereço da página)</span>
        <input type="text" name="slug" value="{{ old('slug', $product?->slug) }}" maxlength="255"
               placeholder="Gerado a partir do nome se ficar vazio">
        <span class="hint">Aparece na URL do produto. Use letras minúsculas, números e hífens.</span>
    </label>

    <label class="field col-12">
        <span>Tagline</span>
        <input type="text" name="tagline" value="{{ old('tagline', $product?->tagline) }}" maxlength="255"
               placeholder="Uma frase curta que resume o produto">
        <span class="hint">Exibida logo abaixo do nome na página pública.</span>
    </label>

    <div class="field col-12">
        @if (view()->exists('admin.products._editor'))
            @include('admin.products._editor', ['name' => 'description', 'value' => $descriptionValue, 'label' => 'Descrição'])
        @else
            <label for="description" class="label">Descrição</label>
            <textarea id="description" name="description" rows="12" class="input">{{ $descriptionValue }}</textarea>
            <span class="hint">Texto completo do produto exibido na página pública.</span>
        @endif
    </div>

    <div class="field col-6">
        <label for="color" class="label">Cor de destaque</label>
        <div class="color-field">
            <input type="color" id="color" name="color" value="{{ $colorValue }}"
                   data-sync="color-hex" aria-describedby="color-hint">
            <input type="text" id="color-hex" class="input hex" value="{{ strtoupper($colorValue) }}"
                   readonly tabindex="-1" aria-label="Código hexadecimal da cor">
        </div>
        <span class="hint" id="color-hint">Clique no quadrado para escolher a cor.</span>
    </div>

    <div class="field col-6">
        <label for="status" class="label">Status</label>
        <select id="status" name="status" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected($statusValue === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <span class="hint">Define como o produto aparece no site.</span>
    </div>

    <div class="card-foot col-12">
        <button type="submit" class="btn btn-primary">Salvar produto</button>
        <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">Voltar à lista</a>
    </div>
</div>
