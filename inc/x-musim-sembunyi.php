<?php
/**
 * Produk musiman di luar musimnya: disembunyikan dari etalase (7 Des 2026, permintaan pemilik).
 * Saat ini: kategori "lebaran" (Eid al-Fitr) — hampers, gift dan rangkaian bernuansa Idul Fitri.
 *
 * Yang disembunyikan: homepage (tile kategori, Best Sellers, New Arrivals, slide), halaman kategori lain
 * (Hampers & Gift Sets, Budget, Flowers, dst.), Collections, hasil pencarian, produk terkait.
 * Yang TETAP hidup lewat tautan langsung: halaman tiap produk dan halaman kategori Eid al-Fitr
 * (supaya peringkat Google untuk musim Lebaran tidak hilang). Sitemap tidak diubah.
 * Produk itu TIDAK bisa dipesan sampai tanggal buka: tombol berubah jadi "Order opens 7 Feb 2027" (WhatsApp tetap ada).
 *
 * Tampil lagi OTOMATIS mulai 7 Feb 2027 00:00 WIB (YK_OFFSEASON_END); cache dibersihkan otomatis sekali saat itu.
 * Menampilkan lebih cepat: ubah YK_OFFSEASON_END atau set YK_OFFSEASON_LIVE false.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'YK_OFFSEASON_LIVE' ) ) {
	define( 'YK_OFFSEASON_LIVE', true ); // tayang 7 Des 2026. false = hanya aktif di alamat ber-parameter ?yk_off=1 (pratinjau)
}

if ( ! defined( 'YK_OFFSEASON_END' ) ) {
	define( 'YK_OFFSEASON_END', 1801933200 ); // 7 Feb 2027 00:00 WIB: produk Lebaran tampil lagi otomatis (keputusan pemilik 7 Des 2026)
}

function yk_offseason_slugs() {
	if ( time() >= YK_OFFSEASON_END ) {
		return array();
	}
	if ( ! YK_OFFSEASON_LIVE && ! isset( $_GET['yk_off'] ) ) { // phpcs:ignore
		return array();
	}
	return (array) apply_filters( 'yk_offseason_slugs', array( 'lebaran' ) );
}

function yk_offseason_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$ids = array();
	foreach ( yk_offseason_slugs() as $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $t && ! is_wp_error( $t ) ) {
			$ids[] = (int) $t->term_id;
			foreach ( (array) get_term_children( $t->term_id, 'product_cat' ) as $c ) {
				$ids[] = (int) $c;
			}
		}
	}
	$ids = array_values( array_unique( $ids ) );
	return $ids;
}

/* Produk musiman yang BELUM bisa dipesan (keputusan pemilik 7 Des 2026: produk Lebaran baru bisa diorder mulai 7 Feb 2027). */
function yk_offseason_locked( $pid ) {
	$ids = yk_offseason_ids();
	return $ids && has_term( $ids, 'product_cat', (int) $pid );
}
function yk_offseason_open_label() {
	return gmdate( 'j M Y', YK_OFFSEASON_END + 7 * HOUR_IN_SECONDS ); // tanggal WIB, mis. "7 Feb 2027"
}
add_filter( 'woocommerce_is_purchasable', function ( $ok, $product ) {
	if ( $ok && $product && yk_offseason_locked( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) ) {
		return false; // tidak bisa masuk keranjang / checkout sampai tanggal buka
	}
	return $ok;
}, 99, 2 );

/* Kueri ini memang meminta kategori musiman itu sendiri (halaman kategorinya, harga termurahnya, dst.)? */
function yk_offseason_targets( $tax_query, $product_cat_var ) {
	$slugs = yk_offseason_slugs();
	$ids   = yk_offseason_ids();
	if ( $product_cat_var && in_array( basename( (string) $product_cat_var ), $slugs, true ) ) {
		return true;
	}
	foreach ( (array) $tax_query as $c ) {
		if ( ! is_array( $c ) || empty( $c['taxonomy'] ) || 'product_cat' !== $c['taxonomy'] ) {
			continue;
		}
		$op = isset( $c['operator'] ) ? strtoupper( (string) $c['operator'] ) : 'IN';
		if ( 'IN' !== $op && 'AND' !== $op ) {
			continue;
		}
		$terms = isset( $c['terms'] ) ? (array) $c['terms'] : array();
		$field = isset( $c['field'] ) ? $c['field'] : 'term_id';
		foreach ( $terms as $t ) {
			if ( ( 'slug' === $field && in_array( (string) $t, $slugs, true ) ) || ( 'slug' !== $field && 'name' !== $field && in_array( (int) $t, $ids, true ) ) ) {
				return true;
			}
		}
	}
	return false;
}

function yk_offseason_clause() {
	return array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => yk_offseason_ids(), 'operator' => 'NOT IN', 'include_children' => false, 'yk_offseason' => 1 );
}

function yk_offseason_has_clause( $tax_query ) {
	foreach ( (array) $tax_query as $c ) {
		if ( is_array( $c ) && ! empty( $c['yk_offseason'] ) ) {
			return true;
		}
	}
	return false;
}

/* Konteks yang tidak boleh disentuh: layar admin, cron, API pengelola, sitemap, feed. */
function yk_offseason_skip_context() {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return true;
	}
	if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return true;
	}
	if ( wp_doing_ajax() && false !== strpos( (string) wp_get_raw_referer(), '/wp-admin/' ) ) {
		return true;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		if ( 0 !== strpos( $route, '/wc/store/' ) ) {
			return true; // hanya Store API publik yang ikut disaring
		}
	}
	if ( ! empty( $GLOBALS['wp']->query_vars['sitemap'] ) ) {
		return true;
	}
	return false;
}

/* 1) Semua daftar produk di sisi pengunjung */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! yk_offseason_ids() || yk_offseason_skip_context() || $q->is_feed() ) {
		return;
	}
	$pt         = $q->get( 'post_type' );
	$is_product = ( 'product' === $pt ) || ( is_array( $pt ) && in_array( 'product', $pt, true ) );
	$is_main    = $q->is_main_query();
	if ( ! $is_product && ! ( $is_main && ( $q->is_tax( array( 'product_cat', 'product_tag' ) ) || $q->is_search() ) ) ) {
		return;
	}
	if ( $q->is_singular() || $q->get( 'p' ) || $q->get( 'name' ) || $q->get( 'page_id' ) || $q->get( 'post__in' ) ) {
		return; // halaman produk, atau daftar berdasarkan ID (keranjang, favorit)
	}
	$tq = $q->get( 'tax_query' );
	if ( ! is_array( $tq ) ) {
		$tq = array();
	}
	if ( yk_offseason_targets( $tq, $q->get( 'product_cat' ) ) || yk_offseason_has_clause( $tq ) ) {
		return;
	}
	$tq[] = yk_offseason_clause();
	$q->set( 'tax_query', $tq );
}, 99 );

/* 2) Shortcode [products] (Best Sellers dll.): masuk ke argumen kueri supaya cache hasil shortcode ikut berganti */
add_filter( 'woocommerce_shortcode_products_query', function ( $args ) {
	if ( ! yk_offseason_ids() || yk_offseason_skip_context() ) {
		return $args;
	}
	$tq = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
	if ( ! empty( $args['post__in'] ) || yk_offseason_targets( $tq, isset( $args['product_cat'] ) ? $args['product_cat'] : '' ) || yk_offseason_has_clause( $tq ) ) {
		return $args;
	}
	$tq[]              = yk_offseason_clause();
	$args['tax_query'] = $tq;
	return $args;
}, 99 );

/* 3) Produk terkait */
add_filter( 'woocommerce_related_products', function ( $ids ) {
	$hide = yk_offseason_ids();
	if ( ! $hide || ! is_array( $ids ) ) {
		return $ids;
	}
	foreach ( $ids as $k => $id ) {
		if ( has_term( $hide, 'product_cat', $id ) ) {
			unset( $ids[ $k ] );
		}
	}
	return array_values( $ids );
}, 99 );

/* 4) Tile kategori di homepage (Shop by Occasion dst.) */
add_filter( 'yk_lp_groups', function ( $groups ) {
	$slugs = yk_offseason_slugs();
	foreach ( (array) $groups as $i => $g ) {
		if ( isset( $g[4] ) && is_array( $g[4] ) ) {
			$groups[ $i ][4] = array_values( array_diff( $g[4], $slugs ) );
		}
	}
	return $groups;
} );

/* 5) Menu navigasi: buang tautan ke kategori musiman */
add_filter( 'wp_nav_menu_objects', function ( $items ) {
	$hide = yk_offseason_ids();
	if ( ! $hide ) {
		return $items;
	}
	foreach ( (array) $items as $k => $it ) {
		if ( isset( $it->object, $it->object_id ) && 'product_cat' === $it->object && in_array( (int) $it->object_id, $hide, true ) ) {
			unset( $items[ $k ] );
		}
	}
	return $items;
}, 99 );

/* Daftar berubah → bersihkan cache turunan satu kali (tile homepage, slide, harga termurah per kategori, cache halaman). */
add_action( 'init', function () {
	if ( ! YK_OFFSEASON_LIVE ) {
		return;
	}
	$sig = md5( implode( ',', yk_offseason_slugs() ) . '|v1' );
	if ( get_option( 'yk_offseason_sig' ) === $sig ) {
		return;
	}
	update_option( 'yk_offseason_sig', $sig );
	delete_transient( 'yk_lp_data_v2' );
	delete_transient( 'yk_hero_v1' );
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ) );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $tid ) {
			delete_transient( 'yk_tmin_' . (int) $tid );
		}
	}
	do_action( 'litespeed_purge_all' );
}, 30 );
