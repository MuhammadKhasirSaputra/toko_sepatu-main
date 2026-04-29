<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Shoe;
use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', 'bulanan');
        $tanggal = $request->get('tanggal', now()->toDateString());
        $bulan   = $request->get('bulan', now()->format('Y-m'));

        // Query dasar transaksi
        // FIX 1: 'items' → 'details', 'items.shoe' → 'details.shoe'
        $query = Transaction::with('customer', 'details.shoe');

        switch ($periode) {
            case 'harian':
                $query->whereDate('tanggal', $tanggal);
                break;
            case 'bulanan':
                $query->whereYear('tanggal', substr($bulan, 0, 4))
                      ->whereMonth('tanggal', substr($bulan, 5, 2));
                break;
            // 'semua' = tidak filter
        }

        $transaksi       = $query->orderBy('created_at', 'desc')->get();
        $totalTransaksi  = $transaksi->count();
        $totalPendapatan = $transaksi->sum('total_harga');
        // FIX 2: $t->items → $t->details
        $totalItem       = $transaksi->sum(fn($t) => $t->details->sum('jumlah'));

        // FIX 3: 'status_pembayaran' → 'status_bayar' (sesuai TransactionController)
        $statusLunas = [
            'count' => $transaksi->where('status_bayar', 'lunas')->count(),
            'total' => $transaksi->where('status_bayar', 'lunas')->sum('total_harga'),
        ];
        $statusBelum = [
            'count' => $transaksi->where('status_bayar', 'belum')->count(),
            'total' => $transaksi->where('status_bayar', 'belum')->sum('total_harga'),
        ];

        // FIX 3: 'metode_pembayaran' → 'metode_bayar'
        $metodePembayaran = $transaksi
            ->groupBy('metode_bayar')
            ->map(fn($group, $key) => (object)[
                'metode_pembayaran' => $key,
                'jumlah' => $group->count(),
            ])->values();

        // FIX 4: tabel 'transaction_items' → 'transaction_details'
        $produkTerlaris = DB::table('transaction_details')
            ->join('shoes', 'transaction_details.shoe_id', '=', 'shoes.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->when($periode === 'harian',  fn($q) => $q->whereDate('transactions.tanggal', $tanggal))
            ->when($periode === 'bulanan', fn($q) => $q
                ->whereYear('transactions.tanggal', substr($bulan, 0, 4))
                ->whereMonth('transactions.tanggal', substr($bulan, 5, 2))
            )
            ->select('shoes.nama', 'shoes.merk', DB::raw('SUM(transaction_details.jumlah) as total_terjual'))
            ->groupBy('shoes.id', 'shoes.nama', 'shoes.merk')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->get();

        return view('laporan.index', compact(
            'transaksi', 'totalTransaksi', 'totalPendapatan', 'totalItem',
            'statusLunas', 'statusBelum', 'metodePembayaran', 'produkTerlaris',
            'periode', 'tanggal', 'bulan'
        ));
    }

    public function exportPdf(Request $request)
    {
        $data = $this->getData($request);

        $html = view('laporan.pdf', $data)->render();

        return response($html, 200, [
            'Content-Type'        => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="Laporan-Penjualan-KICKS-' . date('Y-m-d') . '.html"',
        ]);
    }

    private function getData(Request $request): array
    {
        $periode = $request->get('periode', 'bulanan');
        $tanggal = $request->get('tanggal', now()->toDateString());
        $bulan   = $request->get('bulan', now()->format('Y-m'));

        // FIX 1 & 2
        $query = Transaction::with('customer', 'details.shoe');
        switch ($periode) {
            case 'harian':  $query->whereDate('tanggal', $tanggal); break;
            case 'bulanan':
                $query->whereYear('tanggal', substr($bulan, 0, 4))
                      ->whereMonth('tanggal', substr($bulan, 5, 2));
                break;
        }

        $transaksi       = $query->orderBy('created_at', 'desc')->get();
        $totalTransaksi  = $transaksi->count();
        $totalPendapatan = $transaksi->sum('total_harga');
        $totalItem       = $transaksi->sum(fn($t) => $t->details->sum('jumlah')); // FIX 2

        // FIX 3
        $statusLunas = [
            'count' => $transaksi->where('status_bayar', 'lunas')->count(),
            'total' => $transaksi->where('status_bayar', 'lunas')->sum('total_harga'),
        ];
        $statusBelum = [
            'count' => $transaksi->where('status_bayar', 'belum')->count(),
            'total' => $transaksi->where('status_bayar', 'belum')->sum('total_harga'),
        ];

        // FIX 3 & 4
        $produkTerlaris = DB::table('transaction_details')
            ->join('shoes', 'transaction_details.shoe_id', '=', 'shoes.id')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->when($periode === 'harian',  fn($q) => $q->whereDate('transactions.tanggal', $tanggal))
            ->when($periode === 'bulanan', fn($q) => $q
                ->whereYear('transactions.tanggal', substr($bulan, 0, 4))
                ->whereMonth('transactions.tanggal', substr($bulan, 5, 2))
            )
            ->select('shoes.nama', 'shoes.merk', DB::raw('SUM(transaction_details.jumlah) as total_terjual'))
            ->groupBy('shoes.id', 'shoes.nama', 'shoes.merk')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->get();

        // FIX 3: metode_bayar
        $metodePembayaran = $transaksi
            ->groupBy('metode_bayar')
            ->map(fn($group, $key) => (object)[
                'metode_pembayaran' => $key,
                'jumlah' => $group->count(),
            ])->values();

        return compact(
            'transaksi', 'totalTransaksi', 'totalPendapatan', 'totalItem',
            'statusLunas', 'statusBelum', 'produkTerlaris', 'metodePembayaran',
            'periode', 'tanggal', 'bulan'
        );
    }
}