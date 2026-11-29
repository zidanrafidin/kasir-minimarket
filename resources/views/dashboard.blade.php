@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Dashboard</h4>
        <a href="{{ route('transactions.create') }}" class="btn btn-primary">Buka Kasir</a>
    </div>

    <div class="alert alert-primary">
        Halo, <strong>{{ Auth::user()->name }}</strong>. Selamat bekerja di Kasir Minimarket.
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Produk</div>
                    <div class="fs-3 fw-bold">{{ $totalProducts }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Transaksi Hari Ini</div>
                    <div class="fs-3 fw-bold">{{ $todayTransactions }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Pendapatan Hari Ini</div>
                    <div class="fs-3 fw-bold">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
