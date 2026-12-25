<?php

namespace App\Domain\Keamanan;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class PeringatanCctv extends PeringatanKejadian
{
    protected function masihPerlu(User $penerima): bool
    {
        return $penerima->hasRole('ketua_tim')
            && AksesCctv::whereKey($this->catatan->terkait_id)->where('status', StatusCctv::Diajukan)->exists();
    }

    public function toMail(User $penerima): MailMessage
    {
        return (new MailMessage)
            ->subject('TINUTUAN · Pengajuan akses CCTV menunggu konfirmasi')
            ->greeting('Yth. '.$penerima->name.',')
            ->line($this->catatan->isi)
            ->action('Tinjau pengajuan', route('cctv.panel', ['status' => StatusCctv::Diajukan->value]))
            ->salutation('Layanan Terpadu Poltekkes Kemenkes Manado');
    }
}
