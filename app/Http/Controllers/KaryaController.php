<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KaryaController extends Controller
{
    /** Role kreator (CEA) yang boleh mengunggah karya. */
    private const CREATOR_ROLES = ['talent', 'tenant', 'komunitas'];

    /** Jumlah karya per halaman di showcase publik /karya. */
    private const PUBLIC_PER_PAGE = 12;

    /** Link video yang didukung: file Google Drive (dipakai untuk embed /preview). */
    private const DRIVE_LINK_REGEX = '/^https:\/\/drive\.google\.com\/file\/d\/[a-zA-Z0-9_-]+/';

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

        $data = $request->validate($this->rules(fotoRequired: true), $this->messages());

        $data['foto_karya'] = $request->file('foto_karya')->store('karya/gambar', 'public');
        // Admin JCC boleh mengunggah atas nama kreator; kreator selalu menjadi pemilik karyanya sendiri.
        $data['user_id_user'] = $this->isAdminJcc(Auth::user())
            ? ($data['user_id_user'] ?? Auth::id())
            : Auth::id();

        Karya::create($data);

        return redirect()->route('karya.index')->with('success', 'Karya berhasil diunggah!');
    }

    // 4. Form edit (pemilik atau Admin JCC)
    public function edit($id)
    {
        $this->ensureCanManage();

        $karya = $this->findManageable($id);

        return view('dashboard.manajemen-karya.edit', [
            'karya'  => $karya,
            'owners' => $this->ownerOptions($karya),
        ]);
    }

    // 5. Perbarui karya (pemilik atau Admin JCC)
    public function update(Request $request, $id)
    {
        $this->ensureCanManage();

        $karya = $this->findManageable($id);

        // Hanya field yang divalidasi yang disimpan: views_count tidak bisa diubah lewat request,
        // dan pemilik hanya bisa dipindahkan oleh Admin JCC.
        $data = $request->validate($this->rules(fotoRequired: false, karya: $karya), $this->messages());

        if (empty($data['user_id_user'])) {
            unset($data['user_id_user']);
        }

        if ($request->hasFile('foto_karya')) {
            if ($karya->foto_karya) {
                Storage::disk('public')->delete($karya->foto_karya);
            }
            $data['foto_karya'] = $request->file('foto_karya')->store('karya/gambar', 'public');
        } else {
            unset($data['foto_karya']);
        }

        $karya->update($data);

        return redirect()->route('karya.index')->with('success', 'Karya berhasil diperbarui!');
    }

    // 6. Hapus (pemilik atau Admin JCC)
    public function destroy($id)
    {
        $user = Auth::user();
        $karya = Karya::findOrFail($id);

        if ((int) $karya->user_id_user !== (int) $user->id_user && ! $this->isAdminJcc($user)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus karya ini.');
        }

        if ($karya->foto_karya) {
            Storage::disk('public')->delete($karya->foto_karya);
        }
        $karya->delete();

        return redirect()->route('karya.index')->with('success', 'Karya berhasil dihapus!');
    }

    // Showcase publik /karya: terbaru lebih dulu, dipaginasi.
    public function publicIndex()
    {
        $karyas = Karya::with('user')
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

    private function rules(bool $fotoRequired, ?Karya $karya = null): array
    {
        $rules = [
            'judul_karya'     => ['required', 'string', 'max:150'],
            'deskripsi_karya' => ['nullable', 'string', 'max:5000'],
            'foto_karya'      => [$fotoRequired ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'link_video'      => ['nullable', 'url', 'max:255', 'regex:' . self::DRIVE_LINK_REGEX],
        ];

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
            'deskripsi_karya.max'  => 'Deskripsi maksimal 5000 karakter.',
            'foto_karya.required'  => 'Foto utama (cover) wajib diunggah.',
            'foto_karya.image'     => 'File cover harus berupa gambar.',
            'foto_karya.mimes'     => 'Format cover harus JPG, PNG, atau WEBP.',
            'foto_karya.max'       => 'Ukuran cover maksimal 5 MB.',
            'link_video.url'       => 'Link video harus berupa URL yang valid.',
            'link_video.regex'     => 'Link video harus berupa link file Google Drive (https://drive.google.com/file/d/...).',
            'user_id_user.in'      => 'Pemilik karya harus Admin JCC atau Kreator yang sudah terverifikasi.',
        ];
    }
}
