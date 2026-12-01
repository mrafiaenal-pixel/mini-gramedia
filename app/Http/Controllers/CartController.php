<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\SubscriptionPackageUser;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $userId = Auth::id();
        $carts = Cart::with(['book', 'subscriptionPackage'])
            ->where('user_id', $userId)
            ->get();

        // paket langganan aktif milih penggunua
        $activePackageIds = SubscriptionPackageUser::where('user_id', $userId)
            ->whereDate('expired_date', '>=', today())
            ->pluck('subscription_package_id');
        // paket keranjang yang belum di beli pengguna
        $packagesUserNotBought = $carts->whereNotNull('subscription_package_id')
            ->pluck('subscription_package_id')->unique()
            ->diff($activePackageIds)->values();

        // menambahakn atribut baru ke data cary
        $carts->each(function ($cart) use ($packagesUserNotBought) {
            $cart->display_price = $cart->subscriptionPackage ? $cart->subscriptionPackage->price : $cart->book->price;

            $cart->needs_package = $packagesUserNotBought->contains($cart->subscription_package_id);
        });

        $totalPrice = $carts->sum('display_price');

        return view('user.carts.index', compact('carts', 'totalPrice'));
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
            'purchase_option' => 'required',
            'book_id' => 'required|integer|exists:books,id',
        ]);

        $packageId = $request->purchase_option == 'none' ? null : $request->purchase_option;
        $cart = Cart::updateOrCreate([
            'user_id' => Auth::user()->id,
            'book_id' => $request->book_id,
        ], [
            'subscription_package_id' => $packageId,
        ]);

        if ($request->action == 'add_to_cart') {
            return redirect()->route('carts')->with('success', 'Buku berhasil ditambahkan ke keranjang');
        }

        $request->merge(['selected_carts' => [$cart->id]]);
        return app(CheckoutController::class)->store($request);
    }

    /**
     * Display the specified resource.
     */
    public function show(Cart $cart)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cart $cart)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cart $cart)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Cart $cart, $id)
    {
        $cart->where('id', $id)->where('user_id', Auth::id())->delete();
        return redirect()->route('carts')->with('success', 'Item berhasil dihapus dari keranjang');
    }
}
