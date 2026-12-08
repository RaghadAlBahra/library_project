<?php

namespace App\Http\Controllers;

use App\Http\Requests\Librarian\StoreBookRequest;
use App\Http\Requests\Librarian\StoreCategoryRequest;
use App\Http\Requests\Librarian\UpdateBookRequest;
use App\Http\Requests\Librarian\UpdateOrderRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibrarianDashboardController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')->get();
        $books = Book::with('category')->latest()->get();
        $orders = Order::with(['user', 'items.book'])->latest()->get();
        $unreadNotificationsCount = auth()->user()
            ->appNotifications()
            ->whereNull('read_at')
            ->count();
        return view('librarian.dashboard', compact('categories', 'books', 'orders','unreadNotificationsCount'));
    }

    public function storeCategory(StoreCategoryRequest $request)
    {
        Category::query()->create($request->validated());
        return back()->with('success', 'Category added successfully');
    }

    public function storeBook(StoreBookRequest $request)
    {
        Book::query()->create($request->validated());
        return back()->with('success', 'book added successfully');
    }

    public function updateBook(UpdateBookRequest $request, Book $book)
    {
        $book->update($request->validated());
        return back()->with('success', 'book updated successfully');
    }

    public function destroyBook(Book $book)
    {
        $book->delete();
        return back()->with('success', 'book deleted successfully');
    }

   public function updateOrder(UpdateOrderRequest $request, Order $order)
{
    $data = $request->validated();

    try {
        DB::transaction(function () use ($order, $data) {
            $order->load('items.book');

            $statusChanged = $order->status !== $data['status'];
            $paymentStatusChanged = $order->payment_status !== $data['payment_status'];

            if ($statusChanged && $data['status'] === 'shipped') {
                foreach ($order->items as $item) {
                    $book = Book::lockForUpdate()->find($item->book_id);

                    if (! $book || $book->stock < $item->quantity) {
                        throw new \RuntimeException("Insufficient stock for book: {$item->book?->title}");
                    }

                    $book->decrement('stock', $item->quantity);
                }
            }

            $order->update([
                'status' => $data['status'],
                'payment_status' => $data['payment_status'],
            ]);

            if ($order->user_id && ($statusChanged || $paymentStatusChanged)) {
                $body = "Order #{$order->id} updated — Status: {$data['status']}, Payment: {$data['payment_status']}.";

                \App\Models\AppNotification::create([
                    'user_id' => $order->user_id,
                    'title' => 'Order Status Updated',
                    'body' => $body,
                    'type' => 'order_status',
                ]);
            }
        });
    } catch (\RuntimeException $e) {
        return back()->withErrors(['order' => $e->getMessage()]);
    }

    return back()->with('success', 'Order status and payment updated successfully.');
}
}
