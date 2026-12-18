<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{!! $__env->yieldContent('title', 'XQX Tech Solutions') !!}</title>
<meta name="description" content="{!! $__env->yieldContent('description', 'Softwares e soluções digitais da XQX Tech Solutions. Tecnologia que vende.') !!}">
<link rel="canonical" href="{{ $__env->yieldContent('canonical', url()->current()) }}">
<meta name="theme-color" content="#1747d6">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="XQX Tech Solutions">
<meta property="og:title" content="{!! $__env->yieldContent('title', 'XQX Tech Solutions') !!}">
<meta property="og:description" content="{!! $__env->yieldContent('description', 'Softwares e soluções digitais da XQX Tech Solutions. Tecnologia que vende.') !!}">
<meta property="og:url" content="{{ $__env->yieldContent('canonical', url()->current()) }}">
<meta property="og:image" content="{{ asset('assets/img/xqx-og.png') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
<link rel="stylesheet" href="{{ asset('assets/css/xqx.css') }}?v=2">
@yield('jsonld')
@stack('head')
</head>
<body>
@php
    $waHome = \App\Http\Controllers\ProductPageController::whatsappUrl('Olá! Vim pelo site da XQX e gostaria de mais informações.');
    $footerProducts = \App\Models\Product::query()->published()->orderBy('sort_order')->limit(6)->get(['slug', 'name']);
@endphp
<header class="hdr"><div class="container">
    <a class="logo" href="{{ url('/') }}" aria-label="XQX Tech Solutions"><img src="{{ asset('assets/img/logo.png') }}" alt="XQX Tech Solutions" width="184" height="46"></a>
    <button class="burger" aria-label="Abrir menu" onclick="document.getElementById('nav').classList.toggle('open')"><span></span><span></span><span></span></button>
    <nav class="nav" id="nav">
        <a href="{{ route('products.index') }}">Softwares</a>
        <a href="{{ url('/') }}#servicos">Serviços</a>
        <a href="{{ url('/') }}#planos">Planos</a>
        <a href="{{ url('/') }}#faq">Dúvidas</a>
        <a href="{{ url('/') }}#contato">Contato</a>
        <a class="btn btn-wa" href="{{ $waHome }}" target="_blank" rel="noopener">{!! \App\Http\Controllers\ProductPageController::icon('wa') !!} Fale no WhatsApp</a>
    </nav>
</div></header>

@yield('content')

<footer class="ftr"><div class="container"><div class="cols">
    <div>
        <a class="logo" href="{{ url('/') }}"><img src="{{ asset('assets/img/logo.png') }}" alt="XQX Tech Solutions" style="background:#fff;padding:6px 12px;border-radius:10px"></a>
        <p><strong style="color:#fff">Tecnologia que vende.</strong><br>Sites, softwares e soluções digitais para o seu negócio crescer. Rio de Janeiro - RJ.</p>
    </div>
    <div>
        <h4>Softwares</h4>
        <ul>
            @foreach ($footerProducts as $footerProduct)
                <li><a href="{{ route('products.show', $footerProduct->slug) }}">{{ $footerProduct->name }}</a></li>
            @endforeach
            <li><a href="{{ route('products.index') }}">Ver todos</a></li>
        </ul>
    </div>
    <div>
        <h4>Plataformas</h4>
        <ul>
            <li><a href="https://wamenu.com.br">WaMenu</a></li>
            <li><a href="https://smartkonta.com.br">SmartKonta</a></li>
            <li><a href="https://devhacks.xqx.com.br">DevHacks</a></li>
        </ul>
    </div>
    <div>
        <h4>Fale conosco</h4>
        <ul>
            <li><a href="{{ $waHome }}" target="_blank" rel="noopener">WhatsApp (81) 7916-3315</a></li>
            <li><a href="{{ url('/') }}#contato">Página de contato</a></li>
            <li>Rio de Janeiro - RJ</li>
        </ul>
    </div>
</div>
<div class="copy"><span>© {{ date('Y') }} XQX Tech Solutions. Todos os direitos reservados.</span><span>Feito no Brasil</span></div>
</div></footer>

<a class="wa-float" href="{{ $waHome }}" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">{!! \App\Http\Controllers\ProductPageController::icon('wa') !!}</a>
</body>
</html>
