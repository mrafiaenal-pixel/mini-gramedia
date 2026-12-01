<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Checkout;
use App\Models\CheckoutBook;
use App\Services\Midtrans\CreateSnapTokenService;
use App\Services\Midtrans\CallbackService;
use Barryvdh\DomPDF\Facade\Pdf;

class CheckoutController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->validate([
            'selected_carts'   => 'required|array|min:1',
            'selected_carts.*' => 'required|integer|exists:carts,id',
        ]);

        $cartItems = Cart::whereIn('id', $request->selected_carts)
            ->with(['book', 'subscriptionPackage'])
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->back()->with('error', 'Data keranjang kosong');
        }

        // Mapping harga: buku satuan pakai book->price, paket langganan pakai subscriptionPackage->price
        $prices = $cartItems->mapWithKeys(fn($row) => [
            $row->id => $row->subscription_package_id == null
                ? $row->book->price
                : $row->subscriptionPackage->price,
        ]);

        $totalPrice = $prices->sum();

        DB::beginTransaction();
        try {
            $checkout = Checkout::create([
                'user_id'          => Auth::id(),
                'payment_method'   => 'Midtrans',
                'total_price'      => $totalPrice,
                'status'           => 'pending',
                'order_code'       => 'ORD-' . now()->format('ymd') . '.' . strtolower(Str::random(4)),
                'total_book_price' => $totalPrice,
                'total_book'       => $cartItems->count(),
            ]);

            foreach ($cartItems as $cartItem) {
                CheckoutBook::create([
                    'checkout_id'              => $checkout->id,
                    'book_id'                  => $cartItem->book_id,
                    'subscription_package_id'  => $cartItem->subscription_package_id,
                    'price'                    => $prices[$cartItem->id],
                ]);
            }

            $cartIds = $cartItems->pluck('id');
            Cart::whereIn('id', $cartIds)->delete();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            dd($th);
            return redirect()->back()->with('error', 'Gagal membuat checkout');
        }

        return redirect()
            ->route('checkouts.show', $checkout->id)
            ->with('success', 'Berhasil membuat checkout');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Scope ke user yang login biar nggak IDOR
        $checkout = Checkout::where('user_id', Auth::id())->findOrFail($id);

        if (is_null($checkout->snap_token)) {
            try {
                $midtrans = new CreateSnapTokenService($checkout);
                $checkout->snap_token = $midtrans->getSnapToken();
                $checkout->save();
            } catch (\Throwable $th) {
                return redirect()->back()->with('error', 'Gagal generate pembayaran');
            }
        }

        return view('user.checkouts.show', [
            'checkout'  => $checkout,
            'snapToken' => $checkout->snap_token,
        ]);
    }
    public function finish(Request $request, $id)
    {
        $checkout = Checkout::where('user_id', Auth::id())->findOrFail($id);

        $status = $request->query('status');
        $orderId = $request->query('order_id', $checkout->order_code);


        try {
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');
            $statusResponse = \Midtrans\Transaction::status($orderId);
            $transactionStatus = $statusResponse->transaction_status ?? null;
        } catch (\Throwable $th) {
            $transactionStatus = $status === 'success' ? 'settlement' : ($status === 'pending' ? 'pending' : 'deny');
        }
        if (in_array($transactionStatus, ['capture', 'settlement'])) {
            $checkout->status = 'Done';
            $checkout->paid_date = now();
            $checkout->save();


            foreach ($checkout->checkoutBooks as $cb) {
                if ($cb->subscription_package_id) {
                    \App\Models\SubscriptionPackageUser::updateOrCreate(
                        [
                            'user_id' => $checkout->user_id,
                            'subscription_package_id' => $cb->subscription_package_id,
                        ],
                        [
                            'expired_date' => now()->addDays(30)->format('Y-m-d'),
                        ]
                    );
                }
            }
        } elseif ($transactionStatus === 'pending') {
            $checkout->status = 'pending';
            $checkout->save();
        } else {
            $checkout->status = 'failed';
            $checkout->save();
        }
        return redirect()->route('checkouts.show', $checkout->id)
            ->with('success', 'Status pembayaran: ' . ($checkout->status));
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    /**
     * Export checkout receipt to PDF.
     */
    public function exportPdf($id)
    {
        $checkout = Checkout::where('id', $id)
            ->where('user_id', Auth::id())
            ->with(['checkoutBooks', 'checkoutBooks.book', 'checkoutBooks.subscriptionPackage'])
            ->firstOrFail();
        $pdf = Pdf::loadView('user.checkouts.pdf', compact('checkout'));

        return $pdf->download($checkout->order_code . '.pdf');
    }

    public function receive()
    {
        $callback = new CallbackService;

        if ($callback->isSignatureKeyVerified()) {
            $checkout = $callback->getCheckout();

            if (!$checkout) {
                return response()->json([
                    'success' => true,
                    'message' => 'Webhook diterima, tapi data pesanan tidak ditemukan (ini normal saat test URL).',
                ], 200);
            }
            // ==========================================

            if ($callback->isSuccess()) {
                Checkout::where('id', $checkout->id)->update([
                    'status' => 'paid',
                    'paid_date' => now(),
                    'payment_method' => $callback->getPaymentType(),
                ]);
            }

            if ($callback->isExpire()) {
                Checkout::where('id', $checkout->id)->update([
                    'status' => 'expired',
                ]);
            }

            if ($callback->isCancelled()) {
                Checkout::where('id', $checkout->id)->update([
                    'status' => 'cancelled',
                ]);
            }

            return response()
                ->json([
                    'success' => true,
                    'message' => 'Notification successfully processed',
                ]);
        } else {
            return response()
                ->json([
                    'error' => true,
                    'message' => 'Signature key not verified',
                ], 403);
        }
    }
}
