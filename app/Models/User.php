<?php

namespace App\Models;

use App\Domain\Master\Pegawai;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    /** Nama peran yang dibaca pengguna, beserta tugasnya. */
    public const PERAN = [
        'super_admin' => ['Super admin', 'Semua menu, data master dan pengguna'],
        'admin_layanan' => ['Admin layanan terpadu', 'Booking, semua loket, legalisir, tiket, paket, surat dan kalender'],
        'resepsionis' => ['Resepsionis', 'Pusat informasi, kunjungan tamu, terima paket dan surat'],
        'petugas_loket' => ['Petugas loket', 'Panggil antrian di satu loket dan legalisir'],
        'admin_umum' => ['Admin umum', 'Aset dan peminjaman'],
        'keuangan' => ['Keuangan', 'Pembayaran sewa'],
        'kepala_keamanan' => ['Kepala keamanan', 'Laporan kejadian dan jadwal jaga'],
        'pegawai' => ['Pegawai', 'Tiket, pinjam aset, paket dan janji temu sendiri'],
        'pimpinan' => ['Pimpinan', 'Laporan layanan'],
        'pejabat_penyetuju' => ['Pejabat penyetuju', 'Persetujuan peminjaman aset'],
        'unit_bisnis' => ['Unit bisnis', 'Permohonan sewa dari pihak luar'],
        'security' => ['Security', 'Terima paket, lihat jadwal jaga dan laporan kejadian, pemberian akses CCTV'],
        'ketua_tim' => ['Ketua tim umum, humas dan kerja sama', 'Konfirmasi akses CCTV, dashboard eksekutif dan laporan semua layanan'],
    ];

    /** Pertanyaan yang dipakai untuk memulihkan kata sandi. */
    public const PERTANYAAN = [
        'guru_sd' => 'Siapa nama guru SD yang paling Anda ingat?',
        'teman_kecil' => 'Siapa nama teman bermain Anda waktu kecil?',
        'tempat_kerja' => 'Di mana tempat kerja pertama Anda?',
        'makanan' => 'Apa makanan yang tidak Anda sukai waktu kecil?',
        'hewan' => 'Siapa nama hewan peliharaan pertama Anda?',
    ];

    /** Peran yang bertemu pengunjung wajib mempunyai foto. */
    private const WAJIB_FOTO = ['admin_layanan', 'resepsionis', 'security'];

    protected $fillable = ['name', 'email', 'password', 'pegawai_id', 'aktif', 'loket_id', 'username', 'pertanyaan_keamanan', 'jawaban_keamanan', 'sandi_diganti_pada', 'foto_path'];

    protected $hidden = ['password', 'remember_token', 'jawaban_keamanan'];

    private bool $sandiDariPemilik = false;

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            // Kata sandi yang diberikan orang lain harus diganti lagi oleh pemilik akun.
            if ($user->isDirty('password')) {
                $user->sandi_diganti_pada = $user->sandiDariPemilik ? now() : null;
            }
        });
        static::updated(function (User $user): void {
            if ($user->wasChanged('password') && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
            }
        });
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'aktif' => 'boolean', 'sandi_diganti_pada' => 'datetime'];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    /**
     * Nilai saringan untuk data milik pegawai ini. Akun tanpa data pegawai mendapat 0 yang tidak cocok dengan siapa pun,
     * karena saringan bernilai null justru menampilkan semua data yang tidak memiliki pegawai.
     */
    public function saringanPegawai(): int
    {
        return (int) $this->pegawai_id;
    }

    /** Mencari akun dari nama pengguna atau email yang diketik saat masuk. */
    public static function untukMasuk(string $akun): ?self
    {
        $akun = mb_strtolower(trim($akun));

        return self::where(str_contains($akun, '@') ? 'email' : 'username', $akun)->first();
    }

    /** Huruf besar dan spasi berlebih tidak membuat jawaban dianggap salah. */
    public static function rapikanJawaban(string $jawaban): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($jawaban)));
    }

    /**
     * Yang harus dilengkapi pemilik akun sebelum memakai menu lain. Petugas yang masuk lewat QR pos tidak memakai kata sandi.
     *
     * @return list<'sandi'|'pertanyaan'|'foto'>
     */
    public function belumLengkap(bool $lewatQr = false): array
    {
        return array_keys(array_filter([
            'sandi' => ! $lewatQr && $this->sandi_diganti_pada === null && ! $this->hasRole('super_admin'),
            'pertanyaan' => ! $lewatQr && $this->pertanyaan_keamanan === null,
            'foto' => $this->foto_path === null && $this->hasAnyRole(self::WAJIB_FOTO),
        ]));
    }

    /** Dipakai saat pemilik akun sendiri yang mengganti atau memulihkan kata sandinya. */
    public function gantiSandiSendiri(string $sandi): void
    {
        $this->sandiDariPemilik = true;
        $this->forceFill(['password' => $sandi, 'remember_token' => null])->save();
        $this->sandiDariPemilik = false;
    }

    public function namaPeran(): string
    {
        return $this->getRoleNames()->map(fn (string $peran): string => self::PERAN[$peran][0] ?? $peran)->implode(', ');
    }

    /** Pimpinan hanya melihat angka gabungan dan hitungan di bawah lima orang disembunyikan. */
    public function hanyaAgregat(): bool
    {
        return $this->hasRole('pimpinan') && ! $this->hasAnyRole(['admin_layanan', 'super_admin', 'ketua_tim']);
    }

    /** Akun yang hanya mengurus penjagaan memakai halaman masuk dan dasbor security. */
    public function petugasKeamanan(): bool
    {
        $peran = $this->getRoleNames();

        return $peran->isNotEmpty() && $peran->diff(['security', 'kepala_keamanan'])->isEmpty();
    }

    /** Halaman yang menggantikan dasbor umum bagi peran yang mempunyai halaman kerjanya sendiri. */
    public function halamanSendiri(): ?string
    {
        return match (true) {
            $this->petugasKeamanan() => '/panel/security',
            $this->getRoleNames()->all() === ['resepsionis'] => '/panel/informasi',
            default => null,
        };
    }

    public function mengelolaSemuaLoket(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_layanan']);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->aktif && $this->hasRole('super_admin');
    }
}
