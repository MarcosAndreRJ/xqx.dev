{{--
    Editor visual de texto formatado (sem dependências externas).
    Uso: @include('admin.products._editor', ['name' => 'description', 'value' => old('description', $product->description ?? ''), 'label' => 'Descrição'])
    Sem JavaScript, o textarea aparece e funciona como campo HTML simples.
--}}
@php
    $raw = (string) ($value ?? '');
    $hasTags = preg_match('/<\/?[a-z][^>]*>/i', $raw) === 1;
    // Conteúdo inicial: HTML sanitizado, ou texto legado convertido em parágrafos.
    $initial = $hasTags
        ? \App\Support\HtmlSanitizer::clean($raw)
        : collect(preg_split('/\R\s*\R/', trim($raw)) ?: [])
            ->filter(fn ($paragraph) => trim($paragraph) !== '')
            ->map(fn ($paragraph) => '<p>'.nl2br(e($paragraph)).'</p>')
            ->implode("\n");
    $fieldLabel = $label ?? 'Descrição';
@endphp

@once
    <link rel="stylesheet" href="{{ asset('assets/admin/editor.css') }}">
    <script src="{{ asset('assets/admin/editor.js') }}" defer></script>
@endonce

<div class="xe" data-xe>
    @if (! empty($label ?? null))
        <div class="xe-label">{{ $label }}</div>
    @endif

    <div class="xe-ui">
        <div class="xe-toolbar" role="toolbar" aria-label="Formatação do texto">
            <button type="button" class="xe-btn" data-cmd="bold" title="Negrito (Ctrl+B)" aria-label="Negrito"><b>B</b></button>
            <button type="button" class="xe-btn" data-cmd="italic" title="Itálico (Ctrl+I)" aria-label="Itálico"><i>I</i></button>
            <button type="button" class="xe-btn" data-cmd="underline" title="Sublinhado (Ctrl+U)" aria-label="Sublinhado"><u>S</u></button>
            <span class="xe-sep" aria-hidden="true"></span>
            <button type="button" class="xe-btn" data-cmd="h2" title="Título" aria-label="Título (h2)">H2</button>
            <button type="button" class="xe-btn" data-cmd="h3" title="Subtítulo" aria-label="Subtítulo (h3)">H3</button>
            <button type="button" class="xe-btn" data-cmd="p" title="Parágrafo" aria-label="Parágrafo">&para;</button>
            <span class="xe-sep" aria-hidden="true"></span>
            <button type="button" class="xe-btn" data-cmd="ul" title="Lista" aria-label="Lista">&bull; Lista</button>
            <button type="button" class="xe-btn" data-cmd="ol" title="Lista numerada" aria-label="Lista numerada">1. Lista</button>
            <button type="button" class="xe-btn" data-cmd="quote" title="Citação" aria-label="Citação">&ldquo; &rdquo;</button>
            <span class="xe-sep" aria-hidden="true"></span>
            <button type="button" class="xe-btn" data-cmd="link" title="Link (Ctrl+K)" aria-label="Link">Link</button>
            <button type="button" class="xe-btn" data-cmd="clear" title="Remover formatação" aria-label="Remover formatação">Tx</button>
            <span class="xe-sep" aria-hidden="true"></span>
            <button type="button" class="xe-btn" data-cmd="undo" title="Desfazer (Ctrl+Z)" aria-label="Desfazer">&#8630;</button>
            <button type="button" class="xe-btn" data-cmd="redo" title="Refazer (Ctrl+Y)" aria-label="Refazer">&#8631;</button>
            <span class="xe-sep" aria-hidden="true"></span>
            <button type="button" class="xe-btn" data-cmd="source" title="Alternar para código-fonte (HTML)" aria-label="Código-fonte" aria-pressed="false">&lt;/&gt;</button>
        </div>

        <div class="xe-area" contenteditable="true" role="textbox" aria-multiline="true"
             aria-label="{{ $fieldLabel }}" data-placeholder="Escreva o texto de divulgação do produto..."
             data-xe-area></div>

        <div class="xe-foot">
            <span data-xe-count>0 caracteres</span>
            <span>Atalhos: Ctrl+B, Ctrl+I, Ctrl+U, Ctrl+K</span>
        </div>
    </div>

    <textarea class="xe-source" name="{{ $name }}" rows="16" data-xe-source
              aria-label="{{ $fieldLabel }} (HTML)">{{ $initial }}</textarea>
</div>
