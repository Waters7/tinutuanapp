<?php

namespace App\Domain\Keamanan;

use App\Domain\Master\Notifikasi;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

class PeringatanKejadian extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Notifikasi $catatan)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(User $penerima): array
    {
        return ['mail'];
    }

    public function shouldSend(User $penerima, string $kanal): bool
    {
        if ($this->catatan->status !== 'menunggu') {
            return false;
        }
        if (! $penerima->aktif || $penerima->email !== $this->catatan->tujuan || ! $this->masihPerlu($penerima)) {
            $this->catatan->update(['status' => 'batal']);

            return false;
        }

        return true;
    }

    protected function masihPerlu(User $penerima): bool
    {
        return $penerima->hasRole('kepala_keamanan')
            && Laporan::whereKey($this->catatan->terkait_id)->where('status', StatusLaporan::Baru)->exists();
    }

    public function toMail(User $penerima): MailMessage
    {
        return (new MailMessage)
            ->subject('TINUTUAN · Laporan kejadian berat #'.$this->catatan->terkait_id)
            ->greeting('Yth. '.$penerima->name.',')
            ->line($this->catatan->isi)
            ->action('Tinjau laporan', route('lapor.panel', ['laporan' => $this->catatan->terkait_id]))
            ->salutation('Layanan Terpadu Poltekkes Kemenkes Manado');
    }

    public function afterSending(User $penerima, string $kanal, mixed $hasil): void
    {
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        $status = in_array($transport, ['array', 'log'], true) ? 'simulasi' : 'terkirim';
        $this->catatan->update(['status' => $hasil ? $status : 'gagal']);
    }

    public function failed(Throwable $error): void
    {
        $this->catatan->update(['status' => 'gagal']);
    }
}
