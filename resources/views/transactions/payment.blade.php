@extends('layouts.app')

@section('title', 'Pembayaran Midtrans')

@section('content')
<div class="max-w-2xl mx-auto fade-in">
    <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-2 text-gray-500 hover:text-brand-600 mb-6 transition">
        ← Kembali ke Penjualan
    </a>

    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">

        {{-- Header --}}
        <div class="text-center mb-8">
            <div class="text-5xl mb-3">🏦</div>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white">Pembayaran</h3>
            <p class="text-gray-500 text-sm mt-1">Transaksi #{{ $transaction->id }} · {{ $transaction->customer->nama }}</p>
        </div>

        {{-- Ringkasan --}}
        <div class="bg-gray-50 dark:bg-gray-700 rounded-xl p-5 mb-8">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-3">Ringkasan Pesanan</p>
            <div class="space-y-2 mb-4">
                @foreach($transaction->details as $detail)
                <div class="flex justify-between text-sm">
                    <span class="text-gray-700 dark:text-gray-300">{{ $detail->shoe->nama }} × {{ $detail->jumlah }}</span>
                    <span class="font-semibold">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                </div>
                @endforeach
            </div>
            <div class="border-t dark:border-gray-600 pt-3 flex justify-between items-center">
                <span class="font-bold text-gray-800 dark:text-white">Total</span>
                <span class="text-2xl font-extrabold text-brand-600">Rp {{ number_format($transaction->total_harga, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Tombol Pilihan --}}
        <div class="space-y-3">

            {{-- SNAP (Popup) --}}
            <button id="pay-button"
                class="w-full bg-brand-600 hover:bg-brand-700 text-white py-4 rounded-xl font-bold text-lg transition shadow-lg flex items-center justify-center gap-3">
                <span>💳</span> Bayar Sekarang (Popup)
            </button>

            {{-- Payment Page (Redirect) --}}
            <a href="{{ $paymentUrl }}" target="_blank"
                class="w-full border-2 border-brand-600 text-brand-600 hover:bg-brand-50 py-4 rounded-xl font-bold text-lg transition flex items-center justify-center gap-3">
                <span>🔗</span> Buka Halaman Pembayaran
            </a>

        </div>

        <p class="text-center text-xs text-gray-400 mt-6">
            🔒 Pembayaran diproses secara aman melalui Midtrans
        </p>
    </div>
</div>

{{-- Midtrans Snap JS --}}
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
    data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
    document.getElementById('pay-button').addEventListener('click', function () {
        snap.pay('{{ $snapToken }}', {
            onSuccess: function (result) {
                window.location.href = "{{ route('transactions.midtrans.success') }}?order_id=" + result.order_id;
            },
            onPending: function (result) {
                alert('⏳ Pembayaran pending. Silakan selesaikan pembayaran.');
            },
            onError: function (result) {
                alert('❌ Pembayaran gagal. Silakan coba lagi.');
            },
            onClose: function () {
                // User tutup popup tanpa bayar
            }
        });
    });
</script>
@endsection