<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "Partner Resmi" on the Layanan page: listed by the super admin, separate from the Owner Web admins. */
class PartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_layanan_opens_on_the_partner_tab_with_whatsapp_buttons(): void
    {
        $partner = Partner::factory()->create(['name' => 'Billy Store', 'note' => 'Jual beli akun ML', 'whatsapp' => '6281277776666']);
        Partner::factory()->create(['name' => 'Partner Rahasia', 'is_visible' => false]);
        $owner = User::factory()->regularAdmin()->create(['name' => 'Toko Owner']);

        $this->get('/owner')->assertOk()
            ->assertSee('Partner Resmi ZutoMarket')->assertSee('Menampilkan 1–1 dari 1 partner')
            ->assertSee('Billy Store')->assertSee('Jual beli akun ML')->assertSee('Chat via WhatsApp')
            ->assertSee('https://wa.me/6281277776666', false)
            ->assertSee('href="'.route('owners.index', ['tab' => 'owner']).'"', false)
            ->assertDontSee('Partner Rahasia')
            // Owners are on their own tab, not mixed with partners.
            ->assertDontSee('Toko Owner');
        $this->get('/owner?tab=owner')->assertOk()->assertSee('Toko Owner')->assertDontSee('Billy Store');
        $this->assertStringContainsString(rawurlencode('Billy Store'), $partner->whatsappUrl());
    }

    public function test_without_partners_the_tab_says_so(): void
    {
        $this->get('/owner')->assertOk()->assertSee('Belum ada partner');
    }

    public function test_the_super_admin_adds_edits_and_deletes_partners(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $this->get('/admin/partners')->assertOk()->assertSee('Tambah partner');

        $this->post('/admin/partners', [
            'name' => 'Dill JB', 'whatsapp' => '0812-3456-7890', 'note' => 'Akun ML', 'is_visible' => '1',
            'poster' => UploadedFile::fake()->image('poster.png', 800, 1000),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $partner = Partner::sole();
        $this->assertSame('6281234567890', $partner->whatsapp);
        $this->assertTrue($partner->is_visible);
        Storage::disk('public')->assertExists($partner->poster_path);
        $this->get('/owner')->assertSee($partner->posterUrl(), false);

        $oldPoster = $partner->poster_path;
        $this->put('/admin/partners/'.$partner->id, ['name' => 'Dill JB Store', 'whatsapp' => '6281234567890', 'remove_poster' => '1'])->assertSessionHasNoErrors();
        $partner->refresh();
        $this->assertSame('Dill JB Store', $partner->name);
        $this->assertFalse($partner->is_visible);
        $this->assertNull($partner->poster_path);
        Storage::disk('public')->assertMissing($oldPoster);
        $this->get('/owner')->assertSee('Belum ada partner');

        $this->delete('/admin/partners/'.$partner->id)->assertRedirect();
        $this->assertSame(0, Partner::count());
    }

    public function test_a_partner_needs_a_name_and_a_valid_whatsapp_number(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/partners', ['name' => '', 'whatsapp' => 'bukan nomor'])->assertSessionHasErrors(['name', 'whatsapp']);
        $this->assertSame(0, Partner::count());
    }

    public function test_only_the_super_admin_manages_partners(): void
    {
        $partner = Partner::factory()->create();
        $this->actingAs(User::factory()->regularAdmin()->create());
        $this->get('/admin/partners')->assertForbidden();
        $this->post('/admin/partners', ['name' => 'Penyusup', 'whatsapp' => '6281234567890'])->assertForbidden();
        $this->delete('/admin/partners/'.$partner->id)->assertForbidden();
        $this->assertSame(1, Partner::count());
    }
}
