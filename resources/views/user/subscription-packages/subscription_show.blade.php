@extends('layout.app')

@section('content')
    {{-- BANNER ATAS --}}
    <div class="container-fluid py-5 mb-4"
        style="background: linear-gradient(to right, #fdfbfb, #ebedee); border-bottom: 1px solid #eee;">
        <div class="container text-center">
            <h1 class="fw-bold" style="color: #d63384; letter-spacing: 2px; text-transform: uppercase;">
                {{ $subscriptionPackage->name }}
            </h1>
            <p class="text-muted mt-2">
                {{ $subscriptionPackage->description ?? 'Cocok untuk penikmat cerita yang mengunggah emosi dan menghidupkan imajinasi' }}
            </p>
        </div>
    </div>

    <div class="container pb-5">
        {{-- HEADER PAKET & HARGA --}}
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div>
                <h4 class="fw-bold mb-0">{{ $subscriptionPackage->name }}</h4>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div>
                    {{-- Sesuaikan dengan field harga asli di database kamu --}}
                    <span
                        class="text-danger fw-bold fs-5">{{ number_format($subscriptionPackage->price, 0, ',', '.') }}</span>
                    <span
                        class="text-muted text-decoration-line-through ms-1">{{ number_format($subscriptionPackage->price + 999, 0, ',', '.') }}</span>
                </div>
                <a href="{{ route('subscription-packages.checkout.page', $subscriptionPackage->id) }}"
                    class="btn btn-primary px-4 py-2" style="border-radius: 5px;">
                    Langganan sekarang
                </a>
            </div>
        </div>

        {{-- SEARCH BAR --}}
        <div class="d-flex justify-content-center mb-5">
            <form action="{{ route('subscription.show', $subscriptionPackage->id) }}" method="GET" class="w-50">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0" style="border-radius: 20px 0 0 20px;">
                        <i class="fa-solid fa-magnifying-glass text-muted"></i>
                    </span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Cari buku..."
                        value="{{ request('search') }}" style="border-radius: 0 20px 20px 0;">
                </div>
            </form>
        </div>

        {{-- GRID BUKU --}}
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
            @forelse ($subscriptionPackageBooks as $book)
                <div class="col">
                    <div class="card h-100 border-0 shadow-sm">
                        {{-- Gambar Buku --}}
                        <img class="card-img-top p-3 mx-auto" src="{{ asset($book->cover) }}" alt="{{ $book->title }}"
                            style="height: 200px; object-fit: contain;">

                        <div class="card-body pt-0">
                            {{-- Badge PDF & Halaman --}}
                            <div class="d-flex gap-2 mb-2">
                                <span class="badge bg-light text-dark border"><i class="fa-solid fa-mobile-screen"></i>
                                    PDF</span>
                                <span class="badge bg-light text-dark border">{{ $book->page_of_book }} Halaman</span>
                            </div>

                            {{-- Judul & Penulis --}}
                            <h6 class="card-title fw-bold text-truncate mb-1" title="{{ $book->title }}">
                                {{ $book->title }}</h6>
                            <p class="card-text text-muted small mb-2">{{ $book->writer }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center py-5">
                    <h5 class="text-muted">Buku tidak ditemukan di paket ini.</h5>
                </div>
            @endforelse
        </div>
    </div>
@endsection
