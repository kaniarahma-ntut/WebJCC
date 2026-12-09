<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KaryaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function kreator(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'user_role' => 'komunitas',
            'verification_status' => 'verified',
        ], $attributes));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'judul_karya' => 'Batik Labako',
            'deskripsi_karya' => "Motif daun tembakau.\nDibuat tahun 2026.",
            'gambar' => [UploadedFile::fake()->image('cover.jpg', 800, 600)],
            'link_video' => 'https://drive.google.com/file/d/1AbC_d-EfG/view?usp=sharing',
        ], $overrides);
    }

    // ---------------------------------------------------------------- CREATE

    public function test_verified_creator_can_create_karya(): void
    {
        $user = $this->kreator();

        $this->actingAs($user)->get(route('karya.create'))->assertOk();

        $this->actingAs($user)
            ->post(route('karya.store'), $this->validPayload())
            ->assertRedirect(route('karya.index'))
            ->assertSessionHas('success');

        $karya = Karya::sole();
        $this->assertSame($user->id_user, $karya->user_id_user);
        $this->assertSame('Batik Labako', $karya->judul_karya);
        $this->assertSame(0, $karya->views_count);
        Storage::disk('public')->assertExists($karya->foto_karya);
    }

    public function test_store_ignores_owner_and_views_from_request(): void
    {
        $user = $this->kreator();
        $other = $this->kreator();

        $this->actingAs($user)->post(route('karya.store'), $this->validPayload([
            'user_id_user' => $other->id_user,
            'views_count' => 9999,
        ]));

        $karya = Karya::sole();
        $this->assertSame($user->id_user, $karya->user_id_user);
        $this->assertSame(0, $karya->views_count);
    }

    public static function forbiddenCreators(): array
    {
        return [
            'user biasa' => [['user_role' => 'user', 'verification_status' => 'not_requested']],
            'kreator belum mengajukan' => [['user_role' => 'komunitas', 'verification_status' => 'not_requested']],
            'kreator menunggu verifikasi' => [['user_role' => 'talent', 'verification_status' => 'pending']],
            'kreator ditolak' => [['user_role' => 'tenant', 'verification_status' => 'rejected']],
            'admin Disporabudpar' => [['user_role' => 'user', 'admin_role' => 'admin_Disporabudpar', 'verification_status' => 'not_requested']],
        ];
    }

    #[DataProvider('forbiddenCreators')]
    public function test_only_verified_creators_can_create(array $attributes): void
    {
        $user = User::factory()->create($attributes);

        $this->actingAs($user)->get(route('karya.create'))->assertForbidden();
        $this->actingAs($user)->post(route('karya.store'), $this->validPayload())->assertForbidden();

        $this->assertSame(0, Karya::count());
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    // ------------------------------------------------- ADMIN JCC (master)

    private function adminJcc(): User
    {
        return User::factory()->adminJcc()->create(['nama_user' => 'Admin JCC']);
    }

    public function test_admin_jcc_can_create_karya_as_self_by_default(): void
    {
        $admin = $this->adminJcc();

        $this->actingAs($admin)->get(route('karya.create'))
            ->assertOk()
            ->assertSee('Pemilik Karya')
            ->assertSee('Admin JCC (saya sendiri)');

        $this->actingAs($admin)
            ->post(route('karya.store'), $this->validPayload())
            ->assertRedirect(route('karya.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame($admin->id_user, Karya::sole()->user_id_user);
    }

    public function test_admin_jcc_can_create_karya_on_behalf_of_verified_creator(): void
    {
        $admin = $this->adminJcc();
        $creator = $this->kreator(['nama_user' => 'Sanggar Tari']);

        $this->actingAs($admin)->get(route('karya.create'))->assertSee('Sanggar Tari');

        $this->actingAs($admin)
            ->post(route('karya.store'), $this->validPayload(['user_id_user' => $creator->id_user, 'views_count' => 50]))
            ->assertSessionHasNoErrors();

        $karya = Karya::sole();
        $this->assertSame($creator->id_user, $karya->user_id_user);
        $this->assertSame(0, $karya->views_count);
    }

    public static function invalidOwners(): array
    {
        return [
            'kreator belum terverifikasi' => [['user_role' => 'talent', 'verification_status' => 'pending']],
            'user biasa' => [['user_role' => 'user', 'verification_status' => 'not_requested']],
        ];
    }

    #[DataProvider('invalidOwners')]
    public function test_admin_jcc_cannot_assign_karya_to_non_verified_creator(array $attributes): void
    {
        $owner = User::factory()->create($attributes);

        $this->actingAs($this->adminJcc())
            ->from(route('karya.create'))
            ->post(route('karya.store'), $this->validPayload(['user_id_user' => $owner->id_user]))
            ->assertRedirect(route('karya.create'))
            ->assertSessionHasErrors('user_id_user');

        $this->assertSame(0, Karya::count());
    }

    public function test_creator_form_has_no_owner_select(): void
    {
        $this->actingAs($this->kreator())->get(route('karya.create'))
            ->assertOk()
            ->assertDontSee('Pemilik Karya');
    }

    public function test_admin_jcc_can_edit_any_karya_and_keep_owner(): void
    {
        $creator = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $creator->id_user, 'judul_karya' => 'Asli', 'views_count' => 7]);
        $admin = $this->adminJcc();

        $this->actingAs($admin)->get(route('karya.edit', $karya->id_karya))->assertOk()->assertSee('Asli');

        $this->actingAs($admin)
            ->put(route('karya.update', $karya->id_karya), ['judul_karya' => 'Dirapikan Admin', 'views_count' => 9999])
            ->assertRedirect(route('karya.index'))
            ->assertSessionHasNoErrors();

        $karya->refresh();
        $this->assertSame('Dirapikan Admin', $karya->judul_karya);
        $this->assertSame($creator->id_user, $karya->user_id_user);
        $this->assertSame(7, $karya->views_count);
    }

    public function test_admin_jcc_can_move_karya_to_another_verified_creator(): void
    {
        $karya = Karya::factory()->create();
        $newOwner = $this->kreator();

        $this->actingAs($this->adminJcc())
            ->put(route('karya.update', $karya->id_karya), ['judul_karya' => $karya->judul_karya, 'user_id_user' => $newOwner->id_user])
            ->assertSessionHasNoErrors();

        $this->assertSame($newOwner->id_user, $karya->fresh()->user_id_user);
    }

    public function test_admin_jcc_can_edit_karya_whose_owner_lost_verification(): void
    {
        $creator = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $creator->id_user]);
        $creator->update(['verification_status' => 'rejected']);

        $this->actingAs($this->adminJcc())
            ->put(route('karya.update', $karya->id_karya), ['judul_karya' => 'Tetap Bisa', 'user_id_user' => $creator->id_user])
            ->assertSessionHasNoErrors();

        $this->assertSame('Tetap Bisa', $karya->fresh()->judul_karya);
    }

    public function test_admin_index_shows_create_and_edit_buttons(): void
    {
        Karya::factory()->create();

        $this->actingAs($this->adminJcc())->get(route('karya.index'))
            ->assertOk()
            ->assertSee(route('karya.create'), false)
            ->assertSee('id="btn-edit-karya"', false)
            ->assertSee('id="btn-delete-karya"', false);
    }

    public static function invalidPayloads(): array
    {
        return [
            'judul kosong' => [['judul_karya' => ''], 'judul_karya'],
            'judul terlalu panjang' => [['judul_karya' => str_repeat('a', 151)], 'judul_karya'],
            'tanpa gambar' => [['gambar' => null], 'gambar'],
            'gambar bukan gambar' => [['gambar' => 'pdf'], 'gambar.0'],
            'gambar > 5 MB' => [['gambar' => 'besar'], 'gambar.0'],
            'lebih dari 5 gambar' => [['gambar' => 'enam'], 'gambar'],
            'deskripsi > 1000 karakter' => [['deskripsi_karya' => str_repeat('a', 1001)], 'deskripsi_karya'],
            'link bukan URL' => [['link_video' => 'bukan-link'], 'link_video'],
            'link bukan YouTube/Drive' => [['link_video' => 'https://vimeo.com/123456'], 'link_video'],
            'link YouTube tanpa ID' => [['link_video' => 'https://youtube.com/watch?v=abc'], 'link_video'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_store_validation(array $override, string $field): void
    {
        $override = array_map(fn ($value) => match ($value) {
            'pdf' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            'besar' => [UploadedFile::fake()->image('besar.jpg')->size(6000)],
            'enam' => array_map(fn ($i) => UploadedFile::fake()->image("g{$i}.jpg"), range(1, 6)),
            default => $value,
        }, $override);

        $this->actingAs($this->kreator())
            ->from(route('karya.create'))
            ->post(route('karya.store'), $this->validPayload($override))
            ->assertRedirect(route('karya.create'))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Karya::count());
    }

    public function test_link_video_is_optional(): void
    {
        $this->actingAs($this->kreator())
            ->post(route('karya.store'), $this->validPayload(['link_video' => null]))
            ->assertSessionHasNoErrors();

        $this->assertNull(Karya::sole()->link_video);
    }

    // ------------------------------------------------------------------ READ

    public function test_creator_index_shows_only_own_karya(): void
    {
        $user = $this->kreator();
        Karya::factory()->create(['user_id_user' => $user->id_user, 'judul_karya' => 'Karya Saya']);
        Karya::factory()->create(['judul_karya' => 'Karya Orang Lain']);

        $this->actingAs($user)->get(route('karya.index'))
            ->assertOk()
            ->assertSee('Karya Saya')
            ->assertDontSee('Karya Orang Lain');
    }

    public function test_admin_index_shows_all_karya_with_owner(): void
    {
        $owner = $this->kreator(['nama_user' => 'Komunitas Kopi']);
        Karya::factory()->create(['user_id_user' => $owner->id_user, 'judul_karya' => 'Karya A']);
        Karya::factory()->create(['judul_karya' => 'Karya B']);

        $this->actingAs(User::factory()->adminJcc()->create())->get(route('karya.index'))
            ->assertOk()
            ->assertSee('Karya A')
            ->assertSee('Karya B')
            ->assertSee('Komunitas Kopi');
    }

    public function test_unverified_creator_index_redirects_to_profile(): void
    {
        $this->actingAs($this->kreator(['verification_status' => 'pending']))
            ->get(route('karya.index'))
            ->assertRedirect(route('profil'));
    }

    public function test_regular_user_cannot_open_index(): void
    {
        $this->actingAs(User::factory()->create())->get(route('karya.index'))->assertForbidden();
    }

    public function test_index_script_safely_encodes_description(): void
    {
        $user = $this->kreator();
        Karya::factory()->create([
            'user_id_user' => $user->id_user,
            'deskripsi_karya' => "Baris 1\nKutip \"ganda\" </script><b>x</b>",
        ]);

        $html = $this->actingAs($user)->get(route('karya.index'))->assertOk()->getContent();
        $script = substr($html, strpos($html, 'const karyas'));
        $script = substr($script, 0, strpos($script, ';'));

        $this->assertStringNotContainsString("\n", trim(substr($script, strlen('const karyas = '))));
        $this->assertStringNotContainsString('</script>', $script);
        $this->assertStringContainsString('Baris 1\\nKutip', $script);
    }

    // ---------------------------------------------------------------- UPDATE

    public function test_owner_can_update_without_replacing_cover(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'foto_karya' => 'karya/gambar/lama.jpg']);

        $this->actingAs($user)->get(route('karya.edit', $karya->id_karya))->assertOk();

        $this->actingAs($user)
            ->put(route('karya.update', $karya->id_karya), [
                'judul_karya' => 'Judul Baru',
                'deskripsi_karya' => 'Deskripsi baru',
                'link_video' => '',
            ])
            ->assertRedirect(route('karya.index'));

        $karya->refresh();
        $this->assertSame('Judul Baru', $karya->judul_karya);
        $this->assertSame('karya/gambar/lama.jpg', $karya->foto_karya);
        $this->assertNull($karya->link_video);
    }

    public function test_replacing_cover_deletes_old_file(): void
    {
        $user = $this->kreator();
        Storage::disk('public')->put('karya/gambar/lama.jpg', 'x');
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'foto_karya' => 'karya/gambar/lama.jpg']);
        $lama = $karya->media->sole();

        $this->actingAs($user)->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => $karya->judul_karya,
            'hapus_media' => [$lama->id_media],
            'gambar' => [UploadedFile::fake()->image('baru.png')],
        ])->assertSessionHasNoErrors();

        $karya->refresh();
        Storage::disk('public')->assertMissing('karya/gambar/lama.jpg');
        Storage::disk('public')->assertExists($karya->foto_karya);
        $this->assertNotSame('karya/gambar/lama.jpg', $karya->foto_karya);
        $this->assertSame([$karya->foto_karya], $karya->media()->pluck('path')->all());
    }

    public function test_update_cannot_change_owner_or_views(): void
    {
        $user = $this->kreator();
        $other = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'views_count' => 5]);

        $this->actingAs($user)->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => 'Baru',
            'user_id_user' => $other->id_user,
            'views_count' => 9999,
        ]);

        $karya->refresh();
        $this->assertSame($user->id_user, $karya->user_id_user);
        $this->assertSame(5, $karya->views_count);
    }

    public function test_cannot_edit_or_update_someone_elses_karya(): void
    {
        $karya = Karya::factory()->create(['judul_karya' => 'Asli']);
        $intruder = $this->kreator();

        $this->actingAs($intruder)->get(route('karya.edit', $karya->id_karya))->assertNotFound();
        $this->actingAs($intruder)->put(route('karya.update', $karya->id_karya), ['judul_karya' => 'Dibajak'])->assertNotFound();

        $this->assertSame('Asli', $karya->fresh()->judul_karya);
    }

    public function test_update_validation_rejects_non_drive_link(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user]);

        $this->actingAs($user)
            ->put(route('karya.update', $karya->id_karya), ['judul_karya' => 'x', 'link_video' => 'https://vimeo.com/1'])
            ->assertSessionHasErrors('link_video');
    }

    // ---------------------------------------------------------------- DELETE

    public function test_owner_delete_is_soft_and_keeps_files(): void
    {
        $user = $this->kreator();
        Storage::disk('public')->put('karya/gambar/a.jpg', 'x');
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'foto_karya' => 'karya/gambar/a.jpg']);

        $this->actingAs($user)->delete(route('karya.destroy', $karya->id_karya))->assertRedirect(route('karya.index'));

        $this->assertSoftDeleted($karya);
        Storage::disk('public')->assertExists('karya/gambar/a.jpg');
    }

    public function test_admin_jcc_can_delete_any_karya(): void
    {
        $karya = Karya::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->delete(route('karya.destroy', $karya->id_karya))
            ->assertRedirect(route('karya.index'));

        $this->assertSoftDeleted($karya);
    }

    public function test_other_user_cannot_delete(): void
    {
        $karya = Karya::factory()->create();

        $this->actingAs($this->kreator())->delete(route('karya.destroy', $karya->id_karya))->assertForbidden();
        $this->actingAs(User::factory()->adminDispora()->create())->delete(route('karya.destroy', $karya->id_karya))->assertForbidden();

        $this->assertModelExists($karya);
    }

    // ---------------------------------------------------------- PUBLIC /karya

    public function test_public_page_is_accessible_without_login_and_shows_newest_first(): void
    {
        $owner = $this->kreator(['nama_user' => 'Talenta Jember']);
        Karya::factory()->create(['user_id_user' => $owner->id_user, 'judul_karya' => 'Karya Lama', 'created_at' => now()->subDays(3)]);
        Karya::factory()->create(['user_id_user' => $owner->id_user, 'judul_karya' => 'Karya Baru', 'created_at' => now()]);

        $this->get('/karya')
            ->assertOk()
            ->assertSee('Talenta Jember')
            ->assertSeeInOrder(['Karya Baru', 'Karya Lama']);
    }

    public function test_public_page_paginates_12_per_page(): void
    {
        $owner = $this->kreator();
        foreach (range(1, 13) as $i) {
            Karya::factory()->create([
                'user_id_user' => $owner->id_user,
                'judul_karya' => sprintf('Karya-%02d', $i),
                'created_at' => now()->subMinutes(100 - $i),
            ]);
        }

        $this->get('/karya')->assertOk()->assertSee('Karya-13')->assertDontSee('Karya-01')->assertSee('?page=2', false);
        $this->get('/karya?page=2')->assertOk()->assertSee('Karya-01')->assertDontSee('Karya-13');
    }

    public function test_public_page_empty_state(): void
    {
        $this->get('/karya')->assertOk()->assertSee('Belum ada karya');
    }

    public function test_deleted_karya_disappears_from_public_page(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'judul_karya' => 'Akan Dihapus']);

        $this->get('/karya')->assertSee('Akan Dihapus');
        $this->actingAs($user)->delete(route('karya.destroy', $karya->id_karya));
        auth()->logout();
        $this->get('/karya')->assertDontSee('Akan Dihapus');
    }

    // --------------------------------------------------------- GALERI & VIDEO

    public function test_store_multiple_images_first_becomes_cover(): void
    {
        $user = $this->kreator();

        $this->actingAs($user)->post(route('karya.store'), $this->validPayload([
            'gambar' => [UploadedFile::fake()->image('satu.jpg'), UploadedFile::fake()->image('dua.jpg'), UploadedFile::fake()->image('tiga.jpg')],
        ]))->assertSessionHasNoErrors();

        $karya = Karya::sole();
        $paths = $karya->media()->pluck('path')->all();
        $this->assertCount(3, $paths);
        $this->assertSame($paths[0], $karya->foto_karya);
        foreach ($paths as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_update_adds_images_up_to_limit_and_rejects_more(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->withImages(4)->create(['user_id_user' => $user->id_user]);

        $this->actingAs($user)->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => 'x',
            'gambar' => [UploadedFile::fake()->image('lima.jpg')],
        ])->assertSessionHasNoErrors();
        $this->assertSame(5, $karya->media()->count());

        $this->actingAs($user)->from(route('karya.edit', $karya->id_karya))->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => 'x',
            'gambar' => [UploadedFile::fake()->image('enam.jpg')],
        ])->assertSessionHasErrors('gambar');
        $this->assertSame(5, $karya->media()->count());
    }

    public function test_cannot_delete_all_images(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user]);

        $this->actingAs($user)->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => 'x',
            'hapus_media' => [$karya->media->sole()->id_media],
        ])->assertSessionHasErrors('gambar');

        $this->assertSame(1, $karya->media()->count());
    }

    public function test_cannot_delete_media_of_another_karya(): void
    {
        $user = $this->kreator();
        $mine = Karya::factory()->withImages(2)->create(['user_id_user' => $user->id_user]);
        $others = Karya::factory()->withImages(2)->create();
        $target = $others->media->first();

        $this->actingAs($user)->put(route('karya.update', $mine->id_karya), [
            'judul_karya' => 'x',
            'hapus_media' => [$target->id_media],
        ])->assertSessionHasNoErrors();

        $this->assertModelExists($target);
    }

    public function test_destroy_keeps_gallery_so_karya_can_be_restored(): void
    {
        $user = $this->kreator();
        $karya = Karya::factory()->withImages(3)->create(['user_id_user' => $user->id_user]);
        foreach ($karya->media as $m) {
            Storage::disk('public')->put($m->path, 'x');
        }

        $this->actingAs($user)->delete(route('karya.destroy', $karya->id_karya));

        $this->assertSame(3, \App\Models\KaryaMedia::count());
        $this->assertCount(3, Storage::disk('public')->allFiles());

        $karya->restore();
        $this->assertCount(3, $karya->fresh()->media);
    }

    public static function videoLinks(): array
    {
        return [
            'youtube watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'],
            'youtu.be' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'],
            'youtube shorts' => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0'],
            'drive' => ['https://drive.google.com/file/d/1AbC_d-EfG/view?usp=sharing', 'https://drive.google.com/file/d/1AbC_d-EfG/preview'],
        ];
    }

    #[DataProvider('videoLinks')]
    public function test_supported_video_links_are_accepted_and_embedded(string $link, string $embed): void
    {
        $this->actingAs($this->kreator())
            ->post(route('karya.store'), $this->validPayload(['link_video' => $link]))
            ->assertSessionHasNoErrors();

        $this->assertSame($embed, Karya::sole()->video()['embed']);
        auth()->logout();
        $this->get('/karya')->assertSee(str_replace('/', '\\/', $embed), false);
    }

    public function test_public_page_lists_images_then_video_in_slideshow_data(): void
    {
        $karya = Karya::factory()->withImages(2)->create(['link_video' => 'https://youtu.be/dQw4w9WgXcQ']);

        $html = $this->get('/karya')->assertOk()->getContent();
        preg_match('/data-karya="([^"]+)"/', $html, $m);
        $data = json_decode(html_entity_decode($m[1]), true);

        $this->assertSame(['img', 'img', 'video'], array_column($data['slides'], 'type'));
        $this->assertSame($karya->id_karya, $data['id']);
    }

    public function test_long_unbroken_description_wraps_on_public_page(): void
    {
        Karya::factory()->create(['deskripsi_karya' => str_repeat('a', 900)]);

        $this->get('/karya')->assertOk()->assertSee('[overflow-wrap:anywhere]', false);
    }

    // ---------------------------------------------------------- PENAYANGAN

    private function viewAs(Karya $karya, ?User $user = null, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/130')
    {
        $request = $user ? $this->actingAs($user) : $this;

        return $request->withHeader('User-Agent', $agent)->postJson(route('karya.view', $karya->id_karya));
    }

    public function test_view_is_counted_once_per_visitor_per_day(): void
    {
        $karya = Karya::factory()->create();
        $visitor = User::factory()->create();

        $this->viewAs($karya, $visitor)->assertOk()->assertJson(['counted' => true, 'views' => 1]);
        $this->viewAs($karya, $visitor)->assertOk()->assertJson(['counted' => false, 'views' => 1]);

        $this->travel(1)->day();
        $this->viewAs($karya, $visitor)->assertJson(['counted' => true, 'views' => 2]);
    }

    public function test_different_visitors_are_counted_separately(): void
    {
        $karya = Karya::factory()->create();

        $this->viewAs($karya, User::factory()->create())->assertJson(['counted' => true]);
        $this->viewAs($karya, User::factory()->create())->assertJson(['counted' => true]);

        $this->assertSame(2, $karya->fresh()->views_count);
    }

    public function test_guest_view_is_counted(): void
    {
        $karya = Karya::factory()->create();

        $this->viewAs($karya)->assertOk()->assertJson(['counted' => true, 'views' => 1]);
    }

    public function test_owner_and_bots_are_not_counted(): void
    {
        $owner = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $owner->id_user]);

        $this->viewAs($karya, $owner)->assertJson(['counted' => false]);
        $this->viewAs($karya, null, 'Googlebot/2.1 (+http://www.google.com/bot.html)')->assertJson(['counted' => false]);
        $this->viewAs($karya, null, '')->assertJson(['counted' => false]);

        $this->assertSame(0, $karya->fresh()->views_count);
    }

    public function test_view_endpoint_is_rate_limited(): void
    {
        $karya = Karya::factory()->create();

        foreach (range(1, 60) as $i) {
            $this->viewAs($karya)->assertOk();
        }
        $this->viewAs($karya)->assertStatus(429);
    }

    public function test_creator_sees_view_stats_in_management_and_dashboard(): void
    {
        $owner = $this->kreator();
        $karya = Karya::factory()->create(['user_id_user' => $owner->id_user]);
        $this->viewAs($karya, User::factory()->create());
        $this->viewAs($karya, User::factory()->create());

        $this->actingAs($owner)->get(route('karya.index'))
            ->assertSee('Total Dilihat')
            ->assertSee('2 dilihat')
            ->assertSee('+2 minggu ini');

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertSee('Dilihat <strong class="text-broken-white">2 kali</strong>', false);
    }
}
