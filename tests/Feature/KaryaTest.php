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
            'foto_karya' => UploadedFile::fake()->image('cover.jpg', 800, 600),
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
            'tanpa cover' => [['foto_karya' => null], 'foto_karya'],
            'cover bukan gambar' => [['foto_karya' => 'pdf'], 'foto_karya'],
            'cover > 5 MB' => [['foto_karya' => 'besar'], 'foto_karya'],
            'link bukan URL' => [['link_video' => 'bukan-link'], 'link_video'],
            'link bukan Google Drive' => [['link_video' => 'https://youtube.com/watch?v=abc'], 'link_video'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_store_validation(array $override, string $field): void
    {
        $override = array_map(fn ($value) => match ($value) {
            'pdf' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'besar' => UploadedFile::fake()->image('besar.jpg')->size(6000),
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

        $this->actingAs($user)->put(route('karya.update', $karya->id_karya), [
            'judul_karya' => $karya->judul_karya,
            'foto_karya' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHasNoErrors();

        $karya->refresh();
        Storage::disk('public')->assertMissing('karya/gambar/lama.jpg');
        Storage::disk('public')->assertExists($karya->foto_karya);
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

    public function test_owner_can_delete_and_file_is_removed(): void
    {
        $user = $this->kreator();
        Storage::disk('public')->put('karya/gambar/a.jpg', 'x');
        $karya = Karya::factory()->create(['user_id_user' => $user->id_user, 'foto_karya' => 'karya/gambar/a.jpg']);

        $this->actingAs($user)->delete(route('karya.destroy', $karya->id_karya))->assertRedirect(route('karya.index'));

        $this->assertModelMissing($karya);
        Storage::disk('public')->assertMissing('karya/gambar/a.jpg');
    }

    public function test_admin_jcc_can_delete_any_karya(): void
    {
        $karya = Karya::factory()->create();

        $this->actingAs(User::factory()->adminJcc()->create())
            ->delete(route('karya.destroy', $karya->id_karya))
            ->assertRedirect(route('karya.index'));

        $this->assertModelMissing($karya);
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
}
