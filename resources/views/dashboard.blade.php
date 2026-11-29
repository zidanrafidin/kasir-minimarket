@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="card-title">Selamat Datang</h3>
            <p class="card-text mb-0">Halo, <strong>{{ Auth::user()->name }}</strong>. Selamat bekerja di Kasir Minimarket.</p>
        </div>
    </div>
@endsection
