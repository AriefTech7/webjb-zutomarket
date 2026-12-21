<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GameAccount;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_register_and_is_never_an_admin(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get('/daftar')->assertOk()->assertSeeInOrder(['Daftar', 'placeholder="Nama"', 'placeholder="Email"', 'Konfirmasi password', 'Kebijakan Privasi', 'Sudah punya akun?'], false)->assertDontSee('Daftar dengan Google')->assertDontSee('>atau<', false);

        $this->post('/daftar', ['name' => 'Budi', 'email' => 'Budi@Example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('profile'))->assertSessionHas('wishlist_merge', true);

        $buyer = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertFalse($buyer->is_admin);
        $this->assertNull($buyer->username);
        $this->assertAuthenticatedAs($buyer);
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/accounts')->assertForbidden();
        $this->post('/admin/categories', ['name' => 'Hack'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Hack']);
    }

    public function test_registration_validates_input_and_refuses_duplicate_email(): void
    {
        User::factory()->buyer()->create(['email' => 'ada@example.com']);

        $this->post('/daftar', ['name' => 'X', 'email' => 'ADA@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->post('/daftar', ['name' => 'X', 'email' => 'baru@example.com', 'password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->post('/daftar', ['name' => 'X', 'email' => 'baru@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'lain12345'])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_buyer_logs_in_with_email_and_admin_logins_stay_separate(): void
    {
        $buyer = User::factory()->buyer()->create(['email' => 'pembeli@example.com', 'password' => 'rahasia123']);
        $admin = User::factory()->create(['username' => 'bos', 'email' => 'bos@example.com', 'password' => 'rahasia123']);

        $this->get('/masuk')->assertOk()->assertSeeInOrder(['>Masuk</h1>', 'placeholder="Email"', 'placeholder="Password"', 'Lupa password?', 'Belum punya akun?'], false);
        // Admin credentials do not work on the buyer form, and buyer credentials do not open the admin login.
        $this->post('/masuk', ['email' => 'bos@example.com', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['username' => (string) $buyer->email, 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/masuk', ['email' => 'Pembeli@example.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'Pembeli@example.com', 'password' => 'rahasia123'])->assertRedirect(route('profile'));
        $this->assertAuthenticatedAs($buyer);
        $this->get('/masuk')->assertRedirect(route('profile'));
        $this->post('/keluar')->assertRedirect(route('catalog'));
        $this->assertGuest();

        $this->post('/admin/login', ['username' => 'bos', 'password' => 'rahasia123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_existing_users_become_admins_when_the_migration_runs(): void
    {
        $this->assertTrue(User::factory()->create()->fresh()->is_admin);
        $this->assertFalse(User::factory()->buyer()->create()->fresh()->is_admin);
        $this->assertFalse((new User(['name' => 'x', 'email' => 'x@example.com', 'password' => 'x', 'is_admin' => true]))->is_admin ?? false);
    }

    public function test_buyer_profile_and_wishlist_are_saved_on_the_account(): void
    {
        $buyer = User::factory()->buyer()->create(['name' => 'Sari', 'wishlist' => [5, 9]]);
        $this->get('/profil')->assertOk()->assertSee('Masuk')->assertSee('Daftar')->assertDontSee('data-profile-form', false)->assertSee('Wishlist saya');

        $this->actingAs($buyer);
        $this->get('/profil')->assertOk()->assertSeeInOrder(['Profil', 'SA', 'Sari', $buyer->email, 'via Email', '2', 'Wishlist', 'Bergabung', 'Belum', 'Pengaturan', 'Ubah Password', 'Keluar'])
            ->assertSee(route('account.settings'), false)->assertSee(route('account.password'), false)->assertDontSee('data-profile-form', false)
            ->assertSee('data-account-wishlist-ids="[5,9]"', false)->assertSee('data-account-profile=', false);
        $this->put('/akun/profil', ['name' => 'Sari Dewi', 'whatsapp' => '0812 3456 7890'])->assertRedirect();
        $this->assertSame('0812 3456 7890', $buyer->fresh()->whatsapp);
        $this->put('/akun/profil', ['name' => 'Sari', 'whatsapp' => 'bukan nomor'])->assertSessionHasErrors('whatsapp');

        $this->postJson('/akun/wishlist', ['ids' => [7, 5], 'merge' => true])->assertOk()->assertExactJson(['ids' => [7, 5, 9]]);
        $this->postJson('/akun/wishlist', ['ids' => [9]])->assertOk()->assertExactJson(['ids' => [9]]);
        $this->assertSame([9], $buyer->fresh()->wishlistIds());
        $this->postJson('/akun/wishlist', ['ids' => ['x']])->assertUnprocessable();
    }

    public function test_buyer_settings_and_password_pages(): void
    {
        $buyer = User::factory()->buyer()->create(['name' => 'Rudi', 'password' => 'lama12345']);
        $this->actingAs($buyer);

        $this->get('/profil/pengaturan')->assertOk()->assertSee('Pengaturan')->assertSee('value="Rudi"', false);
        $this->from('/profil/pengaturan')->put('/akun/profil', ['name' => 'Rudi Baru', 'whatsapp' => '081234567890'])->assertRedirect('/profil/pengaturan');
        $this->get('/profil')->assertSee('Rudi Baru')->assertSee('Ada');

        $this->get('/profil/password')->assertOk()->assertSee('Password saat ini')->assertDontSee('kosongkan');
        $this->put('/profil/password', ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->put('/profil/password', ['password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->put('/profil/password', ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertRedirect(route('profile'));
        $this->post('/keluar');
        $this->post('/masuk', ['email' => $buyer->email, 'password' => 'baru12345']);
        $this->assertAuthenticatedAs($buyer);

        // A Google sign-up never saw its random password, so it may set one without it.
        $google = User::factory()->buyer()->create();
        $google->forceFill(['google_id' => 'g-123'])->save();
        $this->actingAs($google)->get('/profil/password')->assertSee('kosongkan');
        $this->put('/profil/password', ['password' => 'punyaku123', 'password_confirmation' => 'punyaku123'])->assertRedirect(route('profile'));

        $admin = User::factory()->create(['username' => 'bos']);
        $this->actingAs($admin)->get('/profil/pengaturan')->assertForbidden();
        $this->put('/profil/password', ['password' => 'x1234567', 'password_confirmation' => 'x1234567'])->assertForbidden();
        $this->get('/profil')->assertOk()->assertSee('Admin toko')->assertSee('Dashboard admin')->assertDontSee('Ubah Password');
    }

    public function test_guests_cannot_use_account_endpoints(): void
    {
        $this->postJson('/akun/wishlist', ['ids' => [1]])->assertUnauthorized();
        $this->put('/akun/profil', ['name' => 'x'])->assertRedirect(route('account.login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/profil/pengaturan')->assertRedirect(route('account.login'));
        $this->get('/profil/password')->assertRedirect(route('account.login'));
    }

    public function test_admin_creates_and_removes_admin_accounts(): void
    {
        $owner = User::factory()->create(['username' => 'bos', 'password' => 'rahasia123']);
        $buyer = User::factory()->buyer()->create(['email' => 'pembeli@example.com']);
        $new = ['name' => 'Admin Rental', 'username' => 'Admin2', 'email' => 'admin2@example.com', 'password' => 'admin2-kuat', 'password_confirmation' => 'admin2-kuat'];

        $this->post('/admin/admins', $new + ['current_password' => 'rahasia123'])->assertRedirect(route('login'));
        $this->actingAs($buyer)->get('/admin/admins')->assertForbidden();
        $this->post('/admin/admins', $new + ['current_password' => 'x'])->assertForbidden();

        $this->actingAs($owner)->get('/admin/admins')->assertOk()->assertSee('Owner Web')->assertSee('Buat akun admin')->assertSee('Belum ada admin lain.')->assertDontSee('pembeli@example.com');
        $this->get('/admin/admins')->assertDontSee('hanya bisa melihat dan mengedit akun game miliknya sendiri')->assertSee('aria-controls="create-admin" aria-expanded="false"', false);
        $this->from('/admin/admins')->followingRedirects()->post('/admin/admins', $new + ['current_password' => 'salah'])->assertSee('Password kamu salah.')
            ->assertSee('aria-controls="create-admin" aria-expanded="true"', false)->assertSee('value="admin2"', false);
        $this->post('/admin/admins', array_merge($new, ['current_password' => 'rahasia123', 'username' => 'bos', 'email' => 'pembeli@example.com', 'password_confirmation' => 'beda']))
            ->assertSessionHasErrors(['username', 'email', 'password']);
        $this->post('/admin/admins', array_merge($new, ['current_password' => 'rahasia123', 'username' => 'ada spasi']))->assertSessionHasErrors('username');
        $this->assertSame(1, User::where('is_admin', true)->count());

        $this->post('/admin/admins', $new + ['current_password' => 'rahasia123'])->assertRedirect(route('admin.admins'))->assertSessionHas('success');
        $admin2 = User::where('username', 'admin2')->firstOrFail();
        $this->assertTrue($admin2->is_admin);
        $this->assertSame('admin2@example.com', $admin2->email);
        $this->get('/admin/admins')->assertSee('admin2')->assertSee('Daftar admin (1)');

        $this->post('/keluar');
        $this->post('/admin/login', ['username' => 'admin2', 'password' => 'admin2-kuat'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin2);

        // A new admin is a regular admin: the admin team is managed by the super admin only.
        $this->assertFalse($admin2->is_super_admin);
        $this->get('/admin/admins')->assertForbidden();
        $this->delete('/admin/admins/'.$owner->id, ['current_password' => 'admin2-kuat'])->assertForbidden();
        $this->actingAs($owner)->delete('/admin/admins/'.$owner->id, ['current_password' => 'rahasia123'])->assertSessionHasErrors('current_password');
        $this->assertModelExists($owner);
        $this->delete('/admin/admins/'.$buyer->id, ['current_password' => 'rahasia123'])->assertNotFound();
        $this->delete('/admin/admins/'.$admin2->id, ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->delete('/admin/admins/'.$admin2->id, ['current_password' => 'rahasia123'])->assertSessionHas('success');
        $this->assertModelMissing($admin2);
    }

    public function test_admin_issues_a_temporary_password_to_a_buyer(): void
    {
        $buyer = User::factory()->buyer()->create(['name' => 'Lupa Sandi', 'email' => 'lupa@example.com', 'whatsapp' => '0812 3456 7890', 'password' => 'lama12345']);
        $other = User::factory()->buyer()->create(['email' => 'lain@example.com']);
        $admin = User::factory()->create();

        $this->get('/admin/buyers')->assertRedirect(route('login'));
        $this->actingAs($buyer)->get('/admin/buyers')->assertForbidden();
        $this->post('/admin/buyers/'.$other->id.'/password')->assertForbidden();

        $this->actingAs($admin)->get('/admin/buyers')->assertOk()->assertSee('Akun pembeli')->assertSee('lupa@example.com')->assertSee('lain@example.com')->assertDontSee($admin->email);
        $this->get('/admin/buyers?q=lupa')->assertSee('lupa@example.com')->assertDontSee('lain@example.com');
        $this->post('/admin/buyers/'.$admin->id.'/password')->assertForbidden();

        $response = $this->post('/admin/buyers/'.$buyer->id.'/password')->assertRedirect()->assertSessionHas('temporary_password');
        $temporary = $response->getSession()->get('temporary_password')['password'];
        $this->assertMatchesRegularExpression('/^[a-hjkmnp-z2-9]{10}$/', $temporary);
        $this->get('/admin/buyers')->assertSee($temporary)->assertSee('https://wa.me/6281234567890', false);
        $this->get('/admin/buyers')->assertDontSee($temporary);

        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'lupa@example.com', 'password' => 'lama12345'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => 'lupa@example.com', 'password' => $temporary]);
        $this->assertAuthenticatedAs($buyer);
    }

    public function test_forgot_password_falls_back_to_whatsapp_until_mail_is_configured(): void
    {
        Setting::create(['key' => 'whatsapp_number', 'value' => '6281234567890']);
        config(['mail.default' => 'log']);
        $this->get('/lupa-password')->assertOk()->assertSeeInOrder(['Lupa Password', 'placeholder="Email akun"', 'Minta bantuan via WhatsApp', 'Ingat password?'], false)
            ->assertSee('action="'.route('password.whatsapp').'"', false)->assertDontSee('dengan Google');
        $this->post('/lupa-password', ['email' => 'a@example.com'])->assertNotFound();
        $this->post('/lupa-password/whatsapp', ['email' => 'Siapa@Example.com'])
            ->assertRedirect('https://wa.me/6281234567890?text='.rawurlencode("Halo admin, saya lupa password akun ZutoMarket saya.\nEmail akun: siapa@example.com\nMohon dibantu password sementara. Terima kasih."));
        $this->post('/lupa-password/whatsapp', ['email' => 'bukan-email'])->assertSessionHasErrors('email');

        config(['mail.default' => 'smtp']);
        Notification::fake();
        $buyer = User::factory()->buyer()->create(['email' => 'lupa@example.com']);
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $this->get('/lupa-password')->assertOk()->assertSee('Kirim tautan reset');
        $this->post('/lupa-password', ['email' => 'lupa@example.com'])->assertSessionHas('success');
        $this->post('/lupa-password', ['email' => 'admin@example.com'])->assertSessionHas('success');
        Notification::assertNotSentTo($admin, ResetPassword::class);
        Notification::assertSentTo($buyer, ResetPassword::class, function (ResetPassword $notification) use ($buyer): bool {
            $this->get('/reset-password/'.$notification->token.'?email=lupa@example.com')->assertOk()->assertSee('Buat Password Baru');
            $this->post('/reset-password', ['token' => $notification->token, 'email' => 'lupa@example.com', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
                ->assertRedirect(route('account.login'));
            $this->post('/masuk', ['email' => 'lupa@example.com', 'password' => 'baru12345']);
            $this->assertAuthenticatedAs($buyer);

            return true;
        });
    }

    public function test_google_login_is_hidden_until_configured_and_never_signs_into_an_admin(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get('/auth/google')->assertNotFound();
        $this->get('/masuk')->assertDontSee('Masuk dengan Google');

        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $this->get('/masuk')->assertSeeInOrder(['>Masuk</h1>', 'Masuk dengan Google', 'atau', 'placeholder="Email"'], false);
        $this->get('/daftar')->assertSee('Daftar dengan Google');

        User::factory()->create(['email' => 'admin@example.com']);
        $google = fn (string $email, bool $verified = true) => Socialite::shouldReceive('driver->user')->once()->andReturn(
            (new SocialiteUser)->map(['id' => 'g-'.$email, 'name' => 'Nama Google', 'email' => $email])->setRaw(['email_verified' => $verified]));

        $google('admin@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('account.login'));
        $this->assertGuest();

        $google('belum@example.com', false);
        $this->get('/auth/google/callback')->assertRedirect(route('account.login'));
        $this->assertGuest();

        $google('Baru@Example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('profile'));
        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->assertSame('g-Baru@Example.com', $user->google_id);
    }

    public function test_admin_sets_the_running_text_shown_under_the_header(): void
    {
        $this->get('/')->assertOk()->assertSee('class="marquee', false)->assertSee('Tanya stok langsung lewat live chat', false)->assertDontSee('cicil')->assertDontSee('tukar tambah');

        $settings = ['store_name' => 'Zuto', 'whatsapp_number' => '6281234567890', 'whatsapp_default_message' => 'Halo'];
        $this->actingAs(User::factory()->create());
        $this->get('/admin/settings')->assertOk()->assertSee('Teks berjalan')->assertSee('name="running_text"', false);
        $this->get('/admin')->assertOk()->assertDontSee('class="marquee', false);

        $this->put('/admin/settings', [...$settings, 'running_text' => "PROMO AKHIR TAHUN\r\n\r\n  <b>Diskon</b> rental  \r\n"])->assertSessionHasNoErrors();
        $this->assertSame(['PROMO AKHIR TAHUN', '<b>Diskon</b> rental'], Setting::runningTextItems());
        $this->get('/')->assertSeeInOrder(['PROMO AKHIR TAHUN', '&lt;b&gt;Diskon&lt;/b&gt; rental', 'PROMO AKHIR TAHUN'], false)->assertDontSee('<b>Diskon</b>', false)->assertDontSee('Tanya stok langsung lewat live chat');

        // Saving the other settings without the field keeps the text; an empty field hides the bar.
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('PROMO AKHIR TAHUN');
        $this->put('/admin/settings', [...$settings, 'running_text' => ''])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('class="marquee', false)->assertDontSee('PROMO AKHIR TAHUN');
        $this->put('/admin/settings', [...$settings, 'running_text' => str_repeat('a', 1001)])->assertSessionHasErrors('running_text');
    }

    public function test_admin_picks_the_accent_colour(): void
    {
        $this->get('/')->assertSee('data-accent="default"', false);
        $settings = ['store_name' => 'Zuto', 'whatsapp_number' => '6281234567890', 'whatsapp_default_message' => 'Halo'];
        $this->actingAs(User::factory()->create());
        $this->get('/admin/settings')->assertSee('Warna tema')->assertSee('DeepSkyBlue')->assertSee('value="default" class="accent-lime-300" checked', false);

        $this->put('/admin/settings', [...$settings, 'accent_color' => 'deepskyblue'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-accent="deepskyblue"', false);
        $this->get('/admin')->assertSee('data-accent="deepskyblue"', false);
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-accent="deepskyblue"', false);
        $this->put('/admin/settings', [...$settings, 'accent_color' => 'merah"><script>'])->assertSessionHasErrors('accent_color');
        $this->put('/admin/settings', [...$settings, 'accent_color' => 'default'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-accent="default"', false);
    }

    public function test_footer_lists_games_menu_and_privacy_page(): void
    {
        Setting::create(['key' => 'whatsapp_number', 'value' => '6281234567890']);
        Category::factory()->create(['name' => 'Free Fire', 'slug' => 'free-fire']);
        GameAccount::factory()->count(0)->create();

        $this->get('/')->assertOk()->assertSee('Game Tersedia')->assertSee(route('categories.show', 'free-fire'), false)
            ->assertSee('WhatsApp Admin')->assertSee('Sinyal Trust')->assertSee('Created By')->assertSee('OzinVoid')->assertSee(route('privacy'), false);
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('Data yang kami simpan')->assertSee('Game Tersedia');
        foreach (['/profil', '/masuk', '/daftar', '/lupa-password'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Game Tersedia')->assertDontSee('Sinyal Trust')->assertDontSee('<footer', false);
        }
        $this->get('/admin/login')->assertOk()->assertDontSee('<footer', false);
        $this->actingAs(User::factory()->buyer()->create());
        $this->get('/profil')->assertOk()->assertDontSee('<footer', false);
        $this->actingAs(User::factory()->create());
        foreach (['/admin', '/admin/accounts', '/admin/settings', '/admin/infos'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('<footer', false)->assertDontSee('Sinyal Trust');
        }
    }

    public function test_admin_dashboard_shows_stock_chart_category_progress_and_sales_donut(): void
    {
        $category = Category::factory()->create(['name' => 'Stok ML']);
        GameAccount::factory()->count(2)->create(['category_id' => $category->id]);
        GameAccount::factory()->create(['category_id' => $category->id, 'status' => 'sold', 'sold_at' => now(), 'price' => 1500000]);
        GameAccount::factory()->create(['status' => 'draft']);
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()
            ->assertSee('Ringkasan stok')->assertSee('14 hari terakhir')
            ->assertSee('<td>4</td><td>1</td>', false)
            ->assertSee('Stok ML')->assertSee('1 dari 3 terjual · 2 tersedia')
            ->assertSee('Progres penjualan')->assertSee('25%')->assertSee('Draft')
            ->assertSee('Rp 1,5 jt')->assertSee('Belum ada flash sale yang berjalan.')
            ->assertSee('Admin workspace')->assertSee('Cari akun game...')->assertSee('data-theme-toggle', false);
        $this->get('/admin?periode=bulanan')->assertOk()->assertSee('6 bulan terakhir')->assertSee('aria-current="page" >Bulanan</a>', false);
    }
}
