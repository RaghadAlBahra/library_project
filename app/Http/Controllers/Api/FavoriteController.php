<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Favorite\ToggleFavoriteRequest;
use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $books = $request->user()
            ->favoriteBooks()
            ->with('category')
            ->latest('books.created_at')
            ->get()
            ->map(function (Book $book) {
                return [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'stock' => $book->stock,
                    'price' => $book->price,
                    'description' => $book->description,
                    'is_favorite' => true,
                    'category' => [
                        'id' => $book->category?->id,
                        'name' => $book->category?->name,
                        'name_en' => $book->category?->name_en,
                    ],
                ];
            });

        return response()->json([
            'favorites' => $books,
        ]);
    }

    public function toggle(ToggleFavoriteRequest $request)
    {
        $bookId = $request->validated()['book_id'];
        $user = $request->user();

        $existing = $user->favorites()->where('book_id', $bookId)->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'message' => 'Removed from favorites.',
                'is_favorite' => false,
            ]);
        }

        $user->favorites()->create(['book_id' => $bookId]);

        return response()->json([
            'message' => 'Added to favorites.',
            'is_favorite' => true,
        ]);
    }

}
