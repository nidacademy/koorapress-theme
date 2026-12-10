<?php
/**
 * KooraPress Plugin (AutoWriter) on the WordPress dashboard, in plain words (Dashboard → Screen Options):
 * whether it is writing and what needs attention, the latest articles, and AI spending.
 *
 * Read-only: everything comes from the plugin's own tables, options and post meta
 * (_kaw_generated, _kaw_cost, _kaw_model, _kaw_profile, _kaw_type, _kaw_tokens) and the site's view counter.
 * Shown only while the plugin is active, to users who can manage options.
 */

defined( 'ABSPATH' ) || exit;

/** Admin URL of a KooraPress Plugin screen ('' = its dashboard). */
function ka_kp_url( $screen = '' ) {
	return admin_url( 'admin.php?page=koora-autowriter' . ( '' !== $screen ? '-' . $screen : '' ) );
}

/** A plugin setting, or $def. */
function ka_kp_set( $key, $def = '' ) {
	static $s = null;
	if ( null === $s ) {
		$s = (array) get_option( 'kaw_settings', array() );
	}
	return isset( $s[ $key ] ) && '' !== $s[ $key ] ? $s[ $key ] : $def;
}

/** "$0.0013" for small sums, "$1.25" otherwise. */
function ka_kp_money( $usd ) {
	$usd = (float) $usd;
	if ( $usd > 0 && $usd < 0.01 ) {
		return '$' . rtrim( rtrim( number_format( $usd, 4 ), '0' ), '.' );
	}
	return '$' . number_format( $usd, 2 );
}

/**
 * Every article the plugin wrote (no images), newest first, with its plugin meta.
 * One query per page load.
 */
function ka_kp_posts() {
	static $rows = null;
	if ( null !== $rows ) {
		return $rows;
	}
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT p.ID, p.post_status, p.post_date, p.post_date_gmt, p.post_title,
			MAX(CASE WHEN m.meta_key = '_kaw_cost' THEN m.meta_value END) AS cost,
			MAX(CASE WHEN m.meta_key = '_kaw_model' THEN m.meta_value END) AS model,
			MAX(CASE WHEN m.meta_key = '_kaw_profile' THEN m.meta_value END) AS profile,
			MAX(CASE WHEN m.meta_key = '_kaw_type' THEN m.meta_value END) AS type,
			MAX(CASE WHEN m.meta_key = '_kaw_tokens' THEN m.meta_value END) AS tokens,
			MAX(CASE WHEN m.meta_key = 'ka_views' THEN m.meta_value END) AS views
		FROM {$wpdb->posts} p
		JOIN {$wpdb->postmeta} g ON g.post_id = p.ID AND g.meta_key = '_kaw_generated'
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ('_kaw_cost','_kaw_model','_kaw_profile','_kaw_type','_kaw_tokens','ka_views')
		WHERE p.post_type = 'post' AND p.post_status IN ('publish','future','draft','pending','private')
		GROUP BY p.ID ORDER BY p.ID DESC"
	);
	$rows = is_array( $rows ) ? $rows : array();
	return $rows;
}

/** Month spend from the plugin's monthly counter ('Ym', UTC like the plugin). */
function ka_kp_month_cost( $ym ) {
	return (float) get_option( 'kaw_cost_' . $ym, 0 );
}

/** A post's time as a Unix timestamp (drafts have no GMT date yet, so their local date is converted). */
function ka_kp_ts( $p ) {
	$gmt = (string) $p->post_date_gmt;
	return 0 === strpos( $gmt, '0000' ) ? strtotime( get_gmt_from_date( $p->post_date ) . ' UTC' ) : strtotime( $gmt . ' UTC' );
}

/* ---------- Small pieces ---------- */

function ka_kp_kpi( $icon, $label, $value, $sub = '', $tone = '' ) {
	return '<div class="kp-kpi' . ( $tone ? ' is-' . esc_attr( $tone ) : '' ) . '">'
		. '<span class="kp-kpi__label"><span class="kp-kpi__ico dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $label ) . '</span>'
		. '<strong class="kp-kpi__val">' . $value . '</strong>'
		. ( '' !== $sub ? '<span class="kp-kpi__sub">' . $sub . '</span>' : '' )
		. '</div>';
}

function ka_kp_pill( $text, $tone = '' ) {
	return '<span class="kp-pill' . ( $tone ? ' is-' . esc_attr( $tone ) : '' ) . '">' . esc_html( $text ) . '</span>';
}

/** Progress bar, $pct 0-100. */
function ka_kp_bar( $pct, $tone = '' ) {
	$pct = max( 0, min( 100, (float) $pct ) );
	return '<span class="kp-bar' . ( $tone ? ' is-' . esc_attr( $tone ) : '' ) . '"><i style="width:' . esc_attr( round( $pct, 1 ) ) . '%"></i></span>';
}

function ka_kp_status( $status ) {
	$map = array(
		'publish' => array( 'Published', 'ok' ),
		'future'  => array( 'Scheduled', 'info' ),
		'draft'   => array( 'Draft', 'muted' ),
		'pending' => array( 'Pending review', 'warn' ),
		'private' => array( 'Private', 'muted' ),
	);
	$s = $map[ $status ] ?? array( ucfirst( $status ), 'muted' );
	return ka_kp_pill( $s[0], $s[1] );
}

function ka_kp_empty( $title, $text, $link = '', $label = '' ) {
	return '<div class="kp-empty"><span class="dashicons dashicons-edit-page" aria-hidden="true"></span><b>' . esc_html( $title ) . '</b><p>' . esc_html( $text ) . '</p>'
		. ( $link ? '<a class="button button-primary" href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>' : '' ) . '</div>';
}

function ka_kp_foot( array $links ) {
	$out = '<div class="kp-foot">';
	foreach ( $links as $l ) {
		$out .= '<a href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . ' <span aria-hidden="true">→</span></a>';
	}
	return $out . '</div>';
}

/* ---------- Plain-words helpers ---------- */

/** "today at 14:30", "tomorrow at 07:00" or "Wed 9 Dec at 07:00" (site time). */
function ka_kp_when( $ts ) {
	$day = wp_date( 'Y-m-d', $ts );
	$at  = wp_date( 'H:i', $ts );
	if ( wp_date( 'Y-m-d' ) === $day ) {
		return 'today at ' . $at;
	}
	if ( wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ) === $day ) {
		return 'tomorrow at ' . $at;
	}
	return wp_date( 'D j M', $ts ) . ' at ' . $at;
}

/**
 * Each automation in plain words: name, on/off, articles today and per day, hours, next article time,
 * and what happens to its articles. Reads the plugin's own settings and schedule.
 */
function ka_kp_autos() {
	$autos = class_exists( 'KAW_Writer' ) && method_exists( 'KAW_Writer', 'automations' ) ? KAW_Writer::automations() : array();
	$names = array( 'feeds' => 'News feeds', 'keywords' => 'Keyword list' );
	$mode  = array( 'feeds' => 'publish_mode', 'keywords' => 'kw_publish_mode' );
	$saves = array( 'draft' => 'saved as drafts', 'pending' => 'sent for review', 'publish' => 'published right away', 'schedule' => 'scheduled', 'future' => 'scheduled' );
	$out   = array();
	foreach ( $names as $id => $name ) {
		$a     = $autos[ $id ] ?? array( 'enabled' => false, 'per_day' => 0, 'start' => 0, 'end' => 24, 'source' => '' );
		$on    = ! empty( $a['enabled'] );
		$per   = max( 0, (int) $a['per_day'] );
		$today = class_exists( 'KAW_Jobs' ) && method_exists( 'KAW_Jobs', 'count_today' ) && ! empty( $a['source'] ) ? (int) KAW_Jobs::count_today( $a['source'] ) : 0;
		$next  = 0;
		$plan  = ! empty( $a['plan'] ); // Plugin 1.4.5+: posting times decide (one article per time).
		if ( $on ) {
			if ( ! $plan && $per && $today >= $per ) {
				// Today's articles are done: the next one comes when tomorrow's hours start.
				$d    = new DateTime( 'tomorrow', wp_timezone() );
				$d->setTime( (int) $a['start'], 0 );
				$next = $d->getTimestamp();
			} elseif ( class_exists( 'KAW_Schedule' ) && method_exists( 'KAW_Schedule', 'next_write' ) ) {
				$next = (int) KAW_Schedule::next_write( $id );
			}
		}
		$m        = (string) ka_kp_set( $mode[ $id ], 'draft' );
		$out[ $id ] = array(
			'name'  => $name,
			'on'    => $on,
			'per'   => $per,
			'today' => $today,
			'hours' => sprintf( '%02d:00–%02d:00', (int) $a['start'], min( 24, (int) $a['end'] ) ),
			'next'  => $next,
			'plan'  => $plan,
			'times' => $plan ? (array) ( $a['times'] ?? array() ) : array(),
			'same'  => $plan && method_exists( 'KAW_Schedule', 'plan_counts' ) && 1 === count( array_unique( array_slice( KAW_Schedule::plan_counts( $id ), 0, 2 ) ) ), // Same number every day.
			'saves' => $saves[ $m ] ?? $m,
		);
	}
	return $out;
}

/** Things that need the owner's attention, in plain words: [ tone, text, link ]. Empty when all is well. */
function ka_kp_problems() {
	global $wpdb;
	$out = array();
	// KooraPress Plugin 1.1.0+ has several text AI providers; older versions only OpenRouter.
	$ready = class_exists( 'KAW_AI' ) && method_exists( 'KAW_AI', 'ready' ) ? KAW_AI::ready() : '' !== (string) ka_kp_set( 'api_key', '' );
	if ( ! $ready ) {
		$out[] = array( 'bad', 'No text AI provider is set up: nothing can be written until you add a key in Settings → Text AI.', ka_kp_url( 'settings' ) );
	}
	$budget = (float) ka_kp_set( 'monthly_budget', 0 );
	if ( $budget > 0 && ka_kp_month_cost( gmdate( 'Ym' ) ) >= $budget ) {
		$out[] = array( 'bad', 'This month\'s budget is used up: automatic writing waits until next month.', ka_kp_url( 'settings' ) );
	}
	$h = class_exists( 'KAW_Schedule' ) && method_exists( 'KAW_Schedule', 'health' ) ? KAW_Schedule::health() : array();
	if ( ! empty( $h['late'] ) ) {
		$out[] = array( 'warn', 'Background tasks are running late, so articles may come later than planned.', ka_kp_url( 'schedule' ) );
	}
	if ( ! empty( $h['missed'] ) ) {
		$out[] = array( 'warn', sprintf( _n( '%s scheduled article missed its time.', '%s scheduled articles missed their time.', (int) $h['missed'] ), number_format_i18n( (int) $h['missed'] ) ), ka_kp_url( 'schedule' ) );
	}
	$bad = 0;
	foreach ( class_exists( 'KAW_Feeds' ) ? (array) KAW_Feeds::all() : array() as $f ) {
		$bad += ! empty( $f['enabled'] ) && 0 === strpos( (string) ( $f['last_status'] ?? '' ), 'error' ) ? 1 : 0;
	}
	if ( $bad ) {
		$out[] = array( 'warn', sprintf( _n( '%s news feed is not working.', '%s news feeds are not working.', $bad ), number_format_i18n( $bad ) ), ka_kp_url( 'feeds' ) );
	}
	if ( class_exists( 'KAW_Jobs' ) ) {
		$n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . KAW_Jobs::table() . " WHERE status = 'failed' AND created_at >= %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		if ( $n ) {
			$out[] = array( 'warn', sprintf( _n( '%s article failed in the last 24 hours.', '%s articles failed in the last 24 hours.', $n ), number_format_i18n( $n ) ), ka_kp_url( 'logs' ) );
		}
	}
	return $out;
}

/* ---------- 1. KooraPress Plugin: is it writing, and how is it going ---------- */

function ka_kp_widget_overview() {
	global $wpdb;
	$autos = ka_kp_autos();
	$on    = array_filter( $autos, function ( $a ) {
		return $a['on'];
	} );

	echo '<div class="kp-state' . ( $on ? ' is-on' : '' ) . '">';
	echo '<b class="kp-state__title"><span class="kp-dot' . ( $on ? ' is-ok' : '' ) . '"></span>' . ( $on ? 'Automatic writing is ON' : 'Automatic writing is OFF' ) . '</b>';
	if ( ! $on ) {
		echo '<p class="kp-state__line">Articles are written only when you click <em>Write an article</em>.</p>';
	}
	foreach ( $autos as $a ) {
		if ( $a['on'] ) {
			if ( $a['plan'] ) {
				$t    = $a['times'];
				$last = array_pop( $t );
				$line = $a['per']
					? sprintf( '%1$s %2$s %3$s, at %4$s, %5$s.', $a['per'], 1 === $a['per'] ? 'article' : 'articles', $a['same'] ? 'a day' : 'today', $t ? implode( ', ', $t ) . ' and ' . $last : $last, $a['saves'] )
					: 'no posting times today.';
			} else {
				$line = sprintf( 'up to %1$s %2$s a day, %3$s, %4$s.', $a['per'], 1 === $a['per'] ? 'article' : 'articles', $a['hours'], $a['saves'] );
			}
			$next = $a['next'] ? 'Next article ' . ka_kp_when( $a['next'] ) . '.' : '';
			echo '<p class="kp-state__line"><b>' . esc_html( $a['name'] ) . ':</b> ' . esc_html( $line ) . ( $next ? ' <span class="kp-state__next">' . esc_html( $next ) . '</span>' : '' ) . '</p>';
		} else {
			echo '<p class="kp-state__line is-off"><b>' . esc_html( $a['name'] ) . ':</b> off</p>';
		}
	}
	echo '</div>';

	/* Writing right now. */
	if ( class_exists( 'KAW_Jobs' ) ) {
		$job = $wpdb->get_row( 'SELECT title FROM ' . KAW_Jobs::table() . " WHERE status = 'running' ORDER BY id ASC LIMIT 1" ); // phpcs:ignore WordPress.DB
		if ( $job ) {
			echo '<p class="kp-now"><span class="kp-pill is-info">Writing now</span><span dir="auto">' . esc_html( wp_html_excerpt( $job->title, 70, '…' ) ) . '</span></p>';
		}
	}

	/* Problems, or one line saying all is well. */
	$probs = ka_kp_problems();
	if ( $probs ) {
		echo '<ul class="kp-probs">';
		foreach ( $probs as $p ) {
			echo '<li class="is-' . esc_attr( $p[0] ) . '"><span class="dashicons dashicons-' . ( 'bad' === $p[0] ? 'dismiss' : 'warning' ) . '" aria-hidden="true"></span><span>' . esc_html( $p[1] ) . '</span><a href="' . esc_url( $p[2] ) . '">Fix</a></li>';
		}
		echo '</ul>';
	} else {
		$last = (int) get_option( 'kaw_last_fetch' );
		echo '<p class="kp-ok"><span class="dashicons dashicons-yes" aria-hidden="true"></span>Everything is working' . ( $last ? esc_html( sprintf( ' · news checked %s ago', human_time_diff( $last ) ) ) : '' ) . '</p>';
	}

	/* Three numbers. */
	$posts  = ka_kp_posts();
	$m0     = wp_date( 'Y-m' );
	$month  = 0;
	$status = array( 'publish' => 0, 'future' => 0, 'draft' => 0 );
	foreach ( $posts as $p ) {
		if ( substr( $p->post_date, 0, 7 ) === $m0 ) {
			$month++;
			$k = 'pending' === $p->post_status ? 'draft' : $p->post_status;
			if ( isset( $status[ $k ] ) ) {
				$status[ $k ]++;
			}
		}
	}
	$today = 0;
	$plan  = 0;
	foreach ( $autos as $a ) {
		$today += $a['today'];
		$plan  += $a['on'] ? $a['per'] : 0;
	}
	$spend  = ka_kp_month_cost( gmdate( 'Ym' ) );
	$budget = (float) ka_kp_set( 'monthly_budget', 0 );
	$parts  = array();
	foreach ( array( 'publish' => array( 'published', 'published' ), 'future' => array( 'scheduled', 'scheduled' ), 'draft' => array( 'draft', 'drafts' ) ) as $k => $w ) {
		if ( $status[ $k ] ) {
			$parts[] = number_format_i18n( $status[ $k ] ) . ' ' . ( 1 === $status[ $k ] ? $w[0] : $w[1] );
		}
	}
	echo '<div class="kp-kpis is-3">';
	echo ka_kp_kpi( 'edit', 'Today', esc_html( number_format_i18n( $today ) ) . ( $plan ? '<small> of ' . esc_html( $plan ) . '</small>' : '' ), '<span>' . esc_html( $plan ? 'articles written' : 'articles written by hand' ) . '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_kp_kpi( 'media-document', 'This month', esc_html( number_format_i18n( $month ) ), '<span>' . esc_html( $parts ? implode( ' · ', $parts ) : 'articles' ) . '</span>', 'ok' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo ka_kp_kpi( 'money-alt', 'Spent', esc_html( ka_kp_money( $spend ) ), $budget > 0 ? ka_kp_bar( $spend / $budget * 100, $spend > $budget * 0.9 ? 'bad' : ( $spend > $budget * 0.7 ? 'warn' : '' ) ) . '<span>' . esc_html( sprintf( 'of %s this month', ka_kp_money( $budget ) ) ) . '</span>' : '<span>this month</span>', 'accent' ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';

	echo '<div class="kp-actions">'
		. '<a class="button button-primary" href="' . esc_url( ka_kp_url( 'generate' ) ) . '"><span class="dashicons dashicons-welcome-write-blog"></span>Write an article</a>'
		. '<a class="button" href="' . esc_url( ka_kp_url( 'automation' ) ) . '">Automation</a>'
		. '<a class="button" href="' . esc_url( ka_kp_url() ) . '">Open plugin</a>'
		. '</div>';
}

/* ---------- 2. Latest articles ---------- */

function ka_kp_widget_latest() {
	$posts = array_slice( ka_kp_posts(), 0, 6 );
	if ( ! $posts ) {
		echo ka_kp_empty( 'No articles yet', 'Articles the plugin writes will show here.', ka_kp_url( 'generate' ), 'Write the first one' ); // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	$from = array( 'feeds' => 'From news feeds', 'keywords' => 'From your keyword list' );
	echo '<table class="kp-table"><thead><tr><th>Article</th><th>Status</th><th class="num">Views</th></tr></thead><tbody>';
	foreach ( $posts as $p ) {
		$title = '' !== trim( $p->post_title ) ? $p->post_title : '(no title)';
		$edit  = get_edit_post_link( $p->ID );
		$when  = 'future' === $p->post_status ? 'goes live ' . ka_kp_when( ka_kp_ts( $p ) ) : 'written ' . human_time_diff( ka_kp_ts( $p ) ) . ' ago';
		$meta  = ( $from[ $p->profile ] ?? 'Written by hand' ) . ' · ' . $when;
		echo '<tr><td><a class="kp-title" dir="auto" href="' . esc_url( $edit ? $edit : get_permalink( $p->ID ) ) . '">' . esc_html( wp_html_excerpt( $title, 70, '…' ) ) . '</a>'
			. '<span class="kp-meta">' . esc_html( $meta ) . '</span></td>'
			. '<td>' . ka_kp_status( $p->post_status ) . '</td>' // phpcs:ignore WordPress.Security.EscapeOutput
			. '<td class="num">' . esc_html( 'publish' === $p->post_status ? number_format_i18n( (int) $p->views ) : '—' ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo ka_kp_foot( array( array( 'All plugin articles', admin_url( 'edit.php?post_type=post&meta_key=_kaw_generated' ) ), array( 'Drafts to review', admin_url( 'edit.php?post_status=draft&post_type=post&meta_key=_kaw_generated' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- 3. AI spending ---------- */

function ka_kp_widget_spend() {
	$budget = (float) ka_kp_set( 'monthly_budget', 0 );
	$spend  = ka_kp_month_cost( gmdate( 'Ym' ) );
	$day    = (int) gmdate( 'j' );
	$proj   = $day ? $spend / $day * (int) gmdate( 't' ) : 0;

	echo '<div class="kp-spend__big"><span>Spent this month</span><strong>' . esc_html( ka_kp_money( $spend ) ) . '</strong>'
		. ( $budget > 0 ? ka_kp_bar( $spend / $budget * 100, $spend > $budget * 0.9 ? 'bad' : ( $spend > $budget * 0.7 ? 'warn' : '' ) ) . '<small>' . esc_html( sprintf( 'Your budget is %s a month', ka_kp_money( $budget ) ) ) . '</small>' : '<small>No monthly budget set</small>' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput

	$n   = 0;
	$sum = 0.0;
	foreach ( ka_kp_posts() as $p ) {
		if ( null !== $p->cost ) {
			$n++;
			$sum += (float) $p->cost;
		}
	}
	echo '<ul class="kp-facts">';
	echo '<li><span>At this pace, by the end of the month</span><b>' . esc_html( ka_kp_money( $proj ) ) . '</b></li>';
	if ( $n ) {
		echo '<li><span>One article costs about</span><b>' . esc_html( ka_kp_money( $sum / $n ) ) . '</b></li>';
	}
	echo '</ul>';

	$months = array();
	for ( $i = 5; $i >= 0; $i-- ) {
		$ts                            = strtotime( gmdate( 'Y-m-01' ) . " -{$i} months" );
		$months[ gmdate( 'Ym', $ts ) ] = array( gmdate( 'M', $ts ), ka_kp_month_cost( gmdate( 'Ym', $ts ) ) );
	}
	$max = max( 0.0001, max( array_column( $months, 1 ) ) );
	echo '<h4 class="kp-h">Last 6 months</h4><div class="kp-months">';
	foreach ( $months as $ym => $m ) {
		echo '<div class="kp-month' . ( gmdate( 'Ym' ) === (string) $ym ? ' is-now' : '' ) . '" title="' . esc_attr( $m[0] . ': ' . ka_kp_money( $m[1] ) ) . '"><span class="kp-month__val">' . esc_html( $m[1] > 0 ? ka_kp_money( $m[1] ) : '' ) . '</span><i style="height:' . esc_attr( $m[1] > 0 ? max( 4, round( $m[1] / $max * 100, 1 ) ) : 0 ) . '%"></i><span class="kp-month__lbl">' . esc_html( $m[0] ) . '</span></div>';
	}
	echo '</div>';
	echo ka_kp_foot( array( array( 'Budget and AI models', ka_kp_url( 'settings' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/* ---------- Register ---------- */

add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'KAW_Writer' ) ) {
		return;
	}
	$w = array(
		// id => title, callback, column (normal = left, side = right). Owners can still drag them anywhere.
		// Core 3.3.89: three widgets in plain words (were six: overview, latest, readers, automation, spending, health).
		'ka_kp_overview' => array( 'KooraPress Plugin', 'ka_kp_widget_overview', 'normal' ),
		'ka_kp_latest'   => array( 'KooraPress Plugin · Latest articles', 'ka_kp_widget_latest', 'normal' ),
		'ka_kp_spend'    => array( 'KooraPress Plugin · AI spending', 'ka_kp_widget_spend', 'side' ),
	);
	foreach ( $w as $id => $x ) {
		wp_add_dashboard_widget( $id, $x[0], $x[1], null, null, $x[2], 'high' );
	}
} );

add_action( 'admin_head-index.php', function () {
	?>
	<style>
	[id^="ka_kp_"] { --kp-ink: #10213f; --kp-brand: #1b3a7a; --kp-brand-2: #2f5bb7; --kp-accent: #f7a400; --kp-ok: #1a8a4a; --kp-warn: #c77700; --kp-bad: #c0392b; --kp-soft: #64748b; --kp-line: #e8ecf3; --kp-bg: #f6f8fc; border-radius: 10px; overflow: hidden; border-color: #e3e8f0; box-shadow: 0 1px 2px rgba(16,33,63,.04); }
	[id^="ka_kp_"] .postbox-header { border-bottom-color: var(--kp-line); }
	[id^="ka_kp_"] .postbox-header .hndle { justify-content: flex-start; font-size: 13px; font-weight: 600; color: var(--kp-ink); }
	[id^="ka_kp_"] .postbox-header .hndle::before { content: ""; display: inline-block; width: 8px; height: 8px; margin-right: 8px; border-radius: 2px; background: linear-gradient(135deg, var(--kp-brand), var(--kp-brand-2)); }
	[id^="ka_kp_"] .inside { margin: 0; padding: 14px 16px 12px; color: var(--kp-ink); }
	[id^="ka_kp_"] .inside { container-type: inline-size; }
	[id^="ka_kp_"] .inside > :first-child:not(.kp-head) { margin-top: 0; }
	.kp-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: -14px -16px 16px; padding: 10px 16px; background: var(--kp-bg); border-bottom: 1px solid var(--kp-line); font-size: 12px; white-space: nowrap; }
	.kp-head__state { display: flex; align-items: center; gap: 6px; min-width: 0; overflow: hidden; }
	.kp-head__state span:last-child { overflow: hidden; text-overflow: ellipsis; color: var(--kp-soft); }
	.kp-head__meta { flex: none; padding: 1px 8px; border: 1px solid var(--kp-line); border-radius: 99px; font-size: 11px; font-weight: 600; color: var(--kp-brand); background: #fff; }
	.kp-dot { flex: none; display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #a7b0be; }
	.kp-dot.is-ok { background: var(--kp-ok); box-shadow: 0 0 0 3px rgba(26,138,74,.15); }
	.kp-kpis { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); grid-auto-rows: 1fr; gap: 12px; }
	.kp-kpis.is-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
	.kp-kpi { display: flex; flex-direction: column; gap: 6px; min-width: 0; padding: 12px; border: 1px solid var(--kp-line); border-radius: 10px; background: #fff; }
	.kp-kpi__label { display: flex; align-items: center; gap: 8px; min-width: 0; font-size: 11px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--kp-soft); }
	.kp-kpi__ico { flex: none; width: 24px; height: 24px; border-radius: 7px; font-size: 14px; line-height: 24px; text-align: center; color: var(--kp-brand); background: #eaf0fb; }
	.kp-kpi.is-ok .kp-kpi__ico { color: var(--kp-ok); background: #e5f5ec; }
	.kp-kpi.is-accent .kp-kpi__ico { color: #a86a00; background: #fff3d9; }
	.kp-kpi.is-warn .kp-kpi__ico { color: var(--kp-warn); background: #fff1dc; }
	.kp-kpi__val { font-size: 24px; font-weight: 700; line-height: 1.15; letter-spacing: -.01em; color: var(--kp-ink); font-variant-numeric: tabular-nums; }
	.kp-kpi__sub { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: auto; font-size: 11.5px; line-height: 18px; color: var(--kp-soft); }
	.kp-kpi__sub > span:not(.kp-delta) { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
	.kp-kpi__sub .kp-bar { flex: 1 0 100%; margin: 2px 0 0; }
	.kp-delta { display: inline-block; padding: 0 6px; border-radius: 99px; font-size: 11px; font-weight: 600; line-height: 18px; color: var(--kp-soft); background: #eef1f6; }
	.kp-delta.is-up { color: var(--kp-ok); background: #e5f5ec; } .kp-delta.is-down { color: var(--kp-bad); background: #fbe9e7; }
	.kp-bar { display: block; height: 6px; overflow: hidden; border-radius: 99px; background: #edf1f7; }
	.kp-bar i { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--kp-brand), var(--kp-brand-2)); }
	.kp-bar.is-warn i { background: var(--kp-warn); } .kp-bar.is-bad i { background: var(--kp-bad); } .kp-bar.is-muted i { background: #b8c1cf; }
	.kp-chart { margin: 12px 0 0; padding: 12px 12px 8px; border: 1px solid var(--kp-line); border-radius: 10px; }
	.kp-chart__top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 12px; }
	.kp-legend { color: var(--kp-soft); } .kp-legend i { display: inline-block; width: 8px; height: 8px; margin: 0 4px 0 10px; border-radius: 2px; }
	.kp-legend .is-made, .kp-col .is-made { background: var(--kp-brand); } .kp-legend .is-fail, .kp-col .is-fail { background: #e57367; }
	.kp-chart__bars { display: flex; align-items: stretch; gap: 3px; height: 80px; padding-bottom: 1px; border-bottom: 1px solid var(--kp-line); background: repeating-linear-gradient(to top, transparent 0 19px, #f2f4f8 19px 20px); }
	.kp-col { display: flex; flex: 1; flex-direction: column-reverse; min-width: 3px; border-radius: 3px 3px 0 0; }
	.kp-col i { display: block; width: 100%; } .kp-col i:last-child { border-radius: 3px 3px 0 0; }
	.kp-col:hover { background: #eef2fa; } .kp-col.is-today .is-made { background: var(--kp-accent); }
	.kp-chart__axis { display: flex; justify-content: space-between; margin-top: 4px; font-size: 11px; color: var(--kp-soft); }
	.kp-actions { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 8px; margin-top: 14px; }
	.kp-actions .button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-width: 0; padding: 0 8px; border-radius: 6px; white-space: nowrap; }
	.kp-actions .button-primary { background: var(--kp-brand); border-color: var(--kp-brand); }
	.kp-actions .button-primary:hover { background: var(--kp-brand-2); border-color: var(--kp-brand-2); }
	.kp-actions .dashicons { font-size: 16px; width: 16px; height: 16px; }
	.kp-note, .kp-muted { margin: 12px 0 0; font-size: 12px; color: var(--kp-soft); }
	.kp-pill { display: inline-block; padding: 1px 8px; border-radius: 99px; font-size: 11px; font-weight: 600; line-height: 18px; white-space: nowrap; color: #475569; background: #eef1f6; }
	.kp-pill.is-ok { color: #11693a; background: #e3f4ea; } .kp-pill.is-info { color: #1b3a7a; background: #e6edfb; } .kp-pill.is-warn { color: #8a5300; background: #fdf0d9; }
	.kp-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
	.kp-table th { padding: 0 6px 6px; border-bottom: 1px solid var(--kp-line); font-size: 11px; font-weight: 600; text-align: left; text-transform: uppercase; letter-spacing: .02em; color: var(--kp-soft); }
	.kp-table td { padding: 9px 6px; border-bottom: 1px solid #f1f3f7; vertical-align: middle; }
	.kp-table th:first-child, .kp-table td:first-child { padding-left: 0; } .kp-table th:last-child, .kp-table td:last-child { padding-right: 0; }
	.kp-table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
	.kp-table tbody tr:hover td { background: #fafbfd; }
	.kp-table.is-compact td { padding: 6px; }
	.kp-table td:first-child { width: 100%; max-width: 0; }
	.kp-title, .kp-meta { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.kp-title { display: block; font-weight: 600; color: var(--kp-ink); text-decoration: none; }
	.kp-title:hover { color: var(--kp-brand-2); }
	.kp-meta { display: block; margin-top: 2px; font-size: 11px; color: var(--kp-soft); }
	.kp-foot { display: flex; flex-wrap: wrap; gap: 4px 16px; margin: 12px -16px -12px; padding: 9px 16px; border-top: 1px solid var(--kp-line); background: var(--kp-bg); font-size: 12px; }
	.kp-foot a { font-weight: 600; color: var(--kp-brand); text-decoration: none; } .kp-foot a:hover { color: var(--kp-brand-2); }
	.kp-autos { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
	.kp-auto { display: flex; flex-direction: column; gap: 8px; min-width: 0; padding: 12px; border: 1px solid var(--kp-line); border-radius: 10px; background: #fff; }
	.kp-auto.is-on { border-color: #cfe8d9; box-shadow: inset 3px 0 0 var(--kp-ok); }
	.kp-auto__top { display: flex; align-items: center; gap: 10px; }
	.kp-auto__top > div { flex: 1; min-width: 0; }
	.kp-auto__top b, .kp-auto__top small { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
	.kp-auto__top b { font-size: 13px; } .kp-auto__top small { color: var(--kp-soft); font-size: 11px; }
	.kp-auto__ico { flex: none; width: 30px; height: 30px; border-radius: 8px; font-size: 16px; line-height: 30px; text-align: center; color: var(--kp-brand); background: #eaf0fb; }
	.kp-auto__row { display: flex; justify-content: space-between; margin-top: 2px; font-size: 12px; color: var(--kp-soft); } .kp-auto__row b { color: var(--kp-ink); font-variant-numeric: tabular-nums; }
	.kp-cells { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 4px 0 0; padding-top: 10px; border-top: 1px solid #f1f3f7; }
	.kp-cells div { min-width: 0; } .kp-cells dt { font-size: 10.5px; font-weight: 600; letter-spacing: .03em; text-transform: uppercase; color: var(--kp-soft); }
	.kp-cells dd { margin: 1px 0 0; font-size: 12.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
	.kp-pipe { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 12px; border: 1px solid var(--kp-line); border-radius: 10px; overflow: hidden; }
	.kp-pipe a { display: flex; flex-direction: column; gap: 2px; min-width: 0; padding: 10px 12px; color: var(--kp-ink); text-decoration: none; }
	.kp-pipe a + a { border-left: 1px solid var(--kp-line); } .kp-pipe a:hover { background: var(--kp-bg); }
	.kp-pipe b { font-size: 20px; line-height: 1.2; font-variant-numeric: tabular-nums; }
	.kp-pipe span, .kp-pipe small { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
	.kp-pipe span { font-size: 12px; font-weight: 600; } .kp-pipe small { font-size: 11px; color: var(--kp-soft); }
	.kp-spend { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
	.kp-spend__big { display: flex; flex-direction: column; gap: 4px; min-width: 0; padding: 12px 14px; border-radius: 10px; color: #fff; background: linear-gradient(135deg, #142c5f, #2f5bb7); }
	.kp-spend__big span { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; opacity: .8; }
	.kp-spend__big strong { font-size: 26px; line-height: 1.15; font-variant-numeric: tabular-nums; }
	.kp-spend__big small { margin-top: auto; font-size: 11.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; opacity: .85; }
	.kp-spend__big .kp-bar { margin-top: 4px; background: rgba(255,255,255,.2); } .kp-spend__big .kp-bar i { background: #fff; }
	.kp-spend__big .kp-bar.is-warn i { background: #ffc35a; } .kp-spend__big .kp-bar.is-bad i { background: #ff8a7a; }
	.kp-spend__big.is-soft { color: var(--kp-ink); background: var(--kp-bg); border: 1px solid var(--kp-line); } .kp-spend__big.is-soft span, .kp-spend__big.is-soft small { color: var(--kp-soft); opacity: 1; }
	#dashboard-widgets [id^="ka_kp_"] .kp-h { margin: 16px 0 8px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: var(--kp-soft); }
	.kp-months { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; height: 96px; }
	.kp-month { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; min-width: 0; }
	.kp-month i { display: block; width: 100%; max-width: 34px; border-radius: 4px 4px 0 0; background: #c9d6ef; }
	.kp-month.is-now i { background: var(--kp-brand); } .kp-month__val { font-size: 10.5px; color: var(--kp-soft); white-space: nowrap; }
	.kp-month__lbl { margin-top: 4px; font-size: 11px; color: var(--kp-soft); } .kp-month.is-now .kp-month__lbl { font-weight: 700; color: var(--kp-ink); }
	.kp-checks { margin: 0; }
	.kp-checks li { display: flex; gap: 10px; align-items: flex-start; margin: 0; padding: 8px 0; border-bottom: 1px solid #f1f3f7; }
	.kp-checks li:last-child { border-bottom: 0; }
	.kp-checks b { display: block; font-size: 12.5px; } .kp-checks small { display: block; color: var(--kp-soft); font-size: 11.5px; }
	.kp-checks__ico { flex: 0 0 22px; width: 22px; height: 22px; border-radius: 50%; font-size: 15px; line-height: 22px; text-align: center; }
	.kp-checks .is-ok .kp-checks__ico { color: var(--kp-ok); background: #e5f5ec; }
	.kp-checks .is-warn .kp-checks__ico { color: var(--kp-warn); background: #fff1dc; }
	.kp-checks .is-bad .kp-checks__ico { color: var(--kp-bad); background: #fbe9e7; }
	.kp-jobs { margin: 0; } .kp-jobs li { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin: 0; padding: 6px 0; font-size: 12.5px; border-bottom: 1px solid #f1f3f7; }
	.kp-jobs small { flex: 1 0 100%; color: var(--kp-soft); font-size: 11.5px; } .kp-jobs.is-fail small { color: #9b2c20; }
	.kp-rank { margin: 0; padding: 0; list-style: none; counter-reset: kp; }
	.kp-rank li { position: relative; display: flex; align-items: center; gap: 10px; margin: 0 0 6px; padding: 7px 10px 7px 34px; border-radius: 8px; overflow: hidden; counter-increment: kp; }
	.kp-rank li::before { content: counter(kp); position: absolute; left: 8px; width: 18px; height: 18px; border-radius: 5px; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center; color: #fff; background: var(--kp-brand); }
	.kp-rank li i { position: absolute; inset: 0 auto 0 0; z-index: 0; background: #eef3fc; }
	.kp-rank a, .kp-rank__n { position: relative; z-index: 1; } .kp-rank a { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; color: var(--kp-ink); text-decoration: none; }
	.kp-rank__n { font-weight: 700; font-variant-numeric: tabular-nums; color: var(--kp-brand); }
	.kp-empty { padding: 22px 12px; text-align: center; color: var(--kp-soft); }
	.kp-empty .dashicons { display: block; width: 40px; height: 40px; margin: 0 auto 8px; border-radius: 12px; font-size: 22px; line-height: 40px; color: var(--kp-brand); background: #eaf0fb; }
	.kp-empty b { display: block; color: var(--kp-ink); font-size: 13px; } .kp-empty p { margin: 4px 0 12px; }
	.kp-empty .button-primary { background: var(--kp-brand); border-color: var(--kp-brand); }
	.kp-state { margin: 0 0 12px; padding: 12px 14px; border: 1px solid var(--kp-line); border-radius: 10px; background: var(--kp-bg); }
	.kp-state.is-on { border-color: #cfe8d9; background: #f2faf5; }
	.kp-state__title { display: flex; align-items: center; gap: 8px; margin-bottom: 2px; font-size: 14px; }
	.kp-state.is-on .kp-state__title { color: #11693a; }
	.kp-state__line { margin: 4px 0 0; font-size: 12.5px; line-height: 1.5; color: var(--kp-ink); }
	.kp-state__line.is-off { color: var(--kp-soft); } .kp-state__line.is-off b { font-weight: 600; }
	.kp-state__next { font-weight: 600; color: var(--kp-brand); }
	.kp-now { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 12.5px; } .kp-now span[dir] { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
	.kp-ok { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 12.5px; color: var(--kp-soft); }
	.kp-ok .dashicons { flex: none; width: 18px; height: 18px; border-radius: 50%; font-size: 14px; line-height: 18px; text-align: center; color: var(--kp-ok); background: #e5f5ec; }
	.kp-probs { margin: 0 0 12px; }
	.kp-probs li { display: flex; align-items: center; gap: 8px; margin: 0 0 6px; padding: 8px 10px; border-radius: 8px; font-size: 12.5px; }
	.kp-probs li > span:nth-child(2) { flex: 1; min-width: 0; }
	.kp-probs li.is-warn { color: #8a5300; background: #fdf3e1; } .kp-probs li.is-bad { color: #9b2c20; background: #fbe9e7; }
	.kp-probs a { flex: none; font-weight: 600; color: inherit; }
	.kp-kpi__val small { font-size: 13px; font-weight: 600; color: var(--kp-soft); }
	.kp-facts { margin: 12px 0 0; }
	.kp-facts li { display: flex; justify-content: space-between; gap: 12px; margin: 0; padding: 7px 0; border-bottom: 1px solid #f1f3f7; font-size: 12.5px; }
	.kp-facts span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--kp-soft); } .kp-facts b { flex: none; font-variant-numeric: tabular-nums; }
	/* Fit the widget's own width (one, two, three or four dashboard columns). */
	@container (max-width: 520px) {
		.kp-autos { grid-template-columns: 1fr; }
		.kp-cells { grid-template-columns: repeat(4, minmax(0, 1fr)); }
		.kp-table .kp-w { display: none; }
	}
	@container (max-width: 380px) {
		.kp-kpis.is-3, .kp-spend { grid-template-columns: 1fr; }
		.kp-cells { grid-template-columns: repeat(2, minmax(0, 1fr)); }
		.kp-pipe { grid-template-columns: 1fr; } .kp-pipe a + a { border-left: 0; border-top: 1px solid var(--kp-line); }
		.kp-head__state span:last-child { display: none; }
		.kp-actions { grid-template-columns: 1fr 1fr; } .kp-actions .button-primary { grid-column: 1 / -1; }
	}
	@container (max-width: 300px) { .kp-kpis { grid-template-columns: 1fr; grid-auto-rows: auto; } }
	</style>
	<?php
} );
