<?php

namespace App\Http\Controllers;

use App\Domain\Keamanan\Laporan;
use App\Http\Requests\RiwayatRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class RiwayatController extends Controller
{
    public function __invoke(RiwayatRequest $request): View
    {
        $filter = $request->validated();
        $tab = $filter['tab'] ?? 'aktivitas';
        $cari = $filter['cari'] ?? '';
        $query = $tab === 'aktivitas' ? $this->aktivitas($cari)
            : $this->notifikasi($cari, $filter['kanal'] ?? null, $filter['status'] ?? null);

        if (isset($filter['mulai'])) {
            $query->where('r.created_at', '>=', CarbonImmutable::parse($filter['mulai'], 'Asia/Makassar')->startOfDay()->utc());
        }
        if (isset($filter['sampai'])) {
            $query->where('r.created_at', '<', CarbonImmutable::parse($filter['sampai'], 'Asia/Makassar')->startOfDay()->addDay()->utc());
        }

        $daftar = $query->latest('r.created_at')->latest('r.id')->paginate(20)->appends($filter)
            ->through(fn (object $item): array => $tab === 'aktivitas' ? $this->barisAktivitas($item) : $this->barisNotifikasi($item));

        return view('riwayat', [
            'tab' => $tab, 'daftar' => $daftar, 'filter' => $filter,
            'kanal' => RiwayatRequest::KANAL, 'status' => RiwayatRequest::STATUS,
        ]);
    }

    private function aktivitas(string $cari): Builder
    {
        return DB::table('activity_log as r')->leftJoin('users as u', function (JoinClause $join): void {
            $join->on('u.id', '=', 'r.causer_id')->where('r.causer_type', (new User)->getMorphClass());
        })->select('r.created_at', 'r.description', 'r.causer_id', 'r.properties', 'u.name')
            ->when($cari !== '', fn (Builder $query): Builder => $query->where(function (Builder $q) use ($cari): void {
                $q->where('r.description', 'like', '%'.$cari.'%')->orWhere('u.name', 'like', '%'.$cari.'%');
            }));
    }

    private function notifikasi(string $cari, ?string $kanal, ?string $status): Builder
    {
        return DB::table('notifikasi as r')
            ->select('r.created_at', 'r.kanal', 'r.status', 'r.terkait_type', 'r.terkait_id', 'r.tujuan')
            ->when($kanal, fn (Builder $q): Builder => $q->where('r.kanal', $kanal))
            ->when($status, fn (Builder $q): Builder => $q->where('r.status', $status))
            ->when($cari !== '', fn (Builder $query): Builder => $query->where(function (Builder $q) use ($cari): void {
                $q->where('r.terkait_type', 'like', '%'.$cari.'%');
                if (ctype_digit($cari)) {
                    $q->orWhere('r.terkait_id', (int) $cari);
                }
            }));
    }

    /** @return array{waktu: ?string, pelaku: string, aktivitas: string, rincian: string} */
    private function barisAktivitas(object $item): array
    {
        $data = json_decode($item->properties ?? '{}', true);
        $detail = [];
        foreach (['id' => 'Data #', 'pos_id' => 'Pos #', 'jumlah' => 'Jumlah '] as $key => $label) {
            if (is_int($data[$key] ?? null)) {
                $detail[] = $label.$data[$key];
            }
        }
        if (is_string($data['modul'] ?? null) && preg_match('/^[a-z-]{2,32}$/D', $data['modul'])) {
            $detail[] = ucfirst(str_replace('-', ' ', $data['modul']));
        }
        if (is_string($data['status'] ?? null) && preg_match('/^[a-z_]{2,32}$/D', $data['status'])) {
            $awal = ucfirst(str_replace('_', ' ', $data['status']));
            if (is_string($data['baru'] ?? null) && preg_match('/^[a-z_]{2,32}$/D', $data['baru'])) {
                $awal .= ' → '.ucfirst(str_replace('_', ' ', $data['baru']));
            }
            $detail[] = $awal;
        }

        return [
            'waktu' => $item->created_at, 'pelaku' => $item->name ?? ($item->causer_id ? 'Akun #'.$item->causer_id : 'Sistem / publik'),
            'aktivitas' => ucfirst(str_replace(['.', '_'], [' · ', ' '], $item->description)), 'rincian' => implode(' · ', $detail) ?: '—',
        ];
    }

    /** @return array{waktu: ?string, kanal: string, layanan: string, tujuan: string, status: string} */
    private function barisNotifikasi(object $item): array
    {
        $tujuan = 'Disamarkan';
        if ($item->kanal === 'wa' && preg_match('/^\d{8,15}$/D', $item->tujuan)) {
            $tujuan = '•••• '.substr($item->tujuan, -4);
        } elseif ($item->kanal === 'email' && filter_var($item->tujuan, FILTER_VALIDATE_EMAIL)) {
            $tujuan = substr($item->tujuan, 0, 1).'•••@•••';
        }
        $layanan = $item->terkait_type === Laporan::class ? 'Laporan keamanan' : ucfirst($item->terkait_type ?? 'Umum');

        return [
            'waktu' => $item->created_at, 'kanal' => RiwayatRequest::KANAL[$item->kanal] ?? 'Lainnya',
            'layanan' => $layanan.($item->terkait_id ? ' #'.$item->terkait_id : ''),
            'tujuan' => $tujuan, 'status' => $item->status,
        ];
    }
}
