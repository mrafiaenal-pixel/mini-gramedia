@extends('layout.app')

@section('content')
    <div class="container mt-4">
        <h2 class="fw-bold mb-4">Keranjang Belanja</h2>

        {{-- Perbaikan Logika Notifikasi --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-4">

            {{-- bagian kiri --}}
            <div class="col-lg-8">
                <div class="cart border rounded-3 p-3 mb-3 shadow-sm bg-white">

                    {{-- Checkbox Pilih Semua --}}
                    <div class="form-check d-flex align-items-center mb-4">
                        <input class="form-check-input me-2" type="checkbox" id="check-all" checked
                            style="width: 1.2rem; height: 1.2rem; cursor: pointer;">
                        <label class="form-check-label fw-medium mt-1" for="check-all" style="cursor: pointer;">
                            <span id="cart-count">{{ $carts->count() }}</span> Buku Terpilih
                        </label>
                    </div>

                    {{-- list yang di masukkan ke keranjang --}}
                    @forelse ($carts as $cart)
                        <div class="card border rounded-3 p-3 mb-3 shadow-sm position-relative bg-white">
                            <div class="d-flex align-items-center">
                                {{-- checkbox item --}}
                                <div class="form-check me-3">
                                    <input type="checkbox" class="form-check-input item-checkbox" name="selected_carts[]"
                                        value="{{ $cart->id }}"
                                        data-price="{{ $cart->subscriptionPackage ? $cart->subscriptionPackage->price : $cart->book->price ?? 0 }}"
                                        checked style="width: 1.2rem; height: 1.2rem; cursor: pointer;">
                                </div>

                                {{-- gambar --}}
                                <div class="flex-shrink-0 me-3">
                                    <img src="{{ $cart->book->cover ?? '' }}" alt="{{ $cart->book->title ?? 'Tanpa Buku' }}"
                                        class="rounded" style="width: 75px; height: 105px; object-fit: cover;">
                                </div>

                                {{-- Info Buku --}}
                                <div class="flex-grow-1">
                                    <div class="text-muted small mb-1">
                                        {{ $cart->book->writer ?? 'Penulis Tidak di Ketahui' }}
                                    </div>
                                    <h5 class="fw-bold mb-0 text-dark">
                                        {{ $cart->book->title ?? 'Judul Buku' }}
                                    </h5>
                                </div>

                                @php
                                    $price = $cart->subscriptionPackage
                                        ? $cart->subscriptionPackage->price
                                        : $cart->book->price ?? 0;
                                @endphp

                                {{-- Harga & Badge --}}
                                <div class="text-end me-4">
                                    <h5 class="fw-bold mb-1 text-dark">
                                        Rp {{ number_format($price, 0, ',', '.') }}
                                    </h5>
                                    <div class="small">
                                        @if ($cart->subscriptionPackage)
                                            <span
                                                class="badge bg-success text-white rounded-pill px-3">{{ $cart->subscriptionPackage->name }}</span>
                                        @else
                                            <span class="badge bg-primary text-white rounded-pill px-3">Medium</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Tombol Hapus --}}
                                <form action="{{ route('carts.destroy', $cart->id) }}" method="POST"
                                    onsubmit="return confirm('Hapus item ini dari keranjang?')" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger px-3" title="Hapus">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="card p-5 text-center text-muted border rounded-3 bg-white">
                            <p class="mb-0">Keranjang belanja masih kosong</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- bagian kanan (Ringkasan) --}}
            <div class="col-lg-4">
                <div class="card border rounded-4 p-4 shadow-sm position-sticky bg-white" style="top: 20px;">
                    <h5 class="fw-bold mb-4">
                        Ringkasan Keranjang
                    </h5>

                    <div class="d-flex justify-content-between mb-3 text-muted">
                        <span>
                            Total Belanja (<span id="total-selected-count">{{ $carts->count() }}</span> Buku)
                        </span>
                        <span class="text-dark fw-medium"
                            id="total-price-text">Rp{{ number_format($totalPrice, 0, ',', '.') }}</span>
                    </div>

                    <div class="mb-3">
                        @foreach ($carts as $cart)
                            <div
                                class="d-flex justify-content-between mb-2 {{ $cart->needs_package ? 'text-danger' : 'text-muteed' }}">
                                <span class="text-truncate pe-3">{{ $cart->book->title ?? 'Judul Buku' }}</span>
                                <span class="fw-medium">Rp {{ number_format($cart->display_price, 0, ',', '.') }}
                                    @if ($cart->needs_package)
                                        <br><small class="text-danger">perlu membuat paket</small>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between mb-4 align-items-center">
                        <span class="text-muted">Total Belanja</span>
                        <h4 class="text-dark fw-bold mb-0" id="discount-text">
                            Rp{{ number_format($totalPrice, 0, ',', '.') }}</h4>
                    </div>

                    <form method="POST" id="form-checkout" action="{{ route('checkouts.store') }}">
                        @csrf
                        <div id="checkout-inputs"></div>
                        <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-semibold text-white"
                            id="btn-checkout" style="background-color: #0d6efd;">Checkout</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Script JavaScript untuk menghitung total otomatis --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkAll = document.getElementById('check-all');
            const itemCheckboxes = document.querySelectorAll('.item-checkbox');
            const totalPriceText = document.getElementById('total-price-text');
            const discountText = document.getElementById('discount-text');
            const totalSelectedCount = document.getElementById('total-selected-count');
            const checkoutInputs = document.getElementById('checkout-inputs');

            function formatRupiah(angka) {
                return 'Rp' + angka.toLocaleString('id-ID');
            }

            function updateSummary() {
                let totalPrice = 0;
                let totalSelected = 0;
                checkoutInputs.innerHTML = ''; // Reset input tersembunyi

                itemCheckboxes.forEach(function(checkbox) {
                    if (checkbox.checked) {
                        let price = parseInt(checkbox.getAttribute('data-price')) || 0;
                        totalPrice += price;
                        totalSelected++;

                        // Buat input hidden agar data terkirim saat checkout
                        let hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'selected_carts[]';
                        hiddenInput.value = checkbox.value;
                        checkoutInputs.appendChild(hiddenInput);
                    }
                });

                // Update tampilan
                totalPriceText.textContent = formatRupiah(totalPrice);
                discountText.textContent = formatRupiah(totalPrice);
                totalSelectedCount.textContent = totalSelected;
            }

            // Event listener untuk check-all
            if (checkAll) {
                checkAll.addEventListener('change', function() {
                    itemCheckboxes.forEach(function(checkbox) {
                        checkbox.checked = checkAll.checked;
                    });
                    updateSummary();
                });
            }

            // Event listener untuk masing-masing checkbox
            itemCheckboxes.forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    // Cek apakah semua item tercentang, jika iya centang 'check-all'
                    const allChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
                    if (checkAll) checkAll.checked = allChecked;

                    updateSummary();
                });
            });

            // Hitung pertama kali saat halaman dimuat
            updateSummary();
        });
    </script>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            const totalPriceText = document.getElementById('total-price-text');
            const totalCountText = document.getElementById('total-selected-count');
            const cartCount = document.getElementById('cart-count');
            const btnCheckout = document.getElementById('btn-checkout');
            const checkoutInputs = document.getElementById('checkout-inputs');

            // fungsi untuk format rupiah
            const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');

            function updateSummary() {
                // ambil element checkboxes, filter (ambil) hanya yang checked (terceklist)
                const checked = [...checkboxes].filter(cb => cb.checked);

                // reduce : looping kemudian buat nilai baru yang akan disimpan ke variable pembungkus reduce (const total). mempunyai 2 parameter, sum (variable penyimpan data yg sedang diolah), cb (checkbox yang sedang dilooping)
                // dataset : mengambil value dari atribut element HTML yang diawali dengan "data-" (data-price)
                const total = checked.reduce((sum, cb) => sum + Number(cb.dataset.price), 0);

                // textContent : mengubah isi text dari element HTML
                totalPriceText.textContent = rupiah(total);
                totalCountText.textContent = checked.length;
                cartCount.textContent = `(${checked.length})`;

                checkboxes.forEach(cb => {
                    // ambil class summary-row yang spesifik berdasarkan data-cart-id nya
                    const row = document.querySelector(`.summary-row[data-cart-id="${cb.value}"]`);
                    if (row) {
                        if (cb.checked) { // jika checkbox yg sedang di loop diceklis, hilangkan d-none
                            row.classList.remove('d-none');
                        } else { // jika tidak, munculkan d-none (class untuk menyembunyikan element HTML)
                            row.classList.add('d-none');
                        }
                    }
                });

                if (checked.length === 0) {
                    btnCheckout.disabled = true; // Matikan tombol jika tidak ada yang dicentang
                } else {
                    btnCheckout.disabled = false; // Aktifkan tombol jika ada yang dicentang
                }

                // isi nilai default dari HTML yang akan disimpan di const checkoutInputs
                checkoutInputs.innerHTML = '';

                // looping checkbox yg di ceklis (const checked) untuk membuat input hidden yang akan dikirim ke controller saat btn checkout di klik. name dan value sama seperti checkbox
                checked.forEach(cb => {
                    checkoutInputs.innerHTML +=
                        `<input type="hidden" name="selected_carts[]" value="${cb.value}">`;
                });
            }

            // event listener untuk setiap checkbox, jika ada yang berubah (diceklis atau tidak), jalankan fungsi updateSummary
            checkboxes.forEach(cb => cb.addEventListener('change', updateSummary));
        });
    </script>
@endpush
