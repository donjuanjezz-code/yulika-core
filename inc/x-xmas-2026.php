<?php
/**
 * Tema Natal 2026 (7–31 Des 2026).
 * 1) Slide hero homepage diisi 12 foto produk Natal (Fresh Flower Xmas, Artificial Xmas, Gift & Hampers Xmas).
 * 2) Latar situs bertema Natal: gading + taburan bintang emas halus, bar telepon hijau cemara, ranting cemara garis emas di hero.
 * 3) Akses koleksi Natal (disetujui pemilik 7 Des 2026): grup "Christmas 2026" paling atas di homepage (3 tile) + tombol
 *    "Christmas Collection", tombol hero "Shop Christmas Collection", pil "Christmas" pertama di bar kategori,
 *    baris "Christmas Collection" (8 produk) di atas Best Sellers.
 * Berakhir otomatis 1 Jan 2027 00:00 WIB (tanpa deploy): tampilan dan slide kembali normal, cache dibersihkan sekali.
 * Lihat tampilan normal selama periode: tambahkan ?yk_xmas=off di alamat halaman. Pratinjau saat belum tayang: ?yk_xmas=1.
 * Mengembalikan lebih cepat: set YK_XMAS_LIVE = false, atau hapus file ini.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'YK_XMAS_LIVE' ) ) {
	define( 'YK_XMAS_LIVE', true ); // tayang 7 Des 2026 atas permintaan pemilik
}
define( 'YK_XMAS_END', 1798736400 ); // 1 Jan 2027 00:00:00 WIB (UTC+7)

function yk_xmas_on() {
	if ( is_admin() || time() >= YK_XMAS_END ) {
		return false;
	}
	$q = isset( $_GET['yk_xmas'] ) ? sanitize_key( wp_unslash( $_GET['yk_xmas'] ) ) : ''; // phpcs:ignore
	if ( 'off' === $q ) {
		return false;
	}
	return YK_XMAS_LIVE || '1' === $q;
}

/* Slide hero: 12 foto produk Natal, bergantian antar 3 kategori. Label slide menuju halaman kategorinya. */
add_filter( 'yk_hero_slides', function ( $slides ) {
	if ( ! yk_xmas_on() ) {
		return $slides;
	}
	$b = '/product-category/occasions/christmas/';
	$f = array( 'Fresh Flower Xmas', $b . 'fresh-flower-christmas/' );
	$a = array( 'Artificial Xmas', $b . 'artificial-christmas/' );
	$g = array( 'Gift & Hampers Xmas', $b . 'gift-hampers-christmas/' );
	return array(
		array( 'id:990839', $f[0], $f[1], '' ),   // Velvet Bow Collection
		array( 'id:990873', $a[0], $a[1], '' ),   // Gilded Noel Treasures
		array( 'id:990822', $g[0], $g[1], '' ),   // Noble Christmas Legacy
		array( 'id:990856', $f[0], $f[1], '' ),   // Burgundy Noel Splendor
		array( 'id:990861', $a[0], $a[1], '' ),   // Pomegranate Christmas Reverie
		array( 'id:990828', $g[0], $g[1], 'lo' ), // Magical Christmas Kingdom
		array( 'id:990848', $f[0], $f[1], '' ),   // Pink Quartz Christmas
		array( 'id:990876', $a[0], $a[1], '' ),   // Bordeaux Winter Chateau
		array( 'id:990814', $g[0], $g[1], 'lo' ), // Twinkling Holiday Carousel
		array( 'id:990841', $f[0], $f[1], '' ),   // Scarlet Emerald Affair
		array( 'id:990860', $a[0], $a[1], '' ),   // Powder Blue Noel
		array( 'id:990826', $g[0], $g[1], 'lo' ), // Ruby Christmas Opulence
	);
} );
add_filter( 'yk_hero_cache_key', function ( $key ) {
	return yk_xmas_on() ? 'yk_hero_xmas26' : $key;
} );
add_action( 'save_post_product', function () {
	delete_transient( 'yk_hero_xmas26' );
} );

/* ===== Akses koleksi Natal (usulan 1–4, disetujui 7 Des 2026). Semua ikut berakhir bersama tema. ===== */
function yk_xmas_url() {
	return home_url( '/product-category/occasions/christmas/' );
}

/* 1a) Grup "Christmas 2026" paling atas di homepage: 3 tile kategori */
add_filter( 'yk_lp_groups', function ( $groups ) {
	if ( ! yk_xmas_on() ) {
		return $groups;
	}
	array_unshift( $groups, array( 'christmas', 'Christmas 2026', 'Fresh flowers, lasting arrangements, gifts and hampers', 'yk-xm3', array( 'fresh-flower-christmas', 'artificial-christmas', 'gift-hampers-christmas' ), 'top', '(max-width:767px) 33vw, 300px' ) );
	return $groups;
}, 20 );
add_filter( 'yk_lp_cache_key', function ( $key ) {
	return yk_xmas_on() ? 'yk_lp_data_xmas26' : $key;
} );
add_filter( 'yk_lp_data', function ( $data ) { // foto tile dipilih (close-up), bukan produk terbaru
	if ( ! yk_xmas_on() ) {
		return $data;
	}
	foreach ( array( 'fresh-flower-christmas' => 990839, 'artificial-christmas' => 990873, 'gift-hampers-christmas' => 990822 ) as $slug => $img ) {
		if ( isset( $data[ $slug ] ) && wp_attachment_is_image( $img ) ) {
			$data[ $slug ]['img'] = $img;
		}
	}
	return $data;
} );
function yk_xmas_lp_flush() {
	delete_transient( 'yk_lp_data_xmas26' );
}
add_action( 'woocommerce_update_product', 'yk_xmas_lp_flush' );
add_action( 'woocommerce_new_product', 'yk_xmas_lp_flush' );
add_action( 'edited_product_cat', 'yk_xmas_lp_flush' );
add_action( 'trashed_post', 'yk_xmas_lp_flush' );

/* 1b) Tombol "Christmas Collection" lebar penuh, urutan pertama di deret tombol homepage */
add_filter( 'yk_lp_jump_first', function ( $html ) {
	if ( ! yk_xmas_on() ) {
		return $html;
	}
	return yk_xmas_cat_btn() . '<a class="yk-jump-xm" href="' . esc_url( yk_xmas_url() ) . '">Christmas Collection</a>' . $html;
} );

/* 1c) Tombol unduh "Christmas Catalogue 2026" (brosur PDF) tepat di atas tombol "Christmas Collection" (permintaan pemilik 8 Des 2026).
 *     Sumber file: PDF terbaru di Media Library yang nama filenya mengandung "christmas-catalogue-2026".
 *     Tombol hanya tampil bila file itu ada; mengganti file cukup dengan mengunggah PDF baru bernama sama (tanpa ubah kode).
 *     Pratinjau tata letak tanpa file: ?yk_cat=demo. */
function yk_xmas_cat_url() {
	$url = get_transient( 'yk_xmas_cat_url' );
	if ( false === $url ) {
		$url = '';
		$ids = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'application/pdf',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => '_wp_attached_file', 'value' => 'christmas-catalogue-2026', 'compare' => 'LIKE' ) ), // phpcs:ignore
		) );
		if ( $ids ) {
			$url = (string) wp_get_attachment_url( $ids[0] );
		}
		set_transient( 'yk_xmas_cat_url', $url, DAY_IN_SECONDS );
	}
	return $url;
}
function yk_xmas_cat_btn() {
	$url = yk_xmas_cat_url();
	if ( '' === $url && isset( $_GET['yk_cat'] ) && 'demo' === sanitize_key( wp_unslash( $_GET['yk_cat'] ) ) ) { // phpcs:ignore
		$url = '#';
	}
	if ( '' === $url ) {
		return '';
	}
	return '<a class="yk-jump-cat" href="' . esc_url( $url ) . '" download onclick="if(window.gtag)gtag(\'event\',\'catalogue_download\',{file_name:\'christmas_catalogue_2026\'})">'
		. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v12m0 0l-5-5m5 5l5-5M5 20h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
		. 'Christmas Catalogue 2026</a>';
}
function yk_xmas_cat_flush( $id ) { // file katalog diunggah, diganti, atau dihapus: tombol di homepage ikut diperbarui
	if ( 'application/pdf' !== get_post_mime_type( $id ) || false === stripos( (string) get_post_meta( $id, '_wp_attached_file', true ), 'christmas-catalogue-2026' ) ) {
		return;
	}
	delete_transient( 'yk_xmas_cat_url' );
	do_action( 'litespeed_purge_all' );
}
add_action( 'add_attachment', 'yk_xmas_cat_flush' );
add_action( 'edit_attachment', 'yk_xmas_cat_flush' );
add_action( 'delete_attachment', 'yk_xmas_cat_flush', 5 );

/* 1d) Impor satu kali (permintaan pemilik 8 Des 2026): PDF katalog versi web dari folder plugin ke Media Library.
 *     Setelah berhasil, file di folder plugin dan blok ini dihapus lewat commit berikutnya. */
add_action( 'init', function () {
	if ( get_option( 'yk_xmas_cat_imp' ) ) {
		return;
	}
	$file = 'Christmas-Catalogue-2026-Yulika-Florist.pdf';
	$src  = dirname( __DIR__ ) . '/assets/' . $file;
	if ( ! is_readable( $src ) ) {
		return;
	}
	update_option( 'yk_xmas_cat_imp', 'start', false );
	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		update_option( 'yk_xmas_cat_imp', 'err:dir', false );
		return;
	}
	$name = wp_unique_filename( $up['path'], $file );
	$dst  = trailingslashit( $up['path'] ) . $name;
	if ( ! copy( $src, $dst ) ) {
		update_option( 'yk_xmas_cat_imp', 'err:copy', false );
		return;
	}
	@chmod( $dst, 0644 ); // phpcs:ignore
	$id = wp_insert_attachment( array(
		'post_title'     => 'Christmas Catalogue 2026 – Yulika Florist',
		'post_mime_type' => 'application/pdf',
		'post_status'    => 'inherit',
		'guid'           => trailingslashit( $up['url'] ) . $name,
	), $dst, 0, true );
	if ( is_wp_error( $id ) ) {
		@unlink( $dst ); // phpcs:ignore
		update_option( 'yk_xmas_cat_imp', 'err:insert', false );
		return;
	}
	update_option( 'yk_xmas_cat_imp', 'ok:' . $id . ':' . filesize( $dst ), false );
}, 20 );

/* 2) Tombol utama hero */
add_filter( 'yk_hero_cta', function ( $cta ) {
	return yk_xmas_on() ? array( 'Shop Christmas Collection', yk_xmas_url() ) : $cta;
} );

/* 2b) Sapaan Natal di hero (opsi 1 dipilih pemilik 8 Des 2026). Identitas "The first florist in Kelapa Gading" pindah ke baris kecil. */
add_filter( 'yk_hero_copy', function ( $copy ) {
	if ( ! yk_xmas_on() ) {
		return $copy;
	}
	return array( 'The first florist in Kelapa Gading', 'Send a little Christmas joy', 'Fresh flowers, lasting arrangements and gift hampers to brighten every home this Christmas.' );
} );

/* 3) Pil "Christmas" pertama di bar kategori (semua halaman yang memakai bar kategori) */
add_filter( 'yk_catbar_first', function ( $html ) {
	if ( ! yk_xmas_on() ) {
		return $html;
	}
	$on = function_exists( 'is_product_category' ) && is_product_category( array( 'christmas', 'fresh-flower-christmas', 'artificial-christmas', 'gift-hampers-christmas' ) );
	return '<a class="xm' . ( $on ? ' on' : '' ) . '" href="' . esc_url( yk_xmas_url() ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>&#10022; Christmas</a>' . $html;
} );

/* 4) Baris "Christmas Collection" (8 produk berharga, campuran 3 kategori & rentang harga) di atas Best Sellers */
add_filter( 'yk_home_grid_sections', function ( $sections ) {
	if ( ! yk_xmas_on() ) {
		return $sections;
	}
	// Velvet Bow, Peppermint Fable, Gilded Noel, Candycane Village, Noble Legacy, Poinsettia Grandeur, Burgundy Noel, Twinkling Carousel
	array_unshift( $sections, array( 'Christmas Collection', 'Fresh flowers, lasting arrangements, gifts and hampers for Christmas.', 'ids="990894,990935,990914,990913,990936,990921,990893,990934" orderby="post__in" limit="8" class="yk-home"', '/product-category/occasions/christmas/', 'christmas-collection' ) );
	return $sections;
} );

/* Kelas body + CSS tema. Halaman produk, cart & checkout sengaja tanpa motif agar tetap fokus. */
add_filter( 'body_class', function ( $c ) {
	if ( yk_xmas_on() ) {
		$c[] = 'yk-xmas';
	}
	return $c;
} );
add_action( 'wp_head', function () {
	if ( ! yk_xmas_on() ) {
		return;
	}
	?>
<style id="yk-xmas-css">body.yk-xmas:not(.woocommerce-checkout):not(.woocommerce-cart):not(.single-product){background-color:#fbf8f2!important;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='380' height='380' viewBox='0 0 380 380'%3E%3Cpath d='M58 58Q58 66 66 66Q58 66 58 74Q58 66 50 66Q58 66 58 58Z' fill='%23c2a063' fill-opacity='0.55'/%3E%3Cpath d='M262 33.5Q262 38 266.5 38Q262 38 262 42.5Q262 38 257.5 38Q262 38 262 33.5Z' fill='%23c2a063' fill-opacity='0.5'/%3E%3Cpath d='M190 194Q190 204 200 204Q190 204 190 214Q190 204 180 204Q190 204 190 194Z' fill='%23c2a063' fill-opacity='0.5'/%3E%3Cpath d='M330 262.5Q330 268 335.5 268Q330 268 330 273.5Q330 268 324.5 268Q330 268 330 262.5Z' fill='%23c2a063' fill-opacity='0.5'/%3E%3Cpath d='M96 300Q96 306 102 306Q96 306 96 312Q96 306 90 306Q96 306 96 300Z' fill='%23c2a063' fill-opacity='0.5'/%3E%3Cpath d='M308 136.5Q308 140 311.5 140Q308 140 308 143.5Q308 140 304.5 140Q308 140 308 136.5Z' fill='%23c2a063' fill-opacity='0.45'/%3E%3Cpath d='M24 186.5Q24 190 27.5 190Q24 190 24 193.5Q24 190 20.5 190Q24 190 24 186.5Z' fill='%23c2a063' fill-opacity='0.45'/%3E%3Ccircle cx='140' cy='30' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='350' cy='80' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='120' cy='150' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='230' cy='120' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='40' cy='250' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='270' cy='330' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='160' cy='350' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='210' cy='280' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='360' cy='200' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='80' cy='120' r='1.5' fill='%23c2a063' fill-opacity='0.5'/%3E%3Ccircle cx='300' cy='60' r='1.8' fill='%238fa893' fill-opacity='0.45'/%3E%3Ccircle cx='150' cy='250' r='1.8' fill='%238fa893' fill-opacity='0.45'/%3E%3Ccircle cx='20' cy='340' r='1.8' fill='%238fa893' fill-opacity='0.45'/%3E%3Ccircle cx='240' cy='230' r='1.8' fill='%238fa893' fill-opacity='0.45'/%3E%3C/svg%3E")!important;background-repeat:repeat!important;background-size:380px 380px!important;background-position:50% 0!important}body.yk-xmas .yk-pbar,body.yk-xmas .yk-pbar a{background:#1f3b2f!important}body.yk-xmas .yk-pbar a{color:#f7f0e3!important;box-shadow:0 1px 0 rgba(194,160,99,.6)!important}body.yk-xmas .yk-pbar-h{color:#dcc089!important;opacity:1!important}body.yk-xmas .ykh{background:transparent}body.yk-xmas .ykh-st{border-top:1px solid #e6d7b8;border-bottom-color:#e6d7b8}body.yk-xmas .ykh-st b{color:#1f3b2f}@media(min-width:900px){body.yk-xmas .ykh-in:before{content:"";position:absolute;left:0;top:0;width:46%;height:100%;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220' viewBox='0 0 220 220'%3E%3Cpath d='M14 206Q70 110 196 40M25.9 187.1L52.4 178.4M25.9 187.1L24.0 159.2M33.2 176.6L58.9 169.3M33.2 176.6L32.3 149.9M41.0 166.4L65.7 160.2M41.0 166.4L41.0 140.8M49.2 156.3L73.0 151.2M49.2 156.3L50.0 131.9M57.8 146.3L80.6 142.3M57.8 146.3L59.4 123.2M66.9 136.6L88.6 133.5M66.9 136.6L69.1 114.7M76.4 127.0L97.1 124.7M76.4 127.0L79.2 106.4M86.4 117.5L105.9 116.0M86.4 117.5L89.6 98.2M96.8 108.3L115.2 107.3M96.8 108.3L100.3 90.2M107.6 99.2L124.9 98.8M107.6 99.2L111.5 82.3M118.9 90.2L135.0 90.3M118.9 90.2L122.9 74.6M130.7 81.4L145.6 81.9M130.7 81.4L134.8 67.1M142.8 72.8L156.5 73.6M142.8 72.8L147.0 59.7M155.5 64.4L168.0 65.4M155.5 64.4L159.5 52.5M168.5 56.1L179.8 57.3M168.5 56.1L172.5 45.4M182.0 48.0L192.1 49.3M182.0 48.0L185.8 38.5M196.0 40.0L204.9 41.4M196.0 40.0L199.5 31.7M66 128Q112 138 168 128M82.9 131.0L95.2 143.6M82.9 131.0L98.1 122.0M91.7 132.0L103.7 143.3M91.7 132.0L105.6 123.1M100.6 132.6L112.1 142.7M100.6 132.6L113.2 123.9M109.8 133.0L120.7 141.8M109.8 133.0L121.0 124.5M119.1 133.0L129.4 140.7M119.1 133.0L129.1 124.8M128.5 132.6L138.1 139.4M128.5 132.6L137.4 124.9M138.1 132.0L147.0 137.7M138.1 132.0L145.9 124.8M147.9 131.0L155.9 135.8M147.9 131.0L154.6 124.4M157.9 129.7L165.0 133.7M157.9 129.7L163.5 123.7M168.0 128.0L174.2 131.3M168.0 128.0L172.7 122.8' fill='none' stroke='%23b8935a' stroke-width='1.3' stroke-linecap='round' stroke-opacity='.85'/%3E%3Cpath d='M182 88Q182 96 190 96Q182 96 182 104Q182 96 174 96Q182 96 182 88Z' fill='%23b8935a' fill-opacity='0.8'/%3E%3Cpath d='M34 53Q34 58 39 58Q34 58 34 63Q34 58 29 58Q34 58 34 53Z' fill='%23b8935a' fill-opacity='0.7'/%3E%3Cpath d='M120 26.5Q120 30 123.5 30Q120 30 120 33.5Q120 30 116.5 30Q120 30 120 26.5Z' fill='%23b8935a' fill-opacity='0.6'/%3E%3C/svg%3E") no-repeat right 16px top 10px/86px auto;pointer-events:none}body.yk-xmas .ykh-copy{position:relative;z-index:1}body.yk-xmas .ykh-eye{color:#9a7a3e}body.yk-xmas .ykh-b.p{background:#1f3b2f}}@media(min-width:1200px){body.yk-xmas .ykh-in:before{background-position:right 26px top 16px;background-size:124px auto}}.yk-lp #christmas{padding:4px 0 16px}.yk-lp #christmas h2{color:#1f3b2f!important}@media(max-width:767px){.yk-lp .yk-g.yk-xm3{grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.yk-lp .yk-xm3 .yk-ti{aspect-ratio:3/4}.yk-lp .yk-xm3 .yk-tn{font-size:13.5px;padding:9px 4px 10px}}@media(min-width:768px){.yk-lp .yk-g.yk-xm3{max-width:920px;margin:0 auto}}.yk-lp .yk-jump a.yk-jump-xm{grid-column:1/-1;background:#1f3b2f;border-color:#1f3b2f;color:#f7f0e3!important}.yk-lp .yk-jump a.yk-jump-xm:hover{background:#2c5443;border-color:#2c5443;color:#fff!important}.yk-lp .yk-jump a.yk-jump-cat{grid-column:1/-1;background:#fbf8f2;border-color:#1f3b2f;color:#1f3b2f!important}.yk-lp .yk-jump a.yk-jump-cat:hover{background:#1f3b2f;color:#f7f0e3!important}.yk-lp .yk-jump a.yk-jump-cat svg{width:15px;height:15px;vertical-align:-2px;margin-right:7px}.yk-catbar a.xm{background:#1f3b2f;color:#f7f0e3!important}.yk-catbar a.xm:hover,.yk-catbar a.xm.on{background:#2c5443;color:#fff!important}</style>
	<?php
}, 30 );

/* Pengaman halaman yang masih tersimpan di cache setelah periode berakhir: kelas tema dilepas di browser. */
function yk_xmas_guard() {
	static $done = false;
	if ( $done || ! yk_xmas_on() ) {
		return;
	}
	$done = true;
	echo '<script data-no-optimize="1" data-no-defer="1">if(Date.now()>=' . (int) YK_XMAS_END . '000)document.body.classList.remove("yk-xmas")</script>';
}
add_action( 'wp_body_open', 'yk_xmas_guard', 0 );
add_action( 'wp_footer', 'yk_xmas_guard', 0 );

/* Akhir periode: buang cache slide + cache halaman satu kali supaya slide kembali normal. */
add_action( 'yk_xmas_end', function () {
	if ( time() < YK_XMAS_END || get_option( 'yk_xmas26_done' ) ) {
		return;
	}
	update_option( 'yk_xmas26_done', 1 );
	delete_transient( 'yk_hero_xmas26' );
	delete_transient( 'yk_hero_v1' );
	delete_transient( 'yk_lp_data_xmas26' );
	delete_transient( 'yk_lp_data_v2' );
	do_action( 'litespeed_purge_all' );
} );
add_action( 'init', function () {
	if ( time() < YK_XMAS_END ) {
		if ( YK_XMAS_LIVE && ! wp_next_scheduled( 'yk_xmas_end' ) ) {
			wp_schedule_single_event( YK_XMAS_END + 5, 'yk_xmas_end' );
		}
		return;
	}
	if ( ! get_option( 'yk_xmas26_done' ) ) { // cadangan bila jadwal WP-Cron terlewat
		do_action( 'yk_xmas_end' );
	}
} );
