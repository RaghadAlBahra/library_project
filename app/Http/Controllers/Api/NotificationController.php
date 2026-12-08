<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->hasRole('borrower')) {
            $this->generateReturnRemindersForUser($user->id);
        }
        $notifications = $user->appNotifications()->latest()->get();

        return response()->json([
            'unread_count' => $notifications->whereNull('read_at')->count(),
            'notification' => $notifications
        ]);
    }

    public function markAsRead(Request $request, AppNotification $appNotification)
    {
        if ($appNotification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! $appNotification->read_at) {
            $appNotification->update(['read_at' => now()]);
        }

        return response()->json([
            'message' => 'Notification marked as read.',
            'notification' => $appNotification->fresh(),
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $request->user()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json([
            'message' => "All notifications marked as read."
        ]);
    }

    private function generateReturnRemindersForUser(int $userId): void
    {
        $items = OrderItem::with(['book', 'order'])
            ->whereHas('order', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->where('status', '!=', 'delivered');
            })
            ->get();

        $today = Carbon::today();

        foreach ($items as $item) {
            $returnDate = Carbon::parse($item->return_date)->startOfDay();
            $daysRemaining = $today->diffInDays($returnDate, false);
            $bookTitle = $item->book?->title ?? 'the book';

            $body = $daysRemaining > 0
                ? "{$daysRemaining} day(s) remaining to return \"{$bookTitle}\" (due date: {$returnDate->toDateString()})."
                : ($daysRemaining === 0
                    ? "Today is the last day to return \"{$bookTitle}\"."
                    : "\"{$bookTitle}\" is overdue by " . abs($daysRemaining) . " day(s).");

            $alreadySentToday = AppNotification::where('user_id', $userId)
                ->where('type', 'return_reminder')
                ->where('body', $body)
                ->whereDate('created_at', $today)
                ->exists();

            if (! $alreadySentToday) {
                AppNotification::create([
                    'user_id' => $userId,
                    'title' => 'Book Return Reminder',
                    'body' => $body,
                    'type' => 'return_reminder',
                ]);
            }
        }
    }
}
