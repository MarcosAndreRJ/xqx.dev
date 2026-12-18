{{-- Card de software (mesma estrutura de card_sw() do site estático). Espera $product. --}}
@php
    $pages = \App\Http\Controllers\ProductPageController::class;

    $color = $pages::safeColor($product->color);
    $isSoon = $product->status === \App\Models\Product::STATUS_SOON;
    $first = $product->downloads->first();
    $hasDownload = ! $isSoon && $first !== null;

    if ($hasDownload) {
        [$platformLabel] = $pages::platform($first->platform);
        $meta = $platformLabel.($first->version ? ' · v'.$first->version : '').' · '.$first->size_human;
    } else {
        $meta = $isSoon ? 'Download em breve' : '';
    }
@endphp
<article class="sw">
    <div class="top">
        <div class="av" style="background: {{ $color }}">{{ mb_substr($product->name, 0, 1) }}</div>
        <div>
            <h3>{{ $product->name }}</h3>
            <div class="meta">{{ $meta }}</div>
        </div>
    </div>
    <p>{{ $product->tagline }}</p>
    <div style="margin-bottom:12px">
        @if ($isSoon)
            <span class="tag soon">Em breve</span>
        @else
            <span class="tag ok">Disponível</span>
        @endif
    </div>
    <div class="acts">
        @if ($hasDownload)
            <a class="btn btn-primary" href="{{ route('download.file', [$product, $first]) }}" download>{!! $pages::icon('dl') !!} Baixar</a>
            <a class="btn btn-line" href="{{ route('products.show', $product->slug) }}">Detalhes</a>
        @elseif ($isSoon)
            <a class="btn btn-line" href="{{ route('products.show', $product->slug) }}">Detalhes</a>
            <a class="btn btn-wa" href="{{ $pages::whatsappUrl('Olá! Quero ser avisado quando o '.$product->name.' estiver disponível para download.') }}" target="_blank" rel="noopener">Avise-me</a>
        @else
            <a class="btn btn-line" href="{{ route('products.show', $product->slug) }}">Detalhes</a>
        @endif
    </div>
</article>
