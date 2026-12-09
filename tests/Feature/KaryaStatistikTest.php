<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\KaryaView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryaStatistikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function kreator(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['user_role' => 'komunitas', 'verification_status' => 'verified'], $attrs));
    }

    /** Catat $jumlah penayangan unik untuk karya pada $hariLalu hari yang lalu. */
    private function views(Karya $karya, int $hariLalu, int $jumlah = 1, string $prefix = 'v'): void
    {
        for ($i = 0; $i < $jumlah; $i++) {
            KaryaView::create([
                'karya_id_karya' => $karya->id_karya,
                'visitor_hash' => hash('sha256', "{$prefix}-{$karya->id_karya}-{$hariLalu}-{$i}"),
                'viewed_on' => now()->subDays($hariLalu)->toDateString(),
            ]);
        }
        $karya->increment('views_count', $jumlah);
    }

    private function series($response): array
    {
        preg_match("/data-series='([^']*)'/", $response->getContent(), $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    public function test_creator_sees_own_stats_with_period_comparison(): void
    {
        $kreator = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Batik Tembakau']);
        $this->views($karya, 0, 3);           // hari ini
        $this->views($karya, 10, 2);          // dalam 30 hari
        $this->views($karya, 40, 4);          // 30 hari sebelumnya (pembanding)
        $this->views($karya, 100, 5);         // di luar keduanya

        $orangLain = Karya::factory()->create(['judul_karya' => 'Karya Orang Lain']);
        $this->views($orangLain, 0, 9);

        $response = $this->actingAs($kreator)->get(route('karya.statistik'))->assertOk();

        $response->assertSee('Batik Tembakau')
            ->assertDontSee('Karya Orang Lain')
            ->assertSee('data-stat="periode">5<', false)
            ->assertSee('data-stat="total">14<', false)
            ->assertSee('Naik 25,0%');      // 5 vs 4

        $series = $this->series($response);
        $this->assertCount(30, $series);
        $this->assertSame(now()->toDateString(), end($series)['date']);
        $this->assertSame(3, end($series)['value']);
        $this->assertSame(5, array_sum(array_column($series, 'value')));
    }

    public function test_unique_visitors_counts_distinct_people(): void
    {
        $kreator = $this->kreator();
        $a = Karya::factory()->create(['user_id_user' => $kreator->id_user]);
        $b = Karya::factory()->create(['user_id_user' => $kreator->id_user]);

        // Orang yang sama melihat dua karya di hari yang sama, dan karya A lagi besoknya.
        foreach ([[$a, 0], [$b, 0], [$a, 1]] as [$karya, $hari]) {
            KaryaView::create(['karya_id_karya' => $karya->id_karya, 'visitor_hash' => str_repeat('a', 64), 'viewed_on' => now()->subDays($hari)->toDateString()]);
        }

        $this->actingAs($kreator)->get(route('karya.statistik'))
            ->assertSee('data-stat="periode">3<', false)
            ->assertSee('data-stat="unik">1<', false);
    }

    public function test_period_and_single_karya_filters(): void
    {
        $kreator = $this->kreator();
        $a = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Karya A']);
        $b = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Karya B']);
        $this->views($a, 2, 2);
        $this->views($a, 20, 1);
        $this->views($b, 3, 4);

        $res = $this->actingAs($kreator)->get(route('karya.statistik', ['periode' => 7]))->assertOk();
        $this->assertCount(7, $this->series($res));
        $res->assertSee('data-stat="periode">6<', false);

        $res = $this->get(route('karya.statistik', ['karya' => $a->id_karya]));
        $res->assertSee('data-stat="periode">3<', false)->assertSee('data-stat="total">3<', false);
        $this->assertSame(3, array_sum(array_column($this->series($res), 'value')));
    }

    public function test_invalid_filters_fall_back_safely(): void
    {
        $kreator = $this->kreator();
        $mine = Karya::factory()->create(['user_id_user' => $kreator->id_user]);
        $this->views($mine, 1, 2);
        $foreign = Karya::factory()->create();
        $this->views($foreign, 1, 7);

        // Periode tak dikenal -> 30 hari; karya milik orang lain diabaikan.
        $res = $this->actingAs($kreator)
            ->get(route('karya.statistik', ['periode' => 365, 'karya' => $foreign->id_karya]))
            ->assertOk();

        $this->assertCount(30, $this->series($res));
        $res->assertSee('data-stat="periode">2<', false);
    }

    public function test_most_popular_ranking_and_busiest_weekday(): void
    {
        $kreator = $this->kreator();
        $populer = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Paling Populer']);
        $biasa = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Biasa Saja']);
        $this->views($populer, 0, 5);
        $this->views($biasa, 1, 1);

        $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][now()->dayOfWeekIso - 1];

        $this->actingAs($kreator)->get(route('karya.statistik'))
            ->assertSeeInOrder(['Karya terpopuler', 'Paling Populer', 'Biasa Saja'])
            ->assertSee("Pengunjung paling aktif di hari <strong>{$hari}</strong>", false);
    }

    public function test_admin_sees_all_and_can_filter_by_creator(): void
    {
        $sari = $this->kreator(['nama_user' => 'Sari']);
        $budi = $this->kreator(['nama_user' => 'Budi']);
        $this->views(Karya::factory()->create(['user_id_user' => $sari->id_user, 'judul_karya' => 'Karya Sari']), 0, 2);
        $this->views(Karya::factory()->create(['user_id_user' => $budi->id_user, 'judul_karya' => 'Karya Budi']), 0, 3);

        $this->actingAs(User::factory()->adminJcc()->create());

        $this->get(route('karya.statistik'))
            ->assertSee('Karya Sari')->assertSee('Karya Budi')
            ->assertSee('data-stat="periode">5<', false);

        $this->get(route('karya.statistik', ['kreator' => $sari->id_user]))
            ->assertSee('Karya Sari')->assertDontSee('Karya Budi')
            ->assertSee('data-stat="periode">2<', false);
    }

    public function test_deleted_karya_is_excluded(): void
    {
        $kreator = $this->kreator();
        $hapus = Karya::factory()->create(['user_id_user' => $kreator->id_user, 'judul_karya' => 'Sudah Dihapus']);
        $this->views($hapus, 0, 4);
        $hapus->delete();
        $this->views(Karya::factory()->create(['user_id_user' => $kreator->id_user]), 0, 1);

        $this->actingAs($kreator)->get(route('karya.statistik'))
            ->assertDontSee('Sudah Dihapus')
            ->assertSee('data-stat="periode">1<', false);
    }

    public function test_empty_states(): void
    {
        $kreator = $this->kreator();
        $this->actingAs($kreator)->get(route('karya.statistik'))->assertOk()->assertSee('Belum ada karya untuk dianalisis');

        Karya::factory()->create(['user_id_user' => $kreator->id_user]);
        $this->get(route('karya.statistik'))
            ->assertOk()
            ->assertSee('Belum ada penayangan di periode ini')
            ->assertSee('Belum ada pembanding');
    }

    public function test_access_control(): void
    {
        $this->get(route('karya.statistik'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('karya.statistik'))->assertForbidden();
        $this->actingAs(User::factory()->adminDispora()->create())->get(route('karya.statistik'))->assertForbidden();
        $this->actingAs($this->kreator(['verification_status' => 'pending']))
            ->get(route('karya.statistik'))->assertRedirect(route('profil'));
    }

    public function test_sidebar_link_only_for_verified_creator_and_admin_jcc(): void
    {
        $link = 'href="' . route('karya.statistik') . '"';

        $daftar = 'href="' . route('karya.index') . '"';

        // Dropdown "Manajemen Karya" berisi daftar karya + statistik, terbuka di halaman statistik.
        $this->actingAs($this->kreator())->get(route('karya.statistik'))
            ->assertSee($link, false)->assertSee($daftar, false)
            ->assertSeeInOrder(['Manajemen Karya', 'Karya Saya', 'Statistik Karya'])
            ->assertSee("x-data=\"{ openKarya: true }\"", false);
        $this->actingAs(User::factory()->adminJcc()->create())->get(route('dashboard'))
            ->assertSee($link, false)
            ->assertSeeInOrder(['Manajemen Karya', 'Semua Karya', 'Statistik Karya'])
            ->assertSee("x-data=\"{ openKarya: false }\"", false);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee($link, false);
        $this->actingAs($this->kreator(['verification_status' => 'pending']))->get(route('dashboard'))->assertDontSee($link, false);
    }
}
