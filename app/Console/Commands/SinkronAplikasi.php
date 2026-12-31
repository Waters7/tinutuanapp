<?php

namespace App\Console\Commands;

use App\Domain\Integrasi\Sambungan;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class SinkronAplikasi extends Command
{
    protected $signature = 'tinutuan:sinkron';

    protected $description = 'Ambil data terbaru dari PANADA, BRUDEL dan Info SPMB yang sudah terhubung';

    public function handle(Sambungan $sambungan): int
    {
        $gagal = false;
        foreach (Sambungan::APLIKASI as $kode => [$nama]) {
            if (! $sambungan->terhubung($kode)) {
                $this->line("$nama belum terhubung.");

                continue;
            }
            try {
                $this->info("$nama: ".$sambungan->segarkan($kode).'.');
            } catch (ValidationException $e) {
                $gagal = true;
                $this->error("$nama: ".$e->getMessage());
            }
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }
}
