<tr>
<th scope="row" class="nama">@if($bisaUbah)<input data-isi="nama" list="nama-petugas" maxlength="100" value="{{ $baris->nama }}" aria-label="Nama petugas" placeholder="Tulis nama" autocomplete="off">@else{{ $baris->nama }}@endif</th>
@for($t=1;$t<=$hari;$t++)
@php($kode=isset(\App\Domain\Keamanan\JadwalJaga::KODE[$baris->kode($t)])?$baris->kode($t):'-')
<td @class(['hari-ini'=>$t===$hariIni])>@if($bisaUbah)<button type="button" class="sel" data-kode="{{ $kode }}" tabindex="{{ $t===1?0:-1 }}">{{ $kode==='-'?'·':$kode }}</button>@else<span class="sel" data-kode="{{ $kode }}">{{ $kode==='-'?'·':$kode }}</span>@endif</td>
@endfor
<td class="total"></td>
@if($bisaUbah)<td><button type="button" class="hapus">Hapus</button></td>@endif
</tr>
