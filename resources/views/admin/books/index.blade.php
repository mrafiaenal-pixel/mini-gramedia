@extends('layout.app')
@section('content')
    <div class="container mt-3">
        @if (session()->get('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="d-flex justify-content-between">
            <h3>Data Buku</h3>
            <div>
                <a href="{{ route('admin.books.export') }}" class="btn btn-primary me-2">Export Excel</a>
                <a href="{{ route('admin.books.create') }}" class="btn btn-success">Tambah Data Buku</a>
            </div>
        </div>
        <table class="table table-bordered mt-3" id="data-buku">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sampul buku</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>

            </tbody>
        </table>
    </div>

    <!-- Modal Detail Buku -->
    <div class="modal modal-blur fade" tabindex="-1" role="dialog" aria-hidden="true" id="modal-detail">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" style="font-size: 1.1rem;">Detail Informasi Buku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body pt-3">
                    <!-- BAGIAN ATAS: Cover & Info Utama (Sejajar ke samping) -->
                    <div class="row align-items-start">
                        <!-- Kolom Kiri: Cover Buku -->
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            <img src="" id="data-cover" class="img-fluid rounded shadow-sm"
                                style="width: 100%; max-height: 250px; object-fit: cover;">
                        </div>

                        <!-- Kolom Kanan: Detail Informasi (Judul, Kategori, Harga, Penulis, dll) -->
                        <div class="col-md-8">
                            <h4 class="text-primary fw-bold mb-1" id="data-title"></h4>
                            <span class="badge bg-info bg-opacity-10 text-info px-2 py-1 mb-3" id="data-category"></span>

                            <div class="row">
                                <!-- Sub-Kolom Kiri -->
                                <div class="col-6">
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Harga</span>
                                        <span class="fw-bold text-success" id="data-price"
                                            style="font-size: 1.05rem;"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Penerbit</span>
                                        <span class="fw-semibold text-dark" id="data-publisher"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Tanggal Rilis</span>
                                        <span class="fw-semibold text-dark" id="data-release-date"></span>
                                    </div>
                                </div>

                                <!-- Sub-Kolom Kanan -->
                                <div class="col-6">
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Penulis</span>
                                        <span class="fw-semibold text-dark" id="data-writer"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Bahasa</span>
                                        <span class="fw-semibold text-dark" id="data-language"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="text-muted d-block" style="font-size: 0.85rem;">Jumlah Halaman</span>
                                        <span class="fw-semibold text-dark"><span id="data-page-of-book"></span>
                                            Halaman</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3 text-muted">

                    <!-- BAGIAN BAWAH: Deskripsi Buku dengan Scrollbar -->
                    <div class="row">
                        <div class="col-12">
                            <label class="fw-bold text-secondary mb-2"
                                style="font-size: 0.8rem; letter-spacing: 0.5px;">DESKRIPSI BUKU</label>
                            <div class="p-3 bg-light border rounded" style="max-height: 180px; overflow-y: auto;">
                                <div id="data-description" class="text-muted" style="font-size: 0.95rem; line-height: 1.5;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/3.1.2/css/dataTables.dataTables.min.css" />
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"
        integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/3.1.2/js/dataTables.min.js"></script>

    <script>
        $(document).ready(function() {
            $("#data-buku").DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.books.index') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'coverImg',
                        name: 'coverImg',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'title',
                        name: 'title'
                    },
                    {
                        data: 'book_category_id',
                        name: 'bookCategory.name'
                    },
                    {
                        data: 'price',
                        name: 'price'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });
            $("#data-buku").on('click', ".btn-detail", function() {
                const btn = $(this);

                let title = btn.data('title');
                let category = btn.data('category');
                let price = btn.data('price');
                let publisher = btn.data('publisher');
                let writer = btn.data('writer');
                let pageOfBook = btn.data('pageOfBook');
                let releaseDate = btn.data('releaseDate');
                let language = btn.data('language');
                let description = btn.data('description');

                $('#data-title').text(title);
                $('#data-category').text(category);
                $('#data-price').text(price);
                $('#data-publisher').text(publisher);
                $('#data-writer').text(writer);
                $('#data-page-of-book').text(pageOfBook);
                $('#data-release-date').text(releaseDate);
                $('#data-language').text(language);

                // Menggunakan .html() agar tag HTML/Rich Text editor (bold, paragraf) tetap berfungsi di dalam kotak scroll
                $('#data-description').html(description || '-');

                let cover = btn.data('cover');
                $('#data-cover').attr("src", cover);

                $('#modal-detail').modal("show");
            });
        });
    </script>
@endpush
