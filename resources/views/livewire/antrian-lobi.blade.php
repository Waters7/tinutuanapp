<section class="loket-lobi" aria-label="{{ __('Antrian saat ini') }}" wire:poll.10s>
<div class="wrap">
<h2>{{ __('Sedang dilayani') }}</h2>
<ul>
@foreach($loket as $l)
@php($kode = $aktif[$l->id] ?? null)
<li class="papan" wire:key="papan-{{ $l->id }}"><i class="bayang"></i><i class="kiri"></i><span class="nama-loket"><small>{{ preg_replace('/^Loket\b/', __('Loket'), $l->nama) }}</small>{{ __($l->layanan) }}</span>
<span class="layar" wire:key="layar-{{ $l->id }}-{{ $kode ?? 'kosong' }}">@if($kode)<span class="baca">{{ $kode }}</span>@foreach(mb_str_split($kode) as $i => $huruf)<span class="keping" aria-hidden="true" style="--i:{{ $i }}">{{ $huruf }}</span>@endforeach @else<span class="kosong">{{ __('Belum ada') }}</span>@endif</span></li>
@endforeach
</ul>
<a href="/display">{{ __('Layar antrian') }}</a>
</div>
</section>
