<section class="card stack" id="agenda-hari" style="scroll-margin-top:16px">
    <div>
        <small>Agenda tanggal terpilih</small>
        <h2 style="margin-top:4px">{{ $tanggal->translatedFormat('l, j F Y') }}</h2>
    </div>
    @forelse($agenda->filter(fn ($item) => $item->mulai <= $tanggal->toDateString() && $item->selesai >= $tanggal->toDateString()) as $item)
        <div style="padding-left:12px;border-left:4px solid {{ $item->warna }};overflow-wrap:anywhere">
            <strong>{{ $item->judul }}</strong>
            <p class="muted">{{ ucfirst(str_replace('_',' ',$item->jenis)) }} · {{ $item->prodi_kode ?: 'Semua prodi' }}</p>
            @if($item->mulai !== $item->selesai)
                <small>{{ \Carbon\CarbonImmutable::parse($item->mulai)->translatedFormat('j M') }} – {{ \Carbon\CarbonImmutable::parse($item->selesai)->translatedFormat('j M Y') }}</small>
            @endif
            @if($item->memblokir_layanan)<p><span class="badge">Layanan tutup</span></p>@endif
        </div>
    @empty
        <p class="muted">Belum ada kegiatan pada tanggal ini.</p>
    @endforelse
</section>
