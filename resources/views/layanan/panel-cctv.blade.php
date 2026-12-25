@extends('layouts.app')
@section('title','Akses CCTV')
@section('content')
@include('layanan.gaya')
@push('styles')
<style>
.data-cctv{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px 24px;margin:0}.data-cctv dt{font-size:12px;color:#627369}.data-cctv dd{margin:2px 0 0;font-weight:600}
.lt dialog{border:0;border-radius:18px;padding:24px;width:min(460px,94vw);color:#14211b}.lt dialog::backdrop{background:#14211b70}
</style>
@endpush
<div class="lt"><div class="flow">
<div class="between"><div><h1>Akses CCTV</h1><p class="muted">{{ $memutuskan ? 'Anda penanggung jawab akses CCTV. Setujui atau tolak tiap pengajuan.' : 'Ketua tim mengonfirmasi pengajuan, lalu security memberikan aksesnya.' }}</p></div>
<a class="btn secondary" href="{{ route('cctv.form') }}">Buat pengajuan</a></div>
@if($tanpaKetua)<div class="flash error" role="alert">Belum ada akun aktif dengan peran Ketua tim umum, humas dan kerja sama, jadi pengajuan belum bisa dikonfirmasi. @can('kelola pengguna')<a href="/panel/master/pengguna">Buat akunnya di Pengguna</a>@endcan</div>@endif
<nav aria-label="Status pengajuan" class="tabs">
<a href="{{ route('cctv.panel') }}" @class(['on' => ! $status])>Semua</a>
@foreach($terlihat as $pilihan)<a href="{{ route('cctv.panel', ['status' => $pilihan->value]) }}" @class(['on' => $status === $pilihan])>{{ $pilihan->label() }}</a>@endforeach
</nav>
<form class="card row" method="get">
@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
<label style="flex:1 1 220px">Cari pengajuan<input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Kode, nama, instansi atau titik kamera"></label>
<button class="btn" style="align-self:end">Cari</button>
@include('layouts.unduh')
</form>
@forelse($daftar as $a)
<article class="card flow" id="cctv-{{ $a->id }}">
<div class="between"><h2>{{ $a->kode }} · {{ $a->nama }}</h2><span class="pill {{ ['diajukan' => 'kuning', 'ditolak' => 'merah'][$a->status] ?? '' }}">{{ $a->keadaan()->label() }}</span></div>
<dl class="data-cctv">
<div><dt>Unit atau instansi</dt><dd>{{ $a->instansi }}</dd></div>
<div><dt>Bentuk akses</dt><dd>{{ \App\Domain\Keamanan\AksesCctv::BENTUK[$a->bentuk] }}</dd></div>
<div><dt>Kamera</dt><dd>{{ $a->titik }}, {{ $a->lokasi }}</dd></div>
<div><dt>Rentang waktu</dt><dd>{{ $a->rentang() }}</dd></div>
</dl>
<div><small>Keperluan</small><p style="white-space:pre-line">{{ $a->keperluan }}</p>
<small>Diajukan {{ $a->created_at->tz('Asia/Makassar')->translatedFormat('j M Y H.i') }} WITA @if($a->surat_path)· <a href="{{ berkas($a->surat_path) }}" target="_blank" rel="noopener">Buka surat pengantar</a>@endif</small></div>
@if($a->diputuskan_pada)<div><small>{{ $a->status === 'ditolak' ? 'Ditolak' : 'Disetujui' }} oleh {{ $a->pemutus?->name }}, {{ $a->diputuskan_pada->tz('Asia/Makassar')->translatedFormat('j M Y H.i') }} WITA</small>@if($a->catatan_keputusan)<p>{{ $a->catatan_keputusan }}</p>@endif</div>@endif
@if($a->diserahkan_pada)<div><small>Akses diberikan oleh {{ $a->penyerah?->name }}, {{ $a->diserahkan_pada->tz('Asia/Makassar')->translatedFormat('j M Y H.i') }} WITA</small>@if($a->catatan_serah)<p>{{ $a->catatan_serah }}</p>@endif</div>@endif
@if($a->status === 'diajukan' && $memutuskan)
<form method="post" action="{{ route('cctv.putuskan', $a->id) }}" class="row">@csrf
<label style="flex:1 1 240px">Catatan untuk pemohon dan security, bila perlu<input name="catatan" maxlength="1000"></label>
<button class="btn" name="status" value="disetujui" style="align-self:end">Setujui</button>
<button class="btn danger" type="button" style="align-self:end" onclick="document.getElementById('tolak-{{ $a->id }}').showModal()">Tolak</button></form>
<dialog id="tolak-{{ $a->id }}"><form class="flow" method="post" action="{{ route('cctv.putuskan', $a->id) }}">@csrf
<h2>Tolak pengajuan {{ $a->nama }}?</h2>
<label>Alasan penolakan<textarea name="catatan" required maxlength="1000" rows="3" placeholder="Alasan ini dapat dibaca pemohon"></textarea></label>
<div class="row"><button type="button" class="btn secondary" onclick="this.closest('dialog').close()">Batal</button><button class="btn danger" name="status" value="ditolak">Tolak pengajuan</button></div></form></dialog>
@elseif($a->status === 'disetujui' && $menyerahkan)
<form method="post" action="{{ route('cctv.serah', $a->id) }}" class="row">@csrf
<label style="flex:1 1 240px">Catatan pemberian akses<input name="catatan" maxlength="1000" placeholder="Contoh, salinan 1 berkas, identitas sudah dicek"></label>
<button class="btn" style="align-self:end">Catat akses diberikan</button></form>
@endif
@if(in_array($a->status, ['disetujui', 'ditolak'], true))
<div>@include('layanan.wa', ['url' => whatsapp('cctv', $a->id, $a->no_wa, ['nama' => $a->nama, 'kode' => $a->kode, 'status' => lcfirst($a->keadaan()->label()), 'tautan' => route('cctv.cek', ['kode' => $a->kode])]), 'teks' => 'Kabari pemohon lewat WhatsApp'])</div>
@endif
</article>
@empty
<div class="kosong">{{ request()->anyFilled(['q', 'status']) ? 'Tidak ada pengajuan yang cocok.' : ($memutuskan || $tanpaKetua ? 'Belum ada pengajuan akses CCTV.' : 'Belum ada pengajuan yang disetujui ketua tim.') }}</div>
@endforelse
{{ $daftar->links() }}
</div></div>
@endsection
