@extends('public.layout')

@section('title', 'Softwares para download | XQX Tech Solutions')
@section('description', 'Baixe os softwares da XQX Tech Solutions para Windows, Android e Linux. Instaladores oficiais.')
@section('canonical', route('products.index'))

@php
    $pages = \App\Http\Controllers\ProductPageController::class;
    $waCustom = $pages::whatsappUrl('Olá! Gostaria de um orçamento de software sob medida.');
@endphp

@section('content')
<section class="page-head"><div class="container">
    <div class="crumbs"><a href="{{ url('/') }}">Home</a> / Softwares</div>
    <h1>Softwares para download</h1>
    <p>Instaladores oficiais da XQX Tech Solutions. Escolha, baixe e comece a usar.</p>
</div></section>

<section class="sec"><div class="container">
    @if ($products->isEmpty())
        <p class="lead center">Nenhum software publicado no momento.</p>
    @else
        <div class="soft">
            @foreach ($products as $product)
                @include('public.card', ['product' => $product])
            @endforeach
        </div>
    @endif

    <div class="cta-band" style="margin-top:60px">
        <h2>Precisa de algo sob medida?</h2>
        <p>Desenvolvemos o software ou sistema ideal para o seu negócio.</p>
        <a class="btn btn-wa btn-lg" href="{{ $waCustom }}" target="_blank" rel="noopener">{!! $pages::icon('wa') !!} Pedir orçamento</a>
    </div>
</div></section>
@endsection
