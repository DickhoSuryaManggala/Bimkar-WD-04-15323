<?php

namespace Tests\Feature\Admin;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_view_category_index(): void
    {
        Kategori::create(['nama' => 'Konser']);

        $response = $this->actingAs($this->admin())->get('/admin/categories');

        $response->assertOk();
        $response->assertSee('Manajemen Kategori');
        $response->assertSee('Konser');
    }

    public function test_admin_can_create_category(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/categories', [
            'nama' => 'Seminar',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil ditambahkan.');
        $this->assertDatabaseHas('kategoris', ['nama' => 'Seminar']);
    }

    public function test_admin_can_update_category(): void
    {
        $category = Kategori::create(['nama' => 'Lama']);

        $response = $this->actingAs($this->admin())->put("/admin/categories/{$category->id}", [
            'nama' => 'Baru',
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil diperbarui.');
        $this->assertDatabaseHas('kategoris', ['id' => $category->id, 'nama' => 'Baru']);
    }

    public function test_admin_can_delete_category(): void
    {
        $category = Kategori::create(['nama' => 'Hapus']);

        $response = $this->actingAs($this->admin())->delete("/admin/categories/{$category->id}");

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success', 'Kategori berhasil dihapus.');
        $this->assertDatabaseMissing('kategoris', ['id' => $category->id]);
    }

    public function test_category_name_is_required(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/categories', [
            'nama' => '',
        ]);

        $response->assertSessionHasErrors('nama');
        $this->assertDatabaseCount('kategoris', 0);
    }

    public function test_regular_user_cannot_access_category_management(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin/categories');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
