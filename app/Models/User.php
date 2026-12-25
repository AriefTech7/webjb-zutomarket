<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// is_admin, is_super_admin and google_id are deliberately not fillable: they are only ever set explicitly.
#[Fillable(['name', 'username', 'email', 'whatsapp', 'password', 'wishlist'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
            'store_visible' => 'boolean',
            'last_seen_at' => 'datetime',
            'wishlist' => 'array',
        ];
    }

    /** Admins who answer the live chat (super admins) and used the admin area in the last 5 minutes. */
    public static function onlineChatAdmins(): Collection
    {
        return static::where('is_admin', true)->where('is_super_admin', true)
            ->where('last_seen_at', '>=', now()->subMinutes(5))->orderByDesc('last_seen_at')->get(['id', 'name', 'avatar_path']);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->name) ?: '?', 0, 1));
    }

    /** @return HasMany<GameAccount, $this> */
    public function ownedAccounts(): HasMany
    {
        return $this->hasMany(GameAccount::class, 'owner_id');
    }

    /**
     * Admins with a public store page ("Owner Resmi").
     *
     * @param  Builder<self>  $query
     */
    public function scopeStoreOwners(Builder $query): void
    {
        $query->where('is_admin', true)->where('store_visible', true);
    }

    /**
     * "Owner Resmi" (home strip and /owner): visible admins, also without products yet, most products first.
     * The super admin is the store itself, so not listed (their store page still works); rentals do not count.
     */
    public function scopeOwnerDirectory(Builder $query): void
    {
        $query->storeOwners()->where('is_super_admin', false)
            ->withCount(['ownedAccounts as products_count' => fn ($q) => $q->forSale()->where('status', 'available')])
            ->orderByDesc('products_count')->orderBy('name');
    }

    /**
     * Sets main_game on each owner (home page cards): the game most of their available accounts for sale belong to,
     * null without any. Not a column, never saved.
     *
     * @param  Collection<int, self>  $owners
     */
    public static function loadMainGames(Collection $owners): void
    {
        $rows = GameAccount::forSale()->where('status', 'available')->whereIn('owner_id', $owners->modelKeys())
            ->selectRaw('owner_id, category_id, count(*) as total')->groupBy('owner_id', 'category_id')->with('category')->get();
        foreach ($owners as $owner) {
            $games = $rows->where('owner_id', $owner->id)->filter(fn ($row) => $row->category)
                ->groupBy(fn ($row) => $row->category->gameName())->map(fn ($group) => $group->sum('total'))->sortDesc();
            $owner->main_game = $games->keys()->first();
        }
    }

    public function storeName(): string
    {
        return trim((string) $this->store_name) ?: $this->name;
    }

    /** "12-nama-toko", the last part of the store page's address. The login username is never shown. */
    public function storeKey(): string
    {
        return rtrim($this->id.'-'.Str::slug($this->storeName()), '-');
    }

    public function storeUrl(): string
    {
        return route('owners.show', $this->storeKey());
    }

    public function storeBannerUrl(): ?string
    {
        return $this->store_banner_path ? Storage::disk('public')->url($this->store_banner_path) : null;
    }

    /** "Hubungi Owner" on the store page when the owner filled in a number; without one it opens the live chat. */
    public function storeWhatsappUrl(): ?string
    {
        return $this->store_whatsapp
            ? 'https://wa.me/'.$this->store_whatsapp.'?text='.rawurlencode('Halo '.$this->storeName().', saya lihat tokomu di ZutoMarket: '.$this->storeUrl())
            : null;
    }

    /** Whose live chat "Hubungi Owner" opens (?toko=): a super admin's store is the main store, 0. */
    public function chatKey(): int
    {
        return $this->is_super_admin ? 0 : $this->id;
    }

    /** Used the admin area in the last 5 minutes. */
    public function isOnline(): bool
    {
        return (bool) $this->last_seen_at?->isAfter(now()->subMinutes(5));
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The super admin edits every account; other admins only the accounts (for sale and rental) they own. */
    public function canManage(GameAccount $account): bool
    {
        return $this->is_admin && ($this->is_super_admin || $account->owner_id === $this->id);
    }

    /** @return list<int> */
    public function wishlistIds(): array
    {
        return array_values(array_filter($this->wishlist ?? [], fn ($id): bool => is_int($id) && $id > 0));
    }
}
