<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = ['buyer_id', 'seller_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public static function between(int $buyerId, int $sellerId): self
    {
        return self::firstOrCreate(['buyer_id' => $buyerId, 'seller_id' => $sellerId]);
    }

    /** Menambah pesan dan memperbarui waktu pesan terakhir. */
    public function post(User $sender, string $body, ?int $productId = null): Message
    {
        $message = $this->messages()->create(['sender_id' => $sender->id, 'body' => $body, 'product_id' => $productId]);
        $this->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    public function includes(User $user): bool
    {
        return in_array($user->id, [$this->buyer_id, $this->seller_id], true);
    }

    /** Lawan bicara dari sudut pandang $user. */
    public function partnerOf(User $user): User
    {
        return $user->id === $this->buyer_id ? $this->seller : $this->buyer;
    }

    public function unreadCountFor(User $user): int
    {
        return $this->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->count();
    }
}
