<?php

namespace Tests\Feature\Admin;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiketManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeEvent(): Event
    {
        $kategori = Kategori::create(['nama' => 'Konser']);

        return Event::create([
            'user_id' => $this->admin()->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Event Tiket',
            'deskripsi' => 'Deskripsi',
            'lokasi' => 'Jakarta',
            'tanggal_waktu' => '2026-12-31 19:00:00',
            'gambar' => 'events/konser_rock.jpg',
        ]);
    }

    public function test_event_detail_page_lists_tickets(): void
    {
        $event = $this->makeEvent();
        Tiket::create(['event_id' => $event->id, 'tipe' => 'reguler', 'harga' => 50000, 'stok' => 100]);

        $response = $this->actingAs($this->admin())->get("/admin/events/{$event->id}");

        $response->assertOk();
        $response->assertSee('List Ticket');
        $response->assertSee('reguler');
    }

    public function test_admin_can_create_ticket(): void
    {
        $event = $this->makeEvent();

        $response = $this->actingAs($this->admin())->post('/admin/tickets', [
            'event_id' => $event->id,
            'tipe' => 'premium',
            'harga' => 150000,
            'stok' => 50,
        ]);

        $response->assertRedirect(route('admin.events.show', $event->id));
        $response->assertSessionHas('success', 'Ticket berhasil ditambahkan.');
        $this->assertDatabaseHas('tikets', [
            'event_id' => $event->id,
            'tipe' => 'premium',
            'stok' => 50,
        ]);
    }

    public function test_admin_can_update_ticket(): void
    {
        $event = $this->makeEvent();
        $ticket = Tiket::create(['event_id' => $event->id, 'tipe' => 'reguler', 'harga' => 50000, 'stok' => 100]);

        $response = $this->actingAs($this->admin())->put("/admin/tickets/{$ticket->id}", [
            'tipe' => 'premium',
            'harga' => 200000,
            'stok' => 20,
        ]);

        $response->assertRedirect(route('admin.events.show', $event->id));
        $response->assertSessionHas('success', 'Ticket berhasil diperbarui.');

        $ticket->refresh();
        $this->assertSame('premium', $ticket->tipe);
        $this->assertSame('20', (string) $ticket->stok);
    }

    public function test_admin_can_delete_ticket(): void
    {
        $event = $this->makeEvent();
        $ticket = Tiket::create(['event_id' => $event->id, 'tipe' => 'reguler', 'harga' => 50000, 'stok' => 100]);

        $response = $this->actingAs($this->admin())->delete("/admin/tickets/{$ticket->id}");

        $response->assertRedirect(route('admin.events.show', $event->id));
        $response->assertSessionHas('success', 'Ticket berhasil dihapus.');
        $this->assertDatabaseMissing('tikets', ['id' => $ticket->id]);
    }

    public function test_ticket_store_validates_input(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/tickets', [
            'event_id' => 999,
            'tipe' => '',
            'harga' => -10,
            'stok' => -1,
        ]);

        $response->assertSessionHasErrors(['event_id', 'tipe', 'harga', 'stok']);
        $this->assertDatabaseCount('tikets', 0);
    }

    public function test_regular_user_cannot_manage_tickets(): void
    {
        $event = $this->makeEvent();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/admin/tickets', [
                'event_id' => $event->id,
                'tipe' => 'reguler',
                'harga' => 1000,
                'stok' => 1,
            ])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseCount('tikets', 0);
    }
}
