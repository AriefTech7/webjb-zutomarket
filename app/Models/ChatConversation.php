<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A signed-in buyer's chat with the store (owner_id null) or with one "Owner Resmi". The store's chats are answered
 * by the super admin, an owner's by that owner. *_read_id = last message id that side has seen.
 */
class ChatConversation extends Model
{
    protected $fillable = ['user_id', 'owner_id'];

    protected function casts(): array
    {
        return ['owner_id' => 'integer', 'last_message_at' => 'datetime', 'buyer_read_id' => 'integer', 'admin_read_id' => 'integer'];
    }

    /** The buyer's chat with this owner (null = the store), started if needed. */
    public static function between(int $buyerId, ?int $ownerId): self
    {
        // The unique index does not cover owner_id null, so the buyer's row is locked to never start two store chats.
        return DB::transaction(function () use ($buyerId, $ownerId): self {
            User::whereKey($buyerId)->lockForUpdate()->first();

            return static::where('user_id', $buyerId)->where('owner_id', $ownerId)->oldest('id')->first()
                ?? static::create(['user_id' => $buyerId, 'owner_id' => $ownerId]);
        });
    }

    /** An owner's account is being removed: their chats continue in each buyer's store chat, answered by the super admin. */
    public static function moveToStore(User $owner): void
    {
        static::where('owner_id', $owner->id)->get()->each(function (self $chat): void {
            $store = static::between($chat->user_id, null);
            $isNew = ! $store->last_message_at;
            $chat->messages()->update(['conversation_id' => $store->id]);
            $store->forceFill([
                'last_message_at' => max($store->last_message_at, $chat->last_message_at),
                // The lowest of both, so nothing unread gets lost.
                'buyer_read_id' => $isNew ? $chat->buyer_read_id : min($store->buyer_read_id, $chat->buyer_read_id),
                'admin_read_id' => $isNew ? $chat->admin_read_id : min($store->admin_read_id, $chat->admin_read_id),
            ])->save();
            $chat->delete();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<ChatMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    /** The super admin reads every chat; other admins only those sent to their own store. */
    public function isVisibleTo(User $admin): bool
    {
        return $admin->is_admin && ($admin->is_super_admin || $this->owner_id === $admin->id);
    }

    /** Whether answering this chat is this admin's job. Someone else just looking must not mark it as read. */
    public function isHandledBy(User $admin): bool
    {
        return $this->owner_id === null ? $admin->is_super_admin : $this->owner_id === $admin->id;
    }

    /**
     * Chats this admin should answer: their own store's and, for the super admin, the main store's.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHandledBy(Builder $query, User $admin): void
    {
        $query->where(fn (Builder $q) => $q->where('owner_id', $admin->id)->when($admin->is_super_admin, fn (Builder $q) => $q->orWhereNull('owner_id')));
    }

    /**
     * Conversations with buyer messages the admin has not seen yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnreadByAdmin(Builder $query): void
    {
        $query->whereHas('messages', fn (Builder $messages) => $messages->where('from_admin', false)->whereColumn('chat_messages.id', '>', 'chat_conversations.admin_read_id'));
    }

    public function unreadForBuyer(): int
    {
        return $this->messages()->where('from_admin', true)->where('id', '>', $this->buyer_read_id)->count();
    }

    public function unreadForAdmin(): int
    {
        return $this->messages()->where('from_admin', false)->where('id', '>', $this->admin_read_id)->count();
    }
}
