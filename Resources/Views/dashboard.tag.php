@extends('layouts.app')

@section('title')
    Dashboard - NanoCore
@endsection

@section('content')
    <h2>Panel de Control</h2>
    <p>Bienvenido al dashboard de tu aplicación.</p>
    
    <div class="stats">
        <div class="stat-card">
            <h3>Usuarios</h3>
            <p>{{ $userCount }}</p>
        </div>
        <div class="stat-card">
            <h3>Visitas</h3>
            <p>{{ $visitCount }}</p>
        </div>
    </div>
    
    @if($showNotifications)
        <div class="notifications">
            <h3>Notificaciones</h3>
            <ul>
                @foreach($notifications as $notification)
                    <li>{{ $notification }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
