<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPackage;
use App\Exports\SubscriptionPackagesExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use App\Models\SubscriptionPackageUser;

class SubscriptionPackageController extends Controller
{
    /**
     * Display a listing of the resource for admin.
     */
    public function index(Request $request)
    {
        // all : mengambil semua data dari model BookCategory dan menyimpannya ke dalam variable $bookcategorys
        if ($request->ajax()) {
            // $request->ajax() jika ada permintaan dari ajax javascript, permintaan proses datatables dipanggil melalui ajax javascript di bladenya
            $model = SubscriptionPackage::query();

            return DataTables::eloquent($model)
                // memberikan nomor urut data 1-2-dst
                ->addIndexColumn()
                // addColumn dipaka untuk styling element
                ->addColumn('description', function ($data) {
                    return filled(trim($data->description ?? ''));
                })
                ->addColumn('color', function ($data) {
                    return '<span style="display:inline-block; width:60px ; height:20px; background-color: ' . $data->color . '; border-radius:4px; color:white; font-weight: bold; "> ' . $data->color . '</span>';
                })
                ->editColumn('price', function ($data) {
                    // Gunakan atribut data-order untuk menyimpan nilai angka murni
                    return '<span data-order="' . $data->price . '">Rp' . number_format($data->price, 0, ',', '.') . '</span>';
                })
                // menambahkan/mengubah data selain yang ada di database : mengubah data atau untuk btn aksi
                ->addColumn('action', function ($data) {
                    $editUrl = route('admin.subscription-packages.edit', $data->id);
                    $deleteUrl = route('admin.subscription-packages.destroy', $data->id);
                    $books = route('admin.subscription-packages.books', $data->id);

                    $csrf = csrf_field();
                    $method = method_field('DELETE');
                    $btnEdit = '<a href="' . $editUrl . '" class="btn btn-sm btn-warning">Edit</a>';
                    $btnDelete = '
                                <form action="' . $deleteUrl . '"
                                    method="POST" class="d-inline">
                                    ' . $csrf . $method . '
                                    <button type="submit" class="btn btn-sm btn-danger"
                                        onclick="return confirm(\'Apakah Anda yakin ingin menghapus kategori buku ini? \')">
                                        Hapus
                                    </button>
                                </form>
                    ';
                    $btnBooks = '<a href="' . $books . '" class="btn btn-sm btn-warning">books</a>';

                    return $btnEdit . $btnDelete . $btnBooks;
                })

                // menyimpan dari addcolumn yang ada html didalemnya
                ->rawColumns(['color', 'action', 'price'])
                ->toJson();
        }

        return view('admin.subscription-packages.index');
    }

    public function export()
    {
        return Excel::download(new SubscriptionPackagesExport, 'data-paket-langganan.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.subscription-packages.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'color' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        SubscriptionPackage::create($validated);

        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Paket langganan berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        return view('subscription-packages.show', compact('subscriptionPackage'));
    }

    /**
     * Show the form for editing the specifiedsubs resource.
     */
    public function edit(string $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        return view('admin.subscription-packages.edit', compact('subscriptionPackage'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'color' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $subscriptionPackage->update($validated);

        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Paket langganan berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        $subscriptionPackage->delete();

        return redirect()
            ->route('admin.subscription-packages.index')
            ->with('success', 'Paket langganan berhasil dihapus');
    }

    /**
     * Display a listing of subscription packages for users.
     */
    public function userIndex()
    {
        $subscriptionPackages = SubscriptionPackage::all();
        return view('subscription-packages.index', compact('subscriptionPackages'));
    }
    public function checkoutPage($id)
    {
        $subscriptionPackage = SubscriptionPackage::find($id);
        return view('user.subscription-packages.checkout', compact('subscriptionPackage'));
    }
    public function checkout(Request $request, $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        SubscriptionPackageUser::create([
            'subscription_package_id' => $subscriptionPackage->id,
            'user_id' => Auth::id(),
            'expired_date' => now()->addDays(30)->format('Y-m-d')
        ]);
        return redirect()->route('home')->with('success', 'Pembayaran berhasil terima kasih telah berlangganan');
    }
}
