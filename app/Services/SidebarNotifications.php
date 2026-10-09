<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Payment;
use App\Models\User;

class SidebarNotifications
{
    public static function counts(User $user): array
    {
        if (! in_array($user->role, ['admin', 'pelanggan'], true)) {
            return ['chat' => 0, 'payments' => 0];
        }
        $chat = OrderMessage::whereNull('read_at')->where('sender_role', $user->role === 'admin' ? 'pelanggan' : 'admin');
        if ($user->role === 'pelanggan') {
            $chat->whereHas('order', fn ($q) => $q->where('user_id', $user->id));
        }
        $payment = Payment::query();
        if ($user->role === 'admin') {
            $payment->where('status', 'pending')->whereNull('admin_seen_at');
        } else {
            $payment->whereIn('status', ['verified', 'rejected'])->whereNull('customer_seen_at')->whereHas('order', fn ($q) => $q->where('user_id', $user->id));
        }

        return ['chat' => $chat->count(), 'payments' => $payment->count()];
    }

    public static function readChat(User $user, Order $order, int $through): void
    {
        $order->messages()->where('sender_role', $user->role === 'admin' ? 'pelanggan' : 'admin')->whereNull('read_at')->where('id', '<=', $through)->update(['read_at' => now()]);
    }

    public static function seePayments(User $user, array $ids): void
    {
        if (! $ids) {
            return;
        }$q = Payment::whereIn('id', $ids);
        if ($user->role === 'admin') {
            $q->whereNull('admin_seen_at')->update(['admin_seen_at' => now()]);
        } elseif ($user->role === 'pelanggan') {
            $q->whereHas('order', fn ($q) => $q->where('user_id', $user->id))->whereIn('status', ['verified', 'rejected'])->whereNull('customer_seen_at')->update(['customer_seen_at' => now()]);
        }
    }
}
