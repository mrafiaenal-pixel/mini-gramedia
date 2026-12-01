<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackageBook;
use App\Models\Book;
use yajra\DataTables\Facades\DataTables;
use Illuminate\Http\Request;

class SubscriptionPackageBookController extends Controller
{
    public function index($subscriptionPackageId, Request $request)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($subscriptionPackageId);
        if ($request->ajax()) {
            $model = Book::query();

            return DataTables()->eloquent($model)
                ->addIndexColumn()
                ->addColumn('coverImg', function ($row) {
                    return '<img src="' . asset($row->cover) . '" width="100" class="d-block mx-auto" />';
                })
                ->editColumn('price', function ($row) {
                    return 'Rp ' . number_format($row->price, 0, ',', '.');
                })
                ->editColumn('book_categories_id', function ($row) {
                    // Menggunakan null safe operator atau fallback '-'
                    return $row->bookCategory?->name ?? "-";
                })
                ->addColumn('checkAdded', function ($row) use ($subscriptionPackage) {
                    // pluck untuk mendapatkan array dari book_id yang sudah ada di subscriptionPackageBook
                    $subscriptionPackageBook = $subscriptionPackage->subscriptionPackageBooks()->pluck('book_id')->toArray();
                    return in_array($row->id, $subscriptionPackageBook) ? 'Ya' : 'Tidak';
                })
                ->rawColumns(['coverImg'])
                ->toJson();
        }

        return view('admin.subscription-packages.books', compact('subscriptionPackage'));
    }

    public function store(Request $request, $id)
    {
        $bookIds = $request->book_ids ?? [];
        if (empty($bookIds)) {
            return redirect()->back()->with('error', 'Pilih minimal satu buku.');
        }
        foreach ($bookIds as $bookId) {
            SubscriptionPackageBook::create([
                'subscription_package_id' => $id,
                'book_id' => $bookId,
            ]);
        }

        return redirect()->back()->with('success', 'Buku berhasil ditambahkan ke paket langganan.');
    }
}
