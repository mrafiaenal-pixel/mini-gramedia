<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use App\Models\Checkout;
use App\Models\CheckoutBook;
use App\Models\SubscriptionPackageUser;
use App\Models\BookCategory;

class UserController extends Controller
{
    // Request -> mengambil value data: bisa dari input atau url
    public function register(Request $request)
    {
        // validasi
        // argumen wajib
        $validasiData = $request->validate([
            // 'nama_input' => ['jenis_validasi']
            'name' => ['required', 'min:3'], // 'name' harus sama dengan name=''
            // unique:table,email = data email tidak boleh duplikat
            'email' => ['required', 'email', 'unique:users,email', 'email:rfc,dns'],
            // untuk mengecek apakah password sudah pernah bocor di internet atau belum, jika sudah maka akan menolak password tersebut
            'password' => ['required', 'min:8', 'max:10', Password::min(8)->max(10)->uncompromised(), 'confirmed']
        ], [
            // teks err yang bakal muncul kalau validasi gagal
            // 'nama_input.jenis_validasi' => 'pesan
            // argumen 2
            'name.required' => 'Nama lengkap harus diisi',
            'name.min' => 'Nama lengkap harus diisi minimal 3 karakter',
            'email.required' => 'Email harus diisi',
            'email.unique' => 'Email harus diisi dengan data yang belum terdaftar',
            'password.unique' => 'Password harus diisi',
            'password.min' => 'Password harus diisi minimal 8 karakter',
            'password.max' => 'Password harus diisi hanya sampai 10 karakter',
            'password.confirmed' => 'Password harus sama dengan konfirmasi password yang diberikan '

        ]);
        $createAkun = User::create([
            'name' => $validasiData['name'],
            'email' => $validasiData['email'],
            'password' => Hash::make($validasiData['password']) // untuk mengubah password menjadi hash/enkripsi
        ]);
        return redirect()->route('login')->with('success', 'Akun berhasil dibuat, silahkan login');
    }
    public function login(Request $request)
    {
        $validasiData = $request->validate([
            'email' => ['required'],
            'password' => ['required']
        ], [
            'email.required' => 'Email harus diisi',
            'password.required' => 'Password harus diisi'
        ]);
        $auth = $request->except('_token');

        // $checkout = Auth::attempt($auth); // ada dua fungsi akan mengecek pasangan email dan password, jika cocok maka akan login dan return true, jika tidak cocok maka return false
        // if ($checkout) {
        //     // jika berhasil login
        //     $request->session()->regenerate(); // untuk menghindari session fixation, yaitu session yang sama digunakan oleh user lain // untuk menghindari session fixation, yaitu session yang sama digunakan oleh user lain\
        //     return redirect()->route('home')->with('success', 'Selamat datang ' . Auth::user()->name);
        // } else {
        //     // jika gagal login
        //     return redirect()->route('login')->with('error', 'Email atau password salah')->withInput();
        // }

        if (Auth::attempt($validasiData)) {
            $request->session()->regenerate();
            if (Auth::user()->role == 'admin') {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang ' . Auth::user()->name);
            } else {
                return redirect()->route('home')->with('success', 'Selamat datang ' . Auth::user()->name);
            }
        } else {
            return redirect()->route('login')->with('error', 'Email atau password salah')->withInput();
        }
    }
    public function logout($request)
    {
        Auth::logout();
        // mmbuat ssession baru untuk user yang baru login, agar tidak bisa menggunakan session lama
        $request->session()->invalidate();

        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Berhasil logout');
    }
    public function adminDashboard()
    {
        $bookCategories = BookCategory::latest()->limit(10)->withCount('books')->get();
        $labels = $bookCategories->pluck('name');
        $data   = $bookCategories->pluck('books_count');

        // Filter Tahun Ini (Agar sinkron dengan grafik)
        $currentYear = now()->year;

        $totalPembelian = Checkout::whereIn('status', ['paid', 'Done'])
            ->whereYear('created_at', $currentYear)
            ->count();

        $totalLangganan = SubscriptionPackageUser::whereYear('created_at', $currentYear)->count();

        $totalBuku = CheckoutBook::whereHas('checkout', function ($q) use ($currentYear) {
            $q->whereIn('status', ['paid', 'Done'])
                ->whereYear('created_at', $currentYear);
        })->count();

        $labelsPembeli = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        // PERBAIKAN: Ubah User:: menjadi Checkout:: dan hapus whereHas
        $perBulan = Checkout::selectRaw('MONTH(created_at) as bulan, COUNT(*) as total')
            ->whereIn('status', ['paid', 'Done'])
            ->whereYear('created_at', $currentYear)
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        $dataPembeli = collect(range(1, 12))
            ->map(fn($b) => (int) ($perBulan[$b] ?? 0))
            ->all();

        return view('admin.dashboard', compact(
            'totalBuku',
            'totalLangganan',
            'totalPembelian',
            'labels',
            'data',
            'labelsPembeli',
            'dataPembeli'
        ));
    }
    public function profile(Request $request)
    {
        $user = Auth::user();
        $bookCount = CheckoutBook::whereHas('checkout', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->whereIn('status', ['paid', 'Done']);
        })->count();
        $subscriptionCount = SubscriptionPackageUser::where('user_id', $user->id)->count();

        $filter = $request->get('filter', 'paket_langganan');

        $subscriptionTransactions = SubscriptionPackageUser::with('subscriptionPackage')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $bookTransactions = Checkout::with(['checkoutBooks.book', 'checkoutBooks.subscriptionPackage'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('user.profile', compact(
            'user',
            'bookCount',
            'subscriptionCount',
            'filter',
            'subscriptionTransactions',
            'bookTransactions'
        ));
    }
}
