<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    private function isSellerOf(User $user, Order $order): bool
    {
        return $user->role === 'seller' && $order->product && $order->product->seller_id === $user->id;
    }

    private function isBuyerOf(User $user, Order $order): bool
    {
        return $user->role === 'buyer' && $order->buyer_id === $user->id;
    }

    /** Pembeli pemilik pesanan atau penjual pemilik produk. */
    public function view(User $user, Order $order): bool
    {
        return $this->isBuyerOf($user, $order) || $this->isSellerOf($user, $order);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    /** Hanya penjual pemilik produk yang mengubah tahapan pesanan. */
    public function updateStatus(User $user, Order $order): bool
    {
        return $this->isSellerOf($user, $order);
    }

    public function complain(User $user, Order $order): bool
    {
        return $this->isBuyerOf($user, $order);
    }

    public function pay(User $user, Order $order): bool
    {
        return $this->isBuyerOf($user, $order);
    }
}
