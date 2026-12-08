<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CheckoutOrderRequest;
use App\Http\Requests\Order\UpdateBorrowerOrderStatusRequest;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with('items.book.category')
            ->latest()
            ->get();

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $order->load('items.book.category');

        return response()->json([
            'order' => $order,
        ]);
    }

    public function checkout(CheckoutOrderRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $cartItems = $user->cartItems()->with('book')->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'message' => 'Your cart is empty.',
            ], 422);
        }

        try {
            $order = DB::transaction(function () use ($user, $data, $cartItems) {
                $totalPrice = 0;

                foreach ($cartItems as $cartItem) {
                    $book = Book::lockForUpdate()->findOrFail($cartItem->book_id);

                    if ($book->stock < $cartItem->quantity) {
                        throw new \RuntimeException("Insufficient stock for book: {$book->title}");
                    }

                    $totalPrice += (float) $book->price * $cartItem->quantity;
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'address' => $data['address'],
                    'payment_method' => $data['payment_method'],
                    'payment_status' => 'unpaid',
                    'status' => 'preparing',
                    'total_price' => round($totalPrice, 2),
                ]);

                foreach ($cartItems as $cartItem) {
                    $order->items()->create([
                        'book_id' => $cartItem->book_id,
                        'quantity' => $cartItem->quantity,
                        'return_date' => $cartItem->return_date,
                        'unit_price' => $cartItem->book->price,
                    ]);
                }

                $user->cartItems()->delete();

                $librarians = User::role('librarian')->get();
                foreach ($librarians as $librarian) {
                    $librarian->appNotifications()->create([
                        'title' => 'New Borrow Order',
                        'body' => "A new order #{$order->id} was placed by {$user->name}.",
                        'type' => 'new_order',
                    ]);
                }

                return $order->load('items.book.category');
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Order placed successfully.',
            'order' => $order,
        ], 201);
    }

    // public function updateStatus(UpdateBorrowerOrderStatusRequest $request, Order $order)
    // {
    //     if ($order->user_id !== $request->user()->id) {
    //         return response()->json(['message' => 'Forbidden.'], 403);
    //     }

    //     $newStatus = $request->validated()['status'];

    //     try {
    //         DB::transaction(function () use ($order, $newStatus) {
    //             $order->load('items.book');

    //             if ($order->status !== 'shipped' && $newStatus === 'shipped') {
    //                 foreach ($order->items as $item) {
    //                     $book = Book::lockForUpdate()->findOrFail($item->book_id);

    //                     if ($book->stock < $item->quantity) {
    //                         throw new \RuntimeException("Insufficient stock for book: {$book->title}");
    //                     }

    //                     $book->decrement('stock', $item->quantity);
    //                 }
    //             }

    //             $order->update(['status' => $newStatus]);
    //         });
    //     } catch (\RuntimeException $e) {
    //         return response()->json([
    //             'message' => $e->getMessage(),
    //         ], 422);
    //     }

    //     return response()->json([
    //         'message' => 'Order status updated successfully.',
    //         'order' => $order->fresh()->load('items.book.category'),
    //     ]);
    // }
}
