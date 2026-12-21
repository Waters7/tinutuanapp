<?php

namespace App\Domain\Aset;

enum Status: string
{
    case Diajukan = 'diajukan';
    case Diverifikasi = 'diverifikasi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dipakai = 'dipakai';
    case Dikembalikan = 'dikembalikan';
    case Batal = 'batal';
}
