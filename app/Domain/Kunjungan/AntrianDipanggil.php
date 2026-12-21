<?php

namespace App\Domain\Kunjungan;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class AntrianDipanggil implements ShouldBroadcastNow
{
    public function __construct(public array $pesan) {}

    public function broadcastOn(): Channel
    {
        return new Channel('antrian');
    }

    public function broadcastAs(): string
    {
        return 'AntrianDipanggil';
    }
}
