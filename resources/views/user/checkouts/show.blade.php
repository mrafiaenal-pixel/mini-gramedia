@extends('layout.app')

@section('content')
    <div class="container mt-5">
        <div class="row justify-content-center">

            <div class="col-12 col-md-8 col-lg-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">

                        <!-- Bagian Header: No Pesanan & Tanggal -->
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary">No. Pesanan</span>
                            <span class="fw-semibold">{{ $checkout->order_code }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="text-secondary">Tanggal</span>
                            <span class="text-secondary">
                                <!-- Disesuaikan dengan format gambar: DD/MM/YYYY HH:MM -->
                                {{ \Carbon\Carbon::parse($checkout->created_at)->format('d/m/Y H:i') }}
                            </span>
                        </div>

                        <hr class="text-muted">

                        <!-- List Item -->
                        @foreach ($checkout->checkoutBooks as $item)
                            <div class="d-flex justify-content-between mt-3">
                                <span>{{ $item->book->title ?? ($item->subscriptionPackage->name ?? 'Item') }}</span>
                                <!-- Sesuai gambar, angka saja tanpa Rp di list item -->
                                <span>{{ number_format($item->price, 0, ',', '.') }}</span>
                            </div>
                        @endforeach

                        <hr class="text-muted">

                        <!-- Total Harga -->
                        <div class="d-flex justify-content-between mt-3 mb-4">
                            <h6 class="fw-bold mb-0 text-uppercase">TOTAL</h6>
                            <h6 class="fw-bold mb-0">Rp {{ number_format($checkout->total_price, 0, ',', '.') }}</h6>
                        </div>

                        <!-- Tombol Pembayaran -->
                        <div class="text-center mt-2">
                            @if ($checkout->status === 'pending')
                                @if ($checkout->snap_token)
                                    <button class="btn btn-primary px-4 py-2" id="pay-button">Bayar Sekarang</button>
                                @else
                                    <div class="alert alert-warning mb-0">Pembayaran belum siap. Muat ulang halaman ini.
                                    </div>
                                @endif
                            @elseif (in_array(strtolower($checkout->status), ['paid', 'done']))
                                <span class="badge bg-green-lt text-green mb-2 px-3 py-2">LUNAS</span>
                                <br>
                                <a href="{{ route('checkouts.pdf', $checkout->id) }}"
                                    class="btn btn-secondary px-4 py-2">Unduh (.pdf)</a>
                            @else
                                <span
                                    class="badge bg-danger-lt text-danger px-3 py-2">{{ strtoupper($checkout->status) }}</span>
                            @endif
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($checkout->status == 'pending')
        <script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const payButton = document.querySelector('#pay-button');
                const snapToken = @json($snapToken ?? null);

                if (!payButton || !snapToken) {
                    return;
                }

                const finishUrl = @json(url('checkouts/' . $checkout->id . '/finish'));

                payButton.addEventListener('click', function(e) {
                    e.preventDefault();

                    snap.pay(snapToken, {
                        onSuccess: function(result) {
                            window.location.href =
                                finishUrl +
                                '?status=success&order_id=' +
                                encodeURIComponent(result.order_id);
                        },
                        onPending: function(result) {
                            window.location.href =
                                finishUrl +
                                '?status=pending&order_id=' +
                                encodeURIComponent(result.order_id);
                        },
                        onError: function(result) {
                            window.location.href =
                                finishUrl +
                                '?status=error&order_id=' +
                                encodeURIComponent(result.order_id);
                        },
                        onClose: function() {
                            window.location.reload();
                        }
                    });
                });
            });
        </script>
    @endif
@endpush
