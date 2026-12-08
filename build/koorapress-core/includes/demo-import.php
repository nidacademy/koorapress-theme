<?php
/**
 * Demo content importer (demo v2, 2026-12). Not loaded or hooked yet: require this file, then run
 * ka_demo_import( $step ) from WP-CLI or a maintenance script, in this order:
 *   media, terms, content, photos, pages, menus, plugins, settings
 * Each step is idempotent (IDs kept in option ka_demo_ids). "photos" downloads one
 * Pexels photo per demo post and stops after ~60 s; run it again until it returns
 * 'left' => 0. Pexels photos are not shipped with the theme (their terms forbid
 * passing the files on), so each site downloads them itself; a photo that fails
 * gets the bundled fallback-photo.webp.
 *
 * Data: demo/demo.json, built by build/demo-2026/make_demo.py from the live site.
 * Page content uses placeholders: {{cat_id:NAME}}, {{cat_url:NAME}}, {{page_url:KEY}}.
 */
defined( 'ABSPATH' ) || exit;

function ka_demo_data() {
	static $data = null;
	if ( null === $data ) {
		$data = json_decode( (string) file_get_contents( KA_DIR . 'demo/demo.json' ), true );
	}
	return $data;
}

function ka_demo_ids( $patch = null ) {
	$ids = get_option( 'ka_demo_ids', array() );
	if ( ! is_array( $ids ) || 2 !== (int) ( $ids['version'] ?? 0 ) ) {
		$ids = array( 'version' => 2 ); // IDs of the old (v1) demo mean nothing here.
	}
	if ( is_array( $patch ) ) {
		$ids = array_replace_recursive( $ids, $patch );
		update_option( 'ka_demo_ids', $ids, false );
	}
	return $ids;
}

function ka_demo_find( $type, $title ) {
	$ids = get_posts( array( 'post_type' => $type, 'title' => $title, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
	return $ids ? (int) $ids[0] : 0;
}

function ka_demo_steps() {
	return array( 'media', 'terms', 'content', 'photos', 'pages', 'menus', 'plugins', 'settings' );
}

function ka_demo_import( $step ) {
	if ( ! in_array( $step, ka_demo_steps(), true ) ) {
		return new WP_Error( 'ka_step', 'Unknown step' );
	}
	$fn = 'ka_demo_step_' . $step;
	wp_defer_term_counting( true );
	$res = $fn( ka_demo_data() );
	wp_defer_term_counting( false );
	return $res;
}

function ka_demo_author() {
	return (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 1 );
}

/** Adds a local file to the media library; returns the attachment ID or WP_Error. */
function ka_demo_add_file( $file, $name, $title, $alt, $parent = 0 ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up = wp_upload_bits( $name, null, (string) file_get_contents( $file ) );
	if ( ! empty( $up['error'] ) ) {
		return new WP_Error( 'ka_media', $up['error'] );
	}
	$att = wp_insert_attachment( array(
		'post_title'     => $title,
		'post_mime_type' => wp_check_filetype( $up['file'] )['type'],
		'post_status'    => 'inherit',
	), $up['file'], $parent );
	if ( is_wp_error( $att ) ) {
		return $att;
	}
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att, '_ka_demo', '2' );
	return (int) $att;
}

/* ---------- media: the theme's own files (logo, icon, fallback photo) ---------- */
function ka_demo_step_media( $d ) {
	$files = array(
		'koorapress-logo' => array( 'koorapress-logo.png', 'شعار KooraPress' ),
		'koorapress-icon' => array( 'koorapress-icon.png', 'أيقونة KooraPress' ),
		'fallback-photo'  => array( 'fallback-photo.webp', 'ملعب كرة قدم تحت الأضواء' ),
	);
	$ids  = ka_demo_ids();
	$done = 0;
	foreach ( $files as $key => $f ) {
		if ( ! empty( $ids['media'][ $key ] ) && get_post( $ids['media'][ $key ] ) ) {
			continue;
		}
		$att = ka_demo_add_file( KA_DIR . 'demo/images/' . $f[0], $f[0], $f[1], $f[1] );
		if ( is_wp_error( $att ) ) {
			return $att;
		}
		ka_demo_ids( array( 'media' => array( $key => $att ) ) );
		$done++;
	}
	return array( 'media' => $done );
}

/* ---------- terms: countries and categories ---------- */
function ka_demo_step_terms( $d ) {
	$out = array( 'country' => array(), 'cat' => array() );
	foreach ( $d['countries'] as $c ) {
		$t = term_exists( $c['name'], 'ka_country' );
		if ( ! $t ) {
			$t = wp_insert_term( $c['name'], 'ka_country', array( 'slug' => $c['name'] ) );
		}
		if ( is_wp_error( $t ) ) {
			continue;
		}
		$tid = (int) ( is_array( $t ) ? $t['term_id'] : $t );
		update_term_meta( $tid, 'ka_flag', $c['flag'] );
		$out['country'][ $c['name'] ] = $tid;
	}
	foreach ( $d['categories'] as $c ) {
		if ( ! empty( $c['default'] ) && get_option( 'default_category' ) ) {
			$tid = (int) get_option( 'default_category' );
			wp_update_term( $tid, 'category', array( 'name' => $c['name'], 'slug' => $c['slug'] ) );
		} else {
			$t = term_exists( $c['slug'], 'category' );
			if ( ! $t ) {
				$t = term_exists( $c['name'], 'category' );
			}
			if ( ! $t ) {
				$t = wp_insert_term( $c['name'], 'category', array( 'slug' => $c['slug'] ) );
			}
			if ( is_wp_error( $t ) ) {
				continue;
			}
			$tid = (int) ( is_array( $t ) ? $t['term_id'] : $t );
		}
		$out['cat'][ $c['name'] ] = $tid;
	}
	ka_demo_ids( $out );
	return array( 'countries' => count( $out['country'] ), 'categories' => count( $out['cat'] ) );
}

/* ---------- competitions, teams, posts ---------- */
function ka_demo_step_content( $d ) {
	$ids    = ka_demo_ids();
	$author = ka_demo_author();
	$comp   = array();
	foreach ( $d['competitions'] as $c ) {
		$id = ka_demo_find( 'ka_competition', $c['title'] );
		if ( ! $id ) {
			$id = wp_insert_post( array( 'post_type' => 'ka_competition', 'post_status' => 'publish', 'post_title' => $c['title'], 'post_name' => $c['slug'], 'post_content' => $c['content'], 'menu_order' => $c['order'], 'post_author' => $author ) );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, 'ka_icon', $c['icon'] );
		update_post_meta( $id, 'ka_featured', $c['featured'] ? '1' : '' );
		update_post_meta( $id, 'ka_season', $c['season'] );
		update_post_meta( $id, 'ka_in_menu', $c['in_menu'] ? '1' : '0' );
		update_post_meta( $id, 'ka_in_tables', $c['in_tables'] ? '1' : '0' );
		if ( $c['ps_path'] && ! get_post_meta( $id, 'ka_ps_path', true ) ) {
			update_post_meta( $id, 'ka_ps_path', $c['ps_path'] );
		}
		if ( $c['country'] && ! empty( $ids['country'][ $c['country'] ] ) ) {
			wp_set_object_terms( $id, array( (int) $ids['country'][ $c['country'] ] ), 'ka_country' );
		}
		$comp[ $c['title'] ] = (int) $id;
	}
	$team = array();
	foreach ( $d['teams'] as $t ) {
		$id = ka_demo_find( 'ka_team', $t['title'] );
		if ( ! $id ) {
			$id = wp_insert_post( array( 'post_type' => 'ka_team', 'post_status' => 'publish', 'post_title' => $t['title'], 'post_name' => $t['slug'], 'post_content' => $t['content'], 'menu_order' => $t['order'], 'post_author' => $author ) );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		foreach ( array( 'short', 'color', 'color2', 'founded', 'stadium', 'ps_name', 'ps_logo' ) as $k ) {
			update_post_meta( $id, 'ka_' . $k, $t[ $k ] );
		}
		update_post_meta( $id, 'ka_in_menu', $t['in_menu'] ? '1' : '0' );
		update_post_meta( $id, 'ka_competition', $comp[ $t['competition'] ] ?? 0 );
		if ( $t['country'] && ! empty( $ids['country'][ $t['country'] ] ) ) {
			wp_set_object_terms( $id, array( (int) $ids['country'][ $t['country'] ] ), 'ka_country' );
		}
		$team[ $t['title'] ] = (int) $id;
	}
	$posts = array();
	$now   = time();
	foreach ( $d['posts'] as $i => $p ) {
		$id = ka_demo_find( 'post', $p['title'] );
		if ( ! $id ) {
			$ts  = $now - $p['hours_ago'] * HOUR_IN_SECONDS;
			$cat = array();
			foreach ( $p['categories'] as $n ) {
				if ( ! empty( $ids['cat'][ $n ] ) ) {
					$cat[] = (int) $ids['cat'][ $n ];
				}
			}
			$id = wp_insert_post( array(
				'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $p['title'], 'post_excerpt' => $p['excerpt'],
				'post_content' => $p['content'], 'post_author' => $author, 'comment_status' => 'open',
				'post_date' => wp_date( 'Y-m-d H:i:s', $ts ), 'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $ts ),
				'post_category' => $cat,
			) );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, 'ka_views', (int) $p['views'] );
		update_post_meta( $id, '_ka_demo', '2' );
		$posts[ $i ] = (int) $id;
	}
	// Delete WordPress's sample post if it is still there.
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello ) {
		wp_delete_post( $hello->ID, true );
	}
	ka_demo_ids( array( 'comp' => $comp, 'team' => $team, 'posts' => $posts ) );
	return array( 'competitions' => count( $comp ), 'teams' => count( $team ), 'posts' => count( $posts ) );
}

/* ---------- photos: download each post's Pexels photo, save it as WebP ---------- */
function ka_demo_step_photos( $d ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$ids   = ka_demo_ids();
	$start = microtime( true );
	$left  = 0;
	$done  = 0;
	$fail  = 0;
	foreach ( $d['posts'] as $i => $p ) {
		$pid = (int) ( $ids['posts'][ $i ] ?? 0 );
		if ( ! $pid || ! get_post( $pid ) ) {
			continue;
		}
		$cur = (int) get_post_thumbnail_id( $pid );
		if ( $cur && get_post_meta( $cur, '_ka_photo_credit', true ) ) {
			continue; // already has its photo
		}
		if ( microtime( true ) - $start > 60 ) {
			$left++;
			continue;
		}
		$att = ka_demo_fetch_photo( $p, $pid, $i );
		if ( is_wp_error( $att ) ) {
			$fail++;
			if ( ! $cur && ! empty( $ids['media']['fallback-photo'] ) ) {
				set_post_thumbnail( $pid, (int) $ids['media']['fallback-photo'] );
			}
			continue;
		}
		set_post_thumbnail( $pid, $att );
		$done++;
	}
	return array( 'photos' => $done, 'failed' => $fail, 'left' => $left );
}

function ka_demo_fetch_photo( $p, $pid, $i ) {
	$ph  = $p['photo'];
	$tmp = download_url( $ph['url'], 30 );
	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}
	$ed = wp_get_image_editor( $tmp );
	if ( is_wp_error( $ed ) ) {
		@unlink( $tmp );
		return $ed;
	}
	$ed->resize( 1200, 675, true );
	$webp = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	$out  = $ed->save( $tmp . ( $webp ? '.webp' : '.jpg' ), $webp ? 'image/webp' : 'image/jpeg' );
	@unlink( $tmp );
	if ( is_wp_error( $out ) ) {
		return $out;
	}
	$name = sprintf( 'ka-demo-%02d-%d.%s', $i + 1, (int) $ph['pexels'], $webp ? 'webp' : 'jpg' );
	$att  = ka_demo_add_file( $out['path'], $name, $p['title'], $p['title'], $pid );
	@unlink( $out['path'] );
	if ( ! is_wp_error( $att ) ) {
		update_post_meta( $att, '_ka_photo_credit', $ph['by'] . ' / Pexels #' . (int) $ph['pexels'] );
	}
	return $att;
}

/* ---------- pages ---------- */
function ka_demo_upsert_page( $title, $slug, $content, $template = '' ) {
	$existing = get_page_by_path( $slug );
	$args     = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'comment_status' => 'closed' );
	if ( $existing ) {
		$args['ID'] = $existing->ID;
		$id         = wp_update_post( $args );
	} else {
		$id = wp_insert_post( $args );
	}
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', $template ? $template : 'default' );
	}
	return (int) $id;
}

/** Fills the page placeholders with this site's IDs and links. */
function ka_demo_fill( $html, $ids ) {
	return preg_replace_callback( '/\{\{(cat_id|cat_url|page_url):([^}]+)\}\}/u', function ( $m ) use ( $ids ) {
		if ( 'page_url' === $m[1] ) {
			$id = (int) ( $ids['pages'][ $m[2] ] ?? 0 );
			return $id ? esc_url( get_permalink( $id ) ) : '#';
		}
		$cat = (int) ( $ids['cat'][ $m[2] ] ?? 0 );
		if ( 'cat_id' === $m[1] ) {
			return (string) $cat;
		}
		$url = $cat ? get_category_link( $cat ) : '';
		return $url && ! is_wp_error( $url ) ? esc_url( $url ) : '#';
	}, $html );
}

function ka_demo_step_pages( $d ) {
	$p = array();
	// First every page (so their links exist), then fill the placeholders.
	foreach ( $d['pages'] as $pg ) {
		$p[ $pg['key'] ] = ka_demo_upsert_page( $pg['title'], $pg['slug'], '', $pg['template'] );
	}
	ka_demo_ids( array( 'pages' => $p ) );
	$ids = ka_demo_ids();
	foreach ( $d['pages'] as $pg ) {
		if ( '' !== $pg['content'] ) {
			wp_update_post( array( 'ID' => $p[ $pg['key'] ], 'post_content' => ka_demo_fill( $pg['content'], $ids ) ) );
		}
	}
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $p['home'] );
	update_option( 'page_for_posts', $p['news'] );
	update_option( 'wp_page_for_privacy_policy', $p['privacy'] );
	// No leaderboard (970×250) or phone banner (320×100) on the legal, About and Contact pages (the page's own ad switches; they can be turned back on there).
	foreach ( array( 'privacy', 'terms', 'about', 'contact' ) as $k ) {
		if ( ! empty( $p[ $k ] ) ) {
			update_post_meta( $p[ $k ], KA_HIDE_LEADERBOARD, true );
			update_post_meta( $p[ $k ], '_ka_hide_ad_mobile', true );
		}
	}
	return $p;
}

/* ---------- navigation ---------- */
function ka_nav_link( $label, $url ) {
	return '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'url' => $url, 'kind' => 'custom', 'isTopLevelLink' => true ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
}

function ka_nav_post_link( $id, $top = false ) {
	$a = array( 'label' => get_the_title( $id ), 'type' => get_post_type( $id ), 'id' => (int) $id, 'url' => get_permalink( $id ), 'kind' => 'post-type' );
	if ( $top ) {
		$a['isTopLevelLink'] = true;
	}
	return '<!-- wp:navigation-link ' . wp_json_encode( $a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
}

function ka_nav_submenu( $label, $url, $children, $page = 0 ) {
	$a = $page ? array( 'label' => $label, 'type' => 'page', 'id' => (int) $page, 'url' => $url, 'kind' => 'post-type' ) : array( 'label' => $label, 'url' => $url, 'kind' => 'custom' );
	return '<!-- wp:navigation-submenu ' . wp_json_encode( $a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' -->' . implode( '', $children ) . '<!-- /wp:navigation-submenu -->';
}

function ka_demo_upsert_nav( $slug, $title, $content ) {
	$id   = function_exists( 'koorapress_nav_ref' ) ? koorapress_nav_ref( $slug ) : 0;
	$args = array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content );
	if ( $id ) {
		$args['ID'] = $id;
		return wp_update_post( $args );
	}
	return wp_insert_post( $args );
}

function ka_demo_step_menus( $d ) {
	$ids   = ka_demo_ids();
	$pg    = $ids['pages'];
	$comps = array();
	foreach ( $d['competitions'] as $c ) {
		if ( $c['in_menu'] && ! empty( $ids['comp'][ $c['title'] ] ) ) {
			$comps[] = ka_nav_post_link( $ids['comp'][ $c['title'] ] );
		}
	}
	$teams = array();
	foreach ( $d['teams'] as $t ) {
		if ( $t['in_menu'] && ! empty( $ids['team'][ $t['title'] ] ) ) {
			$teams[] = ka_nav_post_link( $ids['team'][ $t['title'] ] );
		}
	}
	$primary = ka_nav_link( 'الرئيسية', home_url( '/' ) )
		. ka_nav_post_link( $pg['today'], true )
		. ka_nav_post_link( $pg['standings'], true )
		. ka_nav_post_link( $pg['news'], true )
		. ka_nav_submenu( get_the_title( $pg['leagues'] ), get_permalink( $pg['leagues'] ), $comps, $pg['leagues'] )
		. ka_nav_submenu( 'فرق', '#', $teams );
	$footer = '';
	foreach ( array( 'about', 'contact' ) as $k ) { // Older demo files have no About / Contact page.
		if ( ! empty( $pg[ $k ] ) ) {
			$footer .= ka_nav_link( get_the_title( $pg[ $k ] ), get_permalink( $pg[ $k ] ) );
		}
	}
	$footer .= ka_nav_link( 'ملفات الارتباط', '#cookies' )
		. ka_nav_link( 'سياسة الخصوصية', get_permalink( $pg['privacy'] ) )
		. ka_nav_link( 'الشروط والأحكام', get_permalink( $pg['terms'] ) );
	$a = ka_demo_upsert_nav( 'primary-menu', 'القائمة الرئيسية', $primary );
	$b = ka_demo_upsert_nav( 'footer-menu', 'قائمة التذييل', $footer );
	ka_demo_ids( array( 'nav' => array( 'primary' => $a, 'footer' => $b ) ) );
	return array( 'primary' => $a, 'footer' => $b );
}

/* ---------- plugins: install and activate the demo's plugins from wordpress.org ---------- */
function ka_demo_step_plugins( $d ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	$out    = array( 'active' => array(), 'skipped' => array(), 'failed' => array() );
	$server = isset( $_SERVER['SERVER_SOFTWARE'] ) ? (string) $_SERVER['SERVER_SOFTWARE'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( (array) ( $d['site']['plugins'] ?? array() ) as $pl ) {
		if ( 'litespeed' === ( $pl['only'] ?? '' ) && false === stripos( $server, 'litespeed' ) ) {
			$out['skipped'][] = $pl['name']; // Its cache only works on LiteSpeed servers.
			continue;
		}
		if ( is_plugin_active( $pl['file'] ) ) {
			$out['active'][] = $pl['name'];
			continue;
		}
		if ( ! file_exists( WP_PLUGIN_DIR . '/' . $pl['file'] ) ) {
			if ( 'direct' !== get_filesystem_method() || ! WP_Filesystem() ) {
				$out['failed'][] = $pl['name'];
				continue;
			}
			$api = plugins_api( 'plugin_information', array( 'slug' => $pl['slug'], 'fields' => array( 'sections' => false ) ) );
			if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
				$out['failed'][] = $pl['name'];
				continue;
			}
			$up = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
			$up->install( $api->download_link );
			wp_clean_plugins_cache();
			if ( ! file_exists( WP_PLUGIN_DIR . '/' . $pl['file'] ) ) {
				$out['failed'][] = $pl['name'];
				continue;
			}
		}
		$on = activate_plugin( $pl['file'] );
		if ( is_wp_error( $on ) ) {
			$out['failed'][] = $pl['name'];
			continue;
		}
		$out['active'][] = $pl['name'];
	}
	return $out;
}

/* ---------- settings (logo, icon, permalinks) ---------- */
function ka_demo_step_settings( $d ) {
	$ids  = ka_demo_ids();
	$logo = (int) ( $ids['media']['koorapress-logo'] ?? 0 );
	$icon = (int) ( $ids['media']['koorapress-icon'] ?? 0 );
	if ( $logo ) {
		update_option( 'site_logo', $logo );
		set_theme_mod( 'custom_logo', $logo );
	}
	if ( $icon ) {
		update_option( 'site_icon', $icon );
	}
	update_option( 'permalink_structure', '/%category%/أخبار/%postname%/' );
	update_option( 'ka_cookie_banner', 1 );
	update_option( 'date_format', 'j F Y' );
	update_option( 'time_format', 'H:i' );
	ka_demo_site_settings( (array) ( $d['site'] ?? array() ) );
	flush_rewrite_rules( false );
	return array( 'logo' => $logo, 'icon' => $icon, 'lang' => ka_demo_set_arabic() );
}

/** Whether the site still has WordPress's default time zone (UTC, no city), so the demo may set its own. */
function ka_demo_timezone_untouched() {
	$tz = (string) get_option( 'timezone_string' );
	return in_array( $tz, array( '', 'UTC', 'Etc/UTC', 'UTC+0' ), true ) && 0.0 === (float) get_option( 'gmt_offset' );
}

/**
 * The demo site's settings: time zone (Casablanca, only over WordPress's default) and formats, tagline (only while it is WordPress's default),
 * the whole Customizer look (KooraPress settings are replaced, not merged), header and footer
 * builders, ads switches, cookie banner and the ProScores colours. The site title stays the user's.
 */
function ka_demo_site_settings( $site ) {
	foreach ( (array) ( $site['core'] ?? array() ) as $k => $v ) {
		// The time zone (Casablanca by default) only replaces WordPress's untouched one: UTC, no city picked.
		if ( 'timezone_string' === $k && ! ka_demo_timezone_untouched() ) {
			continue;
		}
		update_option( $k, $v );
	}
	$tag = (string) get_option( 'blogdescription' );
	if ( ! empty( $site['tagline'] ) && ( '' === $tag || __( 'Just another WordPress site' ) === $tag || 'Just another WordPress site' === $tag ) ) {
		update_option( 'blogdescription', $site['tagline'] );
	}
	if ( ! empty( $site['cz'] ) ) {
		global $wpdb;
		foreach ( (array) $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'ka\\_cz\\_%'" ) as $name ) {
			delete_option( $name );
		}
		foreach ( (array) $site['cz'] as $k => $v ) {
			update_option( 'ka_cz_' . $k, $v );
		}
		update_option( 'ka_look_seeded', 'demo', false );
		update_option( 'ka_layout_migrated', 1 );
	}
	foreach ( (array) ( $site['ka'] ?? array() ) as $k => $v ) {
		if ( 0 === strpos( $k, 'ka_' ) ) {
			update_option( $k, $v );
		}
	}
	if ( ! empty( $site['proscores'] ) ) {
		update_option( 'proscores_settings_options', array_merge( (array) get_option( 'proscores_settings_options', array() ), (array) $site['proscores'] ) );
		update_option( 'ka_ps_configured', 1 );
	}
}

/**
 * Site language → Arabic (the demo and theme are Arabic, right to left). Downloads WordPress's
 * Arabic language pack when it is missing. The admin running the import keeps the dashboard
 * language they have now (saved as their own profile language), as on the KooraPress site.
 *
 * @return bool Whether the site language is Arabic now.
 */
function ka_demo_set_arabic() {
	if ( 'ar' === get_option( 'WPLANG' ) ) {
		return true;
	}
	$before = get_locale();
	if ( ! in_array( 'ar', get_available_languages(), true ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		if ( ! wp_can_install_language_pack() || 'ar' !== wp_download_language_pack( 'ar' ) ) {
			return false;
		}
	}
	$user = get_current_user_id();
	if ( $user && ! get_user_meta( $user, 'locale', true ) ) {
		update_user_meta( $user, 'locale', $before ? $before : 'en_US' );
	}
	update_option( 'WPLANG', 'ar' );
	return true;
}

/* ---------- remove: delete what the import added ---------- */

/** Demo items that still exist, by kind (IDs from ka_demo_ids()). */
function ka_demo_items() {
	$ids  = ka_demo_ids();
	$out  = array( 'post' => array(), 'page' => array(), 'league' => array(), 'menu' => array(), 'media' => array() );
	$keep = function ( $list ) {
		return array_values( array_filter( array_map( 'intval', (array) $list ), 'get_post' ) );
	};
	$out['post']   = $keep( $ids['posts'] ?? array() );
	$out['page']   = $keep( $ids['pages'] ?? array() );
	$out['league'] = $keep( array_merge( array_values( (array) ( $ids['comp'] ?? array() ) ), array_values( (array) ( $ids['team'] ?? array() ) ) ) );
	$out['menu']   = $keep( $ids['nav'] ?? array() );
	$media         = array_values( (array) ( $ids['media'] ?? array() ) );
	foreach ( $out['post'] as $pid ) {
		$thumb = (int) get_post_thumbnail_id( $pid );
		if ( $thumb && get_post_meta( $thumb, '_ka_photo_credit', true ) ) {
			$media[] = $thumb;
		}
	}
	$out['media'] = $keep( array_unique( $media ) );
	return $out;
}

/** Whether any demo item is still on the site. */
function ka_demo_has_items() {
	foreach ( ka_demo_items() as $list ) {
		if ( $list ) {
			return true;
		}
	}
	return false;
}

/**
 * Deletes the demo content for good: posts, pages, leagues, teams, menus, photos and logo, then
 * categories and countries nobody uses any more. Anything edited after the import is kept, and so
 * is a photo or logo still used by kept content. Site settings (language, link format) stay.
 *
 * @return array Counts of what was deleted and kept.
 */
function ka_demo_remove() {
	$items = ka_demo_items();
	$since = (int) get_option( 'ka_demo_done' );
	$since = $since ? $since + 60 : time();
	$gone  = array( 'posts' => 0, 'pages' => 0, 'leagues' => 0, 'menus' => 0, 'media' => 0, 'terms' => 0 );
	$kept  = array();
	$names = array( 'post' => 'posts', 'page' => 'pages', 'league' => 'leagues', 'menu' => 'menus' );
	foreach ( $names as $kind => $key ) {
		foreach ( $items[ $kind ] as $id ) {
			$p = get_post( $id );
			if ( strtotime( $p->post_modified_gmt . ' UTC' ) > $since ) {
				$kept[] = $id; // Changed by someone after the import.
				continue;
			}
			if ( wp_delete_post( $id, true ) ) {
				$gone[ $key ]++;
			}
		}
	}
	// Media still used by kept content or picked again as logo/icon after the import stays.
	$used = array();
	foreach ( $kept as $id ) {
		$used[] = (int) get_post_thumbnail_id( $id );
	}
	foreach ( $items['media'] as $id ) {
		if ( in_array( $id, $used, true ) ) {
			continue;
		}
		if ( wp_delete_attachment( $id, true ) ) {
			$gone['media']++;
		}
	}
	// Settings that pointed at deleted things.
	foreach ( array( 'site_logo', 'site_icon' ) as $opt ) {
		$v = (int) get_option( $opt );
		if ( $v && ! get_post( $v ) ) {
			delete_option( $opt );
		}
	}
	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo && ! get_post( $logo ) ) {
		remove_theme_mod( 'custom_logo' );
	}
	if ( 'page' === get_option( 'show_on_front' ) && ! get_post( (int) get_option( 'page_on_front' ) ) ) {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}
	foreach ( array( 'page_for_posts', 'wp_page_for_privacy_policy' ) as $opt ) {
		$v = (int) get_option( $opt );
		if ( $v && ! get_post( $v ) ) {
			update_option( $opt, 0 );
		}
	}
	// Categories and countries the demo added that are now empty (never the default category).
	$ids = ka_demo_ids();
	$def = (int) get_option( 'default_category' );
	$sets = array( array( 'category', $ids['cat'] ?? array() ), array( 'category', $ids['cat'] ?? array() ), array( 'ka_country', $ids['country'] ?? array() ) );
	foreach ( $sets as list( $tax, $list ) ) { // Categories twice: a parent is empty only once its children are gone.
		clean_term_cache( array_map( 'intval', (array) $list ), $tax );
		foreach ( (array) $list as $tid ) {
			$tid = (int) $tid;
			if ( ! $tid || ( 'category' === $tax && $tid === $def ) ) {
				continue;
			}
			$t = get_term( $tid, $tax );
			if ( ! $t || is_wp_error( $t ) ) {
				continue;
			}
			$used = 'ka_country' === $tax
				? (bool) get_objects_in_term( $tid, $tax )
				: ( (int) $t->count > 0 || get_term_children( $tid, $tax ) );
			if ( ! $used && ! is_wp_error( wp_delete_term( $tid, $tax ) ) ) {
				$gone['terms']++;
			}
		}
	}
	delete_option( 'ka_demo_ids' );
	delete_option( 'ka_demo_done' );
	delete_option( 'ka_demo_running' );
	flush_rewrite_rules( false );
	return array( 'deleted' => $gone, 'kept' => count( $kept ) );
}
