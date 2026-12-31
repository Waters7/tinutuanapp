@foreach(\App\Domain\Kunjungan\Survei::ASPEK as $kolom=>$nama)
<fieldset class="nilai"><legend>{{ $nama }}</legend>
    <div>@foreach(range(1,5) as $n)<label><input type="radio" name="{{ $kolom }}" value="{{ $n }}" required @checked((int) old($kolom)===$n) aria-label="{{ $nama }}, nilai {{ $n }} dari 5"><span>{{ $n }}</span></label>@endforeach</div>
</fieldset>
@endforeach
<p class="tiny">1 sangat kurang, 5 sangat baik</p>
<label>Saran atau komentar (boleh kosong)<textarea maxlength="255" name="komentar">{{ old('komentar') }}</textarea></label>
<button class="btn">Kirim penilaian</button>
