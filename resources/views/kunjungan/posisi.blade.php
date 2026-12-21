@if($nomor)
<span class="kicker">{{ $hariIni?ucfirst($nomor->status):'Antrian ditutup' }} · {{ $nomor->loket }}</span>
<h2 style="font-size:56px">{{ $nomor->kode_tampil }}</h2>
@if($hariIni && $nomor->status==='terlewat')
<h2>Nomor sudah dipanggil pukul {{ \App\Domain\Kunjungan\Layanan::waktu($nomor->dipanggil_pada) }}</h2>
<p>Antrian tetap berjalan. Anda dapat mengambil nomor baru di urutan paling akhir untuk kunjungan yang sama.</p>
<form method="post" class="grid" action="/antrian/ulang">@csrf
    <input type="hidden" name="kode" value="{{ $kunjungan->kode }}">
    <input type="hidden" name="nomor" value="{{ $nomor->id }}">
    <button class="btn amber">Ambil antrian lagi</button>
    <a class="btn secondary" href="{{ session('mode_kiosk')?'/kiosk':'/' }}">Tidak, terima kasih</a>
</form>
@endif
@if($hariIni && $nomor->status!=='selesai')
<div class="grid" style="background:#F2F4F1;border-radius:16px;padding:18px">
    <div><p>Sedang dipanggil</p><h2>{{ $aktif??'—' }}</h2></div>
    @if($nomor->status==='menunggu')
    <div><p>Di depan Anda</p><h2>{{ $depan }} orang</h2></div>
    <div style="grid-column:1/-1">Perkiraan tunggu · {{ $menit===null?'Belum ada data durasi layanan hari ini':'± '.$menit.' menit' }}</div>
    @endif
</div>
@endif
@else
<h2>Kunjungan tanpa antrian</h2>
@endif
@if(!$nomor || $nomor->status==='selesai')
@if($dinilai)
<p>Penilaian Anda telah diterima.</p>
@else
<form action="/antrian/survei" method="post" class="stack">@csrf
    <input type="hidden" name="kode" value="{{ $kunjungan->kode }}">
    <h2>Bagaimana layanan kami?</h2>
    <div class="row between">@foreach(range(1,5) as $n)<label><input type="radio" name="nilai" value="{{ $n }}" required> {{ $n }}</label>@endforeach</div>
    <p class="tiny">1 sangat tidak puas · 5 sangat puas</p>
    <label>Komentar (opsional)<textarea maxlength="255" name="komentar"></textarea></label>
    <button class="btn">Kirim penilaian</button>
</form>
@endif
@endif
