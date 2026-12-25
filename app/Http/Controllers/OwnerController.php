<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * "Owner Resmi": every admin has a public store page with their banner, photo, bio, live chat and accounts for sale
 * (rentals are only on the rental page).
 * Admins fill in their own page under Admin > Profil & password; a super admin can hide a page.
 */
class OwnerController extends Controller
{
    /**
     * /owner, the "Layanan" page with two tabs: "Partner Resmi" (default, Admin > Partner Resmi) and
     * ?tab=owner, every owner from the home page strip.
     */
    public function index(Request $request): View
    {
        if ($request->query('tab') === 'owner') {
            $owners = User::ownerDirectory()->paginate(24)->withQueryString();
            User::loadMainGames($owners->getCollection());

            return view('catalog.owners', ['tab' => 'owner', 'owners' => $owners]);
        }

        return view('catalog.owners', ['tab' => 'partner', 'partners' => Partner::visible()->ordered()->paginate(24)]);
    }

    /** /owner/12-nama-toko: the number finds the owner, the rest is only for reading. */
    public function show(string $owner): View|RedirectResponse
    {
        $user = User::storeOwners()->findOrFail((int) $owner);
        if ($owner !== $user->storeKey()) {
            return redirect()->to($user->storeUrl());
        }

        return view('catalog.owner', [
            'owner' => $user,
            'accounts' => $user->ownedAccounts()->with('category')->forSale()->where('status', 'available')->latest()->orderByDesc('id')->paginate(12),
        ]);
    }

    /** An admin's own store profile. */
    public function update(Request $request): RedirectResponse
    {
        if (is_string($request->input('store_whatsapp')) && preg_match('/^[0-9+() .\-]+$/', $request->input('store_whatsapp'))) {
            $request->merge(['store_whatsapp' => Report::normaliseWhatsapp($request->input('store_whatsapp'))]);
        }
        $data = $request->validate([
            'store_name' => ['nullable', 'string', 'max:50'],
            'store_owner_name' => ['nullable', 'string', 'max:60'],
            'store_bio' => ['nullable', 'string', 'max:1000'],
            'store_whatsapp' => ['nullable', 'string', 'regex:/^[1-9][0-9]{8,14}$/'],
            // Only real WhatsApp channel links, so a store page cannot send buyers to some other site.
            'store_channel_url' => ['nullable', 'string', 'max:255', 'regex:#^https://(www\.)?whatsapp\.com/channel/[A-Za-z0-9]+/?$#'],
            'store_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_banner' => ['nullable', 'boolean'],
        ], [
            'store_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890',
            'store_channel_url.regex' => 'Link saluran harus diawali https://whatsapp.com/channel/...',
            'store_banner.max' => 'Banner maksimal 10 MB.',
        ]);
        $user = $request->user();
        $old = $user->store_banner_path;
        $banner = $old;
        if ($request->hasFile('store_banner')) {
            $banner = $request->file('store_banner')->store('owners', 'public');
        } elseif ($request->boolean('remove_banner')) {
            $banner = null;
        }
        $user->forceFill([
            ...collect($data)->only(['store_name', 'store_owner_name', 'store_bio', 'store_whatsapp', 'store_channel_url'])->all(),
            'store_banner_path' => $banner,
        ])->save();
        if ($old && $old !== $banner) {
            Storage::disk('public')->delete($old);
        }

        return redirect()->to(route('admin.password').'#toko')->with('success', 'Profil toko disimpan.');
    }

    /** Super admin: show or hide an admin in "Owner Resmi" and on their page. */
    public function toggle(User $user): RedirectResponse
    {
        abort_unless($user->is_admin, 404);
        $user->forceFill(['store_visible' => ! $user->store_visible])->save();

        if ($user->is_super_admin) {
            return back()->with('success', 'Halaman toko '.$user->storeName().($user->store_visible ? ' bisa dibuka pembeli.' : ' disembunyikan.'));
        }

        return back()->with('success', $user->storeName().($user->store_visible ? ' tampil di Owner Resmi.' : ' disembunyikan dari Owner Resmi.'));
    }
}
