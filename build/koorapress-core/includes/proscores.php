<?php
/**
 * ProScores – Live Scores integration (free widget by livescores.pro).
 *
 * The ProScores plugin renders scores in the visitor's browser. These blocks wrap its
 * shortcodes in the site's own card design (tabs, section titles, strip layout) and
 * front.css restyles the widget markup to match the rest of the site.
 */
defined( 'ABSPATH' ) || exit;

/** Known livescores.pro league paths for the competitions created by the importer. */
function ka_ps_default_paths() {
	return array(
		'دوري أبطال أوروبا'        => '/a/256/league/uefa-champions-league/',
		'الدوري الإنجليزي الممتاز' => '/a/50/league/england-premier-league/',
		'الدوري الإسباني'          => '/a/23/league/spain-la-liga/',
		'الدوري الإيطالي'          => '/a/71/league/italy-serie-a/',
		'الدوري الألماني'          => '/a/78/league/germany-bundesliga/',
		'الدوري الفرنسي'           => '/a/331/league/france-ligue-1/',
		'الدوري المصري الممتاز'    => '/a/246/league/premier-league/',
		'دوري أبطال آسيا النخبة'   => '/a/366/league/champions-league/',
	);
}

/** Normalise a livescores.pro league path ("/a/50/league/england-premier-league/"). */
function ka_ps_clean_path( $path ) {
	$path = trim( (string) $path );
	if ( '' === $path ) {
		return '';
	}
	$path = preg_replace( '#^https?://[^/]+#i', '', $path );
	$path = preg_replace( '#/standings/?$#', '/', $path );
	if ( ! preg_match( '#^/a/\d+/league/[a-z0-9-]+/?$#i', $path ) ) {
		return '';
	}
	return rtrim( $path, '/' ) . '/';
}

/** League path from the block attribute, else from the current/selected competition. */
function ka_ps_league_path( $atts ) {
	$path = ka_ps_clean_path( $atts['path'] ?? '' );
	if ( $path ) {
		return $path;
	}
	if ( empty( $atts['competitionId'] ) && 'ka_team' === get_post_type() ) {
		$path = ka_ps_clean_path( get_post_meta( get_the_ID(), 'ka_ps_path', true ) );
		if ( $path ) {
			return $path;
		}
	}
	$cid = function_exists( 'ka_context_competition' ) ? ka_context_competition( $atts ) : 0;
	return $cid ? ka_ps_clean_path( get_post_meta( $cid, 'ka_ps_path', true ) ) : '';
}

/** On a team page: the team's English ProScores name, used to filter fixtures and highlight its table row. */
function ka_ps_team_attr() {
	if ( 'ka_team' !== get_post_type() ) {
		return '';
	}
	$name = trim( (string) get_post_meta( get_the_ID(), 'ka_ps_name', true ) );
	return $name ? ' data-ka-team="' . esc_attr( $name ) . '"' : '';
}

function ka_ps_missing( $what ) {
	return current_user_can( 'edit_posts' ) ? '<p class="ka-ps-note">' . esc_html( $what ) . '</p>' : '';
}

/** The page with the full match list (a scores block not in strip layout), for the strip's "all matches" link. Empty on that page itself. */
function ka_ps_all_url() {
	$id = get_transient( 'ka_ps_all_page' );
	if ( false === $id ) {
		global $wpdb;
		$id   = 0;
		$rows = $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%wp:kora-arabs/ps-scores%' ORDER BY menu_order, ID" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $rows as $r ) {
			if ( (int) get_option( 'page_on_front' ) === (int) $r->ID ) {
				continue;
			}
			if ( ! preg_match( '#wp:kora-arabs/ps-scores[^>]*"layout":"strip"#', $r->post_content ) ) {
				$id = (int) $r->ID;
				break;
			}
		}
		set_transient( 'ka_ps_all_page', $id, HOUR_IN_SECONDS );
	}
	return ( $id && ! is_page( $id ) ) ? get_permalink( $id ) : '';
}

/** Live scores list / strip. */
function ka_render_ps_scores( $atts ) {
	if ( ! shortcode_exists( 'proscores' ) ) {
		return ka_ps_missing( 'فعّل إضافة ProScores – Live Scores لعرض النتائج المباشرة.' );
	}
	$days   = array( 'yesterday' => 'أمس', 'today' => 'اليوم', 'tomorrow' => 'غداً', 'live' => 'مباشر' );
	$layout = 'strip' === ( $atts['layout'] ?? '' ) ? 'strip' : 'list';
	$list   = $atts['list'] ?? 'today';
	$list   = in_array( $list, array( 'today', 'live', 'yesterday', 'tomorrow', 'league' ), true ) ? $list : 'today';
	$tabs   = ! empty( $atts['tabs'] ) && 'league' !== $list;
	if ( $tabs && isset( $_GET['ka_day'] ) && isset( $days[ sanitize_key( wp_unslash( $_GET['ka_day'] ) ) ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$list = sanitize_key( wp_unslash( $_GET['ka_day'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	$sc = '[proscores list="' . esc_attr( $list ) . '"';
	if ( 'league' === $list ) {
		$path = ka_ps_league_path( $atts );
		if ( ! $path ) {
			return ka_ps_missing( 'أضف رابط الدوري في livescores.pro (حقل "رابط الدوري في ProScores" في المسابقة) لعرض مبارياتها.' );
		}
		$sc .= ' path="' . esc_attr( $path ) . '"';
	}
	$sc .= ']';

	ka_ps_mark_used();
	$out = '<div class="ka-ps ka-ps--' . $layout . '" data-ka-list="' . esc_attr( 'league' === $list ? 'league' : 'day' ) . '"' . ( 'league' === $list ? ka_ps_team_attr() : '' ) . '>';
	if ( ! empty( $atts['title'] ) ) {
		$out .= '<h2 class="ka-section-title">' . esc_html( $atts['title'] ) . '</h2>';
	}
	if ( $tabs ) {
		$out .= '<div class="ka-ps__top"><nav class="ka-ps__days" aria-label="اختر اليوم">';
		foreach ( $days as $key => $label ) {
			$cls  = 'ka-ps__day' . ( $key === $list ? ' is-active' : '' ) . ( 'live' === $key ? ' ka-ps__day--live' : '' );
			$out .= '<a class="' . $cls . '" href="' . esc_url( add_query_arg( 'ka_day', $key ) ) . '"' . ( $key === $list ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		$out .= '</nav>';
		$all  = 'strip' === $layout ? ka_ps_all_url() : '';
		if ( $all ) {
			$out .= '<a class="ka-ps__all" href="' . esc_url( $all ) . '">جميع المباريات</a>';
		}
		$out .= '</div>';
	}
	if ( 'strip' === $layout ) {
		$out .= '<div class="ka-ps__cards ka-strip__cards"><button type="button" class="ka-arrow ka-arrow--prev" aria-label="السابق">›</button><div class="ka-ps__track ka-strip__track">' . do_shortcode( $sc ) . '</div><button type="button" class="ka-arrow ka-arrow--next" aria-label="التالي">‹</button></div>';
	} else {
		$out .= '<div class="ka-ps__body">' . do_shortcode( $sc ) . '</div>';
	}
	$out .= '<p class="ka-ps__credit">النتائج مقدمة من <a href="https://livescores.pro" target="_blank" rel="noopener">ProScores</a></p>';
	return $out . '</div>';
}

/** League table. */
function ka_render_ps_standings( $atts ) {
	if ( ! shortcode_exists( 'prostandings' ) ) {
		return ka_ps_missing( 'فعّل إضافة ProScores – Live Scores لعرض جدول الترتيب.' );
	}
	$path = ka_ps_league_path( $atts );
	if ( ! $path ) {
		return ka_ps_missing( 'أضف رابط الدوري في livescores.pro لهذه المسابقة لعرض جدول الترتيب.' );
	}
	ka_ps_mark_used();
	$compact = ! empty( $atts['compact'] );
	$out     = '<div class="ka-ps-table' . ( $compact ? ' ka-ps-table--compact' : '' ) . '"' . ka_ps_team_attr() . '>';
	if ( ! empty( $atts['title'] ) ) {
		$out .= '<h2 class="ka-section-title">' . esc_html( $atts['title'] ) . '</h2>';
	}
	$out .= do_shortcode( '[prostandings path="' . esc_attr( $path . 'standings' ) . '" compact="' . ( $compact ? '1' : '0' ) . '" logos="1" legends="' . ( $compact ? '0' : '1' ) . '"]' );
	return $out . '</div>';
}

/**
 * All league tables on one page: a league switcher (side list on desktop, swipeable chips on
 * phones) and one table at a time. Competitions without a league link are left out until linked.
 */
function ka_render_standings_hub( $atts ) {
	if ( ! shortcode_exists( 'prostandings' ) ) {
		return ka_ps_missing( 'فعّل إضافة ProScores – Live Scores لعرض جداول الترتيب.' );
	}
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) ( $atts['ids'] ?? '' ) ) ) );
	if ( ! $ids && function_exists( 'ka_dash_table_ids' ) ) {
		$ids = ka_dash_table_ids(); // Leagues switched on for tables in KooraPress, in its order.
	}
	$comps = array();
	foreach ( $ids as $id ) {
		if ( 'ka_competition' === get_post_type( $id ) && 'publish' === get_post_status( $id ) && ka_ps_league_path( array( 'competitionId' => $id ) ) ) {
			$comps[] = get_post( $id );
		}
	}
	if ( ! $comps ) {
		return ka_ps_missing( 'لا توجد دوريات مرتبطة بعد. أضف روابط الدوريات من المسابقات ← League links.' );
	}
	$uid  = 'ka-sh-' . wp_unique_id();
	$tabs = '';
	$pans = '';
	foreach ( $comps as $i => $c ) {
		$slug    = 'l-' . $c->ID;
		$terms   = get_the_terms( $c->ID, 'ka_country' );
		$country = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
		$tabs   .= '<button type="button" role="tab" class="ka-sh__tab" id="' . esc_attr( $uid . '-t' . $i ) . '" data-key="' . esc_attr( $slug ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>'
			. ka_competition_icon( $c->ID ) . '<span class="ka-sh__tabtext"><span class="ka-sh__name">' . esc_html( $c->post_title ) . '</span>' . ( $country ? '<small>' . esc_html( $country ) . '</small>' : '' ) . '</span></button>';
		$pans   .= '<section class="ka-sh__panel" role="tabpanel" id="' . esc_attr( $uid . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '"' . ( $i ? ' hidden' : '' ) . '>'
			. '<header class="ka-sh__head">' . ka_competition_icon( $c->ID ) . '<div class="ka-sh__title"><h2>' . esc_html( $c->post_title ) . '</h2>' . ( $country ? '<small>' . esc_html( $country ) . '</small>' : '' ) . '</div>'
			. '<a class="ka-sh__more" href="' . esc_url( get_permalink( $c ) ) . '">المباريات والأخبار <span aria-hidden="true">←</span></a></header>'
			. ka_render_ps_standings( array( 'competitionId' => $c->ID ) ) . '</section>';
	}
	return '<div class="ka-sh" id="' . esc_attr( $uid ) . '" data-ka-sh>'
		. '<div class="ka-sh__nav"><p class="ka-sh__label">اختر الدوري</p><div class="ka-sh__tabs" role="tablist" aria-label="الدوريات">' . $tabs . '</div></div>'
		. '<div class="ka-sh__panels">' . $pans . '</div></div>';
}

/** Default ProScores colours matching the theme (applied once when the plugin is first seen). */
add_action( 'admin_init', function () {
	if ( ! shortcode_exists( 'proscores' ) || get_option( 'ka_ps_configured' ) ) {
		return;
	}
	$opts = (array) get_option( 'proscores_settings_options', array() );
	update_option( 'proscores_settings_options', array_merge( array(
		'proscores_credit' => 'on', // Required by ProScores for custom colours (renders inline, no iframe).
		'proscores_lang'   => 'en',
		'lmt_text'         => 'true',
		'fs'               => '13px',
		'live_clr'         => '#c2292b',
		'c_bg'             => '#f5f5f5',
		'l_bg'             => '#ffffff',
		'm_bg'             => '#ffffff',
		'm_bg2'            => '#ffffff',
		'score_bg'         => '#e7c023',
		'score_bg2'        => '#fbf4da',
	), $opts ) );
	update_option( 'ka_ps_configured', 1 );
} );

/**
 * Guard against hidden links from the ProScores widget script.
 * For visitors that look like search-engine bots, the widget fetches gambling links and writes
 * links styled to look like plain text. This switches that function off and removes any such
 * link (hidden-style external links, or the known gambling domains) as soon as it is added.
 */
add_action( 'wp_head', function () {
	?>
<script id="ka-ps-guard">(function(){var bad=/(^|\.)(qasino\.fun|gamgine\.com|macsonuclari\d*\.net)$/i,me=location.hostname;
function ok(a){var h;try{h=new URL(a.getAttribute('href'),location.href).hostname}catch(e){return true}if(bad.test(h))return false;var s=(a.getAttribute('style')||'').replace(/\s+/g,'').toLowerCase();return !(h!==me&&s.indexOf('color:inherit')>-1)}
function sweep(n){if(n.nodeType!==1)return;if(n.tagName==='A'&&n.hasAttribute('href')&&!ok(n)){n.remove();return}if(n.querySelectorAll)n.querySelectorAll('a[href]').forEach(function(a){if(!ok(a))a.remove()})}
new MutationObserver(function(l){l.forEach(function(m){m.addedNodes.forEach(sweep)})}).observe(document.documentElement,{childList:true,subtree:true});
function off(){try{if(typeof window.proLinkWords==='function')window.proLinkWords=function(){};if(typeof window.fetchQasinoData==='function')window.fetchQasinoData=function(){return Promise.resolve(null)};if(window.proRedlinks&&window.proRedlinks.length)window.proRedlinks.length=0}catch(e){}sweep(document.body||document.documentElement)}
document.addEventListener('DOMContentLoaded',off);window.addEventListener('load',off);setTimeout(off,4000);})();</script>
	<?php
}, 1 );
