@extends('layouts.app')

@section('content')
<div class="fade-in">

    {{-- HEADER --}}
    <div class="mb-8">
        <h2 class="text-3xl font-bold text-gray-900">📈 Laporan Penjualan</h2>
        <p class="text-gray-500 mt-1">Ringkasan penjualan, produk terlaris, dan keuntungan toko</p>
    </div>

    {{-- FILTER --}}
    <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap gap-3 mb-8 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase">Periode</label>
            <select name="periode" onchange="this.form.submit()"
                class="px-4 py-2 border border-gray-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-brand-500 bg-white shadow-sm">
                <option value="harian"  {{ $periode === 'harian'  ? 'selected' : '' }}>Harian</option>
                <option value="bulanan" {{ $periode === 'bulanan' ? 'selected' : '' }}>Bulanan</option>
                <option value="semua"   {{ $periode === 'semua'   ? 'selected' : '' }}>Semua Waktu</option>
            </select>
        </div>

        @if($periode === 'harian')
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase">Tanggal</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}"
                class="px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 bg-white shadow-sm">
        </div>
        @elseif($periode === 'bulanan')
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1 uppercase">Bulan</label>
            <input type="month" name="bulan" value="{{ $bulan }}"
                class="px-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 bg-white shadow-sm">
        </div>
        @endif

        <button type="submit"
            class="px-5 py-2 bg-brand-600 text-white rounded-xl text-sm font-semibold hover:bg-brand-800 transition shadow">
            🔍 Tampilkan
        </button>

        <a href="{{ route('laporan.export-pdf', request()->query()) }}"
            class="px-5 py-2 bg-red-600 text-white rounded-xl text-sm font-semibold hover:bg-red-700 transition shadow">
            📄 Export PDF
        </a>
    </form>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Total Transaksi</p>
            <p class="text-3xl font-extrabold text-brand-600">{{ $totalTransaksi }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Total Pendapatan</p>
            <p class="text-2xl font-extrabold text-green-600">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Total Item Terjual</p>
            <p class="text-3xl font-extrabold text-blue-600">{{ $totalItem }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Rata-rata / Transaksi</p>
            <p class="text-2xl font-extrabold text-purple-600">
                Rp {{ $totalTransaksi > 0 ? number_format($totalPendapatan / $totalTransaksi, 0, ',', '.') : '0' }}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">

        {{-- PRODUK TERLARIS --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">🏆 Produk Terlaris</h3>
            @if($produkTerlaris->count() > 0)
                <div class="space-y-3">
                    @foreach($produkTerlaris as $i => $item)
                    <div class="flex items-center justify-between p-3 {{ $i === 0 ? 'bg-yellow-50 border border-yellow-200' : 'bg-gray-50' }} rounded-xl">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 flex items-center justify-center rounded-full font-bold text-sm text-white
                                {{ $i === 0 ? 'bg-yellow-400' : ($i === 1 ? 'bg-gray-400' : 'bg-orange-300') }}">
                                {{ $i + 1 }}
                            </div>
                            <div>
                                <p class="font-bold text-gray-900 text-sm">{{ $item->nama }}</p>
                                <p class="text-xs text-gray-500">{{ $item->merk }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 bg-brand-100 text-brand-800 rounded-full text-xs font-bold">
                            {{ $item->total_terjual }} terjual
                        </span>
                    </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-400 text-sm text-center py-8">Belum ada data penjualan</p>
            @endif
        </div>

        {{-- STATUS PEMBAYARAN --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">💳 Status & Metode Pembayaran</h3>
            <div class="space-y-4">
                <div class="flex justify-between items-center p-4 bg-green-50 rounded-xl border border-green-100">
                    <div>
                        <p class="font-bold text-green-700">✅ Lunas</p>
                        <p class="text-xs text-gray-500">{{ $statusLunas['count'] }} transaksi</p>
                    </div>
                    <p class="font-extrabold text-green-600">Rp {{ number_format($statusLunas['total'], 0, ',', '.') }}</p>
                </div>
                <div class="flex justify-between items-center p-4 bg-red-50 rounded-xl border border-red-100">
                    <div>
                        <p class="font-bold text-red-600">⏳ Belum Lunas</p>
                        <p class="text-xs text-gray-500">{{ $statusBelum['count'] }} transaksi</p>
                    </div>
                    <p class="font-extrabold text-red-500">Rp {{ number_format($statusBelum['total'], 0, ',', '.') }}</p>
                </div>
                <div class="pt-2 border-t border-gray-100">
                    <p class="text-xs font-semibold text-gray-500 uppercase mb-3">Metode Pembayaran</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach($metodePembayaran as $metode)
                        <div class="text-center p-3 bg-gray-50 rounded-xl">
                            <p class="text-xl mb-1">
                                {{ $metode->metode_pembayaran === 'cash' ? '💵' : ($metode->metode_pembayaran === 'transfer' ? '🏦' : '📱') }}
                            </p>
                            <p class="text-xs font-bold text-gray-700 capitalize">{{ $metode->metode_pembayaran }}</p>
                            <p class="text-xs text-gray-500">{{ $metode->jumlah }}x</p>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABEL TRANSAKSI --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-900">📋 Riwayat Transaksi</h3>
            <span class="text-sm text-gray-400">{{ $transaksi->count() }} transaksi</span>
        </div>

        @if($transaksi->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100">
                        <th class="text-left py-3 px-3 text-xs font-semibold text-gray-400 uppercase">#</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-gray-400 uppercase">Pelanggan</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-gray-400 uppercase">Tanggal</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-gray-400 uppercase">Metode</th>
                        <th class="text-left py-3 px-3 text-xs font-semibold text-gray-400 uppercase">Status</th>
                        <th class="text-right py-3 px-3 text-xs font-semibold text-gray-400 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($transaksi as $trx)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="py-3 px-3 font-mono text-gray-400 text-xs">#{{ $trx->id }}</td>
                        <td class="py-3 px-3 font-semibold text-gray-800">{{ $trx->customer->nama ?? '-' }}</td>
                        <td class="py-3 px-3 text-gray-500">
                            {{ \Carbon\Carbon::parse($trx->tanggal ?? $trx->created_at)->format('d/m/Y') }}
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-600 capitalize">
                                {{ $trx->metode_pembayaran === 'cash' ? '💵' : ($trx->metode_pembayaran === 'transfer' ? '🏦' : '📱') }}
                                {{ $trx->metode_pembayaran ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3 px-3">
                            @if(($trx->status_pembayaran ?? '') === 'lunas')
                                <span class="px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">✅ Lunas</span>
                            @else
                                <span class="px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-600">⏳ Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-right font-bold text-green-600">
                            Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-gray-200">
                        <td colspan="5" class="py-3 px-3 font-bold text-gray-700">Total Keseluruhan</td>
                        <td class="py-3 px-3 text-right font-extrabold text-green-600 text-base">
                            Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @else
            <div class="text-center py-12 text-gray-400">
                <p class="text-4xl mb-3">📭</p>
                <p class="font-semibold">Tidak ada transaksi pada periode ini</p>
            </div>
        @endif
    </div>

</div>
@endsection