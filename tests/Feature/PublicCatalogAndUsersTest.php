<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogAndUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_shows_catalog_without_login(): void
    {
        $this->artisan('migrate');
        Service::create(['code' => 'PUB-01', 'name' => 'Cetak poster', 'unit' => 'lembar', 'base_price' => 1500, 'is_active' => true]);

        $this->get('/')->assertOk()->assertSee('Cetak poster')->assertSee('Daftar untuk memesan');
        $this->get('/catalog')->assertOk()->assertSee('Cetak poster');
    }

    public function test_admin_can_manage_users_but_customer_cannot(): void
    {
        $this->artisan('migrate');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($customer->email);
        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->put('/admin/users/'.$customer->id, ['name' => 'Pelanggan Baru', 'email' => $customer->email, 'role' => 'pelanggan', 'password' => '', 'password_confirmation' => ''])->assertRedirect('/admin/users');
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'name' => 'Pelanggan Baru']);
    }
}
