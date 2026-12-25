<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A "Partner Resmi" card on the Layanan page (/owner). Partners are added by the super admin under
 * Admin > Partner Resmi; they are separate from the Owner Web admins and cannot log in.
 */
#[Fillable(['name', 'note', 'whatsapp', 'poster_path', 'is_visible', 'sort_order'])]
class Partner extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.$this->whatsapp.'?text='.rawurlencode('Halo '.$this->name.', saya lihat kamu di Partner Resmi ZutoMarket: '.route('owners.index'));
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->name) ?: '?', 0, 1));
    }
}
