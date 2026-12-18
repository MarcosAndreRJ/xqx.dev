@extends('admin.layout')

@section('title', 'Novo produto')

@section('content')
    <div class="page-head">
        <div>
            <a href="{{ route('admin.products.index') }}" class="crumb">&larr; Produtos</a>
            <h1 class="page-title">Novo produto</h1>
            <p class="page-sub">Preencha os dados básicos. Prints e instaladores ficam disponíveis depois de salvar.</p>
        </div>
    </div>

    <section class="card">
        <div class="card-head">
            <div>
                <h2>Dados do produto</h2>
                <p class="card-sub">Nome, endereço, apresentação e status na página pública.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.products.store') }}" class="form">
            @csrf
            @include('admin.products._form', ['product' => null])
        </form>
    </section>
@endsection
