@extends('layout.app')

@section('content')
<div class="container mt-5">
    <h1 class="mb-1">Admin Dashboard</h1>
    <p class="text-muted">Welcome, {{ Auth::user()->name }}!</p>

    <!-- Bagian 3 Card Statistik -->
    <div class="row mt-4">
        <!-- Total Buku -->
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-primary text-white rounded p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-book fs-4"></i> <!-- Pastikan Bootstrap Icons dimuat -->
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 text-uppercase" style="font-size: 0.8rem;">Total Buku</h6>
                        <h3 class="mb-0">{{ $totalBuku }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Langganan -->
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-success text-white rounded p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-crown fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 text-uppercase" style="font-size: 0.8rem;">Total Langganan</h6>
                        <h3 class="mb-0">{{ $totalLangganan }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pembelian -->
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-primary text-white rounded p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-cart fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 text-uppercase" style="font-size: 0.8rem;">Total Pembelian</h6>
                        <h3 class="mb-0">{{ $totalPembelian }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bagian 2 Chart Berjajar -->
    <div class="row mt-4">
        <!-- Chart Kategori Buku -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="bookCategoriesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Pembelian -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div style="height: 300px;">
                        <canvas id="PembeliChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <!-- Pastikan Chart.js sudah dimuat, jika belum tambahkan CDN ini di layout -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

       <script>
        // 1. Chart Kategori Buku (Warna Biru Muda)
        const ctxCategories = document.getElementById('bookCategoriesChart');
        new Chart(ctxCategories, {
            type: 'bar',
            data: {
                labels: @json($labels),
                datasets: [{
                    label: 'Jumlah Buku di Tiap Kategori',
                    data: @json($data),
                    backgroundColor: '#8bb9e1',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 } // Ubah ke 1 karena buku tidak mungkin setengah
                    }
                }
            }
        });

        // 2. Chart Pembelian (Warna Oranye)
        const ctxPembeli = document.getElementById('PembeliChart');
        new Chart(ctxPembeli, {
            type: 'bar',
            data: {
                labels: @json($labelsPembeli),
                datasets: [{
                    label: 'Jumlah Pembelian Buku Tahun Ini',
                    data: @json($dataPembeli),
                    backgroundColor: '#ffa500',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 } // Menghilangkan angka desimal (0.5, 1.5) di sumbu Y
                    }
                }
            }
        });
    </script>
@endpush
