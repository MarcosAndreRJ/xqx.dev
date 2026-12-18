@extends('public.layout')

@section('title', $title)
@section('description', $description)
@section('canonical', route('products.show', $product->slug))

@section('jsonld')
<script type="application/ld+json">{!! $jsonLd !!}</script>
@endsection

@push('head')
<style>
    .shot-img{padding:0;overflow:hidden;border-style:solid;background:#fff}
    .shot-img img{display:block;width:100%;height:100%;object-fit:cover}
</style>
@endpush

@php
    $pages = \App\Http\Controllers\ProductPageController::class;
    $color = $pages::safeColor($product->color);
    $isSoon = $product->status === \App\Models\Product::STATUS_SOON;
    $hasWindows = $product->downloads->contains('platform', 'windows');
    $waQuestion = $pages::whatsappUrl('Olá! Tenho uma dúvida sobre o software '.$product->name.'.');
    $waAvise = $pages::whatsappUrl('Olá! Quero ser avisado quando o '.$product->name.' estiver disponível.');
@endphp

@section('content')
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="{{ url('/') }}">Home</a> / <a href="{{ route('products.index') }}">Softwares</a> / {{ $product->name }}</div>
    <div class="prod-ico" style="background: {{ $color }}">{{ mb_substr($product->name, 0, 1) }}</div>
    <h1>{{ $product->name }}</h1>
    @if ($product->tagline)
        <p>{{ $product->tagline }}</p>
    @endif
</div></section>

<section class="sec"><div class="container"><div class="prod"><div>
    <div class="panel">
        <h2 style="font-size:1.5rem">Sobre o {{ $product->name }}</h2>
        @if ($product->tagline)
            <p class="lead">{{ $product->tagline }}</p>
        @endif
        <div class="prose">
        @if (filled($product->description_html))
            {!! $product->description_html !!}
        @else
            <p>Descrição completa em breve.</p>
        @endif
        </div>
        <p style="margin-top:32px"><a class="btn btn-wa" href="{{ $waQuestion }}" target="_blank" rel="noopener">{!! $pages::icon('wa') !!} Tirar dúvidas no WhatsApp</a></p>
    </div>

    @if ($product->screenshots->isNotEmpty())
        <div class="panel" style="margin-top:22px">
            <h2 style="font-size:1.5rem">Telas do programa</h2>
            <div class="shots">
                @foreach ($product->screenshots as $shot)
                    <figure class="shot shot-img" style="margin:0">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($shot->path) }}" alt="{{ $shot->caption ?: 'Tela do '.$product->name }}" loading="lazy">
                    </figure>
                @endforeach
            </div>
        </div>
    @endif
</div>

<aside>
    <div class="panel dl">
        <h3>Download</h3>
        @if ($isSoon)
            <p><span class="tag soon">Em breve</span></p>
            <p>Este software ainda não está disponível para download. Deixe o seu contato e avisamos você assim que sair.</p>
            <a class="btn btn-wa btn-lg btn-block" href="{{ $waAvise }}" target="_blank" rel="noopener">{!! $pages::icon('wa') !!} Avise-me</a>
        @elseif ($product->downloads->isEmpty())
            <p>Nenhum instalador disponível no momento.</p>
            <a class="btn btn-wa btn-lg btn-block" href="{{ $waAvise }}" target="_blank" rel="noopener">{!! $pages::icon('wa') !!} Pedir o link no WhatsApp</a>
        @else
            @foreach ($product->downloads as $download)
                @php
                    [$platformLabel, $buttonLabel] = $pages::platform($download->platform);
                @endphp
                <a class="btn btn-primary btn-lg btn-block" href="{{ route('download.file', [$product, $download]) }}" download>{!! $pages::icon('dl') !!} {{ $buttonLabel }}</a>
                <ul style="margin-top:14px">
                    <li><span>Plataforma</span>{{ $platformLabel }}</li>
                    <li><span>Versão</span>{{ $download->version ?: '-' }}</li>
                    <li><span>Tamanho</span>{{ $download->size_human }}</li>
                </ul>
            @endforeach
            @if ($hasWindows)
                <p class="note">O Windows pode exibir o aviso do SmartScreen, pois o instalador ainda não possui assinatura de editor. Clique em “Mais informações” e “Executar assim mesmo”.</p>
            @endif
        @endif
    </div>
</aside>
</div></div></section>

@if ($others->isNotEmpty())
    <section class="sec alt"><div class="container">
        <div class="sec-head"><h2>Outros softwares XQX</h2></div>
        <div class="soft">
            @foreach ($others as $other)
                @include('public.card', ['product' => $other])
            @endforeach
        </div>
    </div></section>
@endif
@endsection
