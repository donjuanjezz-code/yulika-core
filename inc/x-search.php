<?php
// Pencarian produk (kolom Search): database lengkap dibuat di server (17 Des 2026, permintaan Jess).
//
// MASALAH SEBELUMNYA (skrip lama di template Header Elementor #13, kunci yk_sidx_v1):
// - Indeks hanya memuat 2 halaman Store API = 200 produk terbaru. Toko punya 344 produk tampil,
//   jadi 144 produk (85 di antaranya berharga) tidak pernah muncul di hasil pencarian.
// - Kata kunci hanya nama produk + nama kategori Inggris + peta warna 120 produk lama.
//   Nama SEO (mis. "Buket Mawar", "Papan Bunga Grand Opening") dan nama kategori Indonesia tidak ikut.
//
// SEKARANG:
// - Satu file statis wp-content/uploads/yk-sidx.json berisi 100% produk tampil (tanpa batas 200),
//   disajikan langsung server tanpa PHP, disimpan di browser 3 jam. Cloudflare menyimpan file statis 7 hari,
//   jadi alamatnya diberi penanda jam (?h=) supaya perubahan produk sampai ke pengunjung paling lambat ±4 jam.
// - Tiap produk: nama lengkap, nama SEO (yk_seo_kw / label otomatis), caption, kata kunci warna lama,
//   semua kategori + induknya, nama SEO kategori (judul Google), padanan Indonesia <-> Inggris.
// - Tingkat kecocokan: nama produk > nama SEO/caption/padanan kata > kategori > judul SEO kategori (hanya bila tak ada yang lebih tepat).
// - Padanan kata dari nama produk (Red -> merah, Rose -> mawar, Bouquet -> buket, dst.) lewat yk_sidx_rules().
// - File dibuat ulang otomatis saat produk/kategori disimpan, saat file ini di-deploy, dan 2x sehari.
// - Produk musiman yang disembunyikan (x-musim-sembunyi.php) dan produk "hidden" tidak ikut.
// - Urutan hasil: nama persis sama dengan yang diketik > produk berharga > "coming soon" (sama dengan halaman kategori, x-sort-harga.php).
//
// Tampilan kotak pencarian & halaman /cari/ TIDAK berubah (markup dan kelas CSS sama).
// Skrip lama di Header TIDAK disentuh: di halaman yang memuat file ini, kotak pencariannya diganti dan window.YKS
// diambil alih; penyimpanan lama (yk_sidx_v1) dibiarkan supaya halaman yang masih ter-cache versi lama tetap jalan.
// Skrip lama masih memanggil Store API 2x per pengunjung sampai dihapus dari template Header (langkah lanjutan).
// Menambah padanan kata: edit yk_sidx_cat_alias() / yk_sidx_rules() lalu deploy (indeks dibuat ulang sendiri).
// Cara mengembalikan: hapus file ini (pencarian lama langsung berlaku lagi).
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YK_SIDX_VER', '4' );

function yk_sidx_path() {
	$u = wp_upload_dir( null, false );
	return trailingslashit( $u['basedir'] ) . 'yk-sidx.json';
}
function yk_sidx_url() {
	$u = wp_upload_dir( null, false );
	return trailingslashit( $u['baseurl'] ) . 'yk-sidx.json';
}

/* Normalisasi yang sama dengan sisi browser: huruf kecil, tanpa aksen, hanya a-z 0-9 dan spasi */
function yk_sidx_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$s = strtolower( remove_accents( $s ) );
	$s = preg_replace( '/[^a-z0-9 ]+/', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

/* Nama kategori: padanan Indonesia + Inggris + variasi ejaan, per slug. Isi HANYA sinonim kategori itu sendiri
   (jangan gabungan dengan konsep lain seperti "hampers natal" di kategori Christmas: semua produk Natal jadi cocok dengan "hampers").
   Judul SEO kategori (yk_seo_copy) ikut otomatis sebagai kecocokan lemah: hanya dipakai bila tidak ada hasil yang lebih tepat. */
function yk_sidx_cat_alias() {
	return array(
		'arrangements'            => 'arrangements arrangement flower arrangement rangkaian bunga karangan bunga',
		'artificial-flowers'      => 'artificial flowers artificial flower artifisial bunga artificial bunga palsu bunga plastik bunga tiruan bunga imitasi bunga hias faux fake',
		'artificial-christmas'    => 'artificial xmas artificial christmas natal artifisial dekorasi natal hiasan natal',
		'birthday'                => 'birthday happy birthday hbd ulang tahun ultah bunga ulang tahun kado ulang tahun hadiah ulang tahun',
		'bouquet'                 => 'bouquets bouquet flower bouquet hand bouquet buket buket bunga bunga tangan',
		'shop-by-budget'          => 'budget harga price',
		'carnation'               => 'carnation carnations anyelir bunga anyelir',
		'chinese-new-year'        => 'chinese new year cny lunar new year imlek tahun baru imlek sincia',
		'christmas'               => 'christmas xmas merry christmas noel natal selamat natal hadiah natal kado natal',
		'coming-soon'             => 'coming soon segera hadir',
		'congratulations'         => 'congratulations congratulation congrats ucapan selamat selamat sukses grand opening peresmian pembukaan promosi jabatan',
		'lebaran'                 => 'eid al fitr eid mubarak lebaran idul fitri idulfitri hari raya ramadan ramadhan',
		'flower-boards'           => 'flower boards flower board papan bunga bunga papan karangan bunga papan papan ucapan',
		'flower-boxes-baskets'    => 'flower boxes baskets flower box flower basket bloom box bunga box kotak bunga keranjang bunga',
		'flowers'                 => 'flowers flower jenis bunga',
		'fresh-flower-christmas'  => 'fresh flower xmas fresh flower christmas christmas flowers bunga natal segar rangkaian bunga natal',
		'fresh-flowers'           => 'fresh flowers fresh flower bunga segar bunga asli bunga hidup',
		'fresh-fruit-hampers'     => 'fresh fruit hampers fruit basket fruit hamper parcel buah parsel buah keranjang buah hampers buah buah segar',
		'gift-hampers-christmas'  => 'gift hampers xmas christmas hampers christmas hamper christmas gift hampers natal parcel natal parsel natal bingkisan natal hadiah natal kado natal',
		'graduation'              => 'graduation wisuda bunga wisuda kelulusan',
		'hampers'                 => 'hampers hamper gift sets gift set gift parcel parsel bingkisan hadiah kado hampers korporat corporate gift',
		'lily'                    => 'lily lilies lili bunga lily bunga lili bakung casablanca',
		'love-anniversary'        => 'love anniversary anniv romantic romantis cinta hari jadi kekasih pasangan pacar istri suami',
		'new-baby-get-well'       => 'new baby newborn baby born get well soon get well bunga kelahiran bayi lahiran kelahiran bayi cepat sembuh lekas sembuh semoga cepat sembuh orang sakit rumah sakit jenguk',
		'occasions'               => 'occasion occasions acara momen',
		'orchid'                  => 'orchid orchids anggrek bunga anggrek anggrek bulan phalaenopsis',
		'rose'                    => 'rose roses mawar bunga mawar',
		'budget-dibawah-500-ribu' => 'under rp500 000 under 500k di bawah 500 ribu dibawah 500 ribu 500rb murah bunga murah hemat terjangkau cheap affordable',
		'budget-500-ribu-1-juta'  => 'rp500 ribu 1 juta 500 ribu 500rb 500k 1jt',
		'budget-1-2-juta'         => 'rp1 juta 2 juta 1 juta 1jt 2jt',
		'budget-2-3-juta'         => 'rp2 juta 3 juta 2 juta 2jt 3jt',
		'budget-2-juta-keatas'    => 'rp2 juta ke atas keatas 2 juta up atas 2 juta diatas 2 juta 2jt',
		'standing-flowers'        => 'standing flowers standing flower flower stand bunga standing karangan bunga standing standing bunga bunga berdiri',
		'sunflower'               => 'sunflower sunflowers bunga matahari',
		'sympathy-condolences'    => 'sympathy condolences condolence funeral bunga duka cita dukacita belasungkawa turut berduka berduka rumah duka pemakaman',
		'table-arrangements'      => 'table centrepiece table centerpiece table arrangement table arrangements rangkaian bunga meja rangkaian meja bunga meja vas bunga',
		'tulips'                  => 'tulips tulip bunga tulip',
		'valentine'               => 'valentine valentines hari valentine bunga valentine hadiah valentine kado valentine',
		'wedding-engagement'      => 'wedding engagement bridal bunga pernikahan nikah menikah kawinan lamaran tunangan pertunangan sangjit pengantin',
	);
}

/* Padanan kata dari NAMA produk / nama SEO / caption: [ kata yang ditambahkan, [ pemicu ] ].
   Pemicu dicocokkan per kata utuh. Arah khusus -> umum (burgundy menambah "red merah", tidak sebaliknya). */
function yk_sidx_rules() {
	return array(
		array( 'red merah', array( 'red', 'merah', 'crimson', 'scarlet', 'ruby', 'burgundy', 'maroon', 'merlot', 'bordeaux' ) ),
		array( 'white putih', array( 'white', 'putih', 'ivory' ) ),
		array( 'pink', array( 'pink', 'blush', 'magenta', 'fuchsia', 'rosy' ) ),
		array( 'yellow kuning', array( 'yellow', 'kuning', 'lemon' ) ),
		array( 'purple ungu violet', array( 'purple', 'ungu', 'violet', 'lilac', 'lavender', 'mauve', 'amethyst' ) ),
		array( 'blue biru', array( 'blue', 'biru', 'sapphire' ) ),
		array( 'orange oranye jingga', array( 'orange', 'oranye', 'jingga' ) ),
		array( 'green hijau', array( 'green', 'hijau', 'emerald', 'lime' ) ),
		array( 'gold emas', array( 'gold', 'golden', 'emas', 'gilded' ) ),
		array( 'peach salem', array( 'peach', 'salem', 'coral' ) ),
		array( 'cream krem', array( 'cream', 'krem', 'champagne', 'ivory' ) ),
		array( 'pastel warna lembut', array( 'pastel' ) ),
		array( 'colorful warna warni', array( 'colorful', 'mixed', 'rainbow', 'warna warni' ) ),
		array( 'black hitam', array( 'black', 'hitam' ) ),
		array( 'silver perak', array( 'silver', 'perak' ) ),

		array( 'rose roses mawar', array( 'rose', 'roses', 'mawar' ) ),
		array( 'lily lilies lili', array( 'lily', 'lilies', 'lili', 'calla' ) ),
		array( 'tulip tulips', array( 'tulip', 'tulips' ) ),
		array( 'orchid orchids anggrek', array( 'orchid', 'orchids', 'anggrek', 'cymbidium' ) ),
		array( 'carnation carnations anyelir', array( 'carnation', 'carnations', 'anyelir' ) ),
		array( 'sunflower sunflowers bunga matahari', array( 'sunflower', 'sunflowers', 'sun flower', 'matahari' ) ),
		array( 'hydrangea hortensia', array( 'hydrangea', 'hortensia' ) ),
		array( 'baby breath gypsophila', array( 'baby breath', 'baby s breath', 'gypsophila' ) ),
		array( 'chrysanthemum krisan seruni', array( 'chrysanthemum', 'krisan' ) ),
		array( 'gerbera herbras', array( 'gerbera' ) ),
		array( 'peony peonies peoni', array( 'peony', 'peonies' ) ),
		array( 'lisianthus eustoma', array( 'lisianthus' ) ),
		array( 'daisy aster', array( 'daisy' ) ),
		array( 'poinsettia kastuba', array( 'poinsettia' ) ),
		array( 'preserved flower bunga awetan bunga abadi', array( 'preserved' ) ),
		array( 'pine cemara pinus', array( 'pine' ) ),

		array( 'bouquet bouquets buket bunga tangan', array( 'bouquet', 'bouquets', 'buket' ) ),
		array( 'hampers hamper parcel parsel bingkisan gift hadiah kado', array( 'hamper', 'hampers', 'gift', 'parcel' ) ),
		array( 'standing flower bunga standing karangan bunga', array( 'standing', 'stand' ) ),
		array( 'flower board papan bunga bunga papan', array( 'board', 'papan' ) ),
		array( 'vase vas pot table centrepiece centerpiece rangkaian meja bunga meja', array( 'vase', 'vas', 'urn', 'bowl', 'pot', 'centrepiece', 'centerpiece', 'topiary' ) ),
		array( 'box kotak flower box bunga box', array( 'box' ) ),
		array( 'basket keranjang', array( 'basket', 'baskets', 'keranjang' ) ),
		array( 'bag tas', array( 'bag' ) ),
		array( 'wreath krans karangan bunga', array( 'wreath' ) ),

		array( 'bear teddy boneka beruang doll', array( 'bear', 'teddy', 'boneka' ) ),
		array( 'balloon balloons balon', array( 'balloon', 'balloons', 'balon' ) ),
		array( 'chocolate chocolates cokelat coklat', array( 'chocolate', 'chocolates', 'choco', 'cokelat', 'coklat' ) ),
		array( 'cake cookies kue kue kering biskuit', array( 'cake', 'cookies', 'kue', 'biskuit' ) ),
		array( 'snack snacks camilan cemilan makanan ringan', array( 'snack', 'snacks', 'camilan', 'gourmet' ) ),
		array( 'tea set teh cangkir cup porselen', array( 'tea set', 'porcelain', 'tableware' ) ),
		array( 'candle lilin lantern lentera', array( 'candle', 'candles', 'candlestick', 'candlelight', 'lantern' ) ),
		array( 'fruit fruits buah', array( 'fruit', 'fruits', 'buah' ) ),
		array( 'heart hati', array( 'heart', 'hati' ) ),
		array( 'pearl mutiara', array( 'pearl', 'mutiara' ) ),
		array( 'ribbon pita', array( 'ribbon', 'ribbons', 'pita', 'bow' ) ),

		array( 'wedding bridal pernikahan pengantin nikah', array( 'bridal', 'wedding', 'bride' ) ),
		array( 'sympathy condolences duka cita belasungkawa', array( 'sympathy', 'condolence', 'condolences', 'duka' ) ),
		array( 'congratulations ucapan selamat sukses', array( 'congratulation', 'congratulations', 'success' ) ),
		array( 'graduation wisuda kelulusan', array( 'graduation', 'wisuda' ) ),
		array( 'birthday ulang tahun ultah', array( 'birthday' ) ),
		array( 'christmas xmas natal noel', array( 'christmas', 'noel', 'xmas', 'natal', 'santa', 'candycane', 'candy cane', 'reindeer', 'nutcracker', 'holly', 'winter' ) ),
		array( 'chinese new year imlek cny', array( 'fortune', 'prosperity', 'pussy willow', 'imlek' ) ),
		array( 'love cinta romantis romantic', array( 'love', 'romantic', 'romance', 'sweetheart', 'sweethearts', 'cupid', 'soulmates' ) ),
		array( 'artificial artifisial bunga palsu bunga plastik tiruan', array( 'artificial', 'artifisial' ) ),
		array( 'import imported impor bunga impor', array( 'import', 'imported', 'impor' ) ),
		array( 'luxury mewah premium eksklusif exclusive', array( 'luxury', 'luxurious', 'lavish', 'premium', 'prestige', 'imperial', 'royal', 'regal', 'majestic', 'opulence', 'glamour' ) ),
		array( 'grand besar big large jumbo', array( 'grand', 'jumbo', 'giant' ) ),
		array( 'mini kecil small petite', array( 'mini', 'petite' ) ),
	);
}

/* Kata kunci warna/isi hasil analisa foto 120 produk lama (dipindahkan dari skrip Header, 9 Okt 2026) */
function yk_sidx_col() {
	return array(
		987927 => 'krem oranye putih anggrek artificial', 988148 => 'putih pink baby breath balon boneka', 988152 => 'pink ungu tulip boneka', 988154 => 'pink putih anggrek hati',
		988156 => 'pink ungu baby breath anggrek', 988158 => 'pink mawar hat box mutiara', 988163 => 'pink ulang tahun', 988169 => 'pink magenta mawar', 988172 => 'pink',
		988176 => 'pink ungu hati', 988181 => 'oranye kuning', 988183 => 'pink boneka', 988185 => 'merah tulip mawar', 988189 => 'merah putih mawar',
		988193 => 'kuning oranye bunga matahari sunflower', 988197 => 'putih biru pink anggrek hydrangea', 988203 => 'merah pink mawar', 988207 => 'pink artificial', 988210 => 'merah pink mawar',
		988286 => 'pink ungu cokelat', 988289 => 'pink ungu', 988292 => 'ungu lavender boneka', 988295 => 'merah mawar boneka', 988297 => 'pink merah mawar',
		988299 => 'pink tulip mawar', 988301 => 'pink ungu mawar boneka', 988303 => 'pink putih lily', 988307 => 'pink ungu', 988311 => 'kuning biru',
		988313 => 'ungu pink', 988315 => 'pink tulip', 988319 => 'ungu pink lavender', 988324 => 'pink mawar hat box', 988369 => 'krem peach putih',
		988378 => 'ungu pink cokelat boneka', 988873 => 'merah pink', 988960 => 'merah mawar', 988966 => 'pink mawar pita', 988995 => 'putih tulip',
		988999 => 'pink krisan pom', 989002 => 'pink putih mawar', 989005 => 'putih baby breath hati', 989008 => 'pink peony krisan', 989014 => 'peach oranye pink boneka artificial',
		989034 => 'ungu lavender', 989050 => 'pink tulip boneka', 989052 => 'biru putih mawar biru lily boneka', 989055 => 'pink lily', 989057 => 'merah tulip lily boneka',
		989059 => 'pink merah lily boneka', 989061 => 'pink biru pastel mawar', 989063 => 'pink ungu boneka', 989065 => 'biru pink hydrangea mawar', 989083 => 'magenta pink ungu mawar',
		989085 => 'pink putih ungu lily mawar', 989087 => 'pink merah mawar tulip', 989092 => 'pink merah mawar pita', 989094 => 'putih pink lily', 989097 => 'merah mawar',
		989099 => 'pink mawar', 989101 => 'pink peach mawar', 989103 => 'kuning oranye lily mawar', 989108 => 'kuning bunga matahari sunflower', 989114 => 'putih pink',
		989116 => 'pink ungu mutiara', 989118 => 'kuning peach cokelat', 989120 => 'peach oranye boneka keranjang', 989123 => 'ungu biru pink', 989125 => 'ungu pink',
		989127 => 'ungu putih pink', 989129 => 'pink putih', 989131 => 'putih mawar', 989133 => 'merah putih mawar hati', 989148 => 'merah ungu tulip anggrek imlek',
		989182 => 'pink merah hati', 989185 => 'putih mawar hati', 989187 => 'pink hati balon mawar', 989290 => 'merah mawar baby breath', 989293 => 'pink mawar',
		989309 => 'biru ungu putih hydrangea', 989312 => 'pink putih mawar baby breath balon', 989314 => 'biru pink mawar biru balon', 989316 => 'pink oranye merah boneka', 989321 => 'ungu hydrangea',
		989327 => 'pink merah tulip mawar balon', 989329 => 'pink putih mawar lily', 989333 => 'merah biru pink putih hati', 989362 => 'ungu putih', 989364 => 'putih hijau lily hydrangea',
		989368 => 'peach krem kuning mawar', 989370 => 'pink lily mawar vas kaca', 989372 => 'pink biru putih mawar', 989374 => 'merah ungu putih tulip', 989376 => 'ungu pink biru hydrangea',
		989378 => 'pink merah putih mawar', 989380 => 'pink merah mawar', 989382 => 'merah biru delphinium mawar', 989384 => 'kuning putih hijau', 989386 => 'putih pink hijau',
		989388 => 'biru putih hydrangea delphinium', 989390 => 'pink ungu hijau', 989392 => 'merah pink ungu anggrek', 989394 => 'kuning oranye putih lily mawar', 989479 => 'putih hijau tea set',
		989481 => 'emas putih tea set', 989484 => 'pink emas kue cookies', 989486 => 'hijau putih kue', 989488 => 'hijau putih cokelat biskuit', 989489 => 'hijau putih tea set',
		989490 => 'merah oranye warna-warni camilan snack', 989495 => 'hijau putih camilan snack', 989498 => 'hijau putih camilan snack', 989500 => 'ungu putih cokelat', 989502 => 'hijau pink warna-warni camilan snack',
		989504 => 'putih pink tea set', 989506 => 'hijau putih camilan snack', 989508 => 'putih pink tea set kue', 989512 => 'pink putih', 989514 => 'putih emas tea set gelas',
		989522 => 'buah pink putih hijau keranjang',
	);
}

function yk_sidx_sig() {
	$off = function_exists( 'yk_offseason_slugs' ) ? implode( ',', yk_offseason_slugs() ) : '';
	return md5( YK_SIDX_VER . '|' . $off . '|' . (string) @filemtime( __FILE__ ) ); // phpcs:ignore
}

/* Susun seluruh database pencarian. Mengembalikan array siap di-JSON-kan, atau null bila WooCommerce belum siap. */
function yk_sidx_build() {
	if ( ! function_exists( 'wc_get_product' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}
	$tax = array();
	$vis = get_term_by( 'slug', 'exclude-from-search', 'product_visibility' );
	if ( $vis && ! is_wp_error( $vis ) ) {
		$tax[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( (int) $vis->term_taxonomy_id ), 'operator' => 'NOT IN' );
	}
	if ( function_exists( 'yk_offseason_ids' ) && yk_offseason_ids() ) {
		$tax[] = yk_offseason_clause(); // produk musiman di luar musim tidak ikut pencarian
	}
	$ids = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
		'tax_query'      => $tax, // phpcs:ignore
	) );
	if ( ! is_array( $ids ) ) {
		return null;
	}
	_prime_post_caches( $ids, true, true );

	$up    = wp_upload_dir( null, false );
	$ubase = trailingslashit( $up['baseurl'] );
	$home  = untrailingslashit( home_url() );
	$alias = yk_sidx_cat_alias();
	$rules = yk_sidx_rules();
	$col   = yk_sidx_col();
	$trig  = array();
	foreach ( $rules as $i => $r ) {
		foreach ( $r[1] as $t ) {
			$trig[ $i ][] = ' ' . yk_sidx_norm( $t ) . ' ';
		}
	}

	$cats = array(); // term_id => [ nama, padanan, slug, judul SEO ]
	$anc  = array(); // term_id => [ id sendiri + induk ]
	$rows = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			continue;
		}
		$full  = trim( html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$parts = preg_split( '/\s*[•✅]/u', $full );
		$name  = trim( (string) $parts[0] );
		$rest  = trim( implode( ' ', array_slice( $parts, 1 ) ) ); // mis. "all imported flowers with bear"

		$cids = array();
		$hamp = 0;
		$tt   = get_the_terms( $id, 'product_cat' );
		foreach ( ( is_array( $tt ) ? $tt : array() ) as $t ) {
			if ( ! isset( $anc[ $t->term_id ] ) ) {
				$anc[ $t->term_id ] = array_merge( array( (int) $t->term_id ), array_map( 'intval', get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) ) );
			}
			foreach ( $anc[ $t->term_id ] as $cid ) {
				$cids[ $cid ] = 1;
			}
		}
		foreach ( array_keys( $cids ) as $cid ) {
			if ( ! isset( $cats[ $cid ] ) ) {
				$t = get_term( $cid, 'product_cat' );
				if ( ! $t || is_wp_error( $t ) ) {
					unset( $cids[ $cid ] );
					continue;
				}
				$extra = isset( $alias[ $t->slug ] ) ? $alias[ $t->slug ] : '';
				$copy  = function_exists( 'yk_seo_copy' ) ? yk_seo_copy( $t->slug ) : null;
				$seo   = ( $copy && ! empty( $copy[0] ) ) ? trim( preg_replace( '/\|.*$/', '', $copy[0] ) ) : ''; // judul Google kategori tanpa "| Yulika Florist"
				$cats[ $cid ] = array( html_entity_decode( $t->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), trim( $extra . ' ' . str_replace( '-', ' ', $t->slug ) ), $t->slug, $seo );
			}
			if ( false !== strpos( $cats[ $cid ][2], 'hampers' ) ) {
				$hamp = 1;
			}
		}

		$kw    = function_exists( 'yk_pv_seo_kw' ) ? (string) yk_pv_seo_kw( $p ) : '';   // nama SEO di title Google
		$cap   = function_exists( 'yk_pv_caption' ) ? (string) yk_pv_caption( $p ) : ''; // caption (ikut di meta description)
		$extra = trim( preg_replace( '/\s+/', ' ', $kw . ' ' . $cap . ' ' . $rest . ' ' . ( isset( $col[ $id ] ) ? $col[ $id ] : '' ) ) );

		$base = ' ' . yk_sidx_norm( $full . ' ' . $extra ) . ' ';
		$gi   = array();
		foreach ( $trig as $i => $list ) {
			foreach ( $list as $t ) {
				if ( false !== strpos( $base, $t ) ) {
					$gi[] = $i;
					break;
				}
			}
		}

		$img = '';
		$iid = (int) $p->get_image_id();
		if ( $iid ) {
			$img = (string) wp_get_attachment_image_url( $iid, 'woocommerce_thumbnail' );
			if ( 0 === strpos( $img, $ubase ) ) {
				$img = substr( $img, strlen( $ubase ) );
			}
		}
		$url = (string) get_permalink( $id );
		if ( 0 === strpos( $url, $home ) ) {
			$url = substr( $url, strlen( $home ) );
		}
		$rows[] = array( (int) $id, $name, $url, (int) round( (float) $p->get_price() ), $img, $hamp, $extra, array_map( 'intval', array_keys( $cids ) ), $gi );
	}

	$c = array();
	foreach ( $cats as $cid => $v ) {
		$c[ $cid ] = array( $v[0], $v[1], $v[3] );
	}
	$g = array();
	foreach ( $rules as $r ) {
		$g[] = $r[0];
	}
	return array(
		'v'   => YK_SIDX_VER,
		't'   => time(),
		'n'   => count( $rows ),
		'u'   => $ubase,
		'all' => 'bunga flower flowers florist toko bunga kirim bunga jakarta kelapa gading yulika',
		'c'   => $c,
		'g'   => $g,
		'd'   => $rows,
	);
}

function yk_sidx_rebuild( $force = false ) {
	if ( ! $force && get_transient( 'yk_sidx_lock' ) ) {
		return false;
	}
	set_transient( 'yk_sidx_lock', 1, 90 );
	$data = yk_sidx_build();
	if ( ! $data ) {
		delete_transient( 'yk_sidx_lock' );
		return false;
	}
	$json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	$path = yk_sidx_path();
	$tmp  = $path . '.tmp';
	$ok   = $json && false !== @file_put_contents( $tmp, $json ) && @rename( $tmp, $path ); // phpcs:ignore
	if ( $ok ) {
		update_option( 'yk_sidx_sig', yk_sidx_sig(), true );
		update_option( 'yk_sidx_info', array( 't' => time(), 'n' => $data['n'], 'b' => strlen( $json ) ), false );
	}
	delete_transient( 'yk_sidx_lock' );
	return $ok;
}

/* Tandai perlu dibuat ulang → dikerjakan sekali di akhir permintaan (setelah halaman terkirim) */
function yk_sidx_dirty() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	add_action( 'shutdown', function () {
		yk_sidx_rebuild();
	}, 20 );
}

add_action( 'init', function () {
	if ( get_option( 'yk_sidx_sig' ) !== yk_sidx_sig() || ! file_exists( yk_sidx_path() ) ) {
		yk_sidx_dirty(); // file ini baru di-deploy, musim berganti, atau file indeks hilang
	}
	if ( ! wp_next_scheduled( 'yk_sidx_cron' ) ) {
		wp_schedule_event( time() + 600, 'twicedaily', 'yk_sidx_cron' );
	}
}, 40 );
add_action( 'yk_sidx_cron', function () {
	yk_sidx_rebuild();
} );

foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'save_post_product', 'edited_product_cat', 'created_product_cat', 'delete_product_cat' ) as $yk_h ) {
	add_action( $yk_h, 'yk_sidx_dirty', 99, 0 );
}
foreach ( array( 'trashed_post', 'untrashed_post', 'deleted_post' ) as $yk_h ) {
	add_action( $yk_h, function ( $id ) {
		if ( 'product' === get_post_type( $id ) ) {
			yk_sidx_dirty();
		}
	}, 99 );
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $yk_h ) {
	add_action( $yk_h, function ( $mid, $oid, $key ) {
		if ( 'yk_caption' === $key || 'yk_seo_kw' === $key ) {
			yk_sidx_dirty();
		}
	}, 99, 3 );
}
unset( $yk_h );

/* Cadangan bila file statis belum ada / tidak bisa ditulis: /wp-json/yk/v1/sidx */
add_action( 'rest_api_init', function () {
	register_rest_route( 'yk/v1', '/sidx', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$path = yk_sidx_path();
			if ( ! file_exists( $path ) ) {
				yk_sidx_rebuild( true );
			}
			$data = file_exists( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : yk_sidx_build(); // phpcs:ignore
			return rest_ensure_response( is_array( $data ) ? $data : array( 'v' => YK_SIDX_VER, 'd' => array() ) );
		},
	) );
} );

/* Browser: kotak pencarian + saran instan + window.YKS (dipakai halaman /cari/). Murni JS, aman untuk halaman ter-cache. */
add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	$src = wp_parse_url( yk_sidx_url(), PHP_URL_PATH );
	?>
<script data-no-optimize="1" data-no-defer="1" data-cfasync="false">(function(){
var SRC=<?php echo wp_json_encode( (string) $src ); ?>,API='/wp-json/yk/v1/sidx',VER=<?php echo wp_json_encode( YK_SIDX_VER ); ?>,KEY='yk_sidx_v2',TTL=108e5,IDX=null,LOADING=null;
function norm(s){s=(s||'').toString().toLowerCase();try{s=s.normalize('NFD').replace(/[\u0300-\u036f]/g,'')}catch(e){}return s.replace(/[^a-z0-9 ]+/g,' ').replace(/\s+/g,' ').trim()}
function prep(raw){var c=raw.c||{},g=raw.g||[],u=raw.u||'',all=norm(raw.all||'');
return(raw.d||[]).map(function(r,o){var ca='',cw='';(r[7]||[]).forEach(function(i){var x=c[i];if(x){ca+=' '+x[0]+' '+x[1];cw+=' '+(x[2]||'')}});
/* nn = nama produk · s = nama SEO + caption + padanan kata dari nama · a = kategori + padanannya · w = judul SEO kategori (lemah) */
return{id:r[0],n:r[1],u:r[2],p:+r[3]||0,i:r[4]?(/^https?:/.test(r[4])?r[4]:u+r[4]):'',h:r[5],o:o,nn:' '+norm(r[1])+' ',s:' '+norm(r[6]+' '+(r[8]||[]).map(function(i){return g[i]||''}).join(' '))+' ',a:' '+norm(ca)+' '+all+' ',w:' '+norm(cw)+' '}})}
function get(url,opt){return fetch(url,opt).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){if(!j||!j.d||!j.d.length)throw 0;return j})}
function load(){if(IDX)return Promise.resolve(IDX);if(LOADING)return LOADING;
try{var c=JSON.parse(localStorage.getItem(KEY)||'null');if(c&&c.r&&c.r.v===VER&&Date.now()-c.t<TTL){IDX=prep(c.r);return Promise.resolve(IDX)}}catch(e){}
LOADING=get(SRC+'?v='+VER+'&h='+Math.floor(Date.now()/36e5),{credentials:'omit'}).catch(function(){return get(API,{credentials:'omit'})}).then(function(raw){IDX=prep(raw);try{localStorage.setItem(KEY,JSON.stringify({t:Date.now(),r:raw}))}catch(e){}return IDX}).catch(function(){LOADING=null;return[]});
return LOADING}
var STOP={untuk:1,buat:1,dan:1,and:1,'for':1,the:1,of:1,di:1,ke:1,yang:1,dengan:1,'with':1,a:1,an:1};
var FIX={boquet:'bouquet',bouqet:'bouquet',bouquete:'bouquet',bouket:'bouquet',buqet:'buket',bucket:'buket',bukett:'buket',hampres:'hampers',hampes:'hampers',hempers:'hampers',parcell:'parcel',parsell:'parsel',chrismas:'christmas',christmast:'christmas',crismas:'christmas',xmass:'xmas',aniversary:'anniversary',anniversari:'anniversary',aniv:'anniv',wisudah:'wisuda',mawr:'mawar',angrek:'anggrek',lilly:'lily',tulib:'tulip',hidrangea:'hydrangea',ultha:'ultah',coklat:'cokelat',kondolen:'condolence',standingflower:'standing',flowerboard:'board',flowerbox:'box'};
function toks(q){var t=norm(q).replace(/\bmerah (muda|jambu)\b/g,'pink').replace(/\b(merah|ungu|biru|hijau|kuning|pink|oranye|cokelat|coklat) (muda|tua)\b/g,'$1').split(' ').filter(Boolean).map(function(k){return FIX[k]||k});var s=t.filter(function(k){return!STOP[k]});return s.length?s:t}
function run(t,pre,weak){var out=[],ph=t.length>1?' '+t.join(' '):'',full=' '+t.join(' ')+' ';
for(var j=0;j<IDX.length;j++){var x=IDX[j],s=0,ok=true,f;
for(var i=0;i<t.length;i++){var k=(pre?' ':'')+t[i];
if(x.nn.indexOf(k)>-1){f=x.nn;s+=3;if(x.nn.indexOf(' '+t[i])===0)s+=2}
else if(x.s.indexOf(k)>-1){f=x.s;s+=2}
else if(x.a.indexOf(k)>-1){f=x.a;s+=1.5}
else if(weak&&x.w.indexOf(k)>-1){f=x.w;s+=0.2}
else{ok=false;break}
if(f.indexOf(' '+t[i]+' ')>-1)s+=1;/* kata utuh di atas awalan kata (lili vs lilac) */
if(!x.h)s+=0.5}
if(!ok)continue;
if(ph){if(x.nn.indexOf(ph)>-1)s+=6;else if(x.s.indexOf(ph)>-1)s+=4;else if(x.a.indexOf(ph)>-1)s+=3;else if(weak&&x.w.indexOf(ph)>-1)s+=1}
out.push({x:x,s:s,e:x.nn===full?1:0})}
return out}
/* 1) semua kata cocok di nama / nama SEO / kategori · 2) boleh lewat judul SEO kategori · 3) cocok sebagian kata */
function search(q){var t=toks(q);if(!t.length||!IDX)return[];var r=run(t,true,false);if(!r.length)r=run(t,true,true);if(!r.length)r=run(t,false,true);
return r.sort(function(a,b){return(b.e-a.e)||((b.x.p>0)-(a.x.p>0))||(b.s-a.s)||(a.x.o-b.x.o)}).map(function(r){return r.x})}
function rp(n){return n>0?'Rp'+Number(n).toLocaleString('id-ID'):'Tanya harga'}
function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML}
var YKS={load:load,search:search,rp:rp,esc:esc,v:VER};
try{Object.defineProperty(window,'YKS',{value:YKS,writable:false,configurable:true})}catch(e){window.YKS=YKS}
function build(){var hdr=document.querySelector('[data-elementor-type="header"]');if(!hdr)return;
var old=document.querySelector('.yk-sbar');if(old){if(old.getAttribute('data-v')===VER)return;old.parentNode.removeChild(old)}
var w=document.createElement('div');w.className='yk-sbar';w.setAttribute('data-v',VER);
w.innerHTML='<form action="/cari/" method="get" role="search" autocomplete="off"><input type="search" name="q" placeholder="Cari bunga, warna, atau kategori…" aria-label="Cari produk"><button class="yk-sgo" type="submit" aria-label="Cari"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></button><div class="yk-sdrop" role="listbox"></div></form>';
hdr.parentNode.insertBefore(w,hdr.nextSibling);
var inp=w.querySelector('input'),drop=w.querySelector('.yk-sdrop'),form=w.querySelector('form'),act=-1,tm;
var q0=new URLSearchParams(location.search).get('q');if(q0&&location.pathname.indexOf('/cari')===0)inp.value=q0;
var chips=['Bouquet','Merah','Pink','Putih','Tulip','Hampers','Boneka','Bunga matahari','Table Arrangements','Rp500 Ribu - 1 Juta'];
function showChips(){drop.innerHTML='<div class="yk-chips"><p>Pencarian populer</p>'+chips.map(function(c){return'<a class="yk-chip" href="/cari/?q='+encodeURIComponent(c)+'">'+c+'</a>'}).join('')+'</div>';drop.classList.add('show')}
function render(){var q=inp.value.trim();act=-1;if(!q){showChips();return}
load().then(function(){var r=search(q);if(inp.value.trim()!==q)return;
if(!r.length){drop.innerHTML='<div class="yk-none">Tidak ada hasil untuk “'+esc(q)+'”. Coba kata lain, atau <a href="https://wa.me/6281315881538?text='+encodeURIComponent('Halo Yulika Florist, saya cari '+q)+'" target="_blank" rel="noopener">tanya via WhatsApp</a>.</div>';drop.classList.add('show');return}
drop.innerHTML=r.slice(0,6).map(function(x){return'<a class="yk-sr" href="'+x.u+'"><img src="'+x.i+'" alt="" loading="lazy"><span><span class="yk-sn">'+esc(x.n)+'</span><span class="yk-sp">'+rp(x.p)+'</span></span></a>'}).join('')+'<a class="yk-sall" href="/cari/?q='+encodeURIComponent(q)+'">Lihat semua '+r.length+' hasil untuk “'+esc(q)+'” →</a>';drop.classList.add('show')})}
inp.addEventListener('focus',function(){load();render()});
inp.addEventListener('input',function(){clearTimeout(tm);tm=setTimeout(render,150)});
inp.addEventListener('keydown',function(e){var it=drop.querySelectorAll('a.yk-sr');
if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(!it.length)return;act=(act+(e.key==='ArrowDown'?1:-1)+it.length)%it.length;it.forEach(function(a,i){a.classList.toggle('act',i===act)})}
else if(e.key==='Enter'&&act>-1&&it[act]){e.preventDefault();location.href=it[act].href}
else if(e.key==='Escape'){drop.classList.remove('show')}});
form.addEventListener('submit',function(e){if(!inp.value.trim()){e.preventDefault();inp.focus()}});
document.addEventListener('click',function(e){if(!w.contains(e.target))drop.classList.remove('show')})}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',build);else build();
window.addEventListener('load',function(){setTimeout(function(){(window.requestIdleCallback||function(f){setTimeout(f,1)})(function(){load()})},2500)});
})();</script>
	<?php
}, 30 );
