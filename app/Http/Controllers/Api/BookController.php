<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{

    private function formatBook(Book $book, bool $isFavorite): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'stock' => $book->stock,
            'price' => $book->price,
            'description' => $book->description,
            'is_favorite' => $isFavorite,
            'category' => [
                'id' => $book->category?->id,
                'name' => $book->category?->name,
            ],
        ];
    }

    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($catQuery) use ($search) {
                        $catQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%");
                    });
            });
        }

        $books = $query->latest()->get();
        $favoriteIds = $request->user()
            ? $request->user()->favorites()->pluck('book_id')->all()
            : [];

        $items = $books->map(function (Book $book) use ($favoriteIds) {
            return $this->formatBook($book, in_array($book->id, $favoriteIds, true));
        });

        return response()->json([
            'books' => $items,
        ]);
    }

    public function show(Request $request , Book $book){
        $book->load('category');
        $isFavorite = $request->user()
        ? $request->user()->favorites()->where('book_id',$book->id)->exists()
        :false;
        return response()->json([
            'book' => $this->formatBook($book, $isFavorite),
        ]);
    }

    


}
