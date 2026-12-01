<?php

namespace App\Services\Midtrans;

use Midtrans\Snap;
use App\Models\Checkout;

class CreateSnapTokenService extends Midtrans
{

    public function __construct(protected Checkout $checkout)
    {
        parent::__construct();
    }

    public function getSnapToken()
    {
        // with -> load / loadMissing untuk ambil relasi beda lokasi
        $this->checkout->loadMissing(['checkoutBooks', 'checkoutBooks.book', 'checkoutBooks.subscriptionPackage', 'user']);
        $params = [
            'transaction_details' => [
                'order_id' => $this->checkout->order_code,
                'gross_amount' => (int) $this->checkout->total_price,
            ],
            'item_details' => $this->checkout->checkoutBooks->map(function ($raw) {
                $name = $raw->subscriptionPackage
                    ? $raw->subscriptionPackage->name
                    : ($raw->book->title ?? 'Item');
                $id = $raw->subscriptionPackage
                    ? 'PKG-' . $raw->subscriptionPackage->id
                    : (string) ($raw->book->id ?? $raw->id);

                return [
                    'id' => $id,
                    'price' => (int) $raw->price,
                    'quantity' => 1,
                    'name' => $name,
                ];
            })->values()->all(),

            'customer_details' => [
                'first_name' => $this->checkout->user->name ?? 'Customer',
                'email' => $this->checkout->user->email ?? 'customer@example.com',
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        return $snapToken;
    }
}
