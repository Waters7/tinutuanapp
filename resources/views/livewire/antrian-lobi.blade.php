<section class="loket-lobi" wire:poll.10s>
<h2>Sedang dilayani</h2>
@foreach($loket as $l)
<div><div><small>{{ $l->nama }}</small>{{ $l->layanan }}</div>
@if(isset($aktif[$l->id]))<strong>{{ $aktif[$l->id] }}</strong>@else<strong class="kosong">Belum ada</strong>@endif</div>
@endforeach
<a href="/display"><x-heroicon-o-tv width="21"/><span>Layar antrian</span><x-heroicon-o-arrow-right width="19"/></a>
</section>
