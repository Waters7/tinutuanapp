@push('styles')
<style>
.lt .opsi-bantuan{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.lt .opsi-bantuan .pilihan{position:relative;display:flex;flex-direction:column;justify-content:center;gap:4px;min-height:82px;padding:12px;font-size:13px;line-height:1.35}
.lt .opsi-bantuan .pilihan input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.lt .opsi-bantuan .pilihan:has(input:checked){background:#1f6b4a;color:white}
.lt .opsi-bantuan .pilihan small{font-size:11px;font-weight:500}
.lt .opsi-bantuan .pilihan:has(input:checked) small{color:#daf1e4}
.lt .opsi-bantuan .pilihan:focus-within{outline:3px solid #f2b33d}
.lt .hp .tiga .pilihan{padding:10px 4px}
.lt .hp .tiga .pilihan:has(input:checked){background:#14211b;border-color:#14211b;color:white}
.lt .hp .tiga .pilihan:has(input:checked) small{color:#e3f3e8}
.lt #buat-tiket [hidden]{display:none}
</style>
@endpush
@php
$panduan = [
    'scan'=>['Jadi PDF, dikirim ke Anda','Contoh: SK yudisium, 45 lembar, gabungkan menjadi satu PDF.','Lampiran pendukung (opsional)'],
    'hubungi_camaba'=>['Telepon atau WhatsApp','Contoh: konfirmasi jadwal wawancara dan beri tahu lokasi.','Daftar camaba (Excel)'],
    'hubungi_mahasiswa'=>['Telepon atau WhatsApp','Contoh: minta mahasiswa mengambil surat rekomendasi.','Daftar mahasiswa (Excel)'],
    'hubungi_alumni'=>['Telepon atau WhatsApp','Contoh: undang alumni untuk mengisi survei lulusan.','Daftar alumni (Excel)'],
    'telepon_keluar'=>['Ke instansi lain','Tulis nomor tujuan, nama instansi, dan maksud panggilan.','Ceklis dokumen (opsional)'],
    'lainnya'=>['Tulis kebutuhan Anda','Jelaskan bantuan yang dibutuhkan.','Lampiran (opsional)'],
];
@endphp
<form method="post" action="{{ route($publik ? 'bantuan.baru' : 'tiket.baru') }}" enctype="multipart/form-data" class="flow" id="buat-tiket">@csrf
<h3>Pilih jenis bantuan</h3>
<div class="opsi-bantuan">
@foreach($jenis as $id=>$nama)
<label class="pilihan"><input required type="radio" name="jenis" value="{{ $id }}" data-contoh="{{ $panduan[$id][1] }}" data-judul="{{ $panduan[$id][2] }}" @checked(old('jenis','scan')===$id)>
<strong>{{ $nama }}</strong><small>{{ $panduan[$id][0] }}</small></label>
@endforeach
</div>
<label>Rincian<textarea name="rincian" maxlength="6000" placeholder="Jelaskan bantuan yang dibutuhkan" required>{{ old('rincian') }}</textarea></label>
<label id="jumlah"><span>Jumlah pekerjaan atau lembar</span><input type="number" min="1" max="1000000" name="progres_total" value="{{ old('progres_total',1) }}"></label>
<div id="fisik" class="pilihan"><b>Dokumen fisik</b><small>Antarkan ke meja layanan terpadu. Sebutkan kode tiket setelah mengirim permintaan ini.</small></div>
<label><span id="jenis-lampiran">Lampiran (opsional)</span><input type="file" name="lampiran" accept=".xlsx,.pdf,.png,.jpg,.jpeg,.webp"></label>
<div id="panduan-kontak">
<a href="{{ route($publik ? 'bantuan.contoh-kontak' : 'tiket.contoh-kontak') }}">Unduh templat kontak XLSX</a>
<small>Isi kolom nama, nim_atau_kode, dan no_wa. Maksimal 5.000 kontak dalam satu lembar. Jumlah pekerjaan dihitung dari isi Excel.</small>
</div>
<small>Lampiran maksimal 10 MB. Format XLSX, PDF, JPG, PNG, atau WebP.</small>
<h3>Dibutuhkan kapan?</h3>
<div class="tiga">
@foreach(['hari_ini'=>'Hari ini','besok'=>'Besok','minggu_ini'=>'Minggu ini'] as $id=>$label)
<label class="pilihan"><input type="radio" name="tenggat" required value="{{ $id }}" @checked(old('tenggat','besok')===$id)>{{ $label }}<small>{{ $tenggat[$id]->translatedFormat('d M') }}</small></label>
@endforeach
</div>
<label><input type="checkbox" name="mendesak" value="1" @checked(old('mendesak'))> Mendesak</label>
@if($publik)
<h3>Data Anda</h3>
<label>Nama lengkap<input name="nama_pemohon" required maxlength="150" autocomplete="name" value="{{ old('nama_pemohon', auth()->user()?->name) }}"></label>
<label>Unit atau jurusan<input name="unit_pemohon" required maxlength="200" autocomplete="organization" value="{{ old('unit_pemohon') }}" placeholder="Contoh, Jurusan Gizi"></label>
<label>Nomor WhatsApp<input type="tel" name="no_wa" required maxlength="20" inputmode="tel" autocomplete="tel" value="{{ old('no_wa') }}" placeholder="081234567890" aria-describedby="ket-wa"></label>
<small id="ket-wa">Hasilnya dikirim petugas ke nomor ini.</small>
@endif
<div class="sticky"><button class="btn">Kirim ke layanan terpadu</button></div>
</form>
@push('scripts')
<script>
{
    const form = document.getElementById('buat-tiket');
    function petunjukTiket() {
        const jenis = form.querySelector('[name=jenis]:checked');
        if (!jenis) return;
        const kontak = jenis.value.startsWith('hubungi_');
        const excel = /\.xlsx$/i.test(form.elements.lampiran.files[0]?.name ?? '');
        form.elements.rincian.placeholder = jenis.dataset.contoh;
        form.querySelector('#jenis-lampiran').textContent = jenis.dataset.judul;
        form.querySelector('#panduan-kontak').hidden = !kontak;
        form.querySelector('#fisik').hidden = jenis.value !== 'scan';
        form.querySelector('#jumlah span').textContent = jenis.value === 'scan' ? 'Jumlah lembar' : (kontak ? 'Jumlah kontak' : 'Jumlah pekerjaan');
        form.querySelector('#jumlah').hidden = kontak && excel;
        form.elements.progres_total.disabled = kontak && excel;
    }
    form.addEventListener('change', petunjukTiket);
    petunjukTiket();
}
</script>
@endpush
