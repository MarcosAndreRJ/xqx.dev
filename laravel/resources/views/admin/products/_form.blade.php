{{-- Campos compartilhados entre create e edit. Espera $product (Product ou null) e é chamada dentro de um <form>. --}}
@php
    $statuses = [
        'published' => 'Publicado',
        'soon' => 'Em breve',
        'draft' => 'Rascunho',
    ];
@endphp

<label class="field">
    <span>Nome</span>
    <input type="text" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255">
</label>

<label class="field">
    <span>Slug (endereço da página)</span>
    <input type="text" name="slug" value="{{ old('slug', $product?->slug) }}" maxlength="255"
           placeholder="Gerado a partir do nome se ficar vazio">
</label>

<label class="field">
    <span>Tagline</span>
    <input type="text" name="tagline" value="{{ old('tagline', $product?->tagline) }}" maxlength="255">
</label>

<label class="field">
    <span>Descrição</span>
    <textarea name="description" rows="16">{{ old('description', $product?->description) }}</textarea>
</label>

<div style="display:flex; gap:1.5rem; flex-wrap:wrap;">
    <label class="field" style="max-width:12rem;">
        <span>Cor</span>
        <input type="color" name="color" value="{{ old('color', $product?->color ?? '#2563eb') }}">
    </label>

    <label class="field" style="max-width:16rem;">
        <span>Status</span>
        <select name="status" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $product?->status ?? 'draft') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
</div>

<button type="submit" class="btn btn-primary">Salvar produto</button>
<a href="{{ route('admin.products.index') }}" class="btn">Voltar à lista</a>
