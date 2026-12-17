<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'seller';
    }

    /** Hanya penjual pemilik produk (products.seller_id = users.id). */
    public function manage(User $user, Product $product): bool
    {
        return $user->role === 'seller' && $product->seller_id === $user->id;
    }

    public function update(User $user, Product $product): bool
    {
        return $this->manage($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->manage($user, $product);
    }
}
