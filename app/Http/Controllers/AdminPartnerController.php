<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Admin > Partner Resmi (super admin): the partner cards on the Layanan page (/owner).
 * A card shows the uploaded poster, or a poster made from the name when there is none.
 */
class AdminPartnerController extends Controller
{
    public function index(): View
    {
        return view('admin.partners', ['partners' => Partner::ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Partner::create([
            ...$data,
            'poster_path' => $request->file('poster')?->store('partners', 'public'),
            'sort_order' => $data['sort_order'] ?? (int) Partner::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Partner '.$data['name'].' ditambahkan.');
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $data = $this->validated($request);
        $old = $partner->poster_path;
        $poster = $old;
        if ($request->hasFile('poster')) {
            $poster = $request->file('poster')->store('partners', 'public');
        } elseif ($request->boolean('remove_poster')) {
            $poster = null;
        }
        $partner->update([...$data, 'poster_path' => $poster, 'sort_order' => $data['sort_order'] ?? $partner->sort_order]);
        if ($old && $old !== $poster) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', 'Partner '.$partner->name.' disimpan.');
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->poster_path) {
            Storage::disk('public')->delete($partner->poster_path);
        }
        $partner->delete();

        return back()->with('success', 'Partner '.$partner->name.' dihapus.');
    }

    /** @return array{name: string, note: ?string, whatsapp: string, is_visible: bool, sort_order: ?int} */
    private function validated(Request $request): array
    {
        if (is_string($request->input('whatsapp')) && preg_match('/^[0-9+() .\-]+$/', $request->input('whatsapp'))) {
            $request->merge(['whatsapp' => Report::normaliseWhatsapp($request->input('whatsapp'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:80'],
            'whatsapp' => ['required', 'string', 'regex:/^[1-9][0-9]{8,14}$/'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_poster' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'name.required' => 'Isi nama partner.',
            'whatsapp.required' => 'Isi nomor WhatsApp partner.',
            'whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890',
            'poster.max' => 'Poster maksimal 10 MB.',
        ]);

        return [
            'name' => $data['name'],
            'note' => $data['note'] ?? null,
            'whatsapp' => $data['whatsapp'],
            'is_visible' => $request->boolean('is_visible'),
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : null,
        ];
    }
}
