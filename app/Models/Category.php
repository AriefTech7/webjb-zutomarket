<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function accounts(): HasMany
    {
        return $this->hasMany(GameAccount::class);
    }

    /** The game a category belongs to, e.g. "STOK FF 1JT KEATAS" is Free Fire; unknown names are returned as they are. */
    public function gameName(): string
    {
        $name = mb_strtoupper($this->name);

        return match (true) {
            (bool) preg_match('/\bFF\b|FREE ?FIRE/', $name) => 'Free Fire',
            (bool) preg_match('/\bML\b|MOBILE ?LEGEND/', $name) => 'Mobile Legends',
            str_contains($name, 'PUBG') => 'PUBG Mobile',
            str_contains($name, 'VALORANT') => 'Valorant',
            str_contains($name, 'EFOOTBALL') => 'eFootball',
            default => trim($this->name),
        };
    }
}
