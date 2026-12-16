<?php
// Kode tracking iklan Google di chat WhatsApp (14 Des 2026, permintaan Jess).
//
// Pengunjung yang datang dari iklan Google (URL membawa gclid/gbraid/wbraid, atau
// utm_source=google + utm_medium=cpc) disimpan tandanya di browser (localStorage yk_aw, 30 hari).
// Selama tanda aktif, SEMUA pesan WhatsApp dari website diberi baris kode di akhir, mis. "#aw7k2",
// sehingga admin tahu chat itu hasil iklan Google Search dan kode bisa dicocokkan per klik iklan.
//
// - Kode dibentuk dari click-id Google (gclid): "aw" + 3 digit base36 → stabil per klik iklan,
//   beda klik hampir selalu beda kode. Tanpa gclid (jarang) dipakai kode acak sekali per pengunjung.
// - Berjalan murni di JS karena halaman di-cache LiteSpeed (PHP tidak tentu jalan saat gclid masuk).
// - Dipasang SETELAH x-wa-pesan.php (prio 45) & x-wa-lead.php: menumpang hasil akhirnya —
//   membungkus window.ykWaMsg + pasang listener klik paling akhir, jadi kode selalu baris terakhir.
// - Tidak diubah: halaman terima kasih order (pesan konfirmasi order dibiarkan apa adanya).
// - 16 Des 2026: untuk pengunjung iklan, tombol WA melayang jadi pil "Chat WhatsApp" yang langsung membuka WhatsApp
//   (kelas yk-wa → yk-wa-ad, sehingga pilihan JJ/CS dan popup nama+nomor dilewati; nomor tujuan = default tombol, JJ).
// - Cara mengembalikan: hapus file ini.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}
	?>
<style id="yk-wa-ad-css">.yk-wa-ad{position:fixed;right:16px;bottom:16px;z-index:99990;box-sizing:border-box;height:54px;padding:0 20px 0 16px;border-radius:28px;background:#138a47;display:flex;align-items:center;gap:9px;box-shadow:0 4px 14px rgba(0,0,0,.28);text-decoration:none!important;color:#fff!important;font:700 15px/1 "Plus Jakarta Sans",Montserrat,system-ui,sans-serif;transition:transform .15s}.yk-wa-ad:active{transform:scale(.96)}.yk-wa-ad svg{width:26px;height:26px;fill:#fff;flex:0 0 26px}.yk-wa-ad span{white-space:nowrap}.single-product .yk-wa-ad{display:none!important}body.yk-has-cobar .yk-wa-ad{bottom:92px!important}@media(max-width:560px){body:has(.yk-favbar.show) .yk-wa-ad{bottom:78px}}</style>
<script data-no-optimize="1" data-no-defer="1" data-cfasync="false">(function(){
var K='yk_aw',TTL=2592e6; // 30 hari
function load(){try{var o=JSON.parse(localStorage.getItem(K)||'null');if(o&&o.c&&Date.now()-(o.t||0)<TTL)return o.c}catch(e){}return ''}
function save(c){try{localStorage.setItem(K,JSON.stringify({c:c,t:Date.now()}))}catch(e){}}
function h36(s){var h=5381,i;for(i=0;i<s.length;i++)h=(h*33)^s.charCodeAt(i);return (h>>>0).toString(36)}
(function(){var p=new URLSearchParams(location.search),id=p.get('gclid')||p.get('gbraid')||p.get('wbraid');
if(id){save('aw'+h36(id).slice(-3))}
else if((p.get('utm_source')||'').toLowerCase()==='google'&&/cpc|ppc|paid/i.test(p.get('utm_medium')||'')&&!load()){save('aw'+h36(String(Date.now())+Math.random()).slice(-3))}})();
var CODE=load();if(!CODE)return;
var TAG='#'+CODE;
function tag(t){t=String(t||'');if(t.indexOf('#aw')>-1)return t;return (t?t+'\n\n':'')+TAG}
if(window.ykWaMsg){var orig=window.ykWaMsg;window.ykWaMsg=function(t){return tag(orig(t))}}
var SEL='a[href*="wa.me"],a[href*="whatsapp.com"]',SKIP='.ykco-done,.yk-wa-confirm,[data-wa-keep]';
function fix(a){
 if(!a||!a.href||a.closest(SKIP))return;
 var u;try{u=new URL(a.href)}catch(e){return}
 if(!/(^|\.)wa\.me$|(^|\.)whatsapp\.com$/i.test(u.hostname))return;
 var t=u.searchParams.get('text')||'';
 if(t.indexOf('#aw')>-1)return;
 var q=[];u.searchParams.forEach(function(v,k){if(k!=='text')q.push(encodeURIComponent(k)+'='+encodeURIComponent(v))});
 q.push('text='+encodeURIComponent(tag(t)));
 a.href=u.origin+u.pathname+'?'+q.join('&')+u.hash;
}
/* 16 Des 2026: tombol WA melayang untuk pengunjung iklan = pil berlabel, 1 ketukan langsung ke WhatsApp (tanpa pilihan JJ/CS, tanpa popup). */
function pill(){var b=document.querySelector('a.yk-wa');if(!b)return;b.classList.remove('yk-wa');b.classList.add('yk-wa-ad');b.insertAdjacentHTML('beforeend','<span>Chat WhatsApp</span>');var t=document.querySelector('.yk-wa-tip');if(t)t.style.display='none'}
function all(){pill();[].forEach.call(document.querySelectorAll(SEL),fix)}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',all);else all();
['click','auxclick','contextmenu','touchstart'].forEach(function(ev){document.addEventListener(ev,function(e){var a=e.target&&e.target.closest&&e.target.closest(SEL);if(a)fix(a)},{capture:true,passive:true})});
})();</script>
	<?php
}, 60 );
