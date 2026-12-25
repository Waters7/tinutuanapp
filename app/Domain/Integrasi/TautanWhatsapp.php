<?php

namespace App\Domain\Integrasi;

use App\Domain\Paket\Paket;
use App\Domain\Paket\StatusPaket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class TautanWhatsapp implements PengirimWhatsapp
{
    public function normalisasi(?string $hp): ?string
    {
        $nomor = preg_replace('/[\s()-]/', '', $hp ?? '');
        $nomor = preg_replace('/^(?:0|\+62)/', '62', $nomor);

        return preg_match('/^628[0-9]{8,11}$/D', $nomor) ? $nomor : null;
    }

    public function samar(?string $hp): ?string
    {
        $nomor = $this->normalisasi($hp);

        return $nomor ? '0'.substr($nomor, 2, 3).'-••••-'.substr($nomor, -4) : null;
    }

    public function tautan(string $modul, int $id, ?string $hp, array $data): ?string
    {
        $tujuan = $this->normalisasi($hp);
        if (! $tujuan || ! ($pesan = config('pesan.'.$modul))) {
            return null;
        }
        $isi = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $data[$m[1]] ?? '', $pesan);
        $uid = auth()->id();
        $key = Str::random(32);
        Cache::put('wa:'.$key, compact('modul', 'id', 'tujuan', 'isi', 'uid'), 1800);

        return URL::temporarySignedRoute('wa', now()->addMinutes(30), compact('key'));
    }

    public function buka(string $key): RedirectResponse
    {
        $d = Cache::get('wa:'.$key);
        abort_unless($d && $d['uid'] === auth()->id(), 403);
        $modul = $d['modul'];
        $pesan = rawurlencode($d['isi']);
        $hp = $d['tujuan'];
        DB::transaction(function () use ($modul, $hp, $d): void {
            if (in_array($modul, ['paket', 'pengingat'], true)) {
                $paket = Paket::lockForUpdate()->findOrFail($d['id']);
                abort_unless($paket->status === StatusPaket::BelumDiambil->value, 409, 'Paket sudah diambil.');
                abort_if($modul === 'pengingat' && ! $paket->lewatTigaHari(), 409, 'Paket belum melewati tiga hari.');
                abort_unless($this->normalisasi($paket->nomor()) === $hp, 409, 'Nomor penerima telah berubah.');
                $field = $modul === 'paket' ? 'wa_dikirim_pada' : 'wa_pengingat_terakhir';
                $paket->update([$field => now()]);
            }
            DB::table('notifikasi')->insert(['kanal' => 'wa', 'tujuan' => $hp, 'isi' => $d['isi'], 'status' => 'dibuka', 'terkait_type' => $modul, 'terkait_id' => $d['id'], 'created_at' => now(), 'updated_at' => now()]);
        });
        $mobile = preg_match('/Android|iPhone|iPad|iPod|Mobile/i', request()->userAgent() ?? '');

        return redirect()->away($mobile ? "https://wa.me/$hp?text=$pesan" : "https://web.whatsapp.com/send?phone=$hp&text=$pesan")->header('Referrer-Policy', 'no-referrer');
    }
}
