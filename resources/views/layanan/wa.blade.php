@if($url)
<a href="{{ $url }}" target="tinutuan_whatsapp" class="btn secondary" @if($pengingat??false) data-ingat @endif>{{ $teks??'Kirim WhatsApp' }}</a>
@else
<small>Nomor WhatsApp tidak valid.</small>
@endif