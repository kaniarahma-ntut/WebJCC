<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\User;
use App\Support\KaryaViewCounter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KaryaController extends Controller
{
    /** Role kreator (CEA) yang boleh mengunggah karya. */
    private const CREATOR_ROLES = ['talent', 'tenant', 'komunitas'];

    /** Jumlah karya per halaman di showcase publik /karya. */
    private const PUBLIC_PER_PAGE = 12;

    // 1. Halaman Manajemen Karya
    public function index()
    {
        $user = Auth::user();
        $isAdmin = $this->isAdminJcc($user);

        if (! $isAdmin) {
            if (! $this->isCreator($user)) {
                abort(403, 'Hanya Kreator yang dapat mengakses halaman ini.');
            }

            if ($user->verification_status !== 'verified') {
                return redirect()->route('profil')->with('error', 'Akun Anda belum terverifikasi untuk mengunggah karya.');
            }
        }

        // Admin JCC melihat semua karya, kreator hanya miliknya sendiri.
        $karyas = Karya::with('user')
            ->withCount('media')
            ->withCount(['views as views_7d' => fn ($q) => $q->where('viewed_on', '>=', now()->subDays(6)->toDateString())])
            ->when(! $isAdmin, fn ($q) => $q->where('user_id_user', $user->id_user))
            ->latest()
            ->get();

        return view('dashboard.manajemen-karya.index', compact('karyas', 'isAdmin'));
    }

    // 2. Form tambah (kreator terverifikasi atau Admin JCC)
    public function create()
    {
        $this->ensureCanManage();

        return view('dashboard.manajemen-karya.create', ['owners' => $this->ownerOptions()]);
    }

    // 3. Simpan karya baru
    public function store(Request $request)
    {
        $this->ensureCanManage();

        $data = $request->validate($this->rules(creating: true), $this->messages());

        // Admin JCC boleh mengunggah atas nama kreator; kreator selalu menjadi pemilik karyanya sendiri.
        $data['user_id_user'] = $this->isAdminJcc(Auth::user())
            ? ($data['user_id_user'] ?? Auth::id())
            : Auth::id();

        $paths = [];
        try {
            DB::transaction(function () use ($request, $data, &$paths) {
                $karya = Karya::create(collect($data)->except('gambar')->all());
                $paths = $this->storeImages($karya, $request->file('gambar', []), startAt: 0);
                $karya->syncCover();
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($paths);
            throw $e;
        }

        return redirect()->route('karya.index')->with('success', 'Karya berhasil diunggah!');
    }

    // 4. Form edit (pemilik atau Admin JCC)
    public function edit($id)
    {
        $this->ensureCanManage();

        $karya = $this->findManageable($id)->load('media');

        return view('dashboard.manajemen-karya.edit', [
            'karya'  => $karya,
            'owners' => $this->ownerOptions($karya),
        ]);
    }

    // 5. Perbarui karya (pemilik atau Admin JCC)
    public function update(Request $request, $id)
    {
        $this->ensureCanManage();

        $karya = $this->findManageable($id)->load('media');

        // Hanya field yang divalidasi yang disimpan: views_count tidak bisa diubah lewat request,
        // dan pemilik hanya bisa dipindahkan oleh Admin JCC.
        $data = $request->validate($this->rules(creating: false, karya: $karya), $this->messages());

        // Hanya media milik karya ini yang bisa dihapus.
        $hapus = $karya->media->whereIn('id_media', array_map('intval', $data['hapus_media'] ?? []));
        $baru = $request->file('gambar', []);
        $sisa = $karya->media->count() - $hapus->count() + count($baru);

        if ($sisa < 1) {
            throw ValidationException::withMessages(['gambar' => 'Karya harus memiliki minimal 1 gambar.']);
        }
        if ($sisa > Karya::MAX_GAMBAR) {
            throw ValidationException::withMessages([
                'gambar' => 'Maksimal ' . Karya::MAX_GAMBAR . ' gambar per karya. Hapus beberapa gambar lama terlebih dahulu.',
            ]);
        }

        if (empty($data['user_id_user'])) {
            unset($data['user_id_user']);
        }

        $karya->update(collect($data)->except(['gambar', 'hapus_media'])->all());

        $hapusPaths = $hapus->pluck('path')->all();
        $karya->media()->whereIn('id_media', $hapus->pluck('id_media'))->delete();
        Storage::disk('public')->delete($hapusPaths);

        $this->storeImages($karya, $baru, startAt: (int) $karya->media()->max('urutan') + 1);
        $karya->syncCover();

        return redirect()->route('karya.index')->with('success', 'Karya berhasil diperbarui!');
    }

    // 6. Hapus (pemilik atau Admin JCC)
    public function destroy($id)
    {
        $user = Auth::user();
        $karya = Karya::with('media')->findOrFail($id);

        if ((int) $karya->user_id_user !== (int) $user->id_user && ! $this->isAdminJcc($user)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus karya ini.');
        }

        $paths = $karya->media->pluck('path')->push($karya->foto_karya)->filter()->unique()->all();
        $karya->delete();
        Storage::disk('public')->delete($paths);

        return redirect()->route('karya.index')->with('success', 'Karya berhasil dihapus!');
    }

    // Catat penayangan saat pengunjung membuka detail karya di /karya.
    public function recordView(Request $request, Karya $karya, KaryaViewCounter $counter)
    {
        $counted = $counter->record($karya, $request);

        return response()->json([
            'counted' => $counted,
            'views' => $karya->fresh()->views_count,
        ]);
    }

    // Showcase publik /karya: terbaru lebih dulu, dipaginasi.
    public function publicIndex()
    {
        $karyas = Karya::with(['user', 'media'])
            ->latest()
            ->paginate(self::PUBLIC_PER_PAGE);

        return view('karya', compact('karyas'));
    }

    // ---------------------------------------------------------------------

    private function isAdminJcc(User $user): bool
    {
        return $user->admin_role === 'admin_JCC';
    }

    private function isCreator(User $user): bool
    {
        return in_array($user->user_role, self::CREATOR_ROLES, true);
    }

    /**
     * Admin JCC adalah master: boleh membuat, mengubah, dan menghapus semua karya.
     * Selain itu, hanya kreator (talent/tenant/komunitas) yang sudah diverifikasi.
     */
    private function ensureCanManage(): void
    {
        $user = Auth::user();

        if ($this->isAdminJcc($user)) {
            return;
        }

        if (! $this->isCreator($user)) {
            abort(403, 'Hanya Kreator yang dapat mengelola karya.');
        }

        if ($user->verification_status !== 'verified') {
            abort(403, 'Akun Anda belum terverifikasi untuk mengunggah karya.');
        }
    }

    /** Admin JCC bisa membuka karya siapa pun; kreator hanya karyanya sendiri (lainnya 404). */
    private function findManageable($id): Karya
    {
        $user = Auth::user();

        return Karya::query()
            ->when(! $this->isAdminJcc($user), fn ($q) => $q->where('user_id_user', $user->id_user))
            ->findOrFail($id);
    }

    /**
     * ID yang boleh dipilih Admin JCC sebagai pemilik karya: dirinya sendiri, semua
     * kreator terverifikasi, dan pemilik karya saat ini (agar edit tidak gagal bila
     * status pemiliknya berubah).
     */
    private function allowedOwnerIds(?Karya $karya = null): array
    {
        return User::query()
            ->whereIn('user_role', self::CREATOR_ROLES)
            ->where('verification_status', 'verified')
            ->pluck('id_user')
            ->push(Auth::id())
            ->when($karya, fn ($ids) => $ids->push($karya->user_id_user))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** Pilihan pemilik untuk form (hanya untuk Admin JCC; kreator mendapat null). */
    private function ownerOptions(?Karya $karya = null)
    {
        if (! $this->isAdminJcc(Auth::user())) {
            return null;
        }

        return User::query()
            ->whereIn('id_user', $this->allowedOwnerIds($karya))
            ->where('id_user', '!=', Auth::id())
            ->orderBy('nama_user')
            ->get(['id_user', 'nama_user', 'user_role']);
    }

    /** @param  \Illuminate\Http\UploadedFile[]  $files */
    private function storeImages(Karya $karya, array $files, int $startAt): array
    {
        $paths = [];
        foreach (array_values($files) as $i => $file) {
            $path = $file->store('karya/gambar', 'public');
            $paths[] = $path;
            $karya->media()->create(['path' => $path, 'urutan' => $startAt + $i]);
        }

        return $paths;
    }

    private function rules(bool $creating, ?Karya $karya = null): array
    {
        $videoRegex = collect(Karya::VIDEO_PATTERNS)->flatten()->map(fn ($p) => trim($p, '~'))->implode('|');

        $rules = [
            'judul_karya'     => ['required', 'string', 'max:150'],
            'deskripsi_karya' => ['nullable', 'string', 'max:' . Karya::MAX_DESKRIPSI],
            'gambar'          => [$creating ? 'required' : 'nullable', 'array', $creating ? 'min:1' : 'min:0', 'max:' . Karya::MAX_GAMBAR],
            'gambar.*'        => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'link_video'      => ['nullable', 'url', 'max:255', 'regex:~' . $videoRegex . '~'],
        ];

        if (! $creating) {
            $rules['hapus_media'] = ['nullable', 'array'];
            $rules['hapus_media.*'] = ['integer'];
        }

        if ($this->isAdminJcc(Auth::user())) {
            $rules['user_id_user'] = ['nullable', 'integer', Rule::in($this->allowedOwnerIds($karya))];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'judul_karya.required' => 'Judul karya wajib diisi.',
            'judul_karya.max'      => 'Judul karya maksimal 150 karakter.',
            'deskripsi_karya.max'  => 'Deskripsi maksimal ' . Karya::MAX_DESKRIPSI . ' karakter.',
            'gambar.required'      => 'Unggah minimal 1 gambar (gambar pertama menjadi cover).',
            'gambar.min'           => 'Unggah minimal 1 gambar (gambar pertama menjadi cover).',
            'gambar.max'           => 'Maksimal ' . Karya::MAX_GAMBAR . ' gambar per karya.',
            'gambar.*.image'       => 'Setiap file harus berupa gambar.',
            'gambar.*.mimes'       => 'Format gambar harus JPG, PNG, atau WEBP.',
            'gambar.*.max'         => 'Ukuran setiap gambar maksimal 5 MB.',
            'link_video.url'       => 'Link video harus berupa URL yang valid.',
            'link_video.regex'     => 'Link video harus dari YouTube (youtube.com/watch?v=..., youtu.be/...) atau file Google Drive (drive.google.com/file/d/...).',
            'user_id_user.in'      => 'Pemilik karya harus Admin JCC atau Kreator yang sudah terverifikasi.',
        ];
    }
}
