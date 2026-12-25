<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GameAccount;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "Owner Resmi" on the home page, the owners' public store pages and the form that fills them in. */
class OwnerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_every_visible_owner_most_products_first(): void
    {
        $small = User::factory()->regularAdmin()->create(['name' => 'Toko Kecil']);
        $big = User::factory()->regularAdmin()->create(['name' => 'Toko Besar']);
        $soldOut = User::factory()->regularAdmin()->create(['name' => 'Toko Habis']);
        $hidden = User::factory()->regularAdmin()->create(['name' => 'Toko Tersembunyi', 'store_visible' => false]);
        GameAccount::factory()->create(['owner_id' => $small->id]);
        GameAccount::factory()->count(3)->create(['owner_id' => $big->id]);
        GameAccount::factory()->create(['owner_id' => $soldOut->id, 'status' => 'sold']);
        GameAccount::factory()->create(['owner_id' => $hidden->id]);
        // The super admin is the store itself: a page, but no place in the strip.
        $super = User::factory()->create(['name' => 'Zuto Pusat']);
        GameAccount::factory()->count(4)->create(['owner_id' => $super->id]);
        // Rentals are not on store pages, so they do not count.
        GameAccount::factory()->create(['owner_id' => $small->id, 'is_rental' => true]);
        GameAccount::factory()->create(['owner_id' => User::factory()->regularAdmin()->create(['name' => 'Toko Rental'])->id, 'is_rental' => true]);

        $response = $this->get('/')->assertOk()->assertSee('Layanan')->assertSee('3 produk')->assertSee('1 produk')->assertSee('0 produk')->assertSee('Owner terverifikasi')->assertSee($big->storeUrl(), false);
        $this->assertSame(['Toko Besar', 'Toko Kecil', 'Toko Habis', 'Toko Rental'], $response->viewData('owners')->pluck('name')->all());
        $this->get($soldOut->storeUrl())->assertOk()->assertSee('Belum ada produk yang tersedia di toko ini.');
        $this->get($super->storeUrl())->assertOk()->assertSee('4 produk tersedia');
        // Right above "Produk Terjual".
        $response->assertSeeInOrder(['id="home-available"', 'id="home-owners"', 'id="home-sold"'], false);
    }

    public function test_home_cards_show_each_owners_main_game_bio_and_profile_link(): void
    {
        $ff = Category::factory()->create(['name' => 'STOK FF 1JT KEATAS']);
        $ffCheap = Category::factory()->create(['name' => 'STOK FF 1JT KEBAWAH']);
        $ml = Category::factory()->create(['name' => 'STOK ML  1JT KEATAS']);
        $owner = User::factory()->regularAdmin()->create(['name' => 'Noxxa', 'store_owner_name' => 'Budi', 'store_bio' => 'Tempat beli akun terpercaya']);
        // Two Free Fire categories together outweigh Mobile Legends; sold accounts do not count.
        GameAccount::factory()->create(['owner_id' => $owner->id, 'category_id' => $ff->id]);
        GameAccount::factory()->create(['owner_id' => $owner->id, 'category_id' => $ffCheap->id]);
        GameAccount::factory()->create(['owner_id' => $owner->id, 'category_id' => $ml->id]);
        GameAccount::factory()->count(3)->create(['owner_id' => $owner->id, 'category_id' => $ml->id, 'status' => 'sold']);
        $newcomer = User::factory()->regularAdmin()->create(['name' => 'Toko Baru']);

        $response = $this->get('/')->assertOk()
            ->assertSeeInOrder(['Free Fire', 'Noxxa', 'Owner · Budi', '“Tempat beli akun terpercaya”', '3 produk', 'Lihat profil'])
            ->assertSeeInOrder(['ZutoMarket', 'Toko Baru', 'Owner resmi', 'Owner terverifikasi di ZutoMarket.', '0 produk'])
            ->assertSee($owner->storeUrl(), false);
        $owners = $response->viewData('owners')->keyBy('id');
        $this->assertSame('Free Fire', $owners[$owner->id]->main_game);
        $this->assertNull($owners[$newcomer->id]->main_game);
        $this->get('/owner?tab=owner')->assertOk()->assertSeeInOrder(['Free Fire', 'Noxxa', 'Owner · Budi', '“Tempat beli akun terpercaya”', '3 produk', 'Lihat profil']);
        $this->assertSame('Mobile Legends', $ml->gameName());
        $this->assertSame('eFootball', Category::factory()->make(['name' => 'EFOOTBALL'])->gameName());
    }

    public function test_lihat_semua_opens_every_visible_owner(): void
    {
        $big = User::factory()->regularAdmin()->create(['name' => 'Toko Besar']);
        $empty = User::factory()->regularAdmin()->create(['name' => 'Toko Baru']);
        User::factory()->regularAdmin()->create(['name' => 'Toko Tersembunyi', 'store_visible' => false]);
        User::factory()->create(['name' => 'Zuto Pusat']);
        GameAccount::factory()->count(2)->create(['owner_id' => $big->id]);

        $this->get('/')->assertOk()->assertSee('href="'.route('owners.index', ['tab' => 'owner']).'"', false)->assertSee('Lihat semua');
        $response = $this->get('/owner?tab=owner')->assertOk()->assertSee('Layanan')->assertSee('2 produk')->assertSee('0 produk')
            ->assertSee($big->storeUrl(), false)->assertSee($empty->storeUrl(), false)->assertSee('Owner terverifikasi')
            ->assertSee('Partner Resmi ZutoMarket')->assertSee('Menampilkan 1–2 dari 2 owner')->assertDontSee('Chat via WhatsApp')
            ->assertDontSee('Toko Tersembunyi')->assertDontSee('Zuto Pusat');
        // A store page leads back to this list.
        $this->get($big->storeUrl())->assertOk()->assertSee('href="'.route('owners.index', ['tab' => 'owner']).'"', false)->assertSee('Kembali ke Layanan');
        $this->assertSame(['Toko Besar', 'Toko Baru'], $response->viewData('owners')->pluck('name')->all());
    }

    public function test_buyers_of_an_owners_account_message_the_owner(): void
    {
        Setting::create(['key' => 'whatsapp_number', 'value' => '6280000000000']);
        $owner = User::factory()->regularAdmin()->create(['store_whatsapp' => '6281111111111']);
        $noNumber = User::factory()->regularAdmin()->create();
        $mine = GameAccount::factory()->create(['owner_id' => $owner->id, 'title' => 'Akun Owner']);
        $fallback = GameAccount::factory()->create(['owner_id' => $noNumber->id]);
        $store = GameAccount::factory()->create(['owner_id' => User::factory()->create()->id, 'use_gateway' => false]);

        // Beli Sekarang, Chat admin WA and the installment question all go to the owner.
        $page = $this->get('/akun/'.$mine->slug)->assertOk();
        $this->assertSame(3, substr_count($page->getContent(), 'https://wa.me/6281111111111?'));
        $this->get('/akun/'.$fallback->slug)->assertOk()->assertSee('wa.me/6280000000000', false);
        $this->get('/akun/'.$store->slug)->assertOk()->assertSee('wa.me/6280000000000', false)->assertDontSee('wa.me/6281111111111', false);

        // The cart sends one WhatsApp order to each: the owner and the store.
        $html = $this->getJson('/keranjang/accounts?'.http_build_query(['ids' => [$mine->id, $fallback->id]]))->assertOk()->json('html');
        $this->assertStringContainsString('wa.me/6281111111111', $html);
        $this->assertStringContainsString('wa.me/6280000000000', $html);
    }

    public function test_the_store_page_shows_the_profile_and_only_that_owners_available_products(): void
    {
        $owner = User::factory()->regularAdmin()->create(['name' => 'Baim', 'username' => 'login-rahasia', 'store_name' => 'Baim Store', 'store_owner_name' => 'Ibrahim', 'store_bio' => "Aman dan bergaransi\n<b>IG</b>: @baim",
            'store_channel_url' => 'https://whatsapp.com/channel/0029AbC']);
        $mine = GameAccount::factory()->create(['owner_id' => $owner->id, 'title' => 'Akun Baim']);
        GameAccount::factory()->create(['owner_id' => $owner->id, 'title' => 'Akun Laku', 'status' => 'sold']);
        GameAccount::factory()->create(['title' => 'Akun Orang Lain']);
        GameAccount::factory()->create(['owner_id' => $owner->id, 'title' => 'Akun Sewa', 'is_rental' => true]);

        $this->assertStringEndsWith('/owner/'.$owner->id.'-baim-store', $owner->storeUrl());
        $this->get($owner->storeUrl())->assertOk()->assertSee('Baim Store')->assertSee('Owner terverifikasi')->assertSee('Owner: Ibrahim')->assertSee('&lt;b&gt;IG&lt;/b&gt;', false)
            ->assertSee('1 produk tersedia')->assertSee('Akun Baim')->assertDontSee('Akun Laku')->assertDontSee('Akun Orang Lain')
            ->assertSee('data-chat-owner="'.$owner->id.'"', false)->assertDontSee('Akun Sewa')->assertSee('https://whatsapp.com/channel/0029AbC', false)->assertDontSee('login-rahasia');
        // An old or shortened address still finds the store; the product page links to it.
        $this->get('/owner/'.$owner->id.'-nama-lama')->assertRedirect($owner->storeUrl());
        $this->get('/akun/'.$mine->slug)->assertSee('href="'.$owner->storeUrl().'"', false)->assertSee('Baim Store');

        // Buyers and hidden admins have no page.
        $this->get('/owner/'.User::factory()->buyer()->create()->id)->assertNotFound();
        $this->get('/owner/999999')->assertNotFound();
        $owner->forceFill(['store_visible' => false])->save();
        $this->get('/owner/'.$owner->id.'-baim-store')->assertNotFound();
        $this->get('/akun/'.$mine->slug)->assertOk()->assertDontSee('href="'.$owner->storeUrl().'"', false);
    }

    public function test_admins_edit_their_own_store_profile(): void
    {
        Storage::fake('public');
        $admin = User::factory()->regularAdmin()->create(['name' => 'Opal']);
        $this->put('/admin/profil/toko', [])->assertRedirect(route('login'));

        $this->actingAs($admin)->get('/admin/password')->assertOk()->assertSee('Profil toko (Owner Resmi)')->assertSee('1280 × 487 piksel')->assertSee('data-copy="'.$admin->storeUrl().'"', false);
        $this->put('/admin/profil/toko', ['store_name' => 'Opal Store', 'store_bio' => 'Halo', 'store_banner' => UploadedFile::fake()->image('banner.png', 1600, 600)])->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertSame(['Opal Store', 'Halo'], [$admin->store_name, $admin->store_bio]);
        Storage::disk('public')->assertExists($banner = $admin->store_banner_path);

        // Saving text keeps the banner; removing it deletes the file.
        $this->put('/admin/profil/toko', ['store_name' => ''])->assertSessionHasNoErrors();
        $this->assertSame([$banner, 'Opal'], [$admin->refresh()->store_banner_path, $admin->storeName()]);
        $this->put('/admin/profil/toko', ['remove_banner' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($admin->refresh()->store_banner_path);
        Storage::disk('public')->assertMissing($banner);

        // The number is stored as 62…; "Hubungi Owner" opens it instead of the live chat.
        $this->get($admin->storeUrl())->assertDontSee('wa.me/62812', false);
        $this->put('/admin/profil/toko', ['store_whatsapp' => '0812-3456 7890'])->assertSessionHasNoErrors();
        $this->assertSame('6281234567890', $admin->refresh()->store_whatsapp);
        $this->app['auth']->logout();
        $this->get($admin->storeUrl())->assertOk()->assertSee('https://wa.me/6281234567890?text=Halo%20Opal', false)->assertSee('Hubungi Owner')->assertDontSee('data-chat-owner=', false);
        $this->actingAs($admin)->get('/admin/password')->assertSee('value="6281234567890"', false);
        foreach (['12345', 'nomor saya', '08123456789012345'] as $wrong) {
            $this->put('/admin/profil/toko', ['store_whatsapp' => $wrong])->assertSessionHasErrors('store_whatsapp');
        }
        $this->put('/admin/profil/toko', ['store_whatsapp' => ''])->assertSessionHasNoErrors();
        $this->assertNull($admin->refresh()->store_whatsapp);

        // Only WhatsApp channel links and images.
        $this->put('/admin/profil/toko', ['store_channel_url' => 'https://situs-palsu.com/channel/x'])->assertSessionHasErrors('store_channel_url');
        $this->put('/admin/profil/toko', ['store_channel_url' => 'javascript:alert(1)'])->assertSessionHasErrors('store_channel_url');
        $this->put('/admin/profil/toko', ['store_banner' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('store_banner');
        $this->actingAs(User::factory()->buyer()->create())->put('/admin/profil/toko', ['store_name' => 'X'])->assertForbidden();
    }

    public function test_only_the_super_admin_hides_a_store(): void
    {
        $seller = User::factory()->regularAdmin()->create();
        $this->actingAs($seller)->patch(route('admin.admins.store-visible', $seller))->assertForbidden();

        $this->actingAs(User::factory()->create())->get('/admin/admins')->assertOk()->assertSee('Owner Resmi: tampil')
            ->assertSee('data-copy="'.$seller->storeUrl().'"', false);
        $this->patch(route('admin.admins.store-visible', $seller))->assertSessionHas('success');
        $this->assertFalse($seller->refresh()->store_visible);
        $this->patch(route('admin.admins.store-visible', User::factory()->buyer()->create()))->assertNotFound();
    }
}
