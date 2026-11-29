<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function dashboard()
    {
        $totalProducts = Product::count();
        $todayTransactions = Transaction::whereDate('created_at', today())->count();
        $todayRevenue = Transaction::whereDate('created_at', today())->sum('total_amount');

        return view('dashboard', compact('totalProducts', 'todayTransactions', 'todayRevenue'));
    }

    public function create()
    {
        $products = Product::with('category')->where('stock', '>', 0)->get();

        return view('transactions.create', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'paid_amount' => ['required', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $invoiceCode = 'INV-' . now()->format('YmdHis');

        try {
            $result = DB::transaction(function () use ($validated, $invoiceCode) {
                $totalAmount = 0;
                $lines = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                    $quantity = (int) $item['quantity'];

                    if ($product->stock < $quantity) {
                        throw new Exception("Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}.");
                    }

                    $subtotal = $product->price * $quantity;
                    $totalAmount += $subtotal;

                    $lines[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                    ];
                }

                $paidAmount = (int) $validated['paid_amount'];

                if ($paidAmount < $totalAmount) {
                    throw new Exception('Uang bayar kurang dari total belanja.');
                }

                $changeAmount = $paidAmount - $totalAmount;

                $transaction = Transaction::create([
                    'user_id' => Auth::id(),
                    'invoice_code' => $invoiceCode,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $changeAmount,
                ]);

                foreach ($lines as $line) {
                    $transaction->details()->create([
                        'product_id' => $line['product']->id,
                        'quantity' => $line['quantity'],
                        'price' => $line['product']->price,
                        'subtotal' => $line['subtotal'],
                    ]);

                    $line['product']->decrement('stock', $line['quantity']);
                }

                return [
                    'transaction_id' => $transaction->id,
                ];
            });
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('transactions.show', $result['transaction_id'])
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    public function index()
    {
        $transactions = Transaction::with(['user', 'details.product'])->latest()->get();

        return view('transactions.index', compact('transactions'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['user', 'details.product']);

        return view('transactions.show', compact('transaction'));
    }
}
