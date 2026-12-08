<?php
/**
 * KooraPress widgets on the WordPress dashboard (Dashboard → Screen Options turns each one on or off):
 * traffic, top articles, content, matches, KooraPress Plugin activity and ads.
 *
 * Views come from the site's own counter (rest.php: one view per reader per article per hour).
 * Besides the total per article (ka_views), each day's views are kept in a small option ka_vd_YYYYMMDD
 * (article ID => views), for 70 days, so the widgets can show today, this week and a 30-day chart.
 */

defined( 'ABSPATH' ) || exit;

const KA_VIEWS_KEEP_DAYS = 70;

/** Add one view to today's totals. */
function ka_views_record( $post_id ) {
	$key = 'ka_vd_' . wp_date( 'Ymd' );
	$day = get_option( $key, array() );
	$day = is_array( $day ) ? $day : array();
	$day[ (int) $post_id ] = (int) ( $day[ (int) $post_id ] ?? 0 ) + 1;
	update_option( $key, $day, false );
}

/** Every stored day: 'Ymd' => array( post ID => views ). One query, cached for 5 minutes. */
function ka_views_days() {
	static $days = null;
	if ( null !== $days ) {
		return $days;
	}
	$days = get_transient( 'ka_dash_views' );
	if ( is_array( $days ) ) {
		return $days;
	}
	global $wpdb;
	$days = array();
	$rows = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'ka\\_vd\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $r ) {
		$v = maybe_unserialize( $r->option_value );
		if ( is_array( $v ) ) {
			$days[ substr( $r->option_name, 6 ) ] = $v;
		}
	}
	ksort( $days );
	set_transient( 'ka_dash_views', $days, 5 * MINUTE_IN_SECONDS );
	return $days;
}

/** 'Ymd' of the day $ago days before today (site timezone). */
function ka_views_ymd( $ago ) {
	return wp_date( 'Ymd', time() - $ago * DAY_IN_SECONDS );
}

/** Total views over $len days, starting $skip days ago (0 = including today). */
function ka_views_sum( $len, $skip = 0 ) {
	$days = ka_views_days();
	$sum  = 0;
	for ( $i = $skip; $i < $skip + $len; $i++ ) {
		$sum += array_sum( $days[ ka_views_ymd( $i ) ] ?? array() );
	}
	return $sum;
}

/** Views per article over the last $len days: post ID => views, highest first. */
function ka_views_top( $len ) {
	$days = ka_views_days();
	$top  = array();
	for ( $i = 0; $i < $len; $i++ ) {
		foreach ( $days[ ka_views_ymd( $i ) ] ?? array() as $id => $n ) {
			$top[ $id ] = ( $top[ $id ] ?? 0 ) + (int) $n;
		}
	}
	arsort( $top );
	return $top;
}

/* Drop days older than KA_VIEWS_KEEP_DAYS, once a day. */
add_action( 'ka_views_prune', function () {
	global $wpdb;
	$cut = ka_views_ymd( KA_VIEWS_KEEP_DAYS );
	foreach ( (array) $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'ka\\_vd\\_%'" ) as $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( substr( $name, 6 ) < $cut ) {
			delete_option( $name );
		}
	}
} );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ka_views_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ka_views_prune' );
	}
} );

/* ---------- Small display helpers ---------- */

/** "↑ 12%" / "↓ 5%" against the previous period, or '' when there is nothing to compare. */
function ka_dash_change( $now, $before ) {
	if ( $before <= 0 ) {
		return '';
	}
	$p = (int) round( ( $now - $before ) / $before * 100 );
	if ( 0 === $p ) {
		return '<span class="ka-dw__chg">= 0%</span>';
	}
	return '<span class="ka-dw__chg ' . ( $p > 0 ? 'is-up' : 'is-down' ) . '">' . ( $p > 0 ? '↑ ' : '↓ ' ) . abs( $p ) . '%</span>';
}

function ka_dash_stat( $label, $value, $extra = '' ) {
	return '<div class="ka-dw__stat"><span class="ka-dw__label">' . esc_html( $label ) . '</span><strong>' . esc_html( number_format_i18n( $value ) ) . '</strong>' . $extra . '</div>';
}

/** One article row: title (opens the article), views, small links. */
function ka_dash_post_row( $id, $right ) {
	$title = get_the_title( $id );
	$title = '' !== $title ? $title : '#' . $id;
	$edit  = get_edit_post_link( $id );
	return '<li><a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_html_excerpt( $title, 70, '…' ) ) . '</a>'
		. ( $edit ? ' <a class="ka-dw__edit" href="' . esc_url( $edit ) . '">Edit</a>' : '' )
		. '<span class="ka-dw__num">' . $right . '</span></li>';
}

function ka_dash_empty( $text ) {
	return '<p class="ka-dw__empty">' . esc_html( $text ) . '</p>';
}

/* ---------- The widgets ---------- */

/** 1. Traffic overview. */
function ka_dash_widget_traffic() {
	$days  = ka_views_days();
	$first = $days ? array_key_first( $days ) : '';
	echo '<div class="ka-dw__stats">';
	echo ka_dash_stat( 'Today', ka_views_sum( 1 ), ka_dash_change( ka_views_sum( 1 ), ka_views_sum( 1, 1 ) ) . '<small>vs yesterday</small>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_dash_stat( 'Last 7 days', ka_views_sum( 7 ), ka_dash_change( ka_views_sum( 7 ), ka_views_sum( 7, 7 ) ) . '<small>vs the 7 days before</small>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_dash_stat( 'Last 30 days', ka_views_sum( 30 ), ka_dash_change( ka_views_sum( 30 ), ka_views_sum( 30, 30 ) ) . '<small>vs the 30 days before</small>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	/* 30-day bar chart, oldest on the left. */
	$vals = array();
	for ( $i = 29; $i >= 0; $i-- ) {
		$vals[ $i ] = array_sum( $days[ ka_views_ymd( $i ) ] ?? array() );
	}
	$max = max( 1, max( $vals ) );
	echo '<div class="ka-dw__chart" dir="ltr" role="img" aria-label="Article views per day, last 30 days">';
	foreach ( $vals as $ago => $v ) {
		$day = wp_date( 'j M', time() - $ago * DAY_IN_SECONDS );
		echo '<span class="ka-dw__bar' . ( 0 === $ago ? ' is-today' : '' ) . '" style="height:' . esc_attr( max( 2, round( $v / $max * 100 ) ) ) . '%" title="' . esc_attr( $day . ': ' . number_format_i18n( $v ) . ' views' ) . '"></span>';
	}
	echo '</div><div class="ka-dw__axis" dir="ltr"><span>' . esc_html( wp_date( 'j M', time() - 29 * DAY_IN_SECONDS ) ) . '</span><span>Today</span></div>';

	echo '<h4>Most read this week</h4>';
	$top = array_slice( ka_views_top( 7 ), 0, 5, true );
	if ( $top ) {
		echo '<ol class="ka-dw__list">';
		foreach ( $top as $id => $n ) {
			echo ka_dash_post_row( $id, esc_html( number_format_i18n( $n ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ol>';
	} else {
		echo ka_dash_empty( 'No article views counted this week yet.' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	$note = $first && $first > ka_views_ymd( 59 )
		? 'Daily counting started on ' . wp_date( 'j F Y', strtotime( $first ) ) . '; comparisons fill in over the next weeks. '
		: '';
	echo '<p class="ka-dw__note">' . esc_html( $note . 'Counts article reads on this site: one per reader per article per hour. Logged-in visits count too.' ) . '</p>';
}

/** 2. Top articles of all time, with this week's views. */
function ka_dash_widget_top() {
	$posts = get_posts( array(
		'post_type'     => 'post',
		'numberposts'   => 10,
		'meta_key'      => 'ka_views',
		'orderby'       => 'meta_value_num',
		'order'         => 'DESC',
		'no_found_rows' => true,
	) );
	if ( ! $posts ) {
		echo ka_dash_empty( 'No views counted yet.' ); // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	$week = ka_views_top( 7 );
	echo '<div class="ka-dw__head"><span>Article</span><span>This week · All time</span></div><ol class="ka-dw__list">';
	foreach ( $posts as $p ) {
		$right = esc_html( number_format_i18n( $week[ $p->ID ] ?? 0 ) ) . ' · <b>' . esc_html( number_format_i18n( (int) get_post_meta( $p->ID, 'ka_views', true ) ) ) . '</b>';
		echo ka_dash_post_row( $p->ID, $right ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</ol><p class="ka-dw__note">Topics near the top are the ones worth writing more about.</p>';
}

/** 3. Content: what was published, which categories are read most, what needs fixing. */
function ka_dash_widget_content() {
	global $wpdb;
	$count = function ( $after ) {
		$q = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'date_query' => array( array( 'after' => $after, 'inclusive' => true ) ) ) );
		return (int) $q->found_posts;
	};
	echo '<div class="ka-dw__stats">';
	echo ka_dash_stat( 'Published today', $count( wp_date( 'Y-m-d 00:00:00' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_dash_stat( 'Last 7 days', $count( '7 days ago' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_dash_stat( 'All news', (int) wp_count_posts( 'post' )->publish ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	/* Categories by average views per article. */
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT t.term_id, t.name, COUNT(DISTINCT p.ID) AS posts, COALESCE(SUM(CAST(m.meta_value AS UNSIGNED)),0) AS views
		FROM {$wpdb->terms} t
		JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = 'category'
		JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
		JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status = 'publish'
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'ka_views'
		GROUP BY t.term_id, t.name ORDER BY COALESCE(SUM(CAST(m.meta_value AS UNSIGNED)),0) / COUNT(DISTINCT p.ID) DESC LIMIT 5"
	);
	echo '<h4>Categories with the most views per article</h4>';
	if ( $rows ) {
		echo '<ol class="ka-dw__list">';
		foreach ( $rows as $r ) {
			$avg = $r->posts ? round( $r->views / $r->posts ) : 0;
			echo '<li><a href="' . esc_url( get_term_link( (int) $r->term_id, 'category' ) ) . '" target="_blank" rel="noopener">' . esc_html( $r->name ) . '</a><span class="ka-dw__num">'
				. esc_html( number_format_i18n( $avg ) ) . ' / article <small>(' . esc_html( number_format_i18n( $r->posts ) ) . ')</small></span></li>';
		}
		echo '</ol>';
	} else {
		echo ka_dash_empty( 'No published news yet.' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* Articles that need fixing for search engines and social sharing. */
	$no_img = get_posts( array(
		'post_type'     => 'post',
		'numberposts'   => 5,
		'meta_query'    => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		'no_found_rows' => true,
	) );
	$no_img_n = (int) ( new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ) ) ) )->found_posts; // phpcs:ignore WordPress.DB.SlowDBQuery
	$default  = (int) get_option( 'default_category' );
	$uncat    = $default ? (int) ( new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 1, 'category__in' => array( $default ) ) ) )->found_posts : 0;
	$def_term = $default ? get_term( $default, 'category' ) : null;

	echo '<h4>Needs fixing</h4><ul class="ka-dw__checks">';
	echo '<li class="' . ( $no_img_n ? 'is-warn' : 'is-ok' ) . '">' . ( $no_img_n
		? esc_html( sprintf( '%s published articles have no featured image (no picture when shared, weaker in Google Discover).', number_format_i18n( $no_img_n ) ) )
		: 'Every article has a featured image.' ) . '</li>';
	if ( $def_term && ! is_wp_error( $def_term ) ) {
		$url = admin_url( 'edit.php?category_name=' . rawurlencode( $def_term->slug ) );
		echo '<li class="' . ( $uncat ? 'is-warn' : 'is-ok' ) . '">' . ( $uncat
			? esc_html( sprintf( '%1$s articles are in the default category "%2$s".', number_format_i18n( $uncat ), $def_term->name ) ) . ' <a href="' . esc_url( $url ) . '">Review</a>'
			: 'No articles left in the default category.' ) . '</li>';
	}
	echo '</ul>';
	if ( $no_img ) {
		echo '<ol class="ka-dw__list is-small">';
		foreach ( $no_img as $p ) {
			echo ka_dash_post_row( $p->ID, esc_html( get_the_date( 'j M', $p ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ol>';
	}
}

/** 4. Today's and tomorrow's matches, with what is missing, and the busiest fan polls. */
function ka_dash_widget_matches() {
	$from = wp_date( 'Y-m-d 00:00' );
	$to   = wp_date( 'Y-m-d 23:59', time() + DAY_IN_SECONDS );
	$list = function_exists( 'ka_get_matches' ) ? ka_get_matches( array( 'from' => $from, 'to' => $to, 'limit' => 40 ) ) : array();
	$name = function ( $id ) {
		return $id ? get_the_title( (int) $id ) : '?';
	};
	if ( $list ) {
		$missing = 0;
		echo '<ul class="ka-dw__matches">';
		$last_day = '';
		foreach ( $list as $m ) {
			$ts  = ka_kickoff_ts( $m->ID );
			$day = wp_date( 'Ymd', $ts ) === wp_date( 'Ymd' ) ? 'Today' : 'Tomorrow';
			if ( $day !== $last_day ) {
				echo '<li class="ka-dw__day">' . esc_html( $day ) . '</li>';
				$last_day = $day;
			}
			$tv   = trim( (string) get_post_meta( $m->ID, 'ka_tv', true ) );
			$comp = (int) get_post_meta( $m->ID, 'ka_competition', true );
			$time = wp_date( 'H:i', $ts );
			$warn = array();
			if ( '' === $tv ) {
				$warn[] = 'no TV channel';
			}
			if ( '00:00' === $time ) {
				$warn[] = 'check the time';
			}
			$missing += $warn ? 1 : 0;
			$status   = function_exists( 'ka_match_status' ) ? ka_match_status( $m->ID ) : '';
			echo '<li><span class="ka-dw__time">' . esc_html( 'live' === $status ? 'LIVE' : $time ) . '</span>'
				. '<a href="' . esc_url( (string) get_edit_post_link( $m->ID ) ) . '">' . esc_html( $name( get_post_meta( $m->ID, 'ka_home', true ) ) . ' – ' . $name( get_post_meta( $m->ID, 'ka_away', true ) ) ) . '</a>'
				. ( $comp ? ' <small>' . esc_html( get_the_title( $comp ) ) . '</small>' : '' )
				. ( $warn ? ' <span class="ka-dw__flag">' . esc_html( implode( ', ', $warn ) ) . '</span>' : '' ) . '</li>';
		}
		echo '</ul>';
		if ( $missing ) {
			echo '<p class="ka-dw__note is-warn">' . esc_html( sprintf( '%s matches need details. Readers look for the channel and time first.', number_format_i18n( $missing ) ) ) . '</p>';
		}
	} else {
		echo ka_dash_empty( 'No matches added for today or tomorrow. The live scores on the site come from ProScores either way.' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* Fan polls with the most votes. */
	global $wpdb;
	$polls = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT p.ID, SUM(CAST(m.meta_value AS UNSIGNED)) AS votes FROM {$wpdb->posts} p
		JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ('ka_poll_home','ka_poll_draw','ka_poll_away')
		WHERE p.post_type = 'ka_match' AND p.post_status = 'publish'
		GROUP BY p.ID HAVING votes > 0 ORDER BY votes DESC LIMIT 5"
	);
	echo '<h4>Most-voted fan polls</h4>';
	if ( $polls ) {
		echo '<ol class="ka-dw__list">';
		foreach ( $polls as $r ) {
			$h = (int) get_post_meta( $r->ID, 'ka_poll_home', true );
			$d = (int) get_post_meta( $r->ID, 'ka_poll_draw', true );
			$a = (int) get_post_meta( $r->ID, 'ka_poll_away', true );
			echo ka_dash_post_row( (int) $r->ID, esc_html( number_format_i18n( $r->votes ) . ' votes' ) . ' <small dir="ltr">' . esc_html( $h . ' / ' . $d . ' / ' . $a ) . '</small>' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ol><p class="ka-dw__note">Votes are home win / draw / away win.</p>';
	} else {
		echo ka_dash_empty( 'No poll votes yet.' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/** 5. KooraPress Plugin (AI writer) activity. */
function ka_dash_widget_writer() {
	global $wpdb;
	$base  = admin_url( 'admin.php?page=koora-autowriter' );
	$today = method_exists( 'KAW_Writer', 'count_today' ) ? (int) KAW_Writer::count_today() : 0;
	$week  = (int) ( new WP_Query( array(
		'post_type'      => 'post',
		'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
		'meta_key'       => '_kaw_generated', // phpcs:ignore WordPress.DB.SlowDBQuery
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'date_query'     => array( array( 'column' => 'post_date', 'after' => '7 days ago' ) ),
	) ) )->found_posts;
	$cost  = method_exists( 'KAW_Logger', 'month_cost' ) ? (float) KAW_Logger::month_cost() : 0;
	$plan  = 0;
	if ( method_exists( 'KAW_Writer', 'automations' ) ) {
		foreach ( KAW_Writer::automations() as $a ) {
			$plan += ! empty( $a['enabled'] ) ? (int) $a['per_day'] : 0;
		}
	}
	echo '<div class="ka-dw__stats">';
	echo ka_dash_stat( 'Written today', $today, $plan ? '<small>of ' . esc_html( $plan ) . ' planned</small>' : '<small>automations off</small>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_dash_stat( 'Last 7 days', $week ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="ka-dw__stat"><span class="ka-dw__label">AI spend this month</span><strong>$' . esc_html( number_format( $cost, 2 ) ) . '</strong></div>';
	echo '</div><ul class="ka-dw__checks">';

	/* Next runs. */
	$next_fetch = defined( 'KAW_Scheduler::FETCH_HOOK' ) ? wp_next_scheduled( KAW_Scheduler::FETCH_HOOK ) : 0;
	$next_write = method_exists( 'KAW_Schedule', 'next_write' ) ? (int) KAW_Schedule::next_write( 'feeds' ) : 0;
	$future     = method_exists( 'KAW_Schedule', 'upcoming' ) ? count( KAW_Schedule::upcoming( 60 ) ) : 0;
	$last_fetch = (int) get_option( 'kaw_last_fetch' );
	echo '<li>Next article: <b>' . esc_html( $next_write ? wp_date( 'D H:i', $next_write ) : 'not planned' ) . '</b>'
		. ( $future ? ' · ' . esc_html( number_format_i18n( $future ) ) . ' scheduled to publish' : '' ) . '</li>';
	echo '<li>Feeds last checked: <b>' . esc_html( $last_fetch ? human_time_diff( $last_fetch ) . ' ago' : 'never' ) . '</b>'
		. ( $next_fetch ? ' · next ' . esc_html( wp_date( 'H:i', $next_fetch ) ) : '' ) . '</li>';

	/* Feeds that failed on their last check. */
	$bad = array();
	if ( method_exists( 'KAW_Feeds', 'all' ) ) {
		foreach ( (array) KAW_Feeds::all() as $f ) {
			if ( ! empty( $f['enabled'] ) && 0 === strpos( (string) ( $f['last_status'] ?? '' ), 'error' ) ) {
				$bad[] = $f['name'] ?? ( $f['url'] ?? '?' );
			}
		}
	}
	echo '<li class="' . ( $bad ? 'is-warn' : 'is-ok' ) . '">' . ( $bad
		? esc_html( sprintf( '%1$s feeds failed: %2$s', count( $bad ), implode( ', ', array_slice( $bad, 0, 4 ) ) ) ) . ' <a href="' . esc_url( $base . '-feeds' ) . '">Check feeds</a>'
		: 'All feeds working.' ) . '</li>';

	/* Errors in the last 24 hours. */
	$errors = array();
	if ( method_exists( 'KAW_DB', 'logs' ) ) {
		$table  = KAW_DB::logs();
		$errors = $wpdb->get_results( $wpdb->prepare( "SELECT created_at, event, message FROM {$table} WHERE level = 'error' AND created_at >= %s ORDER BY id DESC LIMIT 3", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		$n      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE level = 'error' AND created_at >= %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		echo '<li class="' . ( $n ? 'is-warn' : 'is-ok' ) . '">' . ( $n ? esc_html( sprintf( '%s errors in the last 24 hours', number_format_i18n( $n ) ) ) : 'No errors in the last 24 hours.' ) . '</li>';
	}
	echo '</ul>';
	if ( $errors ) {
		echo '<ul class="ka-dw__log">';
		foreach ( $errors as $e ) {
			echo '<li><small>' . esc_html( wp_date( 'H:i', strtotime( $e->created_at . ' UTC' ) ) . ' · ' . $e->event ) . '</small> ' . esc_html( wp_html_excerpt( $e->message, 110, '…' ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '<p class="ka-dw__links"><a class="button" href="' . esc_url( $base ) . '">Open KooraPress Plugin</a></p>';
}

/** 6. Ads: which spaces are on and which still show the grey placeholder. */
function ka_dash_widget_ads() {
	$all = (bool) get_option( 'ka_ads_enabled', 1 );
	$cz  = admin_url( 'customize.php?autofocus[section]=ka_ads' );
	if ( ! $all ) {
		echo '<p class="ka-dw__note is-warn">All ads are switched off (Show ads).</p>';
	}
	$empty = 0;
	echo '<table class="ka-dw__table"><tbody>';
	foreach ( ka_ad_sizes() as $size => $info ) {
		$on   = $all && (bool) get_option( 'ka_ad_' . $size . '_enabled', 1 );
		$code = '' !== trim( (string) get_option( 'ka_ad_' . $size, '' ) );
		if ( $on && ! $code ) {
			$empty++;
		}
		$state = ! $on ? array( 'is-off', 'Off' ) : ( $code ? array( 'is-ok', 'Showing ads' ) : array( 'is-warn', 'On, no ad code (grey box)' ) );
		echo '<tr><td><b>' . esc_html( $info[0] ) . '</b> <small dir="ltr">' . esc_html( $info[1] ) . '</small><br><small>' . esc_html( $info[2] ) . '</small></td>'
			. '<td><span class="ka-dw__pill ' . esc_attr( $state[0] ) . '">' . esc_html( $state[1] ) . '</span></td></tr>';
	}
	echo '</tbody></table>';
	if ( $empty ) {
		echo '<p class="ka-dw__note is-warn">' . esc_html( sprintf( '%s ad spaces show an empty grey box to visitors. Paste your ad code, or switch them off until you have it.', $empty ) ) . '</p>';
	}
	echo '<p class="ka-dw__links"><a class="button button-primary" href="' . esc_url( $cz ) . '">Edit ads in the Customizer</a></p>';
	echo '<p class="ka-dw__note">AdSense earnings are not shown here: that needs a Google sign-in (Site Kit by Google adds an earnings widget).</p>';
}

/* ---------- Register ----------
 * Since Core 3.3.46 (owner: "useless") these six widgets are no longer added to the dashboard;
 * the KooraPress Plugin activity widgets in dashboard-plugin.php replaced them. The view counter above
 * still runs (the Readers widget uses it). To bring one back, add it again with wp_add_dashboard_widget().
 */
