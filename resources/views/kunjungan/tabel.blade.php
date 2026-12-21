@if(request('format')==='pdf')
<style>body{font:12px DejaVu Sans,sans-serif}table{border-collapse:collapse;width:100%}td,th{text-align:left;border-bottom:1px solid #ddd;padding:8px}th{background:#E3F1E8}</style>
<h1>TINUTUAN · Laporan kunjungan</h1>
@endif
<h2>{{ $judul }}</h2>
<p>Waktu tunggu, lama layanan dan penilaian ditampilkan sebagai rata-rata.</p>
@if($ringkas)<p>Data dengan jumlah kurang dari lima disembunyikan untuk menjaga privasi.</p>@endif
<table>
    <thead><tr>@foreach($kepala as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse($baris as $b)
        <tr>@foreach($b as $sel)<td>{{ $sel??'—' }}</td>@endforeach</tr>
        @empty
        <tr><td colspan="6">{{ $tersembunyi?'Tidak ada kelompok yang dapat ditampilkan.':'Belum ada kunjungan pada periode ini.' }}</td></tr>
        @endforelse
    </tbody>
</table>
