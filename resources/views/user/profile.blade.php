@extends('layout.app')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        {{-- Sisi Kiri: Profil & Summary --}}
        <div class="col-lg-3 col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    {{-- User Info Header --}}
                    <div class="d-flex align-items-center mb-4">
                        <div class="avatar avatar-md rounded bg-secondary-lt fw-bold fs-3 text-secondary me-3" style="width: 52px; height: 52px; display: flex; align-items: center; justify-content: center;">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                        <div>
                            <h4 class="m-0 fw-bold text-dark">{{ $user->name }}</h4>
                            <small class="text-secondary">{{ $user->email }}</small>
                        </div>
                    </div>

                    <hr class="my-3 text-muted">

                    {{-- Profil Summary --}}
                    <h5 class="text-primary fw-bold mb-3">Profil Summary</h5>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-secondary">Koleksi Buku</span>
                        <span class="fw-bold text-dark">{{ $bookCount }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-secondary">Langganan</span>
                        <span class="fw-bold text-dark">{{ $subscriptionCount }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sisi Kanan: Transaksi & Riwayat --}}
        <div class="col-lg-9 col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <h3 class="fw-bold m-0 text-dark">Transaksi</h3>
                        <div style="min-width: 200px;">
                            <label class="form-label text-secondary small mb-1">Jenis Transaksi</label>
                            <form method="GET" action="{{ route('profile') }}" id="filterForm">
                                <select name="filter" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                    <option value="paket_langganan" {{ $filter == 'paket_langganan' ? 'selected' : '' }}>Paket Langganan</option>
                                    <option value="checkout" {{ in_array($filter, ['checkout', 'buku']) ? 'selected' : '' }}>Checkout</option>
                                </select>
                            </form>
                        </div>
                    </div>

                    @if ($filter == 'paket_langganan')
                        {{-- Daftar Transaksi Paket Langganan --}}
                        <div class="d-flex flex-column gap-3">
                            @forelse ($subscriptionTransactions as $sub)
                                <div class="border rounded p-3 bg-white">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-secondary">
                                            {{ $sub->created_at ? $sub->created_at->format('d M Y, H:i') : '-' }}
                                        </small>
                                        <span class="badge bg-green-lt text-green fw-semibold px-2 py-1">
                                            Transaksi Sukses
                                        </span>
                                    </div>
                                    <hr class="my-2 text-muted">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="fw-bold text-dark fs-4">
                                                {{ $sub->subscriptionPackage->name ?? 'Paket Langganan' }}
                                            </span>
                                            <span class="badge bg-danger text-white rounded-pill px-3 py-1">
                                                Berlaku sd : {{ \Carbon\Carbon::parse($sub->expired_date)->format('d M Y') }}
                                            </span>
                                        </div>
                                        <div class="text-end">
                                            <div class="text-secondary small">Total Pembayaran</div>
                                            <div class="fw-bold text-dark fs-4">
                                                Rp {{ number_format($sub->subscriptionPackage->price ?? 0, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5">
                                    <i class="fa-solid fa-receipt fs-1 text-muted mb-2"></i>
                                    <p class="text-secondary m-0">Belum ada riwayat transaksi paket langganan.</p>
                                </div>
                            @endforelse
                        </div>
                    @else
                        {{-- Daftar Transaksi Checkout Buku --}}
                        <div class="d-flex flex-column gap-3">
                            @forelse ($bookTransactions as $checkout)
                                @php
                                    $isPaid = in_array(strtolower($checkout->status), ['paid', 'done']);
                                @endphp
                                <div class="border rounded p-3 bg-white">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <div class="fw-bold text-dark">{{ $checkout->order_code }}</div>
                                            <small class="text-secondary">
                                                {{ $checkout->created_at ? $checkout->created_at->format('d M Y, H:i') : '-' }}
                                            </small>
                                        </div>
                                        <span class="badge {{ $isPaid ? 'bg-green-lt text-green' : 'bg-warning-lt text-warning' }} fw-semibold px-2 py-1">
                                            {{ $isPaid ? 'PAID' : strtoupper($checkout->status) }}
                                        </span>
                                    </div>
                                    <hr class="my-2 text-muted">
                                    <div class="d-flex flex-column gap-2 mb-2">
                                        @foreach ($checkout->checkoutBooks as $item)
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <div class="fw-semibold text-dark">
                                                        {{ $item->book->title ?? ($item->subscriptionPackage->name ?? 'Buku') }}
                                                    </div>
                                                    <small class="text-secondary">Qty: 1</small>
                                                </div>
                                                <div class="fw-semibold text-dark">
                                                    Rp {{ number_format($item->price ?? 0, 0, ',', '.') }}
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <hr class="my-2 text-muted">
                                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
                                        <span class="text-secondary">Total Pembayaran</span>
                                        <div class="text-end">
                                            <div class="fw-bold text-dark fs-4 mb-2">
                                                Rp {{ number_format($checkout->total_price ?? 0, 0, ',', '.') }}
                                            </div>
                                            @if ($isPaid)
                                                <a href="{{ route('checkouts.pdf', $checkout->id) }}" class="btn btn-outline-primary btn-sm">
                                                    Download PDF
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5">
                                    <i class="fa-solid fa-book-open fs-1 text-muted mb-2"></i>
                                    <p class="text-secondary m-0">Belum ada riwayat transaksi buku.</p>
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
