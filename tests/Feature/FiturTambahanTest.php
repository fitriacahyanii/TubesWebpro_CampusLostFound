<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FiturTambahanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_baru_bisa_dibuka(): void
    {
        $this->get('/lupa-password')->assertOk();
        $this->get('/reset-password/abc')->assertOk();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get('/admin/users')->assertOk();

        $item = Item::factory()->create(['status' => 'menunggu']);
        $this->actingAs($item->pelapor)->get("/laporan/{$item->id}/edit")->assertOk();
        $this->get('/dashboard')->assertOk();
        $this->delete("/laporan/{$item->id}")->assertRedirect();
        $this->assertModelMissing($item);
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_reset_password_dikirim(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/lupa-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
