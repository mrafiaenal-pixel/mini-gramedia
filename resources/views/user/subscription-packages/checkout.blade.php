@extends('layout.app')

@section('content')
    <div class="container my-5">
        <h3>pembayaran</h3>
        <div class="row mt-3">
            <div class="col-8">
                <div class="card">
                    <div class="card-body">
                        <h3 class="text-center">Scan QRcode</h3>
                        <p class="text-center text-secondary">Gunakan aplikasi E wallet atau e bangking anda untuk memindai
                            kode di bawah ini</p>
                        <div class="d-flex justify-content-center">
                            {{-- nanti disini isi qr codenya --}}
                            {!! QrCode::size(250)->generate($subscriptionPackage->id) !!}
                        </div>
                    </div>
                </div>
            </div>
            {{-- section utnuk detail pembayata --}}
            <div class="col-4 ps-2">
                <div class="card">
                    <form class="card-body" action="{{ route('subscription-packages.checkout', $subscriptionPackage->id) }}"
                        method="POST">
                        @csrf
                        <h4>Detail</h4>
                        <div class="d-flex justify-content-between">
                            <p>total item</p>
                            <div class="text-secondary">i</div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <h4>Total Harga</h4>
                            <div class="text-secondary">Rp.{{ number_format($subscriptionPackage->price, 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="d-flex justify-content-between text-danger">
                            <h4>Total Diskon</h4>
                            <div class="text-secondary">Rp.{{ number_format($subscriptionPackage->discount, 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <h4>Total Bayar</h4>
                            <div class="text-primary">Rp.{{ number_format($subscriptionPackage->final_price, 0, ',', '.') }}
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary rounded-pill mt-2 w-100  ">Bayar Sekarang</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
@endsection
