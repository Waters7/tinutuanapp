@push('styles')
<style>
.lt{--garis:#e2e8e2;--hijau:#1f6b4a;color:#14211B;font-size:14px;line-height:1.55}
.lt *{min-width:0;box-sizing:border-box}
.lt h1,.lt h2,.lt h3,.lt p{margin:0 0 6px;line-height:1.4;letter-spacing:-.025em}
.lt h1{font-size:clamp(23px,2.2vw,28px);font-weight:800}
.lt h2{font-size:19px;font-weight:800}.lt h3{font-size:16px;font-weight:800}
.lt a:not(.btn){color:var(--hijau);font-weight:700}
.lt .flow,.lt.flow{display:flex;flex-direction:column;gap:14px}.lt .flow>.card{margin:0}
.lt label{display:block;font-weight:700;font-size:13px}
.lt input:not([type=checkbox],[type=radio]),.lt select,.lt textarea{width:100%;display:block;margin:5px 0 0;font:inherit;font-weight:500;min-height:43px;color:#14211B;background:white;border-radius:10px;border:1px solid #cfd9d2;padding:10px 12px}
.lt textarea{min-height:88px;resize:vertical}.lt form{margin:0}.lt input[type=checkbox]{width:auto;accent-color:var(--hijau)}
.lt .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(135px,100%),1fr));gap:12px}
.lt .stats .card{padding:15px 19px;font-weight:600;color:#56675d;font-size:13px}
.lt .stats strong{display:block;font-size:27px;line-height:1.2;color:#14211b;margin-top:5px}
.lt .tabs{display:flex;flex-wrap:wrap;gap:7px;align-items:center}
.lt .tabs a,.lt .tabs button{padding:8px 14px;background:white;border:1px solid var(--garis);color:#42564a;border-radius:30px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none}
.lt .tabs .on{background:#1f6b4a;color:white;border-color:#1f6b4a}
.lt .pill{display:inline-block;background:#e3f3e8;color:#1f6b4a;border-radius:18px;padding:4px 10px;font-size:12px;font-weight:750;white-space:nowrap}
.lt .kuning{background:#fff2cf;color:#855613}.lt .merah{background:#ffede9;color:#af3724}
.lt small{display:block;font-size:12px;color:#627369}.lt .overflow{overflow-x:auto}
.lt table{width:100%;font-size:13px}.lt td,.lt th{padding:15px 10px;border-bottom:1px solid var(--garis);white-space:normal}
.lt .split{display:grid;grid-template-columns:minmax(0,1fr) minmax(285px,30%);gap:18px;align-items:start}
.lt .between{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
.lt summary{font-weight:700;color:var(--hijau);cursor:pointer}.lt details[open] summary{margin-bottom:12px}
.lt .sticky{position:sticky;bottom:0;background:white;padding:14px 0;z-index:2}
.lt .sticky button,.lt .sticky a{width:100%;display:flex;align-items:center;justify-content:center;min-height:52px}
.lt .hp{max-width:480px;margin:0 auto;background:#f6f7f3;min-height:100dvh;display:flex;flex-direction:column}
.lt .hp>header{background:#14211b;color:white;padding:20px 20px 16px;font-size:13px;display:grid;gap:9px}
.lt .hp>header img{display:block;width:auto;height:30px}
.lt .hp>header .pos{padding:4px 10px;border-radius:99px;background:#ffffff20;font-weight:600;font-size:12px}
.lt .hp>header .logo{background:#fff;padding:6px 10px;border-radius:10px}
.lt .hp>header .emas{font-size:14px;font-weight:700;letter-spacing:.04em;color:#f2b33d}
.lt .hp>header.tiket{background:white;color:#14211b;padding:16px 20px 14px;border-bottom:1px solid #e4e9e5}
.lt .hp>header.tiket b{color:#1f6b4a;font-size:15px;letter-spacing:.04em}
.lt .hp .tiga{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.lt .hp .tiga a{display:block;border-radius:14px;background:#fff;color:#55655d;padding:12px;font-size:12px;border:1px solid transparent}
.lt .hp .tiga a.on{border-color:#1f6b4a}
.lt .hp .tiga a strong{display:block;font-size:22px;color:#14211b}
.lt .hp .tiga a:nth-child(2) strong{color:#1d4e89}.lt .hp .tiga a:nth-child(3) strong{color:#1f6b4a}
.lt .hp .tiga .pilihan{position:relative;text-align:center;padding:12px 7px;display:grid;align-items:center;line-height:1.4}
.lt .hp .tiga .pilihan:has(input:checked){background:#f2b33d;border-color:#d99a1e}
.lt .hp .tiga .pilihan:focus-within,.lt .kamera:focus-within{outline:3px solid #389d76}
.lt .hp .tiga .pilihan input,.lt .kamera input{opacity:0;position:absolute;inset:0;height:100%;width:100%;margin:0;cursor:pointer}
.lt .kamera{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;height:96px;border-radius:12px;color:white;background:#14211b}
.lt .kamera input::file-selector-button{cursor:pointer}
.lt .hp .foto{position:relative;border-radius:12px;background:#d7e2db;height:96px;overflow:hidden}
.lt .hp .foto img{width:100%;height:100%;object-fit:cover}
.lt .hp .foto button{position:absolute;right:4px;top:4px;width:30px;height:30px;border-radius:15px;display:grid;place-items:center;background:#14211bd6;color:white;font-weight:bold;border:none}
.lt .stats .lewat{background:#fdece8;color:#8a2814}
.lt .stats .lewat strong{color:#8a2814}
.lt .tabs .on{background:#14211b}
.lt .hp>header small{color:#d2e6d9;margin-bottom:5px}
.lt .hp>header h1{font-size:24px;margin:0}
.lt .hp>.flow{padding:18px 20px;flex:1}
.lt .hp .sticky{padding:15px 20px;margin:auto -20px -18px;box-shadow:0 -2px 12px #1626190b}
.lt .card{overflow-wrap:anywhere}.lt .muted{font-size:14px;line-height:1.6}
.lt .thumb{height:50px;width:50px;border-radius:9px;object-fit:cover}
.lt progress{width:100%;height:9px;accent-color:#1f6b4a;display:block;margin:8px 0}
.lt .papan{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;align-items:start}
.lt .kolom{background:#e9ede8;border-radius:18px;padding:13px;gap:12px}
.lt .kolom>.card{padding:17px}.lt .kolom h2{display:flex;align-items:center;gap:9px;font-size:16px;margin:4px}
.lt .kolom h2:before{content:'';height:10px;width:10px;border-radius:50%;background:#a6afa9}
.lt .kolom:nth-child(2){background:#e2ebf5}.lt .kolom:nth-child(3){background:#e1eee6}.lt .kolom:nth-child(2) h2:before{background:#1d4e89}.lt .kolom:nth-child(3) h2:before{background:#1f6b4a}
.lt .kosong{padding:24px;text-align:center;font-size:13px;color:#64766c;background:#f7f9f7;border:1px dashed #cdd8d0;border-radius:14px}
.lt .pilihan{display:block;border-radius:13px;border:1px solid #dbe1db;padding:14px;background:white;cursor:pointer}
.lt .pilihan:has(input:checked){border-color:#1f6b4a;background:#edf6ee}
.lt .pilihan input{accent-color:#1f6b4a;width:auto;margin-right:9px}
.lt .ringkas .btn{font-size:12px;padding:8px 13px}
@media(max-width:1150px){.lt .split,.lt .papan{grid-template-columns:1fr}.lt .split>aside{order:-1}}
@media(max-width:650px){.lt .grid2{display:flex;flex-direction:column;align-items:stretch;gap:14px}.lt .stats{grid-template-columns:1fr 1fr}}
</style>
@endpush