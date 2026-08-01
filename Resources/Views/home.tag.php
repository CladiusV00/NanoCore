@extends('layouts.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <h1>Bienvenido, {{ $name }}!</h1>

    @if($isAdmin)
        <p>Eres un administrador.</p>
    @else
        <p>Eres un usuario regular.</p>
    @endif

    <h2>Lista de elementos:</h2>
    <ul>
    @foreach($items as $item)
        <li>{{ $item }}</li>
    @endforeach
    </ul>

    <p>HTML sin escapar: {!! $htmlContent !!}</p>
@endsection
