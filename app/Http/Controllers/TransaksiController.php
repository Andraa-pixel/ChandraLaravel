<?php

namespace App\Http\Controllers;

// imports
use App\Models\Product;
use App\Models\transaksi;
use App\Models\detail_transaksi;

// Laravel imports
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TransaksiController extends Controller
{
    /**
     * Display a listing of transaksi.
     */
    public function index(): View
    {
        $transaksis = transaksi::with('details.product')->latest()->paginate(10);
        return view('transaksi.index', compact('transaksis'));
    }

    /**
     * Show the form for creating a new transaksi.
     */
    public function create(): View
    {
        $products = Product::where('stock', '>', 0)->get(['id', 'title', 'price']);
        return view('transaksi.create', compact('products'));
    }

    /**
     * Store a newly created transaksi in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'id_transaksi' => 'required|integer|unique:azka_transaksi,id_transaksi',
            'tanggal' => 'required|date',
            'details' => 'required|array|min:1',
            'details.*.id_produk' => 'required|exists:azka_products,id',
            'details.*.jumlah' => 'required|integer|min:1',
        ]);

        // Create transaksi
        $transaksiData = [
            'id_transaksi' => $request->id_transaksi,
            'tanggal' => $request->tanggal,
            'total_harga' => 0,
        ];
        $transaksiModel = transaksi::create($transaksiData);

        $totalHarga = 0;
        foreach ($request->details as $detailData) {
            $product = Product::find($detailData['id_produk']);
            $subtotal = $product->price * $detailData['jumlah'];
            if ($product->stock < $detailData['jumlah']) {
                return redirect()->back()->withErrors(['details' => 'Stock tidak mencukupi untuk ' . $product->title]);
            }

            detail_transaksi::create([
                'id_detail' => (int) time() . rand(100, 999), // simple unique ID generation
                'id_transaksi' => $request->id_transaksi,
                'id_produk' => $detailData['id_produk'],
                'jumlah' => $detailData['jumlah'],
                'harga_satuan' => $product->price,
                'subtotal' => $subtotal,
            ]);

            $totalHarga += $subtotal;
            $product->decrement('stock', $detailData['jumlah']);
        }

        // Update total
        $transaksiModel->update(['total_harga' => $totalHarga]);

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil dibuat!');
    }

    /**
     * Display the specified transaksi.
     */
    public function show(string $id): View
    {
        $transaksiData = transaksi::with('details.product')->findOrFail($id);
        return view('transaksi.show', compact('transaksiData'));
    }

    /**
     * Show the form for editing the specified transaksi.
     */
    public function edit(string $id): View
    {
        $transaksiData = transaksi::with('details.product')->findOrFail($id);
        $products = Product::where('stock', '>', 0)->get(['id', 'title', 'price']);
        return view('transaksi.edit', compact('transaksiData', 'products'));
    }

    /**
     * Update the specified transaksi in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $transaksiData = transaksi::findOrFail($id);

        $request->validate([
            'tanggal' => 'required|date',
            'details' => 'required|array|min:1',
            'details.*.id_detail' => 'required',
            'details.*.id_produk' => 'required|exists:azka_products,id',
            'details.*.jumlah' => 'required|integer|min:1',
        ]);

        // Delete old details and restore stock
        foreach ($transaksiData->details as $oldDetail) {
            $oldDetail->product->increment('stock', $oldDetail->jumlah);
            $oldDetail->delete();
        }

        $totalHarga = 0;
        foreach ($request->details as $detailData) {
            $product = Product::find($detailData['id_produk']);
            $subtotal = $product->price * $detailData['jumlah'];
            if ($product->stock < $detailData['jumlah']) {
                return redirect()->back()->withErrors(['details' => 'Stock tidak mencukupi untuk ' . $product->title]);
            }

            detail_transaksi::create([
                'id_detail' => $detailData['id_detail'],
                'id_transaksi' => $id,
                'id_produk' => $detailData['id_produk'],
                'jumlah' => $detailData['jumlah'],
                'harga_satuan' => $product->price,
                'subtotal' => $subtotal,
            ]);

            $totalHarga += $subtotal;
            $product->decrement('stock', $detailData['jumlah']);
        }

        $transaksiData->update([
            'tanggal' => $request->tanggal,
            'total_harga' => $totalHarga,
        ]);

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil diupdate!');
    }

    /**
     * Remove the specified transaksi from storage.
     */
    public function destroy(string $id): RedirectResponse
    {
        $transaksiData = transaksi::findOrFail($id);
        foreach ($transaksiData->details as $detail) {
            $detail->product->increment('stock', $detail->jumlah);
        }
        $transaksiData->details()->delete();
        $transaksiData->delete();

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil dihapus!');
    }
}
