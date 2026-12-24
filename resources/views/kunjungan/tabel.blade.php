@php($pdf = request('format') === 'pdf')
@if($pdf)
<style>
body{font:12px DejaVu Sans,sans-serif;color:#14211b}table{border-collapse:collapse;width:100%;margin:20px 0}td,th{text-align:left;border-bottom:1px solid #ddd;padding:9px;word-wrap:break-word}th{background:#E3F1E8}tr{page-break-inside:avoid}h1{color:#1f6b4a}
</style>
<h1>TINUTUAN · {{ $pilihan[$modul] }}</h1>
<h2>{{ ucfirst($periode) }} · {{ $judul }} (WITA)</h2>
@endif
<div class="overflow">
    <table>
        <thead><tr>@foreach($kepala as $kolom)<th scope="col">{{ $kolom }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($baris as $data)
                <tr>
                    @foreach($data as $index => $sel)
                        <td @unless($pdf) data-label="{{ $kepala[$index] }}" @endunless>
                            @if(!$pdf && $index === $kolomJumlah)
                                <div class="rekap-angka">
                                    <div class="rekap-grafik" aria-hidden="true"><span style="width:{{ round(100 * $sel / $jumlah, 2) }}%"></span></div>
                                    {{ number_format($sel, 0, ',', '.') }}
                                </div>
                            @else
                                {{ $sel ?? '—' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td class="rekap-kosong muted" colspan="{{ count($kepala) }}">
                    @unless($pdf)<x-heroicon-o-calendar-days width="32"/>@endunless
                    {{ $tersembunyi ? 'Tidak ada kelompok yang dapat ditampilkan.' : 'Belum ada data pada periode ini.' }}
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="rekap-catatan muted">
    @if($modul === 'kunjungan')
        <p>Waktu tunggu, lama layanan dan nilai survei merupakan rata-rata.</p>
    @else
        <p>Status mengikuti kondisi terbaru setiap catatan dalam periode yang dipilih.</p>
    @endif
    @if($ringkas)<p>Kelompok dan nilai dengan kurang dari lima orang atau dokumen disembunyikan untuk menjaga privasi.</p>@endif
</div>
