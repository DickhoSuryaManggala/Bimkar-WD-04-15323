<?php

namespace Tests\Feature\Admin;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeEvent(array $overrides = []): Event
    {
        $kategori = Kategori::firstOrCreate(['nama' => 'Konser']);
        $admin = $this->admin();

        return Event::create(array_merge([
            'user_id' => $admin->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Event Contoh',
            'deskripsi' => 'Deskripsi contoh',
            'lokasi' => 'Jakarta',
            'tanggal_waktu' => '2026-12-31 19:00:00',
            'gambar' => 'events/konser_rock.jpg',
        ], $overrides));
    }

    public function test_admin_can_view_event_index(): void
    {
        $this->makeEvent(['judul' => 'Konser Uji Index']);

        $response = $this->actingAs($this->admin())->get('/admin/events');

        $response->assertOk();
        $response->assertSee('Manajemen Event');
        $response->assertSee('Konser Uji Index');
        $response->assertSee('Konser');
    }

    public function test_admin_can_view_create_event_form(): void
    {
        Kategori::create(['nama' => 'Workshop']);

        $response = $this->actingAs($this->admin())->get('/admin/events/create');

        $response->assertOk();
        $response->assertSee('Tambah Event Baru');
        $response->assertSee('Workshop');
    }

    public function test_admin_can_store_event_with_image(): void
    {
        $kategori = Kategori::create(['nama' => 'Konser']);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/events', [
            'judul' => 'Event Baru',
            'deskripsi' => 'Deskripsi event baru',
            'tanggal_waktu' => '2026-12-31 19:00:00',
            'lokasi' => 'Stadion',
            'kategori_id' => $kategori->id,
            'gambar' => UploadedFile::fake()->image('poster.jpg', 800, 600),
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event berhasil ditambahkan.');

        $event = Event::where('judul', 'Event Baru')->firstOrFail();
        $this->assertSame($admin->id, $event->user_id);
        $this->assertStringStartsWith('events/', $event->gambar);

        try {
            $this->assertFileExists(public_path($event->gambar));
        } finally {
            File::delete(public_path($event->gambar));
        }
    }

    public function test_admin_can_view_event_detail(): void
    {
        $event = $this->makeEvent(['judul' => 'Event Detail Uji']);

        $response = $this->actingAs($this->admin())->get("/admin/events/{$event->id}");

        $response->assertOk();
        $response->assertSee('Detail Event');
        $response->assertSee('Event Detail Uji');
        $response->assertSee('Deskripsi contoh');
    }

    public function test_admin_can_view_edit_event_form(): void
    {
        $event = $this->makeEvent(['judul' => 'Event Edit Uji']);

        $response = $this->actingAs($this->admin())->get("/admin/events/{$event->id}/edit");

        $response->assertOk();
        $response->assertSee('Edit Event');
        $response->assertSee('Event Edit Uji');
    }

    public function test_admin_can_update_event_without_replacing_image(): void
    {
        $event = $this->makeEvent(['judul' => 'Judul Lama', 'gambar' => 'events/konser_rock.jpg']);
        $kategori = Kategori::create(['nama' => 'Seminar']);

        $response = $this->actingAs($this->admin())->put("/admin/events/{$event->id}", [
            'judul' => 'Judul Baru',
            'deskripsi' => 'Deskripsi baru',
            'tanggal_waktu' => '2027-01-10 10:00:00',
            'lokasi' => 'Bandung',
            'kategori_id' => $kategori->id,
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event berhasil diperbarui.');

        $event->refresh();
        $this->assertSame('Judul Baru', $event->judul);
        $this->assertSame($kategori->id, $event->kategori_id);
        $this->assertSame('Bandung', $event->lokasi);
        $this->assertSame('events/konser_rock.jpg', $event->gambar);
    }

    public function test_admin_can_delete_event(): void
    {
        $event = $this->makeEvent();

        $response = $this->actingAs($this->admin())->delete("/admin/events/{$event->id}");

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success', 'Event berhasil dihapus.');
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_event_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/events', []);

        $response->assertSessionHasErrors([
            'judul', 'deskripsi', 'tanggal_waktu', 'lokasi', 'kategori_id', 'gambar',
        ]);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_regular_user_cannot_access_event_management(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin/events');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
