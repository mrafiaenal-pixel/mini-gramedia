@extends('layout.app')

@section('content')
    <div class="container py-4">
        <h2>Kategori: {{ $category->name }}</h2>
        @if ($books->isEmpty())
            <p>tidak ada hasil di temukan</p>
        @else
            <div class="d-flex justify-content-end mt-3">
                <select name="sort" onchange="location = this.value;" class="form-select w-auto">
                    <option value="{{ request()->fullUrlWithQuery(['sort' => 'latest']) }}"
                        {{ ($sort ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                    <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_asc']) }}"
                        {{ ($sort ?? 'latest') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                    <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_desc']) }}"
                        {{ ($sort ?? 'latest') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                </select>
            </div>
            <div class="row mt-3">
                @foreach ($books as $book)
                    <div class="col-md-3 px-2">
                        <div class="card">
                            <div class="card-body">
                                <img class="d-block mx-auto w-75 h-50" src="{{ asset($book->cover) }}" alt="">
                                <div class="d-flex gap-2 mt-2">
                                    <p class="badge"><i class="fa-solid fa-mobile"></i>PDF</p>
                                    <p class="badge">{{ $book->page_of_book }}</p>
                                </div>
                                <div>
                                    <h5>
                                        <span style="font-size: 0.8rem;" class="text-secondary">{{ $book->writer }}</span>
                                        <br>
                                        <span style="font-size: 1rem">{{ $book->title }}</span>
                                    </h5>
                                    <h4 style="font-size: 1.2rem; font-weight: bold;">
                                        {{ number_format($book->price, 0, ',', '.') }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection
