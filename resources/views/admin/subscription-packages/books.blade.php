@extends('layout.app')

@section('content')
    <div class="container mt-3">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="justify-content-betweens">
            <h3>Data Buku yang akan dipilih untuk paket langganan</h3>
            <form action="{{ route('admin.subscription-packages.books.store', $subscriptionPackage->id) }}" id="book-form"
                method="POST">
                @csrf
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Daftar Buku</span>
                        <button type="submit" id="btnSubmitBooks" class="btn btn-primary d-none">
                            <i class="fas fa-plus me-1"></i>Tambah ke Paket Langganan (<span id="selectedCount">0</span>)
                        </button>
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered mt-3" id="data-buku">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>#</th>
                                    <th>Sampul Buku</th>
                                    <th>Judul</th>
                                    <th>Penulis</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $("#data-buku").DataTable({
                // menampilkan ikon loading
                processing: true,
                // menggunakan server side (data diproses di controller)
                serverSide: true,
                // routing yang memproses datatables
                ajax: "{{ route('admin.subscription-packages.books', $subscriptionPackage->id) }}",
                // isi td dari tablenya
                columns: [{
                        data: 'id',
                        name: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            if (row.checkAdded === 'Ya') { // <-- Gunakan row.checkAdded
                                return '';
                            }
                            return '<input type="checkbox" value="' + data +
                                '" name="book_ids[]" class="book-checkbox"> ';
                        }
                    },
                    {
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
                        data: 'writer',
                        name: 'writer'
                    },
                    {
                        data: 'book_categories_id',
                        name: 'bookCategory.name'
                    },
                    {
                        data: 'price',
                        name: 'price'
                    },
                ]
            });

            function updateButtonVisibility() {
                let checkedCount = $('.book-checkbox:checked').length;
                $('#selectedCount').text(checkedCount);
                if (checkedCount > 0) {
                    $('#btnSubmitBooks').removeClass('d-none');
                } else {
                    $('#btnSubmitBooks').addClass('d-none');
                }
            }

            $('#data-buku tbody').on('change', '.book-checkbox', function() {
                updateButtonVisibility();
            });

        });
    </script>
@endpush
