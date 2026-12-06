<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventTentangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function event(array $attrs = []): PeminjamanRuang
    {
        $date = $attrs['date'] ?? now()->addDays(5);
        unset($attrs['date']);

        return PeminjamanRuang::factory()->create(array_merge([
            'status_event' => 'public',
            'status_peminjaman' => 'approved',
            'status_pembayaran' => 'waived',
            'start_time' => $date->copy()->setTime(9, 0),
            'end_time' => $date->copy()->setTime(17, 0),
        ], $attrs));
    }

    // ------------------------------------------------------------------ EVENT

    public function test_event_page_shows_only_public_approved_events(): void
    {
        $this->event(['nama_event' => 'Workshop Publik']);
        $this->event(['nama_event' => 'Rapat Tertutup', 'status_event' => 'private']);
        $this->event(['nama_event' => 'Belum Disetujui', 'status_peminjaman' => 'pending']);
        $this->event(['nama_event' => 'Ditolak', 'status_peminjaman' => 'declined']);

        $this->get('/event')
            ->assertOk()
            ->assertSee('Workshop Publik')
            ->assertDontSee('Rapat Tertutup')
            ->assertDontSee('Belum Disetujui')
            ->assertDontSee('Ditolak')
            ->assertDontSee('Jember Creative Week'); // teks dummy lama
    }

    public function test_event_page_is_public_and_has_empty_states(): void
    {
        $this->get('/event')
            ->assertOk()
            ->assertSee('Belum Ada Acara Mendatang')
            ->assertSee('Belum ada acara publik di bulan ini.');
    }

    public function test_featured_is_nearest_upcoming_and_past_goes_to_archive(): void
    {
        $this->event(['nama_event' => 'Acara Jauh', 'date' => now()->addDays(20)]);
        $this->event(['nama_event' => 'Acara Dekat', 'date' => now()->addDays(2)]);
        $this->event(['nama_event' => 'Acara Lampau', 'date' => now()->subDays(3)]);

        $html = $this->get('/event')->assertOk()->getContent();

        $featured = substr($html, strpos($html, '<!-- 2. SOROTAN'), 3000);
        $this->assertStringContainsString('Acara Dekat', $featured);
        $this->assertStringContainsString('Acara yang Sudah Terlaksana', $html);

        $upcoming = substr($html, strpos($html, '<!-- 4. ACARA MENDATANG'), strpos($html, '<!-- 5. ARSIP') - strpos($html, '<!-- 4. ACARA MENDATANG'));
        $this->assertStringNotContainsString('Acara Lampau', $upcoming);
        $this->assertTrue(strpos($upcoming, 'Acara Dekat') < strpos($upcoming, 'Acara Jauh'));
    }

    public function test_calendar_shows_events_of_selected_month(): void
    {
        $target = now()->addMonthsNoOverflow(2)->startOfMonth()->addDays(9);
        $this->event(['nama_event' => 'Pameran Bulan Depan', 'date' => $target]);
        $this->event(['nama_event' => 'Acara Bulan Ini', 'date' => now()->addDay()]);

        $html = $this->get('/event?bulan=' . $target->format('Y-m'))->assertOk()->getContent();
        $calendar = substr($html, strpos($html, '<!-- 3. KALENDER'), strpos($html, '<!-- 4. ACARA MENDATANG') - strpos($html, '<!-- 3. KALENDER'));

        $this->assertStringContainsString('Pameran Bulan Depan', $calendar);
        $this->assertStringContainsString('data-date="' . $target->toDateString() . '"', $calendar);
        $this->assertStringContainsString($target->copy()->locale('id')->translatedFormat('F Y'), $calendar);
    }

    public function test_invalid_month_falls_back_to_current_month(): void
    {
        $this->get('/event?bulan=abc')->assertOk()->assertSee(now()->locale('id')->translatedFormat('F Y'));
        $this->get('/event?bulan=9999-01')->assertOk()->assertSee(now()->locale('id')->translatedFormat('F Y'));
    }

    public function test_search_and_room_filter(): void
    {
        $aula = Ruangan::factory()->create(['nama_ruangan' => 'Aula Utama']);
        $this->event(['nama_event' => 'Kelas Fotografi', 'ruangan_id_ruangan' => $aula->id_ruangan]);
        $this->event(['nama_event' => 'Diskusi Musik']);

        $html = $this->get('/event?q=foto')->getContent();
        $list = substr($html, strpos($html, '<!-- 4. ACARA MENDATANG'));
        $this->assertStringContainsString('Kelas Fotografi', $list);
        $this->assertStringNotContainsString('Diskusi Musik', $list);

        $list = substr($this->get('/event?ruangan=' . $aula->id_ruangan)->getContent(), 0);
        $list = substr($list, strpos($list, '<!-- 4. ACARA MENDATANG'));
        $this->assertStringContainsString('Kelas Fotografi', $list);
        $this->assertStringNotContainsString('Diskusi Musik', $list);
    }

    public function test_event_detail_shows_real_data_and_actions(): void
    {
        $ruang = Ruangan::factory()->create(['nama_ruangan' => 'Studio Kreatif']);
        $owner = User::factory()->create(['nama_user' => 'Komunitas Gambar']);
        $e = $this->event([
            'nama_event' => 'Sketsa Bareng',
            'deskripsi_event' => 'Bawa alat gambar sendiri.',
            'link' => 'https://forms.example.com/daftar',
            'ruangan_id_ruangan' => $ruang->id_ruangan,
            'user_id_user' => $owner->id_user,
            'noHP_CP' => '089999999999',
        ]);

        $this->get(route('event.show', $e->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('Sketsa Bareng')
            ->assertSee('Bawa alat gambar sendiri.')
            ->assertSee('Studio Kreatif')
            ->assertSee('Komunitas Gambar')
            ->assertSee('https://forms.example.com/daftar', false)
            ->assertSee('calendar.google.com/calendar/render', false)
            ->assertSee('Bagikan ke WhatsApp')
            ->assertDontSee('089999999999'); // nomor pemesan tidak dipublikasikan
    }

    public function test_private_or_unapproved_event_detail_is_404(): void
    {
        $private = $this->event(['status_event' => 'private']);
        $pending = $this->event(['status_peminjaman' => 'pending']);

        $this->get(route('event.show', $private->id_peminjaman_ruangan))->assertNotFound();
        $this->get(route('event.show', $pending->id_peminjaman_ruangan))->assertNotFound();
    }

    public function test_old_dummy_detail_url_redirects(): void
    {
        $this->get('/event/detail-event')->assertRedirect(route('event.index'));
    }

    public function test_past_event_detail_hides_registration_and_calendar_buttons(): void
    {
        $e = $this->event(['date' => now()->subDays(2), 'link' => 'https://forms.example.com/lama']);

        $this->get(route('event.show', $e->id_peminjaman_ruangan))
            ->assertOk()
            ->assertSee('Acara Telah Selesai')
            ->assertDontSee('https://forms.example.com/lama', false)
            ->assertDontSee('calendar.google.com', false);
    }

    // ---------------------------------------------------- BOOKING ACARA PUBLIK

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'ruangan_id_ruangan' => Ruangan::factory()->create()->id_ruangan,
            'tanggal' => now()->addDays(10)->format('Y-m-d'),
            'nama_event' => 'Bazar Kreatif',
            'status_event' => 'public',
            'kapasitas' => 50,
            'noHP_CP' => '081234567890',
            'file_pendukung' => UploadedFile::fake()->create('proposal.pdf', 50, 'application/pdf'),
            'deskripsi_event' => 'Bazar produk lokal.',
            'poster_event' => UploadedFile::fake()->image('poster.jpg'),
        ], $overrides);
    }

    public function test_public_booking_saves_poster_and_description(): void
    {
        $this->actingAs(User::factory()->create())->post(route('peminjaman.store'), $this->bookingPayload())
            ->assertSessionHasNoErrors();

        $b = PeminjamanRuang::sole();
        $this->assertSame('Bazar produk lokal.', $b->deskripsi_event);
        Storage::disk('public')->assertExists($b->poster_event);
    }

    public function test_private_booking_ignores_poster_and_description(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload(['status_event' => 'private']))
            ->assertSessionHasNoErrors();

        $b = PeminjamanRuang::sole();
        $this->assertNull($b->poster_event);
        $this->assertNull($b->deskripsi_event);
        $this->assertCount(1, Storage::disk('public')->allFiles()); // hanya file pendukung
    }

    public function test_conflicting_booking_leaves_no_orphan_files(): void
    {
        $payload = $this->bookingPayload();
        PeminjamanRuang::factory()->create([
            'ruangan_id_ruangan' => $payload['ruangan_id_ruangan'],
            'status_peminjaman' => 'approved',
            'start_time' => now()->addDays(10)->setTime(9, 0),
            'end_time' => now()->addDays(10)->setTime(22, 0),
        ]);

        $this->actingAs(User::factory()->create())->post(route('peminjaman.store'), $payload)
            ->assertSessionHasErrors('tanggal');

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_poster_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('peminjaman.store'), $this->bookingPayload([
                'poster_event' => UploadedFile::fake()->create('poster.pdf', 50, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('poster_event');
    }

    // ---------------------------------------------------------------- TENTANG

    public function test_about_page_shows_real_stats_facilities_and_karya(): void
    {
        Ruangan::factory()->count(2)->create(['is_active' => true]);
        Ruangan::factory()->create(['is_active' => false, 'nama_ruangan' => 'Ruang Nonaktif']);
        $galeri = Ruangan::factory()->create(['is_active' => true, 'nama_ruangan' => 'Galeri Seni']);
        Karya::factory()->create(['judul_karya' => 'Mural Tembakau']);
        $this->event(['date' => now()->subDays(1), 'ruangan_id_ruangan' => $galeri->id_ruangan]);

        $this->get('/tentang')
            ->assertOk()
            ->assertSee('data-target="3"', false) // 3 ruang aktif
            ->assertSee('Galeri Seni')
            ->assertDontSee('Ruang Nonaktif')
            ->assertSee('Mural Tembakau')
            ->assertSee('Acara Terlaksana')
            ->assertDontSee('Member Aktif'); // label dummy lama
    }

    public function test_about_page_has_faq_and_whatsapp_contact(): void
    {
        config(['jcc.whatsapp' => '6281234567890', 'payment.enabled' => false]);

        $this->get('/tentang')
            ->assertOk()
            ->assertSee('Pertanyaan yang Sering Diajukan')
            ->assertSee('Bagaimana cara booking ruangan?')
            ->assertSee('tidak dipungut biaya')
            ->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('0812-3456-7890');
    }

    public function test_optional_contact_fields_hidden_until_configured(): void
    {
        config(['jcc.alamat' => null, 'jcc.email' => null]);
        $this->get('/tentang')->assertDontSee('mailto:', false);

        config(['jcc.email' => 'halo@jcc.example']);
        $this->get('/tentang')->assertSee('mailto:halo@jcc.example', false);
    }

    public function test_footer_has_whatsapp_link(): void
    {
        config(['jcc.whatsapp' => '6281234567890']);

        $this->get('/event')->assertSee('https://wa.me/6281234567890', false);
    }
}
