<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\Kontak;
use App\Support\Payment;

class TentangController extends Controller
{
    public function __invoke()
    {
        $stats = [
            'ruangan' => Ruangan::where('is_active', true)->count(),
            'kreator' => User::whereIn('user_role', ['talent', 'tenant', 'komunitas'])->where('verification_status', 'verified')->count(),
            'karya' => Karya::count(),
            'acara' => PeminjamanRuang::where('status_peminjaman', 'approved')->where('end_time', '<', now())->count(),
        ];

        $ruangans = Ruangan::where('is_active', true)->orderBy('nama_ruangan')->limit(6)->get();
        $karyas = Karya::with('user')->latest()->limit(3)->get();

        return view('tentang', [
            'stats' => $stats,
            'ruangans' => $ruangans,
            'karyas' => $karyas,
            'faqs' => $this->faqs(),
            'waUrl' => Kontak::whatsappUrl(),
            'waLabel' => Kontak::whatsappLabel(),
        ]);
    }

    /** @return array<int, array{q: string, a: string}> */
    private function faqs(): array
    {
        $biaya = Payment::enabled()
            ? 'Tarif sewa tercantum di setiap ruangan pada halaman Jelajahi. Setelah booking disetujui admin, pembayaran dilakukan secara online melalui Midtrans paling lambat 6 jam.'
            : 'Saat ini peminjaman ruangan di JCC tidak dipungut biaya (' . Payment::freeLabel() . '). Booking tetap perlu ditinjau dan disetujui admin.';

        return [
            [
                'q' => 'Apa itu Jember Creative Center (JCC)?',
                'a' => 'JCC adalah ruang bersama bagi pelaku ekonomi kreatif di Jember: talent, tenant, komunitas, maupun masyarakat umum. Di sini kamu bisa meminjam ruangan untuk kegiatan, mengikuti acara, dan memamerkan karya.',
            ],
            [
                'q' => 'Siapa saja yang bisa meminjam ruangan?',
                'a' => 'Siapa pun yang memiliki akun JCC dengan email yang sudah diverifikasi. Daftar akun, verifikasi email, lalu kamu bisa langsung mengajukan booking.',
            ],
            [
                'q' => 'Bagaimana cara booking ruangan?',
                'a' => 'Buka halaman Jelajahi, pilih ruangan dan tanggal yang masih tersedia, lalu isi detail kegiatan dan unggah file pendukung (proposal/rundown). Admin akan meninjau pengajuanmu, dan kamu akan mendapat notifikasi saat booking disetujui atau ditolak.',
            ],
            [
                'q' => 'Berapa biaya peminjaman?',
                'a' => $biaya,
            ],
            [
                'q' => 'Dokumen apa yang perlu disiapkan?',
                'a' => 'File pendukung berupa proposal atau rundown acara (PDF/DOC/DOCX, maks. 5 MB). Setelah booking disetujui, surat peminjaman resmi akan diterbitkan admin dan bisa diunduh dari menu Riwayat Booking.',
            ],
            [
                'q' => 'Bagaimana agar acara saya tampil di halaman Event?',
                'a' => 'Saat booking, pilih jenis kegiatan "Public" dan tambahkan deskripsi serta poster (opsional). Acara akan otomatis tampil di kalender Event setelah booking disetujui admin. Acara "Private" tidak ditampilkan.',
            ],
            [
                'q' => 'Apa itu verifikasi kreator?',
                'a' => 'Akun dengan peran talent, tenant, atau komunitas dapat mengajukan verifikasi dari halaman profil (wajib mengisi website/portofolio). Setelah diverifikasi Admin JCC, kamu bisa mengunggah karya agar tampil di halaman Karya.',
            ],
            [
                'q' => 'Bagaimana jika ingin membatalkan atau mengubah jadwal?',
                'a' => 'Untuk saat ini pembatalan dan perubahan jadwal dilakukan dengan menghubungi admin JCC melalui WhatsApp. Sertakan kode booking (mis. JCC-0012) agar lebih cepat diproses.',
            ],
        ];
    }
}
