<?php
/**
 * KooraPress dashboard: one place to manage the site's leagues and teams.
 *
 * Overview, Leagues and Teams screens. Every change saves straight away (REST) and rebuilds
 * the header menu's "قائمة الدوريات" and "فرق" dropdowns, so nobody has to edit the menu.
 * Leagues switched on for tables also make up the "جدول الترتيب" page.
 */
defined( 'ABSPATH' ) || exit;

const KA_DASH_SLUG = 'koorapress';
const KA_DASH_NAV  = 156; // Header navigation (القائمة الرئيسية).

/* ---------------------------------------------------------------- Admin menu */

function ka_dash_icon() {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M5.07 1.00 L9.49 1.00 L7.97 8.65 L9.84 5.73 L13.23 1.00 L18.42 1.00 L12.21 9.28 L15.22 19.00 L10.28 19.00 L8.32 11.90 L7.20 12.59 L6.00 19.00 L1.58 19.00 L3.47 9.28Z"/></svg>'; // The K from the KooraPress logo.
	return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

/* Old bookmarks (admin.php?page=kora-dash) open the renamed screen. */
add_action( 'admin_page_access_denied', function () {
	if ( isset( $_GET['page'] ) && 'kora-dash' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args         = array_map( 'sanitize_text_field', wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args['page'] = KA_DASH_SLUG;
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}
} );

add_action( 'admin_menu', function () {
	add_menu_page( 'KooraPress', 'KooraPress', 'edit_posts', KA_DASH_SLUG, 'ka_dash_page', ka_dash_icon(), 2.1 );
	add_submenu_page( KA_DASH_SLUG, 'KooraPress', 'Overview', 'edit_posts', KA_DASH_SLUG, 'ka_dash_page' );
	add_submenu_page( KA_DASH_SLUG, 'Leagues · KooraPress', 'Leagues', 'edit_posts', KA_DASH_SLUG . '&tab=leagues', '__return_null' );
	add_submenu_page( KA_DASH_SLUG, 'Teams · KooraPress', 'Teams', 'edit_posts', KA_DASH_SLUG . '&tab=teams', '__return_null' );
}, 9 );

/* Old separate menus fold into KooraPress; their screens keep working from there. */
add_filter( 'register_post_type_args', function ( $args, $type ) {
	if ( 'ka_match' === $type ) {
		$args['show_in_menu'] = false; // Scores come from the ProScores widget; no matches are used.
	}
	if ( 'ka_competition' === $type || 'ka_team' === $type ) {
		$args['show_in_menu'] = false;
	}
	return $args;
}, 10, 2 );

/* Highlight the right submenu item for each tab and for the moved pages. */
add_filter( 'parent_file', function ( $parent ) {
	global $plugin_page, $typenow;
	if ( in_array( $plugin_page, array( 'ka-ps-leagues', 'ka-ps-names', 'ka-demo', KA_DASH_SLUG ), true ) || in_array( $typenow, array( 'ka_competition', 'ka_team' ), true ) ) {
		return KA_DASH_SLUG;
	}
	return $parent;
} );
add_filter( 'submenu_file', function ( $file ) {
	global $plugin_page, $typenow;
	if ( KA_DASH_SLUG === $plugin_page && ! empty( $_GET['tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return KA_DASH_SLUG . '&tab=' . sanitize_key( $_GET['tab'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	if ( 'ka_competition' === $typenow ) {
		return KA_DASH_SLUG . '&tab=leagues';
	}
	if ( 'ka_team' === $typenow ) {
		return KA_DASH_SLUG . '&tab=teams';
	}
	return $file;
} );

/* ---------------------------------------------------------------- Data */

function ka_dash_country( $id ) {
	$terms = get_the_terms( $id, 'ka_country' );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
}

function ka_dash_flag( $on ) {
	return '1' === (string) $on || true === $on;
}

/** League id from a stored path like /a/50/league/england-premier-league/. */
function ka_dash_league_id( $path ) {
	return preg_match( '#/a/(\d+)/#', (string) $path, $m ) ? (int) $m[1] : 0;
}

/** Published leagues (what the site shows); pass true to include leagues switched off (drafts). */
/** "England Premier League" from /a/50/league/england-premier-league/ (for leagues not seen lately). */
function ka_dash_name_from_path( $path, $lid ) {
	$slug = preg_match( '#/league/([a-z0-9-]+)/?#', (string) $path, $m ) ? $m[1] : '';
	if ( ! $slug || 'league' === $slug ) {
		return '#' . $lid;
	}
	return ucwords( str_replace( '-', ' ', $slug ) ) . ' · #' . $lid;
}

function ka_dash_leagues( $with_off = false ) {
	return get_posts( array(
		'post_type'   => 'ka_competition',
		'post_status' => $with_off ? array( 'publish', 'draft' ) : 'publish',
		'numberposts' => -1,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
}

function ka_dash_teams() {
	return get_posts( array(
		'post_type'   => 'ka_team',
		'post_status' => 'publish',
		'numberposts' => -1,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
}

function ka_dash_league_row( WP_Post $c ) {
	$path = (string) get_post_meta( $c->ID, 'ka_ps_path', true );
	$lid  = ka_dash_league_id( $path );
	$seen = function_exists( 'ka_ps_seen' ) ? ka_ps_seen() : array();
	return array(
		'id'       => $c->ID,
		'title'    => $c->post_title,
		'country'  => ka_dash_country( $c->ID ),
		'icon'     => (string) get_post_meta( $c->ID, 'ka_icon', true ),
		'logo'     => ka_competition_logo_url( $c->ID ),
		'logoId'   => (int) get_post_meta( $c->ID, 'ka_logo', true ),
		'flag'     => ka_competition_flag_url( $c->ID ),
		'league'   => $lid,
		'leagueName' => $lid ? ( isset( $seen[ $lid ] ) ? $seen[ $lid ]['c'] . ' | ' . $seen[ $lid ]['n'] : ka_dash_name_from_path( $path, $lid ) ) : '',
		'auto'     => (bool) get_post_meta( $c->ID, 'ka_ps_auto', true ),
		'live'     => 'publish' === $c->post_status,
		'menu'     => ka_dash_flag( get_post_meta( $c->ID, 'ka_in_menu', true ) ),
		'tables'   => ka_dash_flag( get_post_meta( $c->ID, 'ka_in_tables', true ) ),
		'url'      => get_permalink( $c ),
		'edit'     => get_edit_post_link( $c->ID, 'raw' ),
	);
}

function ka_dash_team_row( WP_Post $t ) {
	$en     = (string) get_post_meta( $t->ID, 'ka_ps_name', true );
	$crests = function_exists( 'ka_ps_logos_map' ) ? ka_ps_logos_map() : array();
	$comp   = (int) get_post_meta( $t->ID, 'ka_competition', true );
	return array(
		'id'          => $t->ID,
		'title'       => $t->post_title,
		'en'          => $en,
		'crest'       => ( $en && isset( $crests[ $en ] ) ) ? (int) $crests[ $en ] : 0,
		'competition' => $comp,
		'country'     => ka_dash_country( $t->ID ),
		'menu'        => ka_dash_flag( get_post_meta( $t->ID, 'ka_in_menu', true ) ),
		'url'         => get_permalink( $t ),
		'edit'        => get_edit_post_link( $t->ID, 'raw' ),
	);
}

/**
 * First run: switch on what the site shows today, so nothing changes until you edit it.
 * Leagues in the header dropdown → "menu"; leagues on جدول الترتيب → "tables"; teams in the
 * header dropdown → "menu". Order follows the current menu.
 */
function ka_dash_seed() {
	if ( get_option( 'ka_dash_seeded' ) ) {
		return;
	}
	$nav     = get_post( KA_DASH_NAV );
	$in_menu = array();
	if ( $nav && preg_match_all( '#"type":"(ka_competition|ka_team)","id":(\d+)#', $nav->post_content, $m ) ) {
		$in_menu = array_map( 'intval', $m[2] );
	}
	$tables = array( 29, 28, 30, 35, 36, 27, 31, 26, 33 );
	$order  = array_values( array_unique( array_merge( $in_menu, $tables ) ) );
	foreach ( array_merge( ka_dash_leagues(), ka_dash_teams() ) as $p ) {
		update_post_meta( $p->ID, 'ka_in_menu', in_array( $p->ID, $in_menu, true ) ? '1' : '0' );
		if ( 'ka_competition' === $p->post_type ) {
			update_post_meta( $p->ID, 'ka_in_tables', in_array( $p->ID, $tables, true ) ? '1' : '0' );
		}
		$pos = array_search( $p->ID, $order, true );
		wp_update_post( array( 'ID' => $p->ID, 'menu_order' => false === $pos ? 100 + (int) $p->menu_order : $pos ) );
	}
	update_option( 'ka_dash_seeded', 1, false );
}
add_action( 'admin_init', 'ka_dash_seed' );

/* ---------------------------------------------------------------- Leagues available from the widget */

/** Flag emoji for a country as the widget names it (English). */
function ka_dash_flag_for( $country ) {
	$special = array(
		'England'  => "\u{1F3F4}\u{E0067}\u{E0062}\u{E0065}\u{E006E}\u{E0067}\u{E007F}",
		'Scotland' => "\u{1F3F4}\u{E0067}\u{E0062}\u{E0073}\u{E0063}\u{E0074}\u{E007F}",
		'Wales'    => "\u{1F3F4}\u{E0067}\u{E0062}\u{E0077}\u{E006C}\u{E0073}\u{E007F}",
		'Europe' => '⭐', 'International' => '🌍', 'World' => '🌍', 'Asia' => '🌏', 'Africa' => '🌍', 'South America' => '🌎', 'North & Central America' => '🌎', 'Oceania' => '🌏',
	);
	if ( isset( $special[ $country ] ) ) {
		return $special[ $country ];
	}
	$iso = array(
		'Saudi Arabia' => 'SA', 'Egypt' => 'EG', 'Morocco' => 'MA', 'Algeria' => 'DZ', 'Tunisia' => 'TN', 'Libya' => 'LY', 'Sudan' => 'SD', 'Jordan' => 'JO', 'Iraq' => 'IQ', 'Syria' => 'SY', 'Lebanon' => 'LB', 'Palestine' => 'PS',
		'Kuwait' => 'KW', 'Qatar' => 'QA', 'Bahrain' => 'BH', 'Oman' => 'OM', 'United Arab Emirates' => 'AE', 'UAE' => 'AE', 'Yemen' => 'YE', 'Iran' => 'IR', 'Turkey' => 'TR', 'Türkiye' => 'TR',
		'Spain' => 'ES', 'Italy' => 'IT', 'Germany' => 'DE', 'France' => 'FR', 'Portugal' => 'PT', 'Netherlands' => 'NL', 'Belgium' => 'BE', 'Switzerland' => 'CH', 'Austria' => 'AT', 'Denmark' => 'DK', 'Sweden' => 'SE', 'Norway' => 'NO', 'Finland' => 'FI', 'Iceland' => 'IS', 'Ireland' => 'IE', 'Republic of Ireland' => 'IE', 'Northern Ireland' => 'GB',
		'Poland' => 'PL', 'Czech Republic' => 'CZ', 'Czechia' => 'CZ', 'Slovakia' => 'SK', 'Hungary' => 'HU', 'Romania' => 'RO', 'Bulgaria' => 'BG', 'Greece' => 'GR', 'Cyprus' => 'CY', 'Croatia' => 'HR', 'Serbia' => 'RS', 'Slovenia' => 'SI', 'Bosnia and Herzegovina' => 'BA', 'Montenegro' => 'ME', 'North Macedonia' => 'MK', 'Albania' => 'AL', 'Kosovo' => 'XK',
		'Russia' => 'RU', 'Ukraine' => 'UA', 'Belarus' => 'BY', 'Georgia' => 'GE', 'Armenia' => 'AM', 'Azerbaijan' => 'AZ', 'Kazakhstan' => 'KZ', 'Uzbekistan' => 'UZ', 'Israel' => 'IL', 'Moldova' => 'MD', 'Lithuania' => 'LT', 'Latvia' => 'LV', 'Estonia' => 'EE',
		'Brazil' => 'BR', 'Argentina' => 'AR', 'Uruguay' => 'UY', 'Chile' => 'CL', 'Colombia' => 'CO', 'Peru' => 'PE', 'Ecuador' => 'EC', 'Paraguay' => 'PY', 'Bolivia' => 'BO', 'Venezuela' => 'VE',
		'USA' => 'US', 'United States' => 'US', 'Mexico' => 'MX', 'Canada' => 'CA', 'Costa Rica' => 'CR', 'Honduras' => 'HN', 'Guatemala' => 'GT', 'El Salvador' => 'SV', 'Panama' => 'PA', 'Jamaica' => 'JM',
		'Japan' => 'JP', 'South Korea' => 'KR', 'Korea Republic' => 'KR', 'China' => 'CN', 'China PR' => 'CN', 'India' => 'IN', 'Australia' => 'AU', 'Thailand' => 'TH', 'Vietnam' => 'VN', 'Indonesia' => 'ID', 'Malaysia' => 'MY',
		'South Africa' => 'ZA', 'Nigeria' => 'NG', 'Ghana' => 'GH', 'Kenya' => 'KE', 'Angola' => 'AO', 'Senegal' => 'SN', 'Cameroon' => 'CM', 'Ivory Coast' => 'CI', "Côte d'Ivoire" => 'CI', 'Tanzania' => 'TZ', 'Uganda' => 'UG', 'Ethiopia' => 'ET', 'Zambia' => 'ZM', 'Zimbabwe' => 'ZW', 'Mali' => 'ML',
	);
	if ( empty( $iso[ $country ] ) ) {
		return '⚽';
	}
	$flag = '';
	foreach ( str_split( $iso[ $country ] ) as $ch ) {
		$flag .= mb_chr( 0x1F1E6 + ord( $ch ) - 65, 'UTF-8' );
	}
	return $flag;
}

/** Leagues the widget has shown that aren't on the site yet (not linked to any league, on or off). */
function ka_dash_available() {
	$seen = function_exists( 'ka_ps_seen' ) ? ka_ps_seen() : array();
	$used = array();
	foreach ( ka_dash_leagues( true ) as $c ) {
		$lid = ka_dash_league_id( get_post_meta( $c->ID, 'ka_ps_path', true ) );
		if ( $lid ) {
			$used[ $lid ] = true;
		}
	}
	$names = function_exists( 'ka_ps_names_map' ) ? ka_ps_names_map() : array();
	$out   = array();
	foreach ( $seen as $lid => $l ) {
		if ( isset( $used[ $lid ] ) ) {
			continue;
		}
		$key   = $l['c'] . ' | ' . $l['n'];
		$out[] = array(
			'league'    => (int) $lid,
			'en'        => $l['n'],
			'countryEn' => $l['c'],
			'title'     => $names[ $key ] ?? ( $names[ $l['n'] ] ?? '' ),
			'country'   => $names[ $l['c'] ] ?? '',
			'icon'      => ka_dash_flag_for( $l['c'] ),
			'flag'      => empty( $l['f'] ) ? '' : 'https://livescores.pro/flag/a/' . (int) $l['f'] . '.svg',
		);
	}
	usort( $out, fn( $a, $b ) => strcmp( $a['countryEn'] . $a['en'], $b['countryEn'] . $b['en'] ) );
	return $out;
}

/** Leagues switched on for "جدول الترتيب", in KooraPress order. */
function ka_dash_table_ids() {
	$ids = array();
	foreach ( ka_dash_leagues() as $c ) {
		if ( ka_dash_flag( get_post_meta( $c->ID, 'ka_in_tables', true ) ) ) {
			$ids[] = $c->ID;
		}
	}
	return $ids;
}

/* ---------------------------------------------------------------- Header menu sync */

function ka_dash_nav_link( WP_Post $p ) {
	return '<!-- wp:navigation-link ' . wp_json_encode( array(
		'label' => $p->post_title,
		'type'  => $p->post_type,
		'id'    => $p->ID,
		'url'   => get_permalink( $p ),
		'kind'  => 'post-type',
	), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
}

/** Replace (or add / remove) one dropdown of the header menu. */
function ka_dash_nav_submenu( $content, $label, $open_attrs, array $links ) {
	$re   = '#<!-- wp:navigation-submenu \{"label":"' . preg_quote( $label, '#' ) . '".*?<!-- /wp:navigation-submenu -->#su';
	$open = '<!-- wp:navigation-submenu ' . wp_json_encode( array( 'label' => $label ) + $open_attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' -->';
	$html = $links ? $open . implode( '', $links ) . '<!-- /wp:navigation-submenu -->' : '';
	if ( preg_match( $re, $content ) ) {
		return preg_replace_callback( $re, function () use ( $html ) {
			return $html;
		}, $content, 1 );
	}
	return $html ? $content . $html : $content;
}

function ka_dash_sync_menu() {
	$nav = get_post( KA_DASH_NAV );
	if ( ! $nav || 'wp_navigation' !== $nav->post_type ) {
		return false;
	}
	$leagues = array();
	foreach ( ka_dash_leagues() as $c ) {
		if ( ka_dash_flag( get_post_meta( $c->ID, 'ka_in_menu', true ) ) ) {
			$leagues[] = ka_dash_nav_link( $c );
		}
	}
	$teams = array();
	foreach ( ka_dash_teams() as $t ) {
		if ( ka_dash_flag( get_post_meta( $t->ID, 'ka_in_menu', true ) ) ) {
			$teams[] = ka_dash_nav_link( $t );
		}
	}
	$list_page = get_page_by_path( 'قائمة-الدوريات' );
	$list_open = $list_page
		? array( 'type' => 'page', 'id' => $list_page->ID, 'url' => get_permalink( $list_page ), 'kind' => 'post-type' )
		: array( 'url' => home_url( '/' ), 'kind' => 'custom' );
	$content = ka_dash_nav_submenu( $nav->post_content, 'قائمة الدوريات', $list_open, $leagues );
	$content = ka_dash_nav_submenu( $content, 'فرق', array( 'url' => '#', 'kind' => 'custom' ), $teams );
	if ( $content !== $nav->post_content ) {
		wp_update_post( array( 'ID' => KA_DASH_NAV, 'post_content' => wp_slash( $content ) ) );
	}
	return true;
}

/** After any change: rebuild the menu and clear the page cache so visitors see it. */
function ka_dash_changed() {
	ka_dash_sync_menu();
	do_action( 'litespeed_purge_all' );
}

/* ---------------------------------------------------------------- REST */

function ka_dash_country_term( $name ) {
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return 0;
	}
	$term = get_term_by( 'name', $name, 'ka_country' );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$new = wp_insert_term( $name, 'ka_country' );
	return is_wp_error( $new ) ? 0 : (int) $new['term_id'];
}

add_action( 'rest_api_init', function () {
	$can = function () {
		return current_user_can( 'edit_posts' );
	};

	/* Create or update a league / team. */
	register_rest_route( 'ka/v1', '/dash/item', array(
		'methods'             => 'POST',
		'permission_callback' => $can,
		'callback'            => function ( WP_REST_Request $r ) {
			$type  = 'team' === $r->get_param( 'type' ) ? 'ka_team' : 'ka_competition';
			$id    = absint( $r->get_param( 'id' ) );
			$title = sanitize_text_field( (string) $r->get_param( 'title' ) );
			if ( '' === $title ) {
				return new WP_Error( 'ka_dash_title', 'Enter a name.', array( 'status' => 400 ) );
			}
			if ( $id && get_post_type( $id ) !== $type ) {
				return new WP_Error( 'ka_dash_id', 'Not found.', array( 'status' => 404 ) );
			}
			if ( $id && ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'ka_dash_cap', 'Not allowed.', array( 'status' => 403 ) );
			}
			$data = array( 'post_type' => $type, 'post_title' => $title );
			if ( $id ) {
				$data['ID'] = $id; // Keeps its current on/off (published / draft) state.
				$result     = wp_update_post( $data, true );
			} else {
				$data['post_status'] = 'publish';
				$data['menu_order']  = count( 'ka_team' === $type ? ka_dash_teams() : ka_dash_leagues( true ) );
				$result             = wp_insert_post( $data, true );
			}
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			$id   = (int) $result;
			$term = ka_dash_country_term( $r->get_param( 'country' ) );
			wp_set_object_terms( $id, $term ? array( $term ) : array(), 'ka_country' );
			update_post_meta( $id, 'ka_in_menu', $r->get_param( 'menu' ) ? '1' : '0' );

			if ( 'ka_competition' === $type ) {
				update_post_meta( $id, 'ka_icon', mb_substr( sanitize_text_field( (string) $r->get_param( 'icon' ) ), 0, 8 ) );
				update_post_meta( $id, 'ka_in_tables', $r->get_param( 'tables' ) ? '1' : '0' );
				if ( null !== $r->get_param( 'logo' ) ) {
					$logo = absint( $r->get_param( 'logo' ) );
					if ( $logo && wp_attachment_is_image( $logo ) ) {
						update_post_meta( $id, 'ka_logo', $logo );
					} else {
						delete_post_meta( $id, 'ka_logo' );
					}
				}
				$lid  = absint( $r->get_param( 'league' ) );
				$old  = ka_dash_league_id( get_post_meta( $id, 'ka_ps_path', true ) );
				if ( ! $lid ) {
					delete_post_meta( $id, 'ka_ps_path' );
					delete_post_meta( $id, 'ka_ps_auto' );
				} elseif ( $lid !== $old ) {
					$seen = function_exists( 'ka_ps_seen' ) ? ka_ps_seen() : array();
					$name = isset( $seen[ $lid ] ) ? $seen[ $lid ]['n'] : 'league';
					update_post_meta( $id, 'ka_ps_path', function_exists( 'ka_ps_path_for' ) ? ka_ps_path_for( $lid, $name ) : '/a/' . $lid . '/league/league/' );
					delete_post_meta( $id, 'ka_ps_auto' );
				}
			} else {
				update_post_meta( $id, 'ka_ps_name', mb_substr( sanitize_text_field( (string) $r->get_param( 'en' ) ), 0, 80 ) );
				$comp = absint( $r->get_param( 'competition' ) );
				if ( $comp && 'ka_competition' === get_post_type( $comp ) ) {
					update_post_meta( $id, 'ka_competition', $comp );
				} else {
					delete_post_meta( $id, 'ka_competition' );
				}
			}
			ka_dash_changed();
			$post = get_post( $id );
			return 'ka_team' === $type ? ka_dash_team_row( $post ) : ka_dash_league_row( $post );
		},
	) );

	/* One switch (menu / tables). */
	register_rest_route( 'ka/v1', '/dash/toggle', array(
		'methods'             => 'POST',
		'permission_callback' => $can,
		'callback'            => function ( WP_REST_Request $r ) {
			$id  = absint( $r->get_param( 'id' ) );
			$key = $r->get_param( 'key' );
			if ( ! in_array( get_post_type( $id ), array( 'ka_competition', 'ka_team' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'ka_dash_id', 'Not found.', array( 'status' => 404 ) );
			}
			if ( ! in_array( $key, array( 'menu', 'tables', 'live' ), true ) || ( 'menu' !== $key && 'ka_competition' !== get_post_type( $id ) ) ) {
				return new WP_Error( 'ka_dash_key', 'Unknown switch.', array( 'status' => 400 ) );
			}
			if ( 'live' === $key ) {
				/* Off = draft: the league leaves the site, the menu and the tables page, but keeps its settings. */
				if ( $r->get_param( 'value' ) && ! current_user_can( 'publish_posts' ) ) {
					return new WP_Error( 'ka_dash_cap', 'Not allowed.', array( 'status' => 403 ) );
				}
				wp_update_post( array( 'ID' => $id, 'post_status' => $r->get_param( 'value' ) ? 'publish' : 'draft' ) );
			} else {
				update_post_meta( $id, 'menu' === $key ? 'ka_in_menu' : 'ka_in_tables', $r->get_param( 'value' ) ? '1' : '0' );
			}
			ka_dash_changed();
			return array( 'ok' => true );
		},
	) );

	/* Fresh lists after a scan (new leagues found, waiting leagues linked). */
	register_rest_route( 'ka/v1', '/dash/state', array(
		'methods'             => 'GET',
		'permission_callback' => $can,
		'callback'            => function () {
			return array(
				'leagues'   => array_map( 'ka_dash_league_row', ka_dash_leagues( true ) ),
				'available' => ka_dash_available(),
			);
		},
	) );

	/* Put a league the widget has shown on the site, ready linked (one click). */
	register_rest_route( 'ka/v1', '/dash/activate', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'publish_posts' );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$lid = absint( $r->get_param( 'league' ) );
			$av  = array_values( array_filter( ka_dash_available(), fn( $a ) => $a['league'] === $lid ) );
			if ( ! $av ) {
				return new WP_Error( 'ka_dash_league', 'This league is already on the site, or the widget hasn’t shown it.', array( 'status' => 400 ) );
			}
			$a  = $av[0];
			$id = wp_insert_post( array(
				'post_type'   => 'ka_competition',
				'post_status' => 'publish',
				'post_title'  => $a['title'] ? $a['title'] : $a['en'],
				'menu_order'  => count( ka_dash_leagues( true ) ),
			), true );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$term = ka_dash_country_term( $a['country'] ? $a['country'] : $a['countryEn'] );
			if ( $term ) {
				wp_set_object_terms( $id, array( $term ), 'ka_country' );
			}
			update_post_meta( $id, 'ka_icon', $a['icon'] );
			update_post_meta( $id, 'ka_ps_path', function_exists( 'ka_ps_path_for' ) ? ka_ps_path_for( $lid, $a['en'] ) : '/a/' . $lid . '/league/league/' );
			update_post_meta( $id, 'ka_in_menu', $r->get_param( 'menu' ) ? '1' : '0' );
			update_post_meta( $id, 'ka_in_tables', $r->get_param( 'tables' ) ? '1' : '0' );
			ka_dash_changed();
			return ka_dash_league_row( get_post( $id ) );
		},
	) );

	/* New order after dragging. */
	register_rest_route( 'ka/v1', '/dash/order', array(
		'methods'             => 'POST',
		'permission_callback' => $can,
		'callback'            => function ( WP_REST_Request $r ) {
			$type = 'team' === $r->get_param( 'type' ) ? 'ka_team' : 'ka_competition';
			foreach ( array_values( array_map( 'absint', (array) $r->get_param( 'ids' ) ) ) as $pos => $id ) {
				if ( get_post_type( $id ) === $type && current_user_can( 'edit_post', $id ) ) {
					wp_update_post( array( 'ID' => $id, 'menu_order' => $pos ) );
				}
			}
			ka_dash_changed();
			return array( 'ok' => true );
		},
	) );

	/* Delete = move to Trash (restorable). */
	register_rest_route( 'ka/v1', '/dash/item/(?P<id>\d+)', array(
		'methods'             => 'DELETE',
		'permission_callback' => function ( WP_REST_Request $r ) {
			return current_user_can( 'delete_post', absint( $r['id'] ) );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$id = absint( $r['id'] );
			if ( ! in_array( get_post_type( $id ), array( 'ka_competition', 'ka_team' ), true ) ) {
				return new WP_Error( 'ka_dash_id', 'Not found.', array( 'status' => 404 ) );
			}
			wp_trash_post( $id );
			ka_dash_changed();
			return array( 'ok' => true );
		},
	) );
} );

/* Edits made on the normal edit screens keep the menu in step too. */
foreach ( array( 'save_post_ka_competition', 'save_post_ka_team' ) as $ka_dash_hook ) {
	add_action( $ka_dash_hook, function ( $id, $post, $update ) {
		if ( ! defined( 'REST_REQUEST' ) && $update && 'publish' === $post->post_status && get_option( 'ka_dash_seeded' ) ) {
			ka_dash_sync_menu();
		}
	}, 20, 3 );
}
add_action( 'trashed_post', function ( $id ) {
	if ( in_array( get_post_type( $id ), array( 'ka_competition', 'ka_team' ), true ) && ! defined( 'REST_REQUEST' ) ) {
		ka_dash_sync_menu();
	}
} );

/* ---------------------------------------------------------------- Screen */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	// Arabic Names and League links use the same look (cards, soft notices).
	if ( in_array( $hook, array( KA_DASH_SLUG . '_page_ka-ps-names', KA_DASH_SLUG . '_page_ka-ps-leagues' ), true ) ) {
		wp_enqueue_style( 'ka-dash', KA_URL . 'assets/kora-dash.css', array(), KA_VERSION );
		return;
	}
	if ( 'toplevel_page_' . KA_DASH_SLUG !== $hook ) {
		return;
	}
	wp_enqueue_style( 'ka-dash', KA_URL . 'assets/kora-dash.css', array(), KA_VERSION );
	wp_enqueue_media();
	wp_enqueue_script( 'ka-dash', KA_URL . 'assets/kora-dash.js', array(), KA_VERSION, true );

	$seen = function_exists( 'ka_ps_seen' ) ? ka_ps_seen() : array();
	uasort( $seen, fn( $a, $b ) => strcmp( $a['c'] . $a['n'], $b['c'] . $b['n'] ) );
	$seen_list = array();
	foreach ( $seen as $lid => $l ) {
		$seen_list[] = array( 'id' => (int) $lid, 'name' => $l['c'] . ' | ' . $l['n'] );
	}
	$crests = function_exists( 'ka_ps_logos_map' ) ? ka_ps_logos_map() : array();
	ksort( $crests );
	$countries = get_terms( array( 'taxonomy' => 'ka_country', 'hide_empty' => false, 'fields' => 'names' ) );

	wp_localize_script( 'ka-dash', 'KA_DASH', array(
		'rest'      => esc_url_raw( rest_url( 'ka/v1/dash/' ) ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'leagues'   => array_map( 'ka_dash_league_row', ka_dash_leagues( true ) ),
		'available' => ka_dash_available(),
		'teams'     => array_map( 'ka_dash_team_row', ka_dash_teams() ),
		'seen'      => $seen_list,
		'crests'    => (object) array_map( 'intval', $crests ),
		'countries' => is_wp_error( $countries ) ? array() : array_values( $countries ),
		'links'     => array(
			'tables'  => get_permalink( get_page_by_path( 'جدول-الترتيب' ) ),
			'list'    => get_permalink( get_page_by_path( 'قائمة-الدوريات' ) ),
			'today'   => get_permalink( get_page_by_path( 'مباريات-اليوم' ) ),
			'leagues' => admin_url( 'admin.php?page=ka-ps-leagues' ),
			'names'   => admin_url( 'admin.php?page=ka-ps-names' ),
		),
	) );
} );

/**
 * Top bar shared by every KooraPress screen (brand, version, one tab per screen), then the page title.
 * $current: overview, leagues, teams, names, links or demo.
 */
function ka_dash_topbar( $current, $title, $subtitle ) {
	$base = admin_url( 'admin.php?page=' . KA_DASH_SLUG );
	$tabs = array(
		'overview' => array( 'Overview', 'dashboard', $base, 'edit_posts' ),
		'leagues'  => array( 'Leagues', 'awards', $base . '&tab=leagues', 'edit_posts' ),
		'teams'    => array( 'Teams', 'groups', $base . '&tab=teams', 'edit_posts' ),
		'names'    => array( 'Arabic Names', 'translation', admin_url( 'admin.php?page=ka-ps-names' ), 'manage_options' ),
		'links'    => array( 'League links', 'admin-links', admin_url( 'admin.php?page=ka-ps-leagues' ), 'edit_posts' ),
		'demo'     => array( 'Demo content', 'download', admin_url( 'admin.php?page=ka-demo' ), 'manage_options' ),
	);
	?>
	<header class="kd-topbar">
		<div class="kd-topbar__brand"><span class="kd-logo" aria-hidden="true"></span><span class="kd-topbar__name">KooraPress</span><span class="kd-version">v<?php echo esc_html( KA_VERSION ); ?></span></div>
		<nav class="kd-tabs" aria-label="KooraPress">
			<?php foreach ( $tabs as $key => $t ) : ?>
				<?php if ( ! current_user_can( $t[3] ) ) { continue; } ?>
				<a class="kd-tab<?php echo $key === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $t[2] ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><span class="dashicons dashicons-<?php echo esc_attr( $t[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $t[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	</header>
	<div class="kd-pagehead"><h1><?php echo esc_html( $title ); ?></h1><p><?php echo esc_html( $subtitle ); ?></p></div>
	<hr class="wp-header-end"><?php /* WordPress puts its notices here, after the title. */ ?>
	<?php
}

function ka_dash_page() {
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$tabs = array( 'overview' => 'Overview', 'leagues' => 'Leagues', 'teams' => 'Teams' );
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'overview';
	}
	?>
	<div class="wrap kd" data-tab="<?php echo esc_attr( $tab ); ?>">
		<?php
		$heads = array(
			'overview' => 'Manage your leagues and teams.',
			'leagues'  => 'The leagues shown on the site, their order and their pages.',
			'teams'    => 'The teams shown on the site, with their crests and pages.',
		);
		ka_dash_topbar( $tab, $tabs[ $tab ], $heads[ $tab ] );
		?>
		<div id="kd-app" class="kd-app" aria-live="polite"><p class="kd-loading">Loading…</p></div>
		<div class="kd-toast" id="kd-toast" role="status" hidden></div>
	</div>
	<?php
}
