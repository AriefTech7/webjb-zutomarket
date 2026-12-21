<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_returns_429_after_five_failed_attempts(): void
    {
        $this->freezeTime();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/admin/login')->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
        }

        $this->postJson('/admin/login')->assertTooManyRequests()->assertHeader('Retry-After', '60');
        $this->assertGuest();
    }

    public function test_admin_login_quota_is_isolated_by_ip_and_resets_after_one_minute(): void
    {
        $this->freezeTime();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/admin/login')->assertUnprocessable();
        }
        $this->postJson('/admin/login')->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
        $this->postJson('/admin/login')->assertUnprocessable();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        $this->postJson('/admin/login')->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->postJson('/admin/login')->assertUnprocessable();
    }

    public function test_many_admin_changes_in_a_row_get_a_message_instead_of_an_error_page(): void
    {
        $this->actingAs(User::factory()->create(['password' => 'rahasia123']))->from('/admin/admins');
        $staff = User::factory()->regularAdmin()->create();
        for ($i = 0; $i < 30; $i++) {
            $this->delete('/admin/admins/'.$staff->id, ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        }
        $this->delete('/admin/admins/'.$staff->id, ['current_password' => 'rahasia123'])->assertRedirect('/admin/admins')->assertSessionHas('error');
        $this->assertModelExists($staff);
    }
}
