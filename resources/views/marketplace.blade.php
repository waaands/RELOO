@php
    $listingUrl = auth()->check()
        ? (auth()->user()->isAdminOperator() ? route('admin.dashboard') : route('my-products.create'))
        : route('my-products.create');
    $feedbackUrl = route('feedback.create');
    $accountHelpUrl = auth()->check() ? route('profile.show') : route('register');
    $accountHelpLabel = auth()->check() ? 'Akun saya' : 'Daftar akun mahasiswa';
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="dark"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>reloo. — Thrift &amp; preloved Kampus PCR</title>
<meta name="claude:search" content="Marketplace thrift dan barang preloved untuk mahasiswa kampus PCR, terdiri dari halaman utama dan halaman katalog. Katalog memuat semua barang dengan filter kategori, harga, kondisi, titik COD, bisa nego, dan urutan. Pengunjung juga bisa menyimpan favorit dan menawar harga. Tampilan gelap atau terang dengan font Poppins.">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--gb:#2D6A4F;--bga:rgba(248,250,252,.88);--pill:rgba(255,255,255,.94);--phm:100%;--spot:.55;--g:#2D6A4F;--gd:#245640;--gl:#D8EADF;--gp:#EFF6F1;--ok:#198754;--bg:#F8FAFC;--sf:#fff;--bd:#E2E8F0;--tx:#1F2937;--tx2:#64748B;--rd:#DC3545;--am:#FFC107;--ease:cubic-bezier(.22,1,.36,1);--sh:0 14px 34px -10px rgba(45,106,79,.12)}
[data-theme=dark]{color-scheme:dark;--g:#5CBF8E;--gb:#2D6A4F;--gd:#3A8562;--gl:#24402F;--gp:#1A2A22;--ok:#3DBE82;--bg:#0D1411;--sf:#151E19;--bd:#25332B;--tx:#E6EEE9;--tx2:#8EA197;--bga:rgba(13,20,17,.85);--pill:rgba(21,30,25,.92);--phm:70%;--spot:.14;--sh:0 14px 34px -10px rgba(0,0,0,.6)}
[data-theme=dark] h1 mark{background:linear-gradient(transparent 58%,rgba(255,193,7,.5) 58% 92%,transparent 92%)}
body{transition:background .4s,color .4s}body:has(dialog[open]){overflow:hidden}
*{box-sizing:border-box;margin:0}html{scroll-behavior:smooth;scroll-padding-top:76px}
main{overflow-x:clip}
body{font:400 14.5px/1.55 'Poppins',system-ui,sans-serif;color:var(--tx);background:var(--bg);overflow-x:hidden}
body::before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.025;z-index:100;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='.8' numOctaves='2'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)'/%3E%3C/svg%3E")}
button,input,select{font:inherit;color:inherit}button{cursor:pointer;border:0;background:none}
.h,h1,h2,h3,.price,.logo{font-family:'Poppins',sans-serif;letter-spacing:-.02em}
.ic{width:1.1em;height:1.1em;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;vertical-align:-.18em}
.wrap{max-width:1180px;margin:0 auto;padding:0 20px}
:focus-visible{outline:2px solid var(--g);outline-offset:2px}
#prog{position:fixed;top:0;left:0;height:3px;width:100%;background:var(--g);transform-origin:0 50%;transform:scaleX(0);z-index:60;pointer-events:none}
header{position:sticky;top:0;z-index:50;background:var(--bga);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid var(--bd)}
.hd{display:flex;align-items:center;gap:18px;height:64px}
.logo{font-weight:800;font-size:26px;color:var(--g);text-decoration:none}
.live{font-size:12px;font-weight:500;background:var(--gp);color:var(--g);padding:3px 10px;border-radius:99px;white-space:nowrap}
.live i{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--ok);margin-right:6px;animation:pl 2s infinite}
@keyframes pl{50%{opacity:.3}}
.sb{position:relative;flex:1;max-width:460px;margin:0 auto}
.sb input{width:100%;height:42px;border:1px solid var(--bd);background:var(--sf);border-radius:99px;padding:0 16px 0 40px;transition:border-color .3s var(--ease),box-shadow .3s var(--ease)}
.sb input:focus{outline:0;border-color:var(--g);box-shadow:0 0 0 3px var(--gl)}
.sb>.ic{position:absolute;left:14px;top:13px;color:var(--tx2)}
.sug{position:absolute;top:48px;left:0;right:0;background:var(--sf);border:1px solid var(--bd);border-radius:16px;box-shadow:var(--sh);padding:6px;display:none;max-height:380px;overflow:auto}
.sug.on{display:block}.sug small{display:block;padding:6px 10px;color:var(--tx2);font-size:12px}
.sug button{display:flex;gap:10px;align-items:center;width:100%;text-align:left;padding:7px 10px;border-radius:10px}
.sug button:hover,.sug button:focus-visible{background:var(--gp)}
.sug .th{width:36px;height:44px;border-radius:7px;flex:none}
.sug mark{background:var(--am);border-radius:3px;padding:0 1px}.sug span{font-size:12px;color:var(--tx2);display:block}
.hr{display:flex;align-items:center;gap:14px;margin-left:auto}
.hu{position:relative;text-decoration:none;color:var(--tx);font-weight:500}
.hu::after,.lk::after{content:"";position:absolute;left:0;right:0;bottom:-3px;height:2px;background:var(--g);transform:scaleX(0);transform-origin:left;transition:transform .45s var(--ease)}
.hu:hover::after,.lk:hover::after{transform:scaleX(1)}
.fav{position:relative;width:42px;height:42px;border-radius:50%;border:1px solid var(--bd);background:var(--sf);display:grid;place-items:center;transition:.3s var(--ease)}.fav:hover{border-color:var(--rd);color:var(--rd)}
.fav b{position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;border-radius:9px;background:var(--rd);color:#fff;font-size:11px;display:grid;place-items:center;padding:0 4px}.fav b:empty{display:none}
.btn{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 20px;border-radius:12px;background:var(--gb);color:#fff;font-weight:700;text-decoration:none;transition:background .3s var(--ease),transform .2s var(--ease)}
.btn:hover{background:var(--gd)}.btn:active{transform:scale(.97)}
.btn.o{background:var(--sf);color:var(--g);border:1px solid var(--bd)}.btn.o:hover{background:var(--gp);border-color:var(--g)}
.hero{display:grid;grid-template-columns:1.05fr .95fr;gap:40px;align-items:center;padding-block:44px 36px}
h1{font-weight:800;font-size:clamp(30px,4.6vw,54px);line-height:1.12}
h1 mark{background:linear-gradient(transparent 58%,var(--am) 58% 92%,transparent 92%);color:inherit;padding:0 2px}
.sub{margin:16px 0 22px;max-width:46ch;color:var(--tx2);font-size:17px}.cta{display:flex;gap:10px;flex-wrap:wrap}
.act{margin-top:18px;font-size:13px;color:var(--tx2);display:flex;gap:8px;align-items:center;min-height:20px;transition:opacity .5s}.act i{width:7px;height:7px;border-radius:50%;background:var(--am);flex:none}
.str{display:flex;gap:18px;flex-wrap:wrap;margin-top:22px;font-size:13px;font-weight:500}.str span{display:flex;gap:6px;align-items:center}.str .ic{color:var(--g)}
.deck{position:relative;height:500px;perspective:1100px}
.dc{position:absolute;left:50%;top:36px;width:min(320px,78%);margin-left:calc(min(320px,78%)/-2);border-radius:20px;background:var(--sf);border:1px solid var(--bd);overflow:hidden;cursor:pointer;transition:transform .7s var(--ease),opacity .5s var(--ease),box-shadow .4s;transform-origin:50% 100%;will-change:transform}
.dc .ph{aspect-ratio:4/4.4}.dc:not(.f) .in{opacity:0}.dc.f{box-shadow:0 26px 50px -18px rgba(45,106,79,.35)}
.dc .in{padding:12px 14px;display:flex;justify-content:space-between;align-items:end;gap:8px}.dc .in b{font-size:15px;line-height:1.2}.dc .in small{color:var(--tx2);display:block}
.pw{position:relative;overflow:hidden}
.ph{position:relative;background:color-mix(in srgb,var(--c) var(--phm),#0D1411);overflow:hidden}
.ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .7s var(--ease)}
.tg{position:absolute;inset:0;background:radial-gradient(120% 80% at 50% 28%,rgba(255,255,255,var(--spot)),transparent 62%),linear-gradient(180deg,transparent 70%,rgba(0,0,0,.07))}
.tg svg{position:absolute;left:50%;top:44%;width:58%;height:auto;aspect-ratio:1;transform:translate(-50%,-50%) rotate(-4deg);filter:drop-shadow(0 14px 12px rgba(30,40,35,.25))}
.tg::after{content:"";position:absolute;left:24%;right:24%;top:70%;height:10px;border-radius:50%;background:rgba(30,40,35,.16);filter:blur(7px)}
.cn{position:absolute;left:10px;bottom:10px;z-index:2;background:var(--pill);font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;display:flex;gap:5px;align-items:center}.cn i{width:6px;height:6px;border-radius:50%;background:var(--ok)}.cn.w i{background:var(--am)}
.bdg{position:absolute;left:10px;top:10px;background:var(--am);color:#1F2937;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px;z-index:2}
.pt{flex:none;background:var(--gb);color:#fff;font:800 16px 'Poppins';padding:5px 11px;border-radius:10px;font-variant-numeric:tabular-nums}
.fh{position:absolute;right:10px;top:10px;width:34px;height:34px;border-radius:50%;background:var(--pill);display:grid;place-items:center;z-index:3;transition:transform .35s cubic-bezier(.34,1.8,.5,1)}
.fh.on{color:var(--rd)}.fh.on .ic{fill:var(--rd)}.fh.pop{transform:scale(1.35)}
.sec{padding:34px 0}.sh{display:flex;justify-content:space-between;align-items:end;gap:12px;margin-bottom:16px}
h2{font-weight:800;font-size:clamp(22px,3vw,32px);line-height:1.15}
.cat{position:relative}
.cat::before,.cat::after{content:"";position:absolute;top:0;bottom:0;width:36px;z-index:2;pointer-events:none}
.cat::before{left:0;background:linear-gradient(90deg,var(--bg),transparent)}.cat::after{right:0;background:linear-gradient(-90deg,var(--bg),transparent)}
.cs{display:flex;gap:12px;overflow-x:auto;scrollbar-width:none;padding:4px 52px 10px;cursor:grab;scroll-snap-type:x proximity}.cs::-webkit-scrollbar{display:none}.cs.dr{cursor:grabbing;scroll-snap-type:none}
.ct{flex:none;width:104px;padding:14px 8px 10px;border-radius:16px;background:var(--sf);border:1px solid var(--bd);text-align:center;scroll-snap-align:start;transition:.4s var(--ease);user-select:none}
.ct svg{width:46px;height:46px;transition:transform .4s var(--ease)}.ct:hover svg{transform:translateY(-5px)}.ct:hover{box-shadow:var(--sh)}
.ct span{display:inline-block;font-size:13px;font-weight:500;margin-top:6px;padding-bottom:2px;border-bottom:2px solid transparent}
.ct.on span{border-color:var(--g);color:var(--g);font-weight:700}
.ar{position:absolute;top:36px;z-index:3;width:38px;height:38px;border-radius:50%;background:var(--sf);border:1px solid var(--bd);box-shadow:var(--sh);display:grid;place-items:center}.ar.l{left:4px}.ar.r{right:4px}
.ctl{position:sticky;top:64px;z-index:20;background:var(--bga);backdrop-filter:blur(10px);padding:10px 0;display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:18px}
.pill{height:36px;padding:0 15px;border-radius:99px;border:1px solid var(--bd);background:var(--sf);font-weight:500;transition:.3s var(--ease)}.pill:hover{border-color:var(--g)}
.pill.on{background:var(--gb);border-color:var(--gb);color:#fff}
.ctl .sp{margin-left:auto;display:flex;gap:8px;align-items:center}
#cnt{font-variant-numeric:tabular-nums;color:var(--tx2);font-size:13px;white-space:nowrap}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
.card{background:var(--sf);border:1px solid var(--bd);border-radius:16px;overflow:hidden;cursor:pointer;transition:box-shadow .4s var(--ease),transform .4s var(--ease);animation:in .5s var(--ease) both}
@keyframes in{from{opacity:0;transform:translateY(10px)}}
.card:hover{box-shadow:var(--sh);transform:translateY(-3px)}.card .ph{aspect-ratio:4/5}
.card:hover .ph img,.card:hover .tg{transform:scale(1.04)}.tg{transition:transform .7s var(--ease)}.card:hover .cn{opacity:0}.cn{transition:opacity .3s}
.qk{position:absolute;left:10px;right:10px;bottom:10px;height:38px;border-radius:10px;background:var(--sf);font-weight:700;font-size:13px;color:var(--g);transform:translateY(60px);transition:transform .45s var(--ease);z-index:3;display:grid;place-items:center}
.card:hover .qk,.card:focus-within .qk{transform:none}
.bd{padding:11px 12px 12px}.bd h3{font:500 14px/1.3 'Poppins';letter-spacing:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6rem}
.price{font-weight:800;color:var(--g);font-size:19px;font-variant-numeric:tabular-nums;margin:4px 0 6px}
.meta{font-size:12px;color:var(--tx2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.meta i{font-style:normal;color:var(--ok);font-weight:700}
.empty{grid-column:1/-1;text-align:center;padding:50px 0;color:var(--tx2)}
.spot{display:grid;grid-template-columns:1fr 1fr;gap:20px;background:var(--sf);border:1px solid var(--bd);border-radius:20px;padding:14px}
.sl{display:flex;flex-direction:column;gap:4px}
.sr{display:flex;gap:14px;align-items:center;text-align:left;padding:14px;border-radius:12px;border-left:3px solid transparent;transition:.35s var(--ease)}
.sr em{font:800 20px 'Poppins';font-style:normal;color:var(--tx2);width:28px}
.sr.on{background:var(--gp);border-color:var(--g)}.sr.on em{color:var(--g)}.sr b{display:block}.sr small{color:var(--tx2)}
.sp2{background:var(--gp);border-radius:14px;padding:26px;display:flex;flex-direction:column;gap:12px;animation:in .5s var(--ease)}
.sp2 h3{font-size:26px;font-weight:800}.sp2 p{color:var(--tx2)}.sp2 .n{font:800 44px 'Poppins';color:var(--g);font-variant-numeric:tabular-nums}
.sp2 li{list-style:none;display:flex;gap:8px}.sp2 .ic{color:var(--ok);margin-top:4px;flex:none}.sp2 .btn{align-self:flex-start;margin-top:auto}
footer{background:var(--sf);border-top:1px solid var(--bd);margin-top:40px;padding:44px 0 28px}
.fg{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:28px}
footer h4{font-size:13px;margin-bottom:10px}footer a{display:block;width:max-content;position:relative;color:var(--tx2);text-decoration:none;margin:6px 0;font-size:14px}
footer p{color:var(--tx2);font-size:14px;max-width:30ch;margin-top:8px}.fb{display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--bd);margin-top:28px;padding-top:18px;font-size:13px;color:var(--tx2)}
dialog.qv{background:var(--sf);border:0;padding:0;margin:auto;width:min(860px,94vw);max-height:92vh;border-radius:22px;overflow:auto;color:var(--tx);box-shadow:0 40px 90px -20px rgba(15,40,30,.45)}
dialog.qv[open]{animation:mo .5s var(--ease)}dialog.qv::backdrop{background:rgba(15,30,25,.5);backdrop-filter:blur(3px)}
@keyframes mo{from{opacity:0;transform:translateY(24px) scale(.97)}}
.qg{display:grid;grid-template-columns:1fr 1fr}.qg .ph{min-height:420px}.qb h2{padding-right:40px}.qb{padding:26px;display:flex;flex-direction:column;gap:12px;position:relative}
.x{position:absolute;right:12px;top:12px;width:36px;height:36px;border-radius:50%;background:var(--sf);display:grid;place-items:center;z-index:5;border:1px solid var(--bd)}
.tags{display:flex;gap:6px;flex-wrap:wrap}.tags span{background:var(--gp);color:var(--g);font-size:12px;font-weight:700;padding:3px 10px;border-radius:99px}
.sel{display:flex;gap:10px;align-items:center;font-size:14px}.sel i{width:34px;height:34px;border-radius:50%;background:var(--gl);color:var(--g);display:grid;place-items:center;font:800 13px 'Poppins';font-style:normal}
.qb input{height:40px;border:1px solid var(--bd);border-radius:10px;padding:0 10px;width:100%;background:var(--sf)}
.tw{background:var(--bg);border:1px dashed var(--bd);border-radius:14px;padding:14px}.tw .r{display:flex;gap:8px;margin:8px 0}.tw .r button{flex:none;padding:0 12px;height:40px}
.tw output{font-size:13px;color:var(--tx2);display:block;min-height:20px}.tw output b{color:var(--g)}
.ba{display:flex;gap:8px;margin-top:auto}.ba .btn{flex:1;justify-content:center}
aside.dr{position:fixed;top:0;right:0;bottom:0;width:min(400px,100%);background:var(--sf);z-index:80;transform:translateX(105%);transition:transform .55s var(--ease);display:flex;flex-direction:column;border-left:1px solid var(--bd)}
aside.dr.on{transform:none;box-shadow:-20px 0 50px -20px rgba(15,40,30,.3)}
.dh{display:flex;justify-content:space-between;align-items:center;padding:18px;border-bottom:1px solid var(--bd)}.dl{flex:1;overflow:auto;padding:12px}
.wi{display:flex;gap:12px;padding:10px;border:1px solid var(--bd);border-radius:12px;margin-bottom:10px}.wi .th{width:60px;height:75px;border-radius:8px;flex:none}
.wi div{flex:1;min-width:0}.wi b{display:block;font-size:14px;line-height:1.3}.wi .a{display:flex;gap:12px;font-size:13px;margin-top:6px}.wi .a button{color:var(--g);font-weight:700}.wi .a button+button{color:var(--rd)}
.df{padding:18px;border-top:1px solid var(--bd);display:flex;justify-content:space-between;align-items:center}
#ov{position:fixed;inset:0;background:rgba(15,30,25,.4);z-index:70;opacity:0;pointer-events:none;transition:opacity .4s}#ov.on{opacity:1;pointer-events:auto}
#toast{position:fixed;left:50%;bottom:24px;transform:translate(-50%,90px);background:var(--tx);color:var(--bg);padding:11px 18px;border-radius:12px;z-index:120;transition:transform .5s var(--ease);font-size:14px}#toast.on{transform:translate(-50%,0)}
@media(max-width:960px){.grid{grid-template-columns:repeat(3,1fr)}.hero{grid-template-columns:1fr}.deck{height:440px}.live{display:none}}
@media(max-width:640px){.ctl{position:static}.hd{flex-wrap:wrap;height:auto;padding:10px 0 12px;gap:10px}.sb{order:5;flex:1 1 100%;max-width:none}.hr{margin-left:auto}html{scroll-padding-top:120px}.wrap{padding:0 14px}.grid{grid-template-columns:repeat(2,1fr);gap:10px}.hd{gap:8px}.btn.jl{padding:0 14px}.jb span{display:none}.spot,.fg,.qg{grid-template-columns:1fr}.fg{grid-template-columns:1fr 1fr}.fg>:first-child{grid-column:1/-1}
.bd{padding:9px}.price{font-size:17px}.qg .ph{min-height:0;aspect-ratio:4/4}.ctl .sp{margin-left:0;width:100%;justify-content:space-between}.qk{display:none}
dialog.qv{margin:auto 0 0;width:100%;max-height:90vh;border-radius:22px 22px 0 0}dialog.qv[open]{animation:bs .5s var(--ease)}@keyframes bs{from{transform:translateY(100%)}}.hero{padding-top:26px}.deck{height:400px}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition-duration:.01ms!important}}

.th{display:grid;place-items:center;background:color-mix(in srgb,var(--c) var(--phm),#0D1411)}.th svg{width:72%;height:72%}
.dd{position:relative}.dt{height:36px;border:1px solid var(--bd);border-radius:10px;background:var(--sf);padding:0 10px 0 13px;display:flex;gap:8px;align-items:center;white-space:nowrap;font-weight:500;transition:border-color .3s var(--ease),box-shadow .3s var(--ease)}
.dt:hover{border-color:var(--g)}.dd.on .dt{border-color:var(--g);box-shadow:0 0 0 3px var(--gl)}.dt .ic{width:16px;height:16px;color:var(--tx2);transition:transform .4s var(--ease)}.dd.on .dt .ic{transform:rotate(180deg)}
.dm{position:absolute;top:42px;left:0;min-width:100%;z-index:40;background:var(--sf);border:1px solid var(--bd);border-radius:14px;box-shadow:0 24px 44px -14px rgba(15,40,30,.28);padding:5px;list-style:none;white-space:nowrap;visibility:hidden;opacity:0;transform:translateY(-6px) scale(.98);transform-origin:top left;transition:opacity .25s var(--ease),transform .35s var(--ease),visibility .35s}
.dd.r .dm{left:auto;right:0;transform-origin:top right}.dd.on .dm{visibility:visible;opacity:1;transform:none}.dd.on{z-index:45}
.dm li{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:9px 11px;border-radius:9px;cursor:pointer;font-size:14px}.dm li:hover,.dm li:focus{background:var(--gp);outline:0}
.dm li .ic{width:15px;height:15px;color:var(--g);opacity:0}.dm li[aria-selected=true]{color:var(--g);font-weight:700}.dm li[aria-selected=true] .ic{opacity:1}
.qb .dd .dt{width:100%;height:40px;justify-content:space-between}.qb .dd .dm{width:100%}
dialog.qv,.dl,.sug,.cs{scrollbar-width:none;-ms-overflow-style:none}
dialog.qv::-webkit-scrollbar,.dl::-webkit-scrollbar,.sug::-webkit-scrollbar{display:none;width:0;height:0}
dialog.qv,.dl{overscroll-behavior:contain}

/* ===== Perbaikan v4: Poppins, tanpa scrollbar, responsif ===== */
html,body,*{scrollbar-width:none;-ms-overflow-style:none}
*::-webkit-scrollbar{display:none;width:0;height:0}
body,button,input,select,textarea{font-family:'Poppins',system-ui,sans-serif}
:root{padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
html::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:49;background:var(--bga);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
header{top:env(safe-area-inset-top,0px)}.ctl{top:calc(64px + env(safe-area-inset-top,0px))}
.hero>*,.spot>*,.qg>*,.qb>*,.hd>*{min-width:0}
.hero h1,.sub{overflow-wrap:anywhere}
.dc .in>div{min-width:0;flex:1}.dc .in b{display:block}
.dm{max-width:calc(100vw - 28px)}
dialog.qv .x{position:sticky;top:10px;margin:10px 10px -46px auto}
.qb{overflow-wrap:anywhere}
.ba{flex-wrap:wrap}.ba .btn{height:auto;min-height:42px;padding:9px 16px;text-align:center;line-height:1.25}
.sel,.tags{min-width:0}
@media(min-width:821px){dialog.qv{overflow:hidden}.qg{height:min(600px,88vh)}.qg .ph{min-height:0;height:100%}.qb{overflow-y:auto;min-height:0;overscroll-behavior:contain}dialog.qv .x{position:absolute;top:12px;right:12px;margin:0}}
@media(max-width:960px){.spot{grid-template-columns:1fr}.hero{gap:28px}}
@media(max-width:820px){.qg{grid-template-columns:1fr}.qg .ph{min-height:0;aspect-ratio:4/3.4}.qb h2{font-size:22px!important}}
@media(max-width:640px){
.dc{top:24px;width:min(300px,80%);margin-left:calc(min(300px,80%)/-2)}
.dc .in{flex-direction:column;align-items:flex-start}
.sub{font-size:15px}.cta .btn{flex:1 1 100%;justify-content:center}
.str{gap:10px 14px}.sp2{padding:20px}.sp2 .n{font-size:36px}.sr{padding:12px 10px}
.fb{flex-wrap:wrap;gap:8px}.sh{flex-wrap:wrap}
.ctl .sp{flex-wrap:wrap}
aside.dr{width:100%}}
@media(max-width:400px){
.logo{font-size:23px}.fav{width:38px;height:38px}.hr{gap:8px}.btn.jl{padding:0 12px}
.grid{gap:8px}.fg{grid-template-columns:1fr}.ct{width:94px}.cs{padding-inline:44px}
.bd h3{font-size:13px}.price{font-size:15px}.pill{padding:0 12px}}
@media(max-width:340px){.grid{grid-template-columns:1fr}}

/* ===== Katalog ===== */
#home[hidden],#kat[hidden]{display:none!important}
.hr{flex:none;gap:12px}.hd .sb{min-width:0}.hu,.btn.jl{white-space:nowrap}.btn.jl{flex:none}
.kb{display:inline-flex;align-items:center;align-self:center;gap:7px;line-height:1.5;color:var(--tx);font-weight:500;text-decoration:none;position:relative;white-space:nowrap;transition:color .3s var(--ease)}
.kb:focus-visible{outline:0}
.kb::after{content:"";position:absolute;left:0;right:0;bottom:-3px;height:2px;background:var(--g);transform:scaleX(0);transform-origin:left;transition:transform .45s var(--ease)}
.kb:hover::after,.kb.cur::after,.kb:focus-visible::after{transform:scaleX(1)}.kb:hover,.kb.cur{color:var(--g)}
.kat{padding-block:26px 10px}.crumb{font-size:13px;color:var(--tx2);margin-bottom:12px}.crumb a{color:var(--g);text-decoration:none;font-weight:600}
.ksub{color:var(--tx2);margin-top:6px;font-size:14px;max-width:56ch}
.ks{display:flex;gap:12px;align-items:center;flex-wrap:wrap}#kcnt{font-variant-numeric:tabular-nums;color:var(--tx2);font-size:13px;white-space:nowrap}
.kl{display:grid;grid-template-columns:250px minmax(0,1fr);gap:24px;align-items:start}
.kside{position:sticky;top:calc(84px + env(safe-area-inset-top,0px));background:var(--sf);border:1px solid var(--bd);border-radius:18px;padding:16px;display:grid;gap:18px}
.kside h4{font-size:12px;letter-spacing:.04em;text-transform:uppercase;color:var(--tx2);margin-bottom:8px;font-weight:600}
.kopt{display:flex;justify-content:space-between;align-items:center;gap:8px;width:100%;text-align:left;padding:8px 10px;border-radius:10px;font-size:14px;transition:.3s var(--ease)}
.kopt:hover{background:var(--gp)}.kopt.on{background:var(--gp);color:var(--g);font-weight:700}.kopt small{color:var(--tx2);font-weight:500}.kopt .ic{opacity:0;color:var(--g)}.kopt.on .ic{opacity:1}
.kp{display:flex;gap:8px;align-items:center}.kp input{height:38px;width:100%;min-width:0;border:1px solid var(--bd);border-radius:10px;padding:0 10px;background:var(--bg);font-size:13px}
.kp input:focus{outline:0;border-color:var(--g);box-shadow:0 0 0 3px var(--gl)}
.kpr{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}.kpr .pill{height:32px;font-size:12px;padding:0 11px}
.kchips{display:flex;gap:8px;flex-wrap:wrap}.kchips:not(:empty){margin-bottom:14px}
.kchip{display:inline-flex;gap:6px;align-items:center;height:32px;padding:0 10px 0 12px;border-radius:99px;background:var(--gp);color:var(--g);font-size:12px;font-weight:600}.kchip .ic{width:14px;height:14px}
.kfb{display:none}
@media(min-width:961px){.kg{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.kl{grid-template-columns:1fr}.kside{position:static;display:none}.kside.open{display:grid}.kfb{display:inline-flex;align-items:center}.kfb.on{background:var(--gb);border-color:var(--gb);color:#fff}}
@media(max-width:820px){.hr{gap:10px}}
@media(max-width:640px){.kb{width:42px;height:42px;justify-content:center;border:1px solid var(--bd);background:var(--sf);border-radius:50%}.kb::after{display:none}.kb.cur{border-color:var(--g)}.kb span{display:none}.ks{width:100%;justify-content:space-between}}
@media(max-width:400px){.kb{width:38px;height:38px}}

/* ===== Interaksi & kehalusan ===== */
header{transition:box-shadow .4s var(--ease)}header.sc{box-shadow:0 12px 30px -20px rgba(0,0,0,.55)}
.rv{opacity:0;transform:translateY(22px);transition:opacity .8s var(--ease),transform .8s var(--ease)}.rv.in2{opacity:1;transform:none}
.vin{animation:vin .55s var(--ease) both}@keyframes vin{from{opacity:0;transform:translateY(14px)}}
.card:hover{transform:perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg)) translateY(-4px);transition:box-shadow .4s var(--ease),transform .15s ease-out}
.btn,.pill,.kopt{position:relative;overflow:hidden}
.rpl{position:absolute;border-radius:50%;background:currentColor;opacity:.18;transform:scale(0);pointer-events:none;animation:rpl .6s var(--ease) forwards}@keyframes rpl{to{transform:scale(1);opacity:0}}
.hb{position:absolute;left:50%;top:50%;width:6px;height:6px;margin:-3px;border-radius:50%;background:var(--rd);pointer-events:none;animation:bst .6s var(--ease) forwards}@keyframes bst{to{transform:translate(var(--dx),var(--dy)) scale(.2);opacity:0}}
.hero{position:relative}.hero>*{position:relative}
.hero::before{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .6s;background:radial-gradient(380px circle at var(--mx,70%) var(--my,30%),color-mix(in srgb,var(--g) 16%,transparent),transparent 65%)}.hero.hv::before{opacity:1}
.bt{position:fixed;right:16px;bottom:calc(16px + env(safe-area-inset-bottom,0px));width:44px;height:44px;border-radius:50%;background:var(--gb);color:#fff;display:grid;place-items:center;z-index:55;box-shadow:var(--sh);opacity:0;transform:translateY(16px) scale(.9);pointer-events:none;transition:opacity .35s var(--ease),transform .45s var(--ease),background .3s}
.bt.on{opacity:1;transform:none;pointer-events:auto}.bt:hover{background:var(--gd)}
.ar{transition:opacity .3s,transform .3s var(--ease)}.ar:hover{transform:scale(1.08)}.ar.off{opacity:0;pointer-events:none;transform:scale(.8)}
.sug.on{animation:sgi .25s var(--ease)}@keyframes sgi{from{opacity:0;transform:translateY(-6px)}}
.pill:active,.ct:active,.kopt:active{transform:scale(.96)}
dialog.qv.out{animation:mx .22s var(--ease) forwards}@keyframes mx{to{opacity:0;transform:translateY(18px) scale(.98)}}
::view-transition-old(root),::view-transition-new(root){animation:none;mix-blend-mode:normal}
::view-transition-old(root){z-index:1}::view-transition-new(root){z-index:2}
</style></head><body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
<symbol id="i-s" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></symbol>
<symbol id="i-h" viewBox="0 0 24 24"><path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/></symbol>
<symbol id="i-p" viewBox="0 0 24 24"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></symbol>
<symbol id="i-c" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/></symbol>
<symbol id="i-v" viewBox="0 0 24 24"><path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/></symbol>
<symbol id="i-pl" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-dn" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
<symbol id="i-su" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
<symbol id="i-mo" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></symbol>
<symbol id="i-g" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></symbol><symbol id="i-up" viewBox="0 0 24 24"><path d="m6 15 6-6 6 6"/></symbol><symbol id="i-k" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
<symbol id="i-l" viewBox="0 0 24 24"><path d="m15 6-6 6 6 6"/></symbol>
<symbol id="i-r" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
<symbol id="k-semua" viewBox="0 0 32 32"><g fill="none"><path fill="#f9c23c" d="M28.61 30H16.43c-.78 0-1.42-.632-1.42-1.424V15.424c0-.782.63-1.424 1.42-1.424h12.18c.78 0 1.42.632 1.42 1.424v13.162A1.42 1.42 0 0 1 28.61 30"/><path fill="#ff6723" d="M17.563 16.031a.5.5 0 0 1 .5.5v2.684c0 2.035 1.94 3.8 4.484 3.8c2.553 0 4.484-1.764 4.484-3.8V16.53a.5.5 0 0 1 1 0v2.684c0 2.721-2.522 4.8-5.484 4.8c-2.95 0-5.485-2.078-5.485-4.8V16.53a.5.5 0 0 1 .5-.5"/><path fill="#00a6ed" d="M18.13 27.966H3.73c-.95 0-1.73-.77-1.73-1.73V9.726c0-.95.77-1.73 1.73-1.73h14.4c.95 0 1.73.77 1.73 1.73v16.52c0 .95-.77 1.72-1.73 1.72"/><path fill="#0074ba" d="M11.016 2C7.746 2 5 4.375 5 7.425V10.5a.5.5 0 0 0 1 0V7.425C6 5.031 8.189 3 11.016 3s5.015 2.031 5.015 4.425V10.5a.5.5 0 0 0 1 0V7.425c0-3.05-2.746-5.425-6.015-5.425M2 14.69h17.86v2.33H2zm0 4.49h17.86v2.33H2zm17.86 4.49H2V26h17.86z"/></g></symbol>
<symbol id="k-pria" viewBox="0 0 32 32"><g fill="none"><path fill="#86d72f" d="m29.696 12.33l-4.99-2.88c-.5-.29-1.07-.44-1.65-.44H8.936c-.317 0-.632.045-.934.133C6 9.73 4.09 11.295 2.296 12.33a.6.6 0 0 0-.22.81l2.79 4.83a.6.6 0 0 0 .81.22L8 16.848v12.398c0 .42.34.75.75.75h14.496c.42 0 .75-.34.75-.75v-12.39l2.3 1.334c.29.16.65.07.81-.22l2.79-4.83c.19-.28.09-.64-.2-.81"/><path fill="#44911b" d="M11.484 9.01v.116c0 2.432 2.028 4.41 4.522 4.41s4.523-1.978 4.523-4.41V9.01z"/><path fill="#c3ef3c" d="M24 16H8v3h16z"/><path fill="#00d26a" d="M12.008 9.01c0 2.198 1.794 3.98 3.992 3.98s4-1.782 4-3.98h1.008c0 2.75-2.258 4.98-5.008 4.98s-5.008-2.23-5.008-4.98z"/></g></symbol>
<symbol id="k-wanita" viewBox="0 0 32 32"><g fill="none"><path fill="#46a4fb" d="M12.929 5V2.58a.58.58 0 0 0-.58-.58h-.64a.58.58 0 0 0-.58.58V5a1.07 1.07 0 0 0-1 1.33l1.25 4.673v1.014h.002L4.228 26.91c-.67 1.37.213 3.09 1.755 3.09c.88 0 1.15-.272 1.411-.534c.241-.241.473-.474 1.167-.474c.73 0 .978.247 1.228.497c.246.244.494.492 1.202.511c.854 0 1.194-.295 1.505-.566c.263-.23.507-.442 1.026-.442c.537 0 .804.226 1.084.464c.307.26.63.535 1.343.544h.034c.716-.009 1.042-.283 1.35-.544c.283-.238.55-.464 1.09-.464c.523 0 .768.212 1.033.442c.313.27.654.566 1.513.566c.712-.02.962-.267 1.209-.511c.252-.25.5-.497 1.235-.497c.698 0 .93.233 1.173.474c.262.262.535.534 1.42.534c1.55 0 2.439-1.72 1.765-3.09l-6.954-14.893v-1.014l1.24-4.673A1.076 1.076 0 0 0 21.039 5V2.58a.58.58 0 0 0-.58-.58h-.64a.58.58 0 0 0-.58.58V5h-.02c-1.71.02-3.08 1.21-3.13 2.71c-.04-1.49-1.41-2.68-3.11-2.71z"/><path fill="#6b438b" d="M20.819 11h-9.44v1h9.44z"/></g></symbol>
<symbol id="k-sepatu" viewBox="0 0 32 32"><g fill="none"><path fill="#635994" d="M18.5 11.41L14.79 7.7l.43-.43c1.51-1.51 4.08-.9 4.75 1.12l1.71 4.5z"/><path fill="#9b9b9b" d="m26.32 23.53l-5.05-11.79c-.26-.61-.17-.7-.64-1.17l-.52-.52c-.41-.41-1.08-.41-1.49 0s-1.08.41-1.49 0L12.7 5.61c-.41-.41-.41-1.08 0-1.49s.41-1.08 0-1.49l-.02-.02c-.82-.82-2.16-.82-2.98 0L2.35 9.97c-.45.45-.45 1.18 0 1.63l20.82 17.24c.45.45 4.67.86 5.12.41l.82-.56c3.09-2.72-2.04-3.42-2.79-5.16"/><path fill="#e6e6e6" fill-rule="evenodd" d="M18.74 14.1c-.19-.19-.31-.45-.31-.74c0-.58.47-1.05 1.05-1.05h2.44a1.05 1.05 0 1 1 0 2.1h-2.44c-.28 0-.55-.12-.74-.31m1.59 3.34c-.19-.19-.31-.45-.31-.74c0-.58.47-1.05 1.05-1.05h2.44a1.05 1.05 0 1 1 0 2.1h-2.44c-.28 0-.55-.12-.74-.31m1.01 2.79c0 .29.12.55.31.74s.45.3.74.31h2.44a1.05 1.05 0 1 0 0-2.1h-2.44c-.58 0-1.05.47-1.05 1.05" clip-rule="evenodd"/><path fill="#635994" d="m7.34 4.97l5.01 5.11a6.48 6.48 0 0 1 1.84 4.53l-.01 2.93L4.2 8.07z"/><path fill="#bebebe" d="M26.2 29.8s-4-.4-8.93-3.73C12.94 23.16 2.35 11.6 2.35 11.6c-.46-.46-.46-1.21 0-1.67l2.91-2.91s9.05 8.56 10.46 12.95c2.54 7.96 13.52 8.69 13.52 8.69l-.7.7c-.46.46-1.09.64-2.34.44"/></g></symbol>
<symbol id="k-tas" viewBox="0 0 32 32"><g fill="none"><path fill="#f3ad61" d="M25.656 10.36h-19.3c-1.49 0-2.74 1.13-2.9 2.61l-.921 8.766S3.758 22.8 5.926 22.8h20.17c2.157 0 3.393-1.047 3.393-1.047l-.923-8.783a2.94 2.94 0 0 0-2.91-2.61"/><path fill="#6d4534" d="m2.526 21.75l-.51 4.83a2.917 2.917 0 0 0 2.9 3.22h22.17c1.73 0 3.08-1.5 2.9-3.22l-.51-4.83m-4.57-8.97h-.15v-1.99c0-4.84-3.94-8.79-8.79-8.79s-8.78 3.94-8.78 8.79v1.99h-.16c-.61 0-1.1.49-1.1 1.1v1.81c0 .61.49 1.1 1.1 1.1h1.81c.61 0 1.1-.49 1.1-1.1v-1.81c0-.61-.49-1.1-1.1-1.1h-.15v-1.99c0-4.02 3.27-7.29 7.29-7.29s7.29 3.27 7.29 7.29v1.99h-.16c-.61 0-1.1.49-1.1 1.1v1.81c0 .61.49 1.1 1.1 1.1h1.81c.61 0 1.1-.49 1.1-1.1v-1.81c-.01-.61-.5-1.1-1.11-1.1"/></g></symbol>
<symbol id="k-elektronik" viewBox="0 0 32 32"><g fill="none"><path fill="#9b9b9b" d="M26.37 26H5.63c-.35 0-.63.28-.63.63v2.74c0 .35.28.63.63.63h20.74c.35 0 .63-.28.63-.63v-2.74c0-.35-.28-.63-.63-.63"/><path fill="#bebebe" d="M8.173 23H9v.29c0 .39.32.71.712.71h12.567c.4 0 .721-.32.721-.71V23h.827c.653 0 1.173-.39 1.173-.88V17h-2v4H9v-4H7v5.12c0 .49.52.88 1.173.88M5.63 25h20.74c.35 0 .63.28.63.63v2.74c0 .35-.28.63-.63.63H5.63c-.35 0-.63-.28-.63-.63v-2.74c0-.35.28-.63.63-.63"/><path fill="#7167a4" d="M29 19H3c-.55 0-1-.45-1-1V3c0-.55.45-1 1-1h26c.55 0 1 .45 1 1v15c0 .55-.45 1-1 1"/><path fill="#26c9fc" d="M3 17.75V3.25c0-.14.11-.25.25-.25h25.5c.14 0 .25.11.25.25v14.5c0 .14-.11.25-.25.25H3.25c-.14 0-.25-.11-.25-.25"/><path fill="#9b9b9b" d="M7 19h2v1H7zm-.12 6.75h-.76c-.06 0-.12.06-.12.13v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75a.116.116 0 0 0-.11-.13m1.72 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c.01-.06-.05-.12-.12-.12m.98 0h.75c.07 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c0-.06-.05-.12-.12-.12m.97 0h.75c.07 0 .13.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c.01-.06-.05-.12-.12-.12m.98 0h.75c.07 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c0-.06-.06-.12-.12-.12m.97 0h.75c.07 0 .13.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c.01-.06-.05-.12-.12-.12m.98 0h.75c.07 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c0-.06-.06-.12-.12-.12m-19.76 1.5h.76c.06 0 .12.06.11.13v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.07.06-.13.12-.13m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c.01-.06-.05-.12-.12-.12m.98 0h.75c.07 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c0-.06-.05-.12-.12-.12m.98 0h5.9c.07 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-5.9c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m7.65 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c.01-.06-.05-.12-.12-.12m.98 0h.75c.07 0 .13.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12m2.48 0h-.75c-.07 0-.12.06-.12.12v.75c0 .07.06.12.12.12h.75c.07 0 .12-.06.12-.12v-.75c0-.06-.05-.12-.12-.12m.98 0h.75c.06 0 .12.06.12.12v.75c0 .06-.05.12-.12.12h-.75c-.06 0-.12-.05-.12-.12v-.75c0-.06.05-.12.12-.12M25 19h-2v1h2z"/></g></symbol>
<symbol id="k-hobi" viewBox="0 0 32 32"><g fill="none"><path fill="#000" d="m4.434 14.79l9.13-4.67L11.634 8c-7.2 0-7.2 6.79-7.2 6.79m22.696 0L18 10.12L19.93 8c7.2 0 7.2 6.79 7.2 6.79"/><path fill="#604f9e" d="M27.178 12.511C26.668 10.371 24.82 9 22.601 9H9.369c-2.209 0-4.067 1.371-4.577 3.511c0 0-3.638 11.655-2.609 15.208c.33 1.142 1.41 1.807 2.2 2.16a1.44 1.44 0 0 0 1.488-.207s4.632-3.966 5.002-4.246s.82-.426 1.28-.426h7.695c.46 0 .91.156 1.279.426l5.012 4.246c.42.343 1.126.367 1.489.207c.78-.342 1.859-1.018 2.199-2.16c.999-3.553-2.649-15.208-2.649-15.208"/><path fill="#fcd53f" d="M22.714 13.59a1 1 0 1 0 0-2a1 1 0 0 0 0 2"/><path fill="#86d72f" d="M22.714 18.11a1 1 0 1 0 0-2a1 1 0 0 0 0 2"/><path fill="#00a6ed" d="M20.454 15.85a1 1 0 1 0 0-2a1 1 0 0 0 0 2"/><path fill="#f8312f" d="M24.974 15.85a1 1 0 1 0 0-2a1 1 0 0 0 0 2"/><path fill="#a4aeeb" d="M9.674 17.04a2.15 2.15 0 1 0 0-4.3a2.15 2.15 0 0 0 0 4.3m10 5.82a2.15 2.15 0 1 0 0-4.3a2.15 2.15 0 0 0 0 4.3m-5.38-2.8h.4c.28 0 .55.19.58.47c.07.36-.21.68-.56.68h-.43a.58.58 0 0 0-.58.58v.43c0 .35-.32.63-.68.56c-.28-.05-.47-.32-.47-.6v-.4a.58.58 0 0 0-.58-.58h-.43c-.35 0-.63-.32-.56-.68c.05-.28.32-.47.6-.47h.4c.32 0 .58-.26.58-.58v-.43c0-.35.32-.63.68-.56c.28.05.47.32.47.6v.4c0 .32.26.58.58.58"/></g></symbol>
<symbol id="k-buku" viewBox="0 0 32 32"><g fill="none"><path fill="#00a6ed" d="M17.045 27.286H30V13a2 2 0 0 0-2-2H17.045z"/><path fill="#d3d3d3" d="M15.682 27.964H30v1.357H15.682z"/><path fill="#0074ba" d="M16.023 11A1.02 1.02 0 0 0 15 12.018v16.625h.682a.68.68 0 0 1 .682-.679h.681V11z"/><path fill="#0074ba" d="M16.023 27.286A1.02 1.02 0 0 0 15 28.304v.678A1.02 1.02 0 0 0 16.023 30h12.954c.446 0 .824-.283.965-.678H16.364a.68.68 0 0 1-.682-.68a.68.68 0 0 1 .682-.678H30v-.678z"/><path fill="#ca0b4a" d="M10.045 23.286H23V9a2 2 0 0 0-2-2H10.045z"/><path fill="#d3d3d3" d="M8.682 23.964H23v1.357H8.682z"/><path fill="#990838" d="M9.023 7A1.02 1.02 0 0 0 8 8.018v16.625h.682a.68.68 0 0 1 .682-.679h.681V7z"/><path fill="#990838" d="M9.023 23.286A1.02 1.02 0 0 0 8 24.304v.678A1.02 1.02 0 0 0 9.023 26h12.954c.446 0 .824-.283.965-.678H9.364a.68.68 0 0 1-.682-.68a.68.68 0 0 1 .682-.678H23v-.678z"/><path fill="#86d72f" d="M4.045 20.286H17V6a2 2 0 0 0-2-2H4.045z"/><path fill="#d3d3d3" d="M2.682 20.964H17v1.357H2.682z"/><path fill="#44911b" d="M3.023 4A1.02 1.02 0 0 0 2 5.018v16.625h.682a.68.68 0 0 1 .682-.679h.681V4z"/><path fill="#008463" d="M3.023 20.286A1.02 1.02 0 0 0 2 21.304v.678A1.02 1.02 0 0 0 3.023 23h12.954c.446 0 .824-.283.965-.678H3.364a.68.68 0 0 1-.682-.68a.68.68 0 0 1 .682-.678H17v-.678z"/></g></symbol>
<symbol id="k-rt" viewBox="0 0 32 32"><g fill="none"><path fill="#3f5fff" d="M3 25a1 1 0 0 1 1-1h19a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path fill="#1345b7" d="M5 17a1 1 0 0 0-1 1v5.5a1 1 0 0 0 1 1h17a1 1 0 0 0 1-1V18a1 1 0 0 0-1-1h-7.5a1 1 0 0 0-1 1a1 1 0 0 0-1-1zM3 29l1-1l1 1v.75a.25.25 0 0 1-.25.25h-1.5a.25.25 0 0 1-.25-.25zm20-1l-1 1v.75c0 .138.112.25.25.25h1.5a.25.25 0 0 0 .25-.25V29z"/><path fill="#5092ff" d="M3.75 20A1.75 1.75 0 0 0 2 21.75V28a1 1 0 0 0 1 1h1.5a1 1 0 0 0 1-1v-6.25A1.75 1.75 0 0 0 3.75 20m19.5 0a1.75 1.75 0 0 0-1.75 1.75V28a1 1 0 0 0 1 1H24a1 1 0 0 0 1-1v-6.25A1.75 1.75 0 0 0 23.25 20"/><path fill="#9b9b9b" d="M21.44 2.846c.5-.873 1.464-1.346 3.06-1.346s2.56.473 3.06 1.346c.233.41.339.867.39 1.312c.05.439.05.9.05 1.327V28.5h-1v-23c0-.444 0-.852-.044-1.228c-.043-.375-.124-.684-.265-.93c-.251-.44-.787-.842-2.191-.842s-1.94.402-2.19.842c-.142.246-.223.555-.266.93C22 4.648 22 5.056 22 5.5v1h-1V5.485c0-.427 0-.888.05-1.327c.051-.445.157-.903.39-1.312"/><path fill="#ffb02e" d="M21.5 6A3.5 3.5 0 0 1 25 9.5v3a.5.5 0 0 1-.5.5h-6a.5.5 0 0 1-.5-.5v-3A3.5 3.5 0 0 1 21.5 6m4 24h4c.5 0 .25-.7.25-.7c-.303-1.04-1.113-1.8-2.25-1.8s-1.947.76-2.25 1.8c0 0-.25.7.25.7"/></g></symbol>
<symbol id="k-branded" viewBox="0 0 32 32"><g fill="none"><path fill="#00a6ed" d="M24.21 7.9H7.79a.54.54 0 0 0-.42.21L2.15 15a.52.52 0 0 0 0 .67L15.59 29.9a.52.52 0 0 0 .76 0l13.44-14.23a.52.52 0 0 0 0-.67l-5.16-6.89a.54.54 0 0 0-.42-.21"/><path fill="#1c5cd7" d="M15.594 29.902c.156.166.333.176.402.16l.017-.097V13.996H2.91c-.2.266-.632.837-.754.996c-.152.2-.254.418 0 .688z"/><path fill="#0084ce" d="M15.996 7.9H7.79a.54.54 0 0 0-.42.21l-4.837 6.385c-.202.259-.406.712.501.712c3.37.002 6.156.009 8.106.009c1.046-1.566 2.724-4.077 4.856-7.316"/><path fill="#aeddff" d="m16 30.059l-4.86-14.83h9.72z"/><path fill="#26eafc" d="M24.047 7.9h-8.031v7.298h13.883a.6.6 0 0 0-.1-.197c-.094-.134-4.983-6.642-5.1-6.806s-.328-.295-.652-.295"/><path fill="#b4f6fc" d="m16 7.9l2.43 3.67l2.43 3.66h-9.72l2.43-3.66z"/></g></symbol>
</svg>
<div id="prog"></div>
<header><div class="wrap hd">
<a class="logo" href="#beranda">reloo.</a><span class="live"><i></i><span id="live">48</span> barang aktif di PCR</span>
<div class="sb"><svg class="ic"><use href="#i-s"/></svg><input id="q" type="search" placeholder="Cari jaket, kalkulator, sepatu…" autocomplete="off" aria-label="Cari barang"><div class="sug" id="sug"></div></div>
<div class="hr"><a class="kb" id="kbtn" href="#katalog" aria-label="Buka katalog"><svg class="ic"><use href="#i-g"/></svg><span>Katalog</span></a>
@guest<a class="hu" href="{{ route('login') }}">Masuk</a>@else<a class="hu" href="{{ auth()->user()->isAdminOperator() ? route('admin.dashboard') : route('profile.show') }}">Akun</a>@endguest
<button class="fav" id="th" type="button" aria-label="Ganti tema terang atau gelap"><svg class="ic"><use href="#i-mo"/></svg></button><button class="fav" id="favb" type="button" aria-label="Buka favorit"><svg class="ic"><use href="#i-h"/></svg><b id="fc"></b></button><a class="btn jl" href="{{ $listingUrl }}"><svg class="ic"><use href="#i-pl"/></svg><b class="jb">Jual<span> Barang</span></b></a></div>
</div></header>
<main id="top"><div id="home">
<div class="wrap hero">
<div><h1>Barang bekas kampus, <mark>masih bagus</mark>. Ketemu di gerbang.</h1>
<p class="sub">Jaket angkatan, kalkulator, sepatu, buku semester lalu. Dijual mahasiswa PCR, diambil langsung di kampus.</p>
<div class="cta"><a class="btn" href="#etalase">Jelajahi Barang</a><a class="btn o" href="{{ $listingUrl }}">Pasang Iklan Gratis</a></div>
<p class="act" id="act" aria-live="polite"></p>
<div class="str"><span><svg class="ic"><use href="#i-p"/></svg>COD area kampus</span><span><svg class="ic"><use href="#i-c"/></svg>Chat &amp; nego langsung</span><span><svg class="ic"><use href="#i-v"/></svg>Akun mahasiswa terverifikasi</span></div></div>
<div class="deck" id="deck" aria-label="Barang pilihan kampus"></div>
</div>
<section class="sec"><div class="wrap"><div class="sh"><h2>Jelajahi kategori</h2></div></div>
<div class="wrap"><div class="cat"><button class="ar l" id="al" aria-label="Geser kiri"><svg class="ic"><use href="#i-l"/></svg></button><div class="cs" id="cs"></div><button class="ar r" id="ar" aria-label="Geser kanan"><svg class="ic"><use href="#i-r"/></svg></button></div></div></section>
<section class="sec" id="etalase"><div class="wrap">
<div class="sh"><h2 id="gt">Baru diposting</h2><a class="btn o" href="#katalog">Lihat katalog lengkap</a></div>
<div class="ctl"><div id="pills" style="display:contents"></div>
<div id="loc"></div>
<div class="sp"><div id="sort" class="r"></div><span id="cnt"></span></div></div>
<div class="grid" id="grid"></div></div></section>
<section class="sec" id="titik"><div class="wrap"><div class="sh"><h2>Titik temu kampus PCR</h2></div>
<div class="spot"><div class="sl" id="sl"></div><div class="sp2" id="sp2" aria-live="polite"></div></div></div></section>
</div>
<section id="kat" hidden><div class="wrap kat">
<nav class="crumb" aria-label="Breadcrumb"><a href="#beranda">Beranda</a> / <span>Katalog</span></nav>
<div class="sh"><div><h2>Katalog barang kampus</h2><p class="ksub">Semua barang preloved mahasiswa PCR di satu tempat. Saring berdasarkan kategori, harga, kondisi, dan titik COD.</p></div>
<div class="ks"><button class="pill kfb" id="kfb" aria-expanded="false">Filter</button><span id="kcnt"></span><div id="ksort" class="r"></div></div></div>
<div class="kl"><aside class="kside" id="kside" aria-label="Filter katalog"></aside><div><div class="kchips" id="kchips"></div><div class="grid kg" id="kgrid"></div></div></div>
</div></section>
</main>
<footer><div class="wrap"><div class="fg">
<div><a class="logo" href="#top" style="margin:0">reloo.</a><p>Thrift &amp; preloved untuk mahasiswa Politeknik Caltex Riau.</p></div>
<div><h4>Kategori populer</h4><a class="lk" href="#etalase" data-c="pria">Pakaian pria</a><a class="lk" href="#etalase" data-c="sepatu">Sepatu</a><a class="lk" href="#etalase" data-c="elektronik">Elektronik</a><a class="lk" href="#etalase" data-c="buku">Buku kuliah</a></div>
<div><h4>Panduan COD aman</h4><a class="lk" href="#titik">Titik temu resmi</a><a class="lk" href="#titik">Cek barang sebelum bayar</a><a class="lk" href="{{ $feedbackUrl }}">Kirim masukan</a></div>
<div><h4>Bantuan</h4><a class="lk" href="{{ $listingUrl }}">Cara memasang iklan</a><a class="lk" href="{{ $accountHelpUrl }}">{{ $accountHelpLabel }}</a><a class="lk" href="{{ $feedbackUrl }}">Hubungi admin</a></div></div>
<div class="fb"><span>© {{ now()->year }} RELOO · Kampus PCR</span><a class="lk" href="#top" style="margin:0">Kembali ke atas ↑</a></div></div></footer>
<dialog class="qv" id="qv"></dialog><div id="ov"></div>
<aside class="dr" id="dr" aria-label="Favorit"><div class="dh"><h2 style="font-size:22px">Favorit</h2><button class="x" style="position:static" id="dx" aria-label="Tutup"><svg class="ic"><use href="#i-x"/></svg></button></div><div class="dl" id="dl"></div><div class="df"><span>Estimasi total</span><b class="price" id="tot" style="margin:0">Rp0</b></div></aside>
<button class="bt" id="bt" aria-label="Kembali ke atas"><svg class="ic"><use href="#i-up"/></svg></button>
<div id="toast" role="status"></div>
<script>
/* Foto produk berasal dari ProductImage; tanpa foto tampilkan ikon kategori. */
const IMG=@json($marketplaceImages);
const CATS=[["semua","Semua"],["pria","Pria"],["wanita","Wanita"],["sepatu","Sepatu"],["tas","Tas"],["elektronik","Elektronik"],["hobi","Hobi"],["buku","Buku"],["rt","Rumah tangga"],["branded","Branded"]];
const SP=@json($marketplaceSpots);
const P=@json($marketplaceProducts);
const AUTHENTICATED=@json(auth()->check());
const CSRF_TOKEN=@json(csrf_token());
function dd(h,o,v,cb){h.classList.add("dd");h.val=v;
h.innerHTML=`<button type="button" class="dt" aria-haspopup="listbox" aria-expanded="false"><span></span><svg class="ic"><use href="#i-dn"/></svg></button><ul class="dm" role="listbox">${o.map((x,i)=>`<li role="option" tabindex="-1" data-i="${i}">${esc(x[1])}<svg class="ic"><use href="#i-k"/></svg></li>`).join("")}</ul>`;
const b=h.firstChild,u=h.lastChild,L=[...u.children];
const set=x=>{h.val=x;const i=o.findIndex(y=>y[0]==x);b.firstChild.textContent=o[i][1];L.forEach((l,j)=>l.setAttribute("aria-selected",j==i))};
const cl=f=>{h.classList.remove("on");b.setAttribute("aria-expanded","false");if(f)b.focus()};
const op=()=>{document.querySelectorAll(".dd.on").forEach(d=>d!=h&&d.classList.remove("on"));h.classList.add("on");b.setAttribute("aria-expanded","true");(L.find(l=>l.getAttribute("aria-selected")=="true")||L[0]).focus()};
h.set=set;set(v);
b.onclick=()=>h.classList.contains("on")?cl():op();
b.onkeydown=e=>{if(e.key=="ArrowDown"||e.key=="ArrowUp"){e.preventDefault();op()}};
u.onclick=e=>{const l=e.target.closest("li");if(!l)return;const x=o[+l.dataset.i][0];set(x);cl(1);cb&&cb(x)};
u.onkeydown=e=>{const i=L.indexOf(document.activeElement);if(e.key=="ArrowDown"){e.preventDefault();L[Math.min(i+1,L.length-1)].focus()}else if(e.key=="ArrowUp"){e.preventDefault();L[Math.max(i-1,0)].focus()}else if(e.key=="Enter"||e.key==" "){e.preventDefault();document.activeElement.click()}else if(e.key=="Escape"){e.stopPropagation();cl(1)}else if(e.key=="Tab")cl()}}
document.addEventListener("click",e=>document.querySelectorAll(".dd.on").forEach(d=>{if(!d.contains(e.target))d.classList.remove("on")}));
const esc=value=>String(value??"").replace(/[&<>"']/g,char=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[char]));
const highlight=(text,query)=>{const safeText=esc(text),safeQuery=esc(query).replace(/[.*+?^${}()|[\]\\]/g,"\\$&");return safeText.replace(new RegExp("("+safeQuery+")","ig"),"<mark>$1</mark>")};const $=s=>document.querySelector(s),rp=n=>"Rp"+n.toLocaleString("id-ID"),by=id=>P.find(p=>Number(p.id)===Number(id));
let F=[];try{F=JSON.parse(localStorage.getItem("reloo_fav_v2")||"[]")}catch(e){}F=F.filter(id=>by(id));
const st={cat:"semua",loc:-1,nego:0,u100:0,c95:0,sort:"new",q:""};
const save=()=>{try{localStorage.setItem("reloo_fav_v2",JSON.stringify(F))}catch(e){}};
const toast=m=>{const t=$("#toast"),dl=document.querySelector("dialog[open]");(dl||document.body).appendChild(t);t.textContent=m;t.classList.add("on");clearTimeout(toast.h);toast.h=setTimeout(()=>t.classList.remove("on"),2200)};
const ph=(p,badge)=>`<div class="ph" style="--c:${p.bg}">${IMG[p.id]?`<img src="${esc(IMG[p.id])}" alt="${esc(p.t)}" loading="lazy" onerror="this.remove()">`:""}<div class="tg"><svg><use href="#k-${p.cat}"/></svg></div>${badge?`<span class="bdg">Bisa Nego</span>`:""}<span class="cn ${p.c<9?"w":""}"><i></i>${p.c>=9.5?"Mulus":p.c>=9?"Jarang dipakai":"Ada bekas pakai"} ${p.c}/10</span></div>`;
const ck=`<svg class="ic" style="color:var(--ok)"><use href="#i-k"/></svg>`;
/* ===== Etalase ===== */
function list(){let a=P.filter(p=>(st.cat=="semua"||p.cat==st.cat)&&(st.loc<0||p.loc==st.loc)&&(!st.nego||p.nego)&&(!st.u100||p.p<=100000)&&(!st.c95||p.c>=9.5)&&(!st.q||p.t.toLowerCase().includes(st.q)));
if(st.sort=="lo")a.sort((x,y)=>x.p-y.p);if(st.sort=="hi")a.sort((x,y)=>y.p-x.p);return a}
function render(){const a=list();$("#cnt").textContent=a.length+" barang";$("#gt").textContent=st.cat=="semua"?"Baru diposting":"Kategori "+CATS.find(c=>c[0]==st.cat)[1];
$("#grid").innerHTML=a.length?a.map((p,i)=>`<article class="card" data-id="${p.id}" style="animation-delay:${i*30}ms"><div class="pw">${ph(p,p.nego).replace('</div></div>','</div></div>')}<button class="fh ${F.includes(p.id)?"on":""}" type="button" data-f="${p.id}" aria-label="Simpan ke favorit"><svg class="ic"><use href="#i-h"/></svg></button><button class="qk" type="button" data-o="${p.id}">Intip &amp; Tawar</button></div><div class="bd"><h3><a href="${esc(p.url)}" style="color:inherit;text-decoration:none">${esc(p.t)}</a></h3><div class="price">${rp(p.p)}</div><div class="meta"><i>${p.c}/10</i> · ${esc(SP[p.loc].n.replace(" PCR",""))} · @${esc(p.s)}</div></div></article>`).join(""):`<div class="empty"><b>Belum ada barang yang cocok.</b><br>Longgarkan filter atau pilih titik lain.<br><button class="pill" type="button" data-reset style="margin-top:12px">Reset filter</button></div>`;
$("#cs").querySelectorAll(".ct").forEach(e=>e.classList.toggle("on",e.dataset.c==st.cat));
$("#pills").querySelectorAll(".pill").forEach(e=>e.classList.toggle("on",!!st[e.dataset.k]));$("#loc").set(st.loc);spot()}
$("#cs").innerHTML=CATS.map(c=>`<button class="ct" data-c="${c[0]}"><svg><use href="#k-${c[0]}"/></svg><br><span>${esc(c[1])}</span></button>`).join("");
$("#pills").innerHTML=[["all","Semua"],["nego","Bisa Nego"],["u100","Under Rp100rb"],["c95","Kondisi 9.5/10"]].map(x=>`<button class="pill" data-k="${x[0]}">${esc(x[1])}</button>`).join("");
$("#pills").onclick=e=>{const k=e.target.dataset.k;if(!k)return;if(k=="all")Object.assign(st,{nego:0,u100:0,c95:0,cat:"semua",loc:-1});else st[k]=st[k]?0:1;render()};
dd($("#loc"),[[-1,"Semua titik kampus"],...SP.slice(0,4).map((s,i)=>[i,s.n])],-1,v=>{st.loc=+v;render()});
dd($("#sort"),[["new","Terbaru"],["lo","Harga terendah"],["hi","Harga tertinggi"]],"new",v=>{st.sort=v;render()});
function goCat(c){st.cat=c;render();$("#etalase").scrollIntoView()}
document.querySelectorAll("footer [data-c]").forEach(a=>a.onclick=e=>{e.preventDefault();goCat(a.dataset.c)});
$("#grid").onclick=e=>{if(e.target.closest("a"))return;if(e.target.dataset.reset!==undefined){Object.assign(st,{nego:0,u100:0,c95:0,cat:"semua",loc:-1,q:""});$("#q").value="";render();return}const f=e.target.closest("[data-f]");if(f){e.stopPropagation();fav(+f.dataset.f,f);return}const c=e.target.closest(".card");if(c)openQV(+c.dataset.id)};
/* ===== Favorit ===== */
function fav(id,btn){const on=F.includes(id);F=on?F.filter(x=>x!=id):[...F,id];save();if(btn){btn.classList.toggle("on",!on);btn.classList.add("pop");setTimeout(()=>btn.classList.remove("pop"),250)}toast(on?"Dihapus dari favorit":"Disimpan ke favorit");badge();drawer()}
function badge(){$("#fc").textContent=F.length||""}
function drawer(){$("#dl").innerHTML=F.length?F.map(id=>{const p=by(id);return`<div class="wi" style="--c:${p.bg}"><span class="th"><svg><use href="#k-${p.cat}"/></svg></span><div><b>${esc(p.t)}</b><span class="price" style="font-size:16px">${rp(p.p)}</span><div class="a"><button data-v="${id}">Lihat detail</button><button data-d="${id}">Hapus</button></div></div></div>`}).join(""):`<p style="color:var(--tx2);padding:20px">Belum ada favorit. Tekan ikon hati pada barang yang kamu taksir.</p>`;
$("#tot").textContent=rp(F.reduce((s,i)=>s+by(i).p,0))}
const dr=o=>{$("#dr").inert=!o;$("#dr").classList.toggle("on",o);$("#ov").classList.toggle("on",o)};
$("#favb").onclick=()=>dr(true);$("#dx").onclick=$("#ov").onclick=()=>dr(false);
$("#dl").onclick=e=>{const v=e.target.dataset.v,d=e.target.dataset.d;if(v){dr(false);openQV(+v)}if(d){F=F.filter(x=>x!=d);save();badge();drawer();render()}};
/* ===== Quick view + tawar ===== */
function openQV(id){const p=by(id),q=$("#qv");document.body.appendChild($("#toast"));
const chatAction=AUTHENTICATED?`<form method="POST" action="${esc(p.chatUrl)}" style="flex:1"><input type="hidden" name="_token" value="${esc(CSRF_TOKEN)}"><button class="btn o" type="submit" style="width:100%;justify-content:center">Chat penjual</button></form>`:`<a class="btn o" href="${esc(p.url)}">Masuk untuk tawar / chat</a>`;
q.innerHTML=`<button class="x" id="qx" type="button" aria-label="Tutup"><svg class="ic"><use href="#i-x"/></svg></button><div class="qg">${ph(p,p.nego)}<div class="qb"><h2 style="font-size:26px"><a href="${esc(p.url)}" style="color:inherit;text-decoration:none">${esc(p.t)}</a></h2><div class="price" style="font-size:30px;margin:0">${rp(p.p)}</div><div class="tags"><span>Kondisi ${p.c}/10</span><span>${p.c>=9.5?"No minus":"Minus tipis"}</span><span>Diposting ${p.ago} lalu</span></div>
<div class="sel"><i>${p.s[0].toUpperCase()}</i><div><b>@${esc(p.s)}</b> ${ck}<br><small style="color:var(--tx2)">Mahasiswa PCR · terverifikasi</small></div></div>
<div style="font-size:13px;color:var(--tx2);display:grid;gap:4px">Titik temu COD<div id="ql"></div></div>
<div class="tw"><b style="font-size:14px">Ingin bertanya atau menawar?</b><p style="margin-top:6px;color:var(--tx2)">Hubungi penjual lewat chat untuk menyepakati harga dan titik COD.</p><a class="lk" href="${esc(p.url)}">Lihat detail produk</a></div>
<div class="ba">${chatAction}<a class="btn" href="${esc(p.buyUrl)}">Beli COD</a></div></div></div>`;
q.showModal();dd($("#ql"),SP.map((s,i)=>[i,s.n]),p.loc);q.oncancel=e=>{const d=q.querySelector(".dd.on");if(d){e.preventDefault();d.classList.remove("on")}};$("#qx").onclick=()=>q.close();
}
$("#qv").onclick=e=>{if(e.target.id=="qv")e.target.close()};
/* ===== Hero deck ===== */
let ord=P.slice(0,3).map(p=>p.id);
function deck(){const d=$("#deck");d.innerHTML=ord.map((id,k)=>{const p=by(id);return`<div class="dc ${k?"":"f"}" data-k="${k}" tabindex="0" role="button" aria-label="${esc(p.t)}" style="--c:${p.bg}">${ph(p,p.nego)}<div class="in"><div><b>${esc(p.t)}</b><small>${esc(SP[p.loc].n)} · @${esc(p.s)}</small></div><span class="pt">${rp(p.p)}</span></div></div>`}).join("");pos()}
function pos(mx=0,my=0){const dk=$("#deck"),S=Math.min(40,(dk.clientWidth||360)*.07),f=dk.querySelector(".dc");if(f)dk.style.height=(f.offsetHeight+60)+"px";document.querySelectorAll(".dc").forEach(c=>{const k=+c.dataset.k;c.style.zIndex=3-k;c.style.transform=`translate(${k*S+mx*6}px,${k*-S/2}px) rotate(${k*4-2+(k?0:mx*2)}deg) rotateX(${my*-5}deg) rotateY(${k?0:mx*7}deg) scale(${1-k*.05})`})}
$("#deck").onclick=e=>{const c=e.target.closest(".dc");if(!c)return;const k=+c.dataset.k;if(k==0)return openQV(ord[0]);ord=[ord[k],...ord.filter((_,i)=>i!=k)];deck()};
$("#deck").onkeydown=e=>{if(e.key!=="Enter"&&e.key!==" ")return;const c=e.target.closest(".dc");if(!c)return;e.preventDefault();c.click()};
$("#deck").onmousemove=e=>{const r=e.currentTarget.getBoundingClientRect();pos((e.clientX-r.left)/r.width-.5,(e.clientY-r.top)/r.height-.5)};
$("#deck").onmouseleave=()=>pos();addEventListener("resize",()=>pos());
$("#deck").onkeydown=e=>{if(e.key=="Enter"||e.key==" "){e.preventDefault();e.target.click()}};
/* ===== Spot explorer ===== */
let sa=0;
$("#sl").innerHTML=SP.map((s,i)=>`<button class="sr" data-i="${i}"><em>${i+1}</em><span><b>${esc(s.n)}</b><small>${esc(s.r.split(",")[0])}</small></span></button>`).join("");
function spot(){document.querySelectorAll(".sr").forEach(b=>b.classList.toggle("on",+b.dataset.i==sa));const s=SP[sa],n=P.filter(p=>p.loc==sa).length;
$("#sp2").innerHTML=`<h3>${esc(s.n)}</h3><div class="n">${n}<small style="font:500 14px 'Poppins';color:var(--tx2)"> barang tersedia di sini</small></div><p>${esc(s.r)}</p><ul><li><svg class="ic"><use href="#i-v"/></svg>${esc(s.t)}</li></ul>${sa<4?`<button class="btn" id="sg">Lihat barang di titik ini</button>`:`<button class="btn o" id="sg">Lihat semua barang</button>`}`;
$("#sg").onclick=()=>{st.loc=sa<4?sa:-1;render();$("#etalase").scrollIntoView()}}
$("#sl").onclick=e=>{const b=e.target.closest(".sr");if(b){sa=+b.dataset.i;spot()}};$("#sl").onmouseover=e=>{const b=e.target.closest(".sr");if(b&&+b.dataset.i!=sa){sa=+b.dataset.i;spot()}};
/* ===== Kategori: drag, panah ===== */
const cs=$("#cs");let dn=0,x0,s0,mv=0;
cs.onpointerdown=e=>{dn=1;mv=0;x0=e.clientX;s0=cs.scrollLeft};
addEventListener("pointermove",e=>{if(!dn)return;const d=e.clientX-x0;if(Math.abs(d)>5){mv=1;cs.classList.add("dr")}cs.scrollLeft=s0-d});
addEventListener("pointerup",()=>{dn=0;cs.classList.remove("dr")});
cs.onclick=e=>{if(mv){mv=0;return}const c=e.target.closest(".ct");if(c)goCat(c.dataset.c)};
$("#al").onclick=()=>cs.scrollBy({left:-320,behavior:"smooth"});$("#ar").onclick=()=>cs.scrollBy({left:320,behavior:"smooth"});
/* ===== Search + autocomplete ===== */
const q=$("#q"),sg=$("#sug");let H=[];try{H=JSON.parse(localStorage.getItem("reloo_h")||"[]")}catch(e){}
function sug(){const v=q.value.trim().toLowerCase();
if(!v){sg.innerHTML=H.length?`<small>Pencarian terakhir</small>`+H.map(h=>`<button data-h="${esc(h)}"><svg class="ic" style="color:var(--tx2)"><use href="#i-s"/></svg>${esc(h)}</button>`).join(""):"";sg.classList.toggle("on",!!H.length);return}
const r=P.filter(p=>p.t.toLowerCase().includes(v)).slice(0,5);
sg.innerHTML=r.length?r.map(p=>`<button data-s="${p.id}"><span class="th" style="--c:${p.bg}"><svg><use href="#k-${p.cat}"/></svg></span><div>${highlight(p.t,v)}<span>${p.cat} · ${rp(p.p)}</span></div></button>`).join(""):`<small>Tidak ada hasil untuk "${esc(v)}"</small>`;sg.classList.add("on")}
q.oninput=()=>{sug();st.q=q.value.trim().toLowerCase();render()};q.onfocus=sug;
q.onkeydown=e=>{if(e.key=="ArrowDown"){const b=sg.querySelector("button");if(b){e.preventDefault();b.focus()}}if(e.key=="Enter"&&q.value.trim()){H=[q.value.trim(),...H.filter(h=>h!=q.value.trim())].slice(0,4);try{localStorage.setItem("reloo_h",JSON.stringify(H))}catch(x){}sg.classList.remove("on");$("#etalase").scrollIntoView()}if(e.key=="Escape")sg.classList.remove("on")};
sg.onkeydown=e=>{const bs=[...sg.querySelectorAll("button")],i=bs.indexOf(document.activeElement);if(e.key=="ArrowDown"){e.preventDefault();bs[Math.min(i+1,bs.length-1)]?.focus()}if(e.key=="ArrowUp"){e.preventDefault();i<=0?q.focus():bs[i-1].focus()}if(e.key=="Escape"){sg.classList.remove("on");q.focus()}};
sg.onclick=e=>{const b=e.target.closest("button");if(!b)return;sg.classList.remove("on");if(b.dataset.s){openQV(+b.dataset.s)}else{q.value=b.dataset.h;q.oninput()}};
document.addEventListener("click",e=>{if(!e.target.closest(".sb"))sg.classList.remove("on")});
/* ===== Katalog ===== */
const ks={cat:"semua",loc:-1,nego:0,c:0,min:0,max:0,sort:"new"};
const KP=[["Semua",0,0],["< Rp100rb",0,100000],["Rp100–250rb",100000,250000],["> Rp250rb",250000,0]];
function klist(){let a=P.filter(p=>(ks.cat=="semua"||p.cat==ks.cat)&&(ks.loc<0||p.loc==ks.loc)&&(!ks.nego||p.nego)&&p.c>=ks.c&&(!ks.min||p.p>=ks.min)&&(!ks.max||p.p<=ks.max)&&(!st.q||p.t.toLowerCase().includes(st.q)));
if(ks.sort=="lo")a.sort((x,y)=>x.p-y.p);if(ks.sort=="hi")a.sort((x,y)=>y.p-x.p);if(ks.sort=="c")a.sort((x,y)=>y.c-x.c||x.id-y.id);return a}
$("#kside").innerHTML=`<div><h4>Kategori</h4>${CATS.map(c=>`<button class="kopt" data-kc="${c[0]}"><span>${esc(c[1])}</span><small>${c[0]=="semua"?P.length:P.filter(p=>p.cat==c[0]).length}</small></button>`).join("")}</div>
<div><h4>Rentang harga</h4><div class="kp"><input id="kmin" type="number" inputmode="numeric" min="0" placeholder="Min" aria-label="Harga minimum"><span>–</span><input id="kmax" type="number" inputmode="numeric" min="0" placeholder="Maks" aria-label="Harga maksimum"></div><div class="kpr">${KP.map((x,i)=>`<button class="pill" data-kp="${i}">${x[0]}</button>`).join("")}</div></div>
<div><h4>Kondisi</h4>${[["Semua",0],["9/10 ke atas",9],["9.5/10 (mulus)",9.5]].map(x=>`<button class="kopt" data-kk="${esc(x[1])}"><span>${x[0]}</span></button>`).join("")}</div>
<div><h4>Titik COD</h4><button class="kopt" data-kl="-1"><span>Semua titik</span></button>${SP.slice(0,4).map((x,i)=>`<button class="kopt" data-kl="${i}"><span>${esc(x.n)}</span><small>${P.filter(p=>p.loc==i).length}</small></button>`).join("")}</div>
<div><button class="kopt" data-kn="1"><span>Hanya yang bisa nego</span>${ck}</button></div>
<button class="btn o" id="kreset" style="width:100%;justify-content:center">Reset filter</button>`;
dd($("#ksort"),[["new","Terbaru"],["lo","Harga terendah"],["hi","Harga tertinggi"],["c","Kondisi terbaik"]],"new",v=>{ks.sort=v;renderK()});
function kreset(){Object.assign(ks,{cat:"semua",loc:-1,nego:0,c:0,min:0,max:0});st.q="";$("#q").value="";$("#kmin").value="";$("#kmax").value=""}
function renderK(){if($("#kat").hidden)return;const a=klist();$("#kcnt").textContent=a.length+" barang";
$("#kgrid").innerHTML=a.length?a.map((p,i)=>`<article class="card" data-id="${p.id}" style="animation-delay:${i*30}ms"><div class="pw">${ph(p,p.nego)}<button class="fh ${F.includes(p.id)?"on":""}" type="button" data-f="${p.id}" aria-label="Simpan ke favorit"><svg class="ic"><use href="#i-h"/></svg></button><button class="qk" type="button" data-o="${p.id}">Intip &amp; Tawar</button></div><div class="bd"><h3><a href="${esc(p.url)}" style="color:inherit;text-decoration:none">${esc(p.t)}</a></h3><div class="price">${rp(p.p)}</div><div class="meta"><i>${p.c}/10</i> · ${esc(SP[p.loc].n.replace(" PCR",""))} · @${esc(p.s)}</div></div></article>`).join(""):`<div class="empty"><b>Belum ada barang yang cocok.</b><br>Longgarkan filter atau coba kata kunci lain.<br><button class="pill" type="button" data-reset style="margin-top:12px">Reset filter</button></div>`;
const on=(q,fn)=>$("#kside").querySelectorAll(q).forEach(b=>b.classList.toggle("on",fn(b)));
on("[data-kc]",b=>b.dataset.kc==ks.cat);on("[data-kk]",b=>+b.dataset.kk==ks.c);on("[data-kl]",b=>+b.dataset.kl==ks.loc);on("[data-kn]",()=>!!ks.nego);on("[data-kp]",b=>{const x=KP[b.dataset.kp];return x[1]==ks.min&&x[2]==ks.max});
$("#ksort").set(ks.sort);
const ch=[];if(ks.cat!="semua")ch.push(["cat","Kategori: "+CATS.find(c=>c[0]==ks.cat)[1]]);if(st.q)ch.push(["q","Cari: "+st.q.replace(/</g,"&lt;")]);if(ks.loc>=0)ch.push(["loc",SP[ks.loc].n]);if(ks.nego)ch.push(["nego","Bisa nego"]);if(ks.c)ch.push(["c","Kondisi "+ks.c+"/10 ke atas"]);if(ks.min||ks.max)ch.push(["pr",(ks.min?rp(ks.min):"Rp0")+" – "+(ks.max?rp(ks.max):"tanpa batas")]);
$("#kchips").innerHTML=ch.map(c=>`<button class="kchip" data-x="${c[0]}" aria-label="Hapus filter">${esc(c[1])}<svg class="ic"><use href="#i-x"/></svg></button>`).join("")}
$("#kside").onclick=e=>{const b=e.target.closest("button");if(!b)return;const d=b.dataset;
if(d.kc)ks.cat=d.kc;if(d.kk!==undefined)ks.c=+d.kk;if(d.kl!==undefined)ks.loc=+d.kl;if(d.kn)ks.nego=ks.nego?0:1;
if(d.kp!==undefined){ks.min=KP[d.kp][1];ks.max=KP[d.kp][2];$("#kmin").value=ks.min||"";$("#kmax").value=ks.max||""}
if(b.id=="kreset")kreset();renderK()};
$("#kmin").oninput=()=>{ks.min=+$("#kmin").value||0;renderK()};$("#kmax").oninput=()=>{ks.max=+$("#kmax").value||0;renderK()};
$("#kchips").onclick=e=>{const x=e.target.closest("[data-x]");if(!x)return;const k=x.dataset.x;
if(k=="cat")ks.cat="semua";if(k=="q"){st.q="";$("#q").value=""}if(k=="loc")ks.loc=-1;if(k=="nego")ks.nego=0;if(k=="c")ks.c=0;if(k=="pr"){ks.min=ks.max=0;$("#kmin").value="";$("#kmax").value=""}renderK()};
$("#kgrid").onclick=e=>{if(e.target.closest("a"))return;if(e.target.dataset.reset!==undefined){kreset();renderK();return}const f=e.target.closest("[data-f]");if(f){e.stopPropagation();fav(+f.dataset.f,f);return}const c=e.target.closest(".card");if(c)openQV(+c.dataset.id)};
$("#kfb").onclick=()=>{const o=$("#kside").classList.toggle("open");$("#kfb").classList.toggle("on",o);$("#kfb").setAttribute("aria-expanded",o)};
document.querySelectorAll("footer [data-c]").forEach(a=>{const o=a.onclick;a.onclick=e=>{if(!$("#kat").hidden){e.preventDefault();ks.cat=a.dataset.c;renderK();scrollTo({top:0,behavior:"instant"})}else o(e)}});
const _r=render;render=function(){_r();renderK()};
function route(){const k=location.hash=="#katalog";$("#home").hidden=k;$("#kat").hidden=!k;$("#kbtn").classList.toggle("cur",k);document.title=k?"Katalog — reloo. Thrift & preloved Kampus PCR":"reloo. — Thrift & preloved Kampus PCR";
if(k){renderK();scrollTo({top:0,behavior:"instant"})}else{pos();const id=location.hash.slice(1),t=id&&id!="beranda"?document.getElementById(id):null;t?t.scrollIntoView():scrollTo({top:0,behavior:"instant"})}}
addEventListener("hashchange",route);
/* ===== Progress ===== */
const pg=$("#prog");addEventListener("scroll",()=>{pg.style.transform=`scaleX(${scrollY/Math.max(1,document.documentElement.scrollHeight-innerHeight)})`},{passive:true});
$("#live").textContent=P.length;
const act=()=>{$("#act").innerHTML="<i></i>"+P.length+" barang preloved tersedia di Kampus PCR"};act();
const thI=()=>$("#th use").setAttribute("href",document.documentElement.dataset.theme=="dark"?"#i-su":"#i-mo");
try{const t=localStorage.getItem("reloo_t");if(t=="light"||t=="dark")document.documentElement.dataset.theme=t}catch(e){}
$("#th").onclick=()=>{const d=document.documentElement;d.dataset.theme=d.dataset.theme=="dark"?"light":"dark";try{localStorage.setItem("reloo_t",d.dataset.theme)}catch(e){}thI()};thI();
addEventListener("keydown",e=>{if(e.key=="Escape")dr(false)});$("#dr").inert=true;
/* ===== Interaksi & kehalusan ===== */
const RMO=matchMedia("(prefers-reduced-motion:reduce)").matches,EZ="cubic-bezier(.22,1,.36,1)";
function flip(g,fn){const o=new Map([...g.children].filter(c=>c.dataset.id).map(c=>[c.dataset.id,c.getBoundingClientRect()]));fn();if(RMO)return;[...g.children].forEach((c,i)=>{c.style.animation="none";const r=o.get(c.dataset.id);if(r){const n=c.getBoundingClientRect(),dx=r.left-n.left,dy=r.top-n.top;if(dx||dy)c.animate([{transform:`translate(${dx}px,${dy}px)`},{transform:"none"}],{duration:450,easing:EZ})}else c.animate([{opacity:0,transform:"translateY(14px) scale(.97)"},{opacity:1,transform:"none"}],{duration:420,delay:Math.min(i,12)*25,easing:EZ,fill:"backwards"})})}
const _rk=renderK;renderK=function(){if($("#kat").hidden)return;flip($("#kgrid"),_rk)};
const _r2=render;render=function(){flip($("#grid"),_r2)};
function burst(b){if(RMO)return;for(let i=0;i<7;i++){const s=document.createElement("i"),a=Math.PI*2*i/7+Math.random()*.5,d=22+Math.random()*14;s.className="hb";s.style.setProperty("--dx",Math.cos(a)*d+"px");s.style.setProperty("--dy",Math.sin(a)*d+"px");b.appendChild(s);setTimeout(()=>s.remove(),650)}}
const _fv=fav;fav=function(id,btn){_fv(id,btn);if(btn&&btn.classList.contains("on"))burst(btn)};
document.addEventListener("pointerdown",e=>{const b=e.target.closest&&e.target.closest(".btn,.pill,.kopt");if(!b||RMO)return;const r=b.getBoundingClientRect(),d=Math.max(r.width,r.height)*2,s=document.createElement("span");s.className="rpl";s.style.cssText=`width:${d}px;height:${d}px;left:${e.clientX-r.left-d/2}px;top:${e.clientY-r.top-d/2}px`;b.appendChild(s);setTimeout(()=>s.remove(),600)});
if(!RMO&&matchMedia("(hover:hover) and (pointer:fine)").matches){document.addEventListener("pointermove",e=>{const c=e.target.closest&&e.target.closest(".card");if(!c)return;const r=c.getBoundingClientRect();c.style.setProperty("--ry",((e.clientX-r.left)/r.width-.5)*7+"deg");c.style.setProperty("--rx",-((e.clientY-r.top)/r.height-.5)*7+"deg")});
document.addEventListener("pointerout",e=>{const c=e.target.closest&&e.target.closest(".card");if(c&&!c.contains(e.relatedTarget)){c.style.removeProperty("--rx");c.style.removeProperty("--ry")}})}
if(!RMO&&"IntersectionObserver" in window){const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add("in2");io.unobserve(e.target)}}),{threshold:.12,rootMargin:"0px 0px -40px 0px"});document.querySelectorAll("#home .sec,footer .fg,.hero>div:first-child").forEach(el=>{el.classList.add("rv");io.observe(el)})}
{const hero=document.querySelector(".hero");hero.addEventListener("pointermove",e=>{const r=hero.getBoundingClientRect();hero.style.setProperty("--mx",e.clientX-r.left+"px");hero.style.setProperty("--my",e.clientY-r.top+"px");hero.classList.add("hv")});hero.addEventListener("pointerleave",()=>hero.classList.remove("hv"))}
addEventListener("scroll",()=>{document.querySelector("header").classList.toggle("sc",scrollY>8);$("#bt").classList.toggle("on",scrollY>700)},{passive:true});
$("#bt").onclick=()=>scrollTo({top:0,behavior:"smooth"});
function upd(){$("#al").classList.toggle("off",cs.scrollLeft<4);$("#ar").classList.toggle("off",cs.scrollLeft>cs.scrollWidth-cs.clientWidth-4)}
cs.addEventListener("scroll",upd,{passive:true});addEventListener("resize",upd);upd();
addEventListener("hashchange",()=>{const v=location.hash=="#katalog"?$("#kat"):$("#home");v.classList.remove("vin");void v.offsetWidth;v.classList.add("vin");setTimeout(upd,0)});
{const QV=$("#qv"),_c=QV.close.bind(QV);QV.close=function(){if(!QV.open||QV.classList.contains("out"))return;if(RMO)return _c();QV.classList.add("out");setTimeout(()=>{QV.classList.remove("out");_c()},220)};
QV.addEventListener("cancel",e=>{if(QV.querySelector(".dd.on"))return;e.preventDefault();QV.close()})}
{const th0=$("#th").onclick;$("#th").onclick=e=>{if(!document.startViewTransition||RMO)return th0();const r=e.currentTarget.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2,R=Math.hypot(Math.max(x,innerWidth-x),Math.max(y,innerHeight-y));const t=document.startViewTransition(()=>th0());t.ready.then(()=>document.documentElement.animate({clipPath:[`circle(0 at ${x}px ${y}px)`,`circle(${R}px at ${x}px ${y}px)`]},{duration:650,easing:EZ,pseudoElement:"::view-transition-new(root)"})).catch(()=>{})}}
{const el=$("#live"),to=+el.textContent,t0=performance.now();if(!RMO){const tick=t=>{const p=Math.min(1,(t-t0)/1400);el.textContent=Math.round(to*(1-Math.pow(1-p,3)));p<1&&requestAnimationFrame(tick)};el.textContent=0;requestAnimationFrame(tick)}}
{const PH=["Cari jaket, kalkulator, sepatu…","Cari buku Struktur Data…","Cari Casio fx-991EX…","Cari totebag kampus…"];let pi=0;setInterval(()=>{if(document.activeElement!==$("#q")&&!$("#q").value)$("#q").placeholder=PH[++pi%PH.length]},3200)}
badge();drawer();deck();render();route();
</script></body></html>
