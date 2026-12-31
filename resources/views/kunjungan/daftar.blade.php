@extends('kunjungan.base')
@section('title', $vip ? 'Catat tamu VIP' : 'Daftar kunjungan')
@push('styles')
<style>
    .pendaftaran{max-width:1024px;margin:auto;gap:18px}
    .pendaftaran :is(.btn,input,select){min-height:64px;font-size:16px;min-width:0}
    .pendaftaran header .row{gap:22px}
    .pendaftaran .brand{padding-left:20px;border-left:1px solid #c9d3cc}
    .pendaftaran h1{font-size:clamp(26px,3vw,34px)}
    .pendaftaran h2{font-size:23px}
    .pendaftaran section:focus{outline:none}
    .pendaftaran form{gap:18px}
    .pendaftaran label{min-width:0}
    .pendaftaran input::placeholder{color:#68776f}
    .tahapan{padding:0;list-style:none;margin:0;display:flex;gap:12px}
    .tahapan li{flex:1;display:flex;align-items:center;gap:10px;font-size:15px;font-weight:700;color:#55655d;border-bottom:5px solid #d8e1db;padding:0 0 12px}
    .tahapan li span{background:#e1e8e3;border-radius:50%;width:32px;height:32px;display:grid;place-items:center;flex:none}
    .tahapan .selesai,.tahapan [aria-current]{color:#1f6b4a;border-color:#1f6b4a}
    .tahapan .selesai span,.tahapan [aria-current] span{background:#1f6b4a;color:white}
    .pendaftaran .bidang{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .pendaftaran .lebar{grid-column:1/-1}
    .maksud{border:0;margin:0;padding:0;min-width:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .maksud legend{padding:0;margin-bottom:8px;font-size:15px;font-weight:700}
    .maksud label{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1.5px solid #b9c6be;border-radius:14px;font-weight:500;color:#4a5b52}
    .maksud label:has(:checked){border-color:#1f6b4a;background:#eef6f1;box-shadow:inset 0 0 0 1px #1f6b4a}
    .maksud label:focus-within{outline:3px solid #f2b33d;outline-offset:3px}
    .maksud input{min-height:0;width:22px;height:22px;margin:0;flex:none;accent-color:#1f6b4a}
    .maksud strong{display:block;font-size:18px;color:#14211b}
    .pendaftaran .isian{gap:16px;align-content:start;min-width:0}
    .pendaftaran .aksi{display:flex;gap:14px;justify-content:flex-end}
    .pendaftaran .aksi button{min-width:190px}
    .pemeriksaan{display:grid;gap:24px;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr)}
    .pemeriksaan dl{margin:0;display:grid;gap:12px;align-content:start}
    .pemeriksaan dt{color:#55655d;font-size:14px}
    .pemeriksaan dd{margin:4px 0 0;font-weight:700;overflow-wrap:anywhere}
    .pemeriksaan .foto{min-width:0;gap:10px}
    .bingkai{height:clamp(170px,26dvh,265px);display:grid;place-items:center;border-radius:16px;color:#1f6b4a;background:#e9f2ec;overflow:hidden}
    .bingkai :is(video,img){width:100%;height:100%;object-fit:contain;min-height:0;background:#14211b}
    .bingkai video{transform:scaleX(-1)}
    .opsi-foto{display:flex;gap:10px;flex-wrap:wrap}
    .opsi-foto button{flex:1 1 145px;padding:10px}
    .peringatan-foto{font-size:14px;color:#8a2814}
    @media(max-height:780px) and (min-width:701px){.pendaftaran{gap:14px;padding:18px 28px}.pendaftaran .card{padding:20px}.pendaftaran form{gap:14px}.bingkai{height:185px}}
    @media(max-width:700px){
        .pendaftaran .bidang,.pemeriksaan,.maksud{grid-template-columns:1fr}
        .pendaftaran .brand{display:none}
        .pendaftaran .aksi{position:sticky;bottom:0;background:#f2f4f1;padding:10px 0;gap:8px}
        .pendaftaran .aksi button{min-width:0;flex:1;padding:10px;font-size:15px}
        .pendaftaran .aksi button:first-child{flex:0 0 auto}
        .pendaftaran header .btn{font-size:14px;padding:10px}
        .pendaftaran{gap:14px;padding:12px 16px}
        .tahapan{gap:6px}.tahapan li{gap:5px;font-size:13px}.tahapan li span{width:23px;height:23px}
        .pendaftaran h2{font-size:20px}.pemeriksaan{gap:18px}
        .pemeriksaan dl{gap:8px}.pemeriksaan dd{margin-top:0}
        .opsi-foto button{flex-basis:110px;font-size:15px}
    }
</style>
@endpush
@section('content')
<main class="wrap pendaftaran">
    <header class="row between">
        <div class="row">
            <img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
            <span class="brand">@include('layouts.tanda')</span>
        </div>
        <a class="btn secondary" href="{{ $vip ? '/panel/kunjungan' : '/kiosk' }}">← {{ $vip ? 'Daftar kunjungan' : 'Pilih kategori' }}</a>
    </header>

    <h1>{{ $vip ? 'Catat tamu VIP' : 'Kunjungan · '.\App\Domain\Kunjungan\FormKunjungan::KATEGORI[$kategori] }}</h1>
    <ol class="tahapan" id="tahapan" aria-label="Langkah kunjungan">
        <li><span>1</span> Identitas</li>
        <li><span>2</span> Tujuan</li>
        <li><span>3</span> Konfirmasi</li>
    </ol>

    <form id="kunjungan" autocomplete="off" method="post" enctype="multipart/form-data"
          action="{{ $vip ? '/panel/kunjungan/vip' : '/kiosk/kunjungan' }}" class="stack">
        @csrf
        <input type="hidden" name="kategori" value="{{ $kategori }}">
        <section class="card stack isian" tabindex="-1" aria-labelledby="judul-identitas">
            <h2 id="judul-identitas">Identitas pengunjung</h2>
            <div class="bidang">
                @if(in_array($kategori, ['alumni','mahasiswa']))
                    <div class="lebar">
                        <label>NIM<input name="nim" id="nim" value="{{ old('nim') }}" required maxlength="30" inputmode="numeric" aria-describedby="cari" placeholder="Masukkan NIM"></label>
                        <p class="tiny" id="cari" role="status">Nama akan terisi otomatis jika data NIM tersedia.</p>
                    </div>
                @elseif($kategori === 'camaba')
                    <label class="lebar">Kode pendaftar (opsional)<input name="kode_pendaftar" maxlength="50" value="{{ old('kode_pendaftar') }}"></label>
                @else
                    <label class="lebar">{{ $kategori === 'wali' ? 'Nama dan NIM mahasiswa' : 'Instansi atau asal' }} (opsional)<input name="instansi" maxlength="200" value="{{ old('instansi') }}"></label>
                @endif
                <label>Nama lengkap<input id="nama" name="nama" required maxlength="150" pattern=".*\S.*" value="{{ old('nama') }}" placeholder="Nama pengunjung"></label>
                <label>Nomor WhatsApp (opsional)<input type="tel" name="no_wa" placeholder="08…" pattern="(?:\+?62|0)8[0-9]{8,11}" title="Gunakan nomor Indonesia, misalnya 081234567890" value="{{ old('no_wa') }}"></label>
            </div>
        </section>

        <section class="card stack isian" tabindex="-1" aria-labelledby="judul-tujuan">
            <h2 id="judul-tujuan">Tujuan kunjungan</h2>
            <div class="bidang">
                @unless($vip)
                    @php($bertemu = old('tujuan_lain') || (! old('jenis_layanan_id') && in_array($kategori, ['mitra', 'wali', 'tamu'], true)))
                    <fieldset class="lebar maksud"><legend>Anda ingin ke mana?</legend>
                        <label><input type="radio" name="maksud" value="layanan" @checked(! $bertemu)><span><strong>Layanan di loket</strong>Anda mendapat nomor antrian</span></label>
                        <label><input type="radio" name="maksud" value="bertemu" @checked($bertemu)><span><strong>Menemui orang atau unit</strong>Cukup dicatat, tanpa nomor antrian</span></label>
                    </fieldset>
                    <label class="lebar">Jenis layanan<select name="jenis_layanan_id" id="jenis">
                        <option value="">Pilih layanan</option>
                        @foreach($jenis as $j)
                            <option @selected(old('jenis_layanan_id') == $j->id) value="{{ $j->id }}">{{ $j->nama }}</option>
                        @endforeach
                    </select></label>
                @endunless
                <label class="lebar">Bertemu siapa{{ $vip ? ' (opsional)' : '' }}<input name="tujuan_lain" id="pegawai" value="{{ old('tujuan_lain') }}" maxlength="150" autocomplete="off" placeholder="Tulis nama, jabatan, atau unit" data-saran="{{ route('saran.pegawai') }}"></label>
                <label class="lebar">Keperluan<input id="keperluan" name="keperluan" value="{{ old('keperluan') }}" maxlength="255" pattern=".*\S.*" required placeholder="Tuliskan tujuan kunjungan"></label>
            </div>
        </section>

        <section class="card stack isian" tabindex="-1" aria-labelledby="judul-foto">
            <h2 id="judul-foto">Periksa data kunjungan</h2>
            <div class="pemeriksaan">
                <dl id="ringkasan" hidden>
                    <div><dt>Nama pengunjung</dt><dd id="cek-nama"></dd></div>
                    <div id="data-layanan" hidden><dt>Layanan</dt><dd id="cek-layanan"></dd></div>
                    <div id="data-pegawai" hidden><dt>Bertemu</dt><dd id="cek-pegawai"></dd></div>
                    <div><dt>Keperluan</dt><dd id="cek-keperluan"></dd></div>
                </dl>
                <div class="foto stack">
                    <strong>{{ $vip ? 'Foto tamu VIP (wajib)' : 'Foto pengunjung (opsional)' }}</strong>
                    <div class="bingkai" id="bingkai" hidden>
                        <x-heroicon-o-camera id="ikon-kamera" width="58" aria-hidden="true"/>
                        <video id="kamera" muted playsinline hidden aria-label="Tampilan kamera depan"></video>
                        <img id="pratinjau" alt="Pratinjau foto pengunjung" hidden>
                    </div>
                    <div class="opsi-foto" id="opsi-foto" hidden>
                        <button type="button" class="btn dark" id="buka">Buka kamera</button>
                        <button type="button" class="btn amber" id="ambil" hidden disabled>Ambil foto</button>
                        <button type="button" class="btn secondary" id="batal" hidden>Batal</button>
                        <button type="button" class="btn secondary" id="unggah">Unggah foto</button>
                        <button type="button" class="btn secondary" id="hapus" hidden>Hapus foto</button>
                    </div>
                    <input aria-label="Unggah foto pengunjung" id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" @required($vip)>
                    <p class="tiny" id="status-foto" role="status">Gunakan JPG, PNG atau WebP hingga 10 MB dan 24 megapiksel.</p>
                </div>
            </div>
        </section>

        <div class="aksi">
            <button class="btn secondary" type="button" id="kembali" hidden>← Kembali</button>
            <button class="btn" type="submit" id="lanjut">Catat kunjungan</button>
        </div>
    </form>
</main>
@endsection
@push('scripts')
<script src="/kunjungan-kamera.js?v={{ config('tinutuan.versi') }}"></script>
<script src="/saran-pegawai.js?v={{ config('tinutuan.versi') }}"></script>
@endpush
