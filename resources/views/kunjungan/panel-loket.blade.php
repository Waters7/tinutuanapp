<div class="stack d-loket" data-jumlah="{{ $antrian->where('status','menunggu')->count() }}" data-terlewat="{{ $antrian->where('status','terlewat')->count() }}" data-waktu="{{ $tunggu !== null ? str_replace('.', ',', (string) $tunggu) : '' }}">
    @foreach($loket as $item)
        @php
            $baris = $antrian->where('loket_id', $item->id);
            $aktif = $baris->whereIn('status', ['dipanggil','dilayani'])->first();
            $menunggu = $baris->where('status','menunggu');
            $lewat = $baris->where('status','terlewat')->count();
        @endphp
        <div class="d-rit">
            <b>{{ $aktif->kode_tampil ?? '—' }}</b>
            <div>
                <strong>{{ $item->nama }} · {{ $item->layanan }}</strong>
                <small>{{ $menunggu->count() }} menunggu · {{ $lewat }} terlewat</small>
                @if($booking = $menunggu->where('dari_booking', true)->count())<small><a href="{{ route('loket', ['id' => $item->id]) }}">{{ $booking }} booking sudah check-in</a></small>@endif
            </div>
            @can('kelola loket')
                @if(!$aktif && $menunggu->isNotEmpty())
                    <form method="post" action="{{ route('panel.panggil') }}">
                        @csrf
                        <input type="hidden" name="loket" value="{{ $item->id }}">
                        <input type="hidden" name="berikut" value="{{ $menunggu->first()->id }}">
                        <button class="btn" aria-label="Panggil {{ $menunggu->first()->kode_tampil }} di {{ $item->nama }}">Panggil berikutnya</button>
                    </form>
                @else
                    <a class="btn" href="{{ route('loket', ['id' => $item->id]) }}">{{ $aktif ? 'Lanjutkan layanan' : 'Buka loket' }}</a>
                @endif
            @endcan
        </div>
    @endforeach
</div>
