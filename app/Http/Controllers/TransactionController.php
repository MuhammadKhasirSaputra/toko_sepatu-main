<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Shoe;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with('customer')->latest();

        if ($request->search) {
            $query->whereHas('customer', fn($q) => $q->where('nama', 'like', '%' . $request->search . '%'));
        }
        if ($request->date_from) {
            $query->whereDate('tanggal', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('tanggal', '<=', $request->date_to);
        }

        $transactions = $query->paginate(15)->withQueryString();

        $stats = [
            'total_transaksi'    => Transaction::count(),
            'total_pendapatan'   => Transaction::where('status', 'completed')->sum('total_harga'),
            'total_item_terjual' => Transaction::where('status', 'completed')->sum('jumlah_item'),
        ];

        return view('transactions.index', compact('transactions', 'stats'));
    }

    public function create()
    {
        $customers = Customer::orderBy('nama')->get();
        $shoes     = Shoe::where('stok', '>', 0)->orderBy('nama')->get();
        return view('transactions.create', compact('customers', 'shoes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'tanggal'         => 'required|date',
            'metode_bayar'    => 'required|in:cash,transfer,ewallet,midtrans',
            'status_bayar'    => 'required|in:lunas,belum',
            'items'           => 'required|array|min:1',
            'items.*.shoe_id' => 'required|exists:shoes,id',
            'items.*.jumlah'  => 'required|integer|min:1',
        ]);

        DB::beginTransaction();
        try {
            $totalHarga = 0;
            $jumlahItem = 0;
            $details    = [];

            foreach ($request->items as $item) {
                $shoe = Shoe::findOrFail($item['shoe_id']);
                if ($shoe->stok < $item['jumlah']) {
                    return back()->withErrors(['items' => "Stok {$shoe->nama} tidak mencukupi (sisa: {$shoe->stok})"])->withInput();
                }
                $subtotal    = $shoe->harga * $item['jumlah'];
                $totalHarga += $subtotal;
                $jumlahItem += $item['jumlah'];
                $details[]   = [
                    'shoe_id'      => $shoe->id,
                    'jumlah'       => $item['jumlah'],
                    'harga_satuan' => $shoe->harga,
                    'subtotal'     => $subtotal,
                ];
                $shoe->decrement('stok', $item['jumlah']);
            }

            // Tentukan status berdasarkan metode bayar
$isCash = $request->metode_bayar === 'cash';

$transaction = Transaction::create([
    'customer_id'  => $request->customer_id,
    'user_id'      => auth()->id(),
    'tanggal'      => $request->tanggal,
    'total_harga'  => $totalHarga,
    'jumlah_item'  => $jumlahItem,
    'status'       => $isCash ? 'completed' : 'pending', // ✅ cash langsung completed
    'metode_bayar' => $request->metode_bayar,
    'status_bayar' => $isCash ? 'lunas' : 'belum',       // ✅ cash langsung lunas
]);

            foreach ($details as $detail) {
                $transaction->details()->create($detail);
            }

            DB::commit();

            // Jika metode midtrans → arahkan ke pembayaran
            if ($request->metode_bayar === 'midtrans') {
                return redirect()->route('transactions.payment', $transaction->id);
            }

            return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil disimpan! 💰');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Terjadi kesalahan: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Halaman pembayaran Midtrans (Snap + Payment Page)
     */
    public function payment(Transaction $transaction)
    {
        $transaction->load('customer', 'details.shoe');

        \Midtrans\Config::$serverKey    = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized  = true;
        \Midtrans\Config::$is3ds        = true;

        // Gunakan order_id unik — pakai uniqid agar tidak pernah bentrok
        $orderId = 'KICKS-' . $transaction->id . '-' . uniqid();

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => (int) $transaction->total_harga,
            ],
            'customer_details' => [
                'first_name' => $transaction->customer->nama,
                'phone'      => $transaction->customer->telepon,
                'email'      => $transaction->customer->email ?? 'no-email@kicks.com',
            ],
            'item_details' => $transaction->details->map(fn($d) => [
                'id'       => 'SHOE-' . $d->shoe_id,
                'price'    => (int) $d->harga_satuan,
                'quantity' => $d->jumlah,
                'name'     => substr($d->shoe->nama, 0, 50),
            ])->toArray(),
        ];

        // getSnapToken sudah sekaligus membuat transaksi di Midtrans
        // jangan panggil createTransaction lagi karena akan duplikat order_id
        $snapResult = \Midtrans\Snap::createTransaction($params);
        $snapToken  = $snapResult->token;
        $paymentUrl = $snapResult->redirect_url;

        // Simpan snap token & order_id ke transaksi
        $transaction->update(['snap_token' => $snapToken]);

        return view('transactions.payment', compact('transaction', 'snapToken', 'paymentUrl'));
    }

    /**
     * Callback/Notification dari Midtrans
     */
    public function midtransCallback(Request $request)
    {
        \Midtrans\Config::$serverKey    = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');

        $notification = new \Midtrans\Notification();

        $orderId           = $notification->order_id;
        $transactionStatus = $notification->transaction_status;
        $fraudStatus       = $notification->fraud_status;

        // Ambil ID transaksi dari order_id format "KICKS-{id}-{time}"
        $parts = explode('-', $orderId);
        $transactionId = $parts[1] ?? null;

        if (!$transactionId) return response('invalid', 400);

        $transaction = Transaction::find($transactionId);
        if (!$transaction) return response('not found', 404);

        if ($transactionStatus === 'capture' && $fraudStatus === 'accept') {
            $transaction->update(['status' => 'completed', 'status_bayar' => 'lunas']);
        } elseif ($transactionStatus === 'settlement') {
            $transaction->update(['status' => 'completed', 'status_bayar' => 'lunas']);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            // Kembalikan stok jika dibatalkan
            foreach ($transaction->details as $detail) {
                $detail->shoe->increment('stok', $detail->jumlah);
            }
            $transaction->update(['status' => 'cancelled', 'status_bayar' => 'belum']);
        } elseif ($transactionStatus === 'pending') {
            $transaction->update(['status_bayar' => 'belum']);
        }

        return response('OK', 200);
    }

    /**
     * Halaman sukses setelah Midtrans redirect
     */
    public function midtransSuccess(Request $request)
    {
        $orderId = $request->get('order_id');
        $parts   = explode('-', $orderId ?? '');
        $id      = $parts[1] ?? null;

        $transaction = $id ? Transaction::with('customer')->find($id) : null;

        if ($transaction) {
            $transaction->update(['status' => 'completed', 'status_bayar' => 'lunas']);
        }

        return redirect()->route('transactions.index')
            ->with('success', '✅ Pembayaran berhasil! Transaksi #' . ($id ?? '-') . ' selesai.');
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('customer', 'user', 'details.shoe');
        return view('transactions.show', compact('transaction'));
    }

    public function destroy(Transaction $transaction)
    {
        if ($transaction->status === 'completed') {
            DB::beginTransaction();
            try {
                foreach ($transaction->details as $detail) {
                    $detail->shoe->increment('stok', $detail->jumlah);
                }
                $transaction->update(['status' => 'cancelled']);
                DB::commit();
                return redirect()->route('transactions.index')->with('success', 'Transaksi dibatalkan dan stok dikembalikan.');
            } catch (\Exception $e) {
                DB::rollBack();
                return back()->withErrors(['error' => 'Gagal membatalkan transaksi.']);
            }
        }
        return back()->withErrors(['error' => 'Transaksi tidak bisa dibatalkan.']);
    }
}