@extends('layouts.app')

@section('title', 'Transaksi Baru')

@section('content')
<div class="max-w-4xl mx-auto fade-in">
    <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-2 text-gray-500 hover:text-brand-600 mb-6 transition">
        ← Kembali ke Penjualan
    </a>

    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Buat Transaksi Penjualan</h3>
        <p class="text-sm text-gray-500 mb-8">Pilih metode pembayaran: <span class="font-semibold text-blue-600">Midtrans</span> (QRIS, VA, Kartu Kredit) atau <span class="font-semibold text-green-600">Tunai</span>.</p>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('transactions.store') }}" method="POST" id="transactionForm">
            @csrf

            {{-- Hidden field status — Midtrans yang update jika midtrans, cash langsung lunas --}}
            <input type="hidden" name="status_bayar" id="statusBayar" value="belum">

            {{-- Pelanggan + Tanggal --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pelanggan <span class="text-red-500">*</span></label>
                    <select name="customer_id" required class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->nama }} ({{ $customer->telepon }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal Transaksi <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required
                        class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
                </div>
            </div>

            {{-- Item Sepatu --}}
            <div class="border-t dark:border-gray-700 pt-6 mb-6">
                <h4 class="font-bold text-lg mb-4">Item Sepatu yang Dibeli</h4>
                <div id="itemsContainer">
                    <div class="item-row grid grid-cols-12 gap-4 mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                        <div class="col-span-5">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pilih Sepatu</label>
                            <select name="items[0][shoe_id]" required class="shoe-select w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
                                <option value="">-- Cari Sepatu --</option>
                                @foreach($shoes as $shoe)
                                    <option value="{{ $shoe->id }}" data-price="{{ $shoe->harga }}" data-stok="{{ $shoe->stok }}">
                                        {{ $shoe->nama }} ({{ $shoe->merk }}) - Stok: {{ $shoe->stok }} - Rp {{ number_format($shoe->harga, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jumlah</label>
                            <input type="number" name="items[0][jumlah]" min="1" required
                                class="quantity-input w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
                        </div>
                        <div class="col-span-3">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Subtotal</label>
                            <div class="subtotal px-4 py-2 bg-white dark:bg-gray-600 border border-gray-300 dark:border-gray-500 rounded-lg font-bold text-brand-600 text-right">Rp 0</div>
                        </div>
                        <div class="col-span-1 flex items-end">
                            <button type="button" onclick="removeItem(this)" class="w-full py-2 text-red-400 hover:text-red-600 transition text-lg hidden remove-btn">✕</button>
                        </div>
                    </div>
                </div>
                <button type="button" onclick="addItem()" class="mt-2 text-blue-600 hover:text-blue-700 font-semibold text-sm flex items-center gap-1">
                    ➕ Tambah Item Lagi
                </button>
            </div>

            {{-- Grand Total --}}
            <div class="border-t dark:border-gray-700 pt-6 mb-8">
                <div class="flex justify-end items-center">
                    <div class="text-right">
                        <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Harus Dibayar</div>
                        <div id="grandTotal" class="text-3xl font-extrabold text-brand-600 tracking-tight">Rp 0</div>
                    </div>
                </div>
            </div>

            {{-- Pilih Metode Pembayaran --}}
            <div class="mb-6">
                <h4 class="font-bold text-lg mb-3">Metode Pembayaran</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    {{-- Midtrans --}}
                    <label id="labelMidtrans" class="payment-option cursor-pointer flex items-start gap-3 p-4 border-2 border-blue-500 bg-blue-50 dark:bg-blue-900/20 rounded-xl transition">
                        <input type="radio" name="metode_bayar" value="midtrans" checked class="mt-1 accent-blue-600" onchange="onMetodeChange(this)">
                        <div>
                            <p class="font-semibold text-blue-700 dark:text-blue-400 text-sm">🏧 Midtrans (Online)</p>
                            <p class="text-blue-600 dark:text-blue-300 text-xs mt-0.5">QRIS, Virtual Account BCA/Mandiri/BNI, Kartu Kredit, dan lainnya. Diarahkan ke halaman Midtrans.</p>
                        </div>
                    </label>

                    {{-- Cash --}}
                    <label id="labelCash" class="payment-option cursor-pointer flex items-start gap-3 p-4 border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 rounded-xl transition">
                        <input type="radio" name="metode_bayar" value="cash" class="mt-1 accent-green-600" onchange="onMetodeChange(this)">
                        <div>
                            <p class="font-semibold text-green-700 dark:text-green-400 text-sm">💵 Tunai (Cash)</p>
                            <p class="text-green-600 dark:text-green-300 text-xs mt-0.5">Pembayaran langsung di tempat. Status transaksi otomatis menjadi <strong>Lunas</strong>.</p>
                        </div>
                    </label>

                </div>
            </div>

            {{-- Info box dinamis --}}
            <div id="infoMidtrans" class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-start gap-3">
                <span class="text-2xl">🏧</span>
                <div>
                    <p class="font-semibold text-blue-700 text-sm">Pembayaran via Midtrans</p>
                    <p class="text-blue-600 text-xs mt-0.5">Setelah klik tombol di bawah, kamu akan diarahkan ke halaman pembayaran Midtrans. Pilih metode: QRIS, Virtual Account BCA/Mandiri/BNI, Kartu Kredit, dan lainnya.</p>
                </div>
            </div>

            <div id="infoCash" class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl flex items-start gap-3 hidden">
                <span class="text-2xl">💵</span>
                <div>
                    <p class="font-semibold text-green-700 text-sm">Pembayaran Tunai</p>
                    <p class="text-green-600 text-xs mt-0.5">Transaksi akan langsung dicatat sebagai <strong>Lunas</strong>. Pastikan pembayaran sudah diterima sebelum menyimpan.</p>
                </div>
            </div>

            <div class="flex gap-3">
                <button type="submit" id="submitBtn"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-bold transition shadow-lg flex items-center justify-center gap-2 text-lg">
                    🏧 Lanjut ke Pembayaran
                </button>
                <a href="{{ route('transactions.index') }}" class="px-6 py-3 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded-lg font-bold hover:bg-gray-200 transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
let itemIndex = 1;

function getShoeOptionsHTML() {
    return document.querySelector('.shoe-select').innerHTML;
}

function onMetodeChange(radio) {
    const isMidtrans = radio.value === 'midtrans';

    // Update status_bayar hidden field
    document.getElementById('statusBayar').value = isMidtrans ? 'belum' : 'lunas';

    // Toggle info boxes
    document.getElementById('infoMidtrans').classList.toggle('hidden', !isMidtrans);
    document.getElementById('infoCash').classList.toggle('hidden', isMidtrans);

    // Update submit button
    const btn = document.getElementById('submitBtn');
    if (isMidtrans) {
        btn.className = 'flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-bold transition shadow-lg flex items-center justify-center gap-2 text-lg';
        btn.innerHTML = '🏧 Lanjut ke Pembayaran';
    } else {
        btn.className = 'flex-1 bg-green-600 hover:bg-green-700 text-white py-3 rounded-lg font-bold transition shadow-lg flex items-center justify-center gap-2 text-lg';
        btn.innerHTML = '💵 Simpan Transaksi Tunai';
    }

    // Update card border highlight
    document.getElementById('labelMidtrans').className = `payment-option cursor-pointer flex items-start gap-3 p-4 border-2 rounded-xl transition ${isMidtrans ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700'}`;
    document.getElementById('labelCash').className = `payment-option cursor-pointer flex items-start gap-3 p-4 border-2 rounded-xl transition ${!isMidtrans ? 'border-green-500 bg-green-50 dark:bg-green-900/20' : 'border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700'}`;
}

function addItem() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'item-row grid grid-cols-12 gap-4 mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600';
    newRow.innerHTML = `
        <div class="col-span-5">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pilih Sepatu</label>
            <select name="items[${itemIndex}][shoe_id]" required class="shoe-select w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
                ${getShoeOptionsHTML()}
            </select>
        </div>
        <div class="col-span-3">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jumlah</label>
            <input type="number" name="items[${itemIndex}][jumlah]" min="1" required class="quantity-input w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-brand-500 outline-none dark:bg-gray-700">
        </div>
        <div class="col-span-3">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Subtotal</label>
            <div class="subtotal px-4 py-2 bg-white dark:bg-gray-600 border border-gray-300 dark:border-gray-500 rounded-lg font-bold text-brand-600 text-right">Rp 0</div>
        </div>
        <div class="col-span-1 flex items-end">
            <button type="button" onclick="removeItem(this)" class="remove-btn w-full py-2 text-red-400 hover:text-red-600 transition text-lg">✕</button>
        </div>
    `;
    container.appendChild(newRow);
    itemIndex++;
    attachEvents();
    updateRemoveButtons();
}

function removeItem(btn) {
    btn.closest('.item-row').remove();
    calculateGrandTotal();
    updateRemoveButtons();
}

function updateRemoveButtons() {
    const rows = document.querySelectorAll('.item-row');
    rows.forEach(row => {
        const btn = row.querySelector('.remove-btn');
        if (btn) btn.classList.toggle('hidden', rows.length === 1);
    });
}

function attachEvents() {
    document.querySelectorAll('.item-row').forEach(row => {
        const shoeSelect    = row.querySelector('.shoe-select');
        const quantityInput = row.querySelector('.quantity-input');
        const subtotalDiv   = row.querySelector('.subtotal');

        function calcSubtotal() {
            const opt   = shoeSelect.selectedOptions[0];
            const price = parseInt(opt?.dataset.price) || 0;
            const stok  = parseInt(opt?.dataset.stok)  || 0;
            const qty   = parseInt(quantityInput.value) || 0;
            if (qty > stok) quantityInput.value = stok;
            const sub = price * (parseInt(quantityInput.value) || 0);
            subtotalDiv.textContent = 'Rp ' + sub.toLocaleString('id-ID');
            calculateGrandTotal();
        }

        shoeSelect.addEventListener('change', function () {
            const opt = this.selectedOptions[0];
            quantityInput.max = opt?.dataset.stok || 1;
            quantityInput.value = '';
            subtotalDiv.textContent = 'Rp 0';
            calculateGrandTotal();
        });
        quantityInput.addEventListener('input', calcSubtotal);
    });
}

function calculateGrandTotal() {
    let total = 0;
    document.querySelectorAll('.subtotal').forEach(div => {
        total += parseInt(div.textContent.replace(/[^\d]/g, '')) || 0;
    });
    document.getElementById('grandTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

document.addEventListener('DOMContentLoaded', function () {
    attachEvents();
    updateRemoveButtons();
});
</script>
@endsection