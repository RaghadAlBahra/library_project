<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\Book;
use App\Models\CartItem;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request){
        $items = $request->user()
        ->cartItems()->with('book.category')
        ->latest()->get();

        $totalPrice = $items->sum(fn (CartItem $item) => (float) $item->book->price * $item->quantity);

        return response()->json([
            'items' => $items,
            'total_price' => round($totalPrice, 2),
        ]);
    }

        public function store(StoreCartItemRequest $request)
    {
        $data = $request->validated();
        $book = Book::findOrFail($data['book_id']);

        if ($book->stock < $data['quantity']) {
            return response()->json([
                'message' => 'Requested quantity exceeds available stock.',
            ], 422);
        }

        $item = $request->user()->cartItems()->updateOrCreate(
            ['book_id' => $book->id],
            [
                'quantity' => $data['quantity'],
                'return_date' => $data['return_date'],
            ]
        );

        $item->load('book.category');

        return response()->json([
            'message' => 'Book added to cart.',
            'item' => $item,
        ], 201);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem)
    {
        if ($cartItem->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validated();
        $newQuantity = $data['quantity'] ?? $cartItem->quantity;

        if ($cartItem->book->stock < $newQuantity) {
            return response()->json([
                'message' => 'Requested quantity exceeds available stock.',
            ], 422);
        }

        $cartItem->update($data);
        $cartItem->load('book.category');

        return response()->json([
            'message' => 'Cart item updated.',
            'item' => $cartItem,
        ]);
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        if ($cartItem->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $cartItem->delete();

        return response()->json([
            'message' => 'Cart item removed.',
        ]);
    }


}
