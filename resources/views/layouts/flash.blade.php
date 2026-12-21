@if($errors->any())<div class="flash error" role="alert">@foreach($errors->all() as $kesalahan)<div>{{ $kesalahan }}</div>@endforeach</div>@endif
@foreach(['success','sukses','pesan','status','error'] as $kunci)
@if(is_string(session($kunci)))<div @class(['flash','error'=>$kunci==='error']) role="status">{{ session($kunci) }}</div>@endif
@endforeach
