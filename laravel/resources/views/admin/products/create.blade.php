@extends('admin.layout')

@section('title', 'Novo produto')

@section('content')
    <div class="panel">
        <h1 class="page-title">Novo produto</h1>

        <form method="POST" action="{{ route('admin.products.store') }}" class="form">
            @csrf
            @include('admin.products._form', ['product' => null])
        </form>
    </div>
@endsection
