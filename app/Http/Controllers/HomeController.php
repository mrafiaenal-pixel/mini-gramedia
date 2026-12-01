<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubscriptionPackage;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\SubscriptionPackageBook;

class HomeController extends Controller
{
    public function index()
    {
        $subscriptionPackages = SubscriptionPackage::latest()->take(3)->get();
        $latestBooks = Book::orderBy('created_at', 'desc')->limit(10)->get();
        $freeBooks = Book::where('price', 0)->orderBy('created_at', 'desc')->limit(6)->get();
        return view('home', compact('subscriptionPackages', 'latestBooks', 'freeBooks'));
    }
    public function search(Request $request)
    {
        $query = $request->input('q');
        $Books = Book::where('title', 'like', '%' . $query . '%')
            ->orWhere('writer', 'like', '%' . $query . '%')
            ->get();
        return view('search_result', compact('Books', 'query'));
    }
    public function showCategory(Request $request, $id)
    {
        $category = BookCategory::findOrFail($id);
        $sort = $request->input('sort', 'latest');

        $books = Book::where('book_category_id', $id);
        switch ($sort) {
            case 'price_asc':
                $books->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $books->orderBy('price', 'desc');
                break;
            default:
                $books->orderBy('created_at', 'desc');
                break;
        }

        $books = $books->paginate(12)->appends($request->except('page'));

        return view('category_show', compact('category', 'books', 'sort'));
    }
    public function showSubscription(Request $request, $id)
    {
        $subscriptionPackage = SubscriptionPackage::findOrFail($id);
        $bookIds = SubscriptionPackageBook::where('subscription_package_id', $id)->pluck('book_id');
        $query = Book::whereIn('id', $bookIds);
        if ($request->has('search') && $request->search != '') {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $subscriptionPackageBooks = $query->get();

        return view('user.subscription-packages.subscription_show', compact('subscriptionPackage', 'subscriptionPackageBooks'));
    }
}
