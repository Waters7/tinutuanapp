<p class="muted" style="grid-column:1/-1">{{ \App\Domain\Master\JamOperasional::keadaan()['pesan'] }}</p>
<div class="stack">
    <input type="hidden" name="nomor" value="{{ $aktif?->id ?? $menunggu->first()?->id }}">
    <input type="hidden" name="lagi" value="">
    <section class="stack center panggilan grow">
        <span class="kicker">{{ !$aktif?'Loket siap':($aktif->status==='dipanggil'?'Sedang memanggil':'Sedang dilayani') }}</span>
        <strong class="num">{{ $aktif?->kode_tampil??'—' }}</strong>
        <b>{{ $aktif?ucfirst($aktif->kategori).' · '.$aktif->keperluan:'Tekan Panggil berikutnya untuk memulai.' }}</b>
    </section>
    <div class="grid">
        @if($aktif && $aktif->status==='dipanggil')
        <button class="btn amber" name="aksi" value="mulai">Mulai melayani</button>
        @else
        <button class="btn amber" name="aksi" value="berikut" @disabled($aktif || $menunggu->isEmpty())>Panggil berikutnya</button>
        @endif
        <button class="btn secondary" name="aksi" value="ulang" @disabled(!$aktif)>Panggil ulang</button>
        <button class="btn secondary" name="aksi" value="lewati" @disabled(!$aktif)>Lewati</button>
        <button class="btn" name="aksi" value="selesai" @disabled(!$aktif)>Selesai</button>
    </div>
    @if($aktif && $layananLain->isNotEmpty())
    <div class="card stack">
        <div><h2>Teruskan ke loket lain</h2><p class="tiny">Layanan di sini selesai dan pengunjung mendapat nomor baru dengan kode kunjungan yang sama.</p></div>
        <div class="row">
            <select name="tujuan" aria-label="Layanan tujuan" class="grow"><option value="">Pilih layanan</option>
                @foreach($layananLain as $l)<option value="{{ $l->id }}">{{ $l->nama }} · {{ $l->loket }}</option>@endforeach
            </select>
            <button class="btn secondary" name="aksi" value="alihkan">Teruskan</button>
        </div>
    </div>
    @endif
</div>
<div class="loketkanan">
    @php($booking = $menunggu->where('dari_booking', true))
    @if($booking->isNotEmpty())
    <div class="card">
        <h2>Booking sudah check-in · {{ $booking->count() }}</h2>
        <p class="tiny">{{ $aktif ? 'Selesaikan nomor yang aktif untuk mendahulukan booking.' : 'Pilih nomor yang ingin dipanggil lebih dulu.' }}</p>
        @foreach($booking as $q)
        <div class="row list between">
            <div><strong>{{ $q->kode_tampil }}</strong><p class="tiny">Jadwal {{ \App\Domain\Kunjungan\Layanan::waktu($q->jadwal_final) }} · {{ $q->keperluan }}</p></div>
            <button class="btn amber" name="aksi" value="dahulukan" aria-label="Dahulukan {{ $q->kode_tampil }}" onclick="this.form.elements.lagi.value='{{ $q->id }}'" @disabled($aktif)>Dahulukan</button>
        </div>
        @endforeach
    </div>
    @endif
    <div class="card grow">
        <h2>Berikutnya · {{ $menunggu->count() }}</h2>
        @forelse($menunggu->take(5) as $q)
        <div class="row list"><strong>{{ $q->kode_tampil }}</strong><p>{{ ucfirst($q->kategori) }} · {{ $q->keperluan }}</p></div>
        @empty
        <p class="list">Belum ada antrian.</p>
        @endforelse
    </div>
    <div class="card">
        <h2>Terlewat</h2>
        @forelse($terlewat as $l)
        <div class="row list between"><strong>{{ $l->kode_tampil }}</strong>
            <button class="btn secondary" name="aksi" value="lagi" onclick="this.form.elements.lagi.value='{{ $l->id }}'" @disabled($aktif)>Panggil lagi</button>
        </div>
        @empty
        <p class="list">Belum ada nomor terlewat.</p>
        @endforelse
    </div>
</div>
