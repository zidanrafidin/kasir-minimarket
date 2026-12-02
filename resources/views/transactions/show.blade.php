@extends('layouts.app')

@section('title', 'Struk Transaksi')

@section('content')
    <style>
        .receipt {
            max-width: 480px;
            margin: 0 auto;
            font-family: "Courier New", Courier, monospace;
            color: #000;
            background: #fff;
        }
        .receipt-divider {
            border-top: 1px dashed #000;
        }
        @media print {
            nav,
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
            }
            main.container {
                max-width: 100% !important;
                padding: 0 !important;
            }
            .receipt {
                max-width: 100%;
                border: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>

    @if (session('success'))
        <div class="alert alert-success no-print">{{ session('success') }}</div>
    @endif

    <div class="receipt card shadow-sm">
        <div class="card-body">
            <div class="text-center mb-2">
                <h5 class="mb-0 fw-bold">KASIR MINIMARKET</h5>
                <div class="small">Jl. Sukolilo No. 123</div>
            </div>

            <div class="receipt-divider my-2"></div>

            <div class="d-flex justify-content-between small">
                <span>Kode Invoice</span>
                <span>{{ $transaction->invoice_code }}</span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>Tanggal</span>
                <span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>Kasir</span>
                <span>{{ $transaction->user->name ?? '-' }}</span>
            </div>

            <div class="receipt-divider my-2"></div>

            @foreach ($transaction->details as $detail)
                <div class="mb-1">
                    <div class="small fw-semibold">{{ $detail->product->name ?? '-' }}</div>
                    <div class="d-flex justify-content-between small">
                        <span>{{ $detail->quantity }} x Rp {{ number_format($detail->price, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach

            <div class="receipt-divider my-2"></div>

            <div class="d-flex justify-content-between fw-bold">
                <span>Total Belanja</span>
                <span>Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>Uang Bayar</span>
                <span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>Kembalian</span>
                <span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
            </div>

            <div class="receipt-divider my-2"></div>

            <div class="text-center small">Terima kasih telah berbelanja</div>
        </div>
    </div>

    <div class="d-flex justify-content-center gap-2 mt-3 no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
        <a href="{{ route('transactions.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
@endsection
