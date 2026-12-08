<?php
defined( 'ABSPATH' ) || exit;

/** Kickoff timestamp (site timezone) for a match. */
function ka_kickoff_ts( $match_id ) {
	$raw = get_post_meta( $match_id, 'ka_kickoff', true );
	if ( ! $raw ) {
		return 0;
	}
	$dt = date_create_immutable( $raw, wp_timezone() );
	return $dt ? $dt->getTimestamp() : 0;
}

function ka_match_status( $match_id ) {
	$s = get_post_meta( $match_id, 'ka_status', true );
	return in_array( $s, array( 'scheduled', 'live', 'finished' ), true ) ? $s : 'scheduled';
}

function ka_status_label( $status, $minute = '' ) {
	switch ( $status ) {
		case 'live':
			if ( '' === (string) $minute ) {
				return 'مباشر';
			}
			return is_numeric( str_replace( '+', '', (string) $minute ) ) ? $minute . "'" : $minute;
		case 'finished':
			return 'انتهت';
		default:
			return (string) $minute; // e.g. "مؤجلة" for postponed matches.
	}
}

/** Parse "name|url" lines into channel list. */
function ka_tv_channels( $match_id ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\n/', (string) get_post_meta( $match_id, 'ka_tv', true ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( '' !== $parts[0] ) {
			$out[] = array( 'name' => $parts[0], 'url' => $parts[1] ?? '' );
		}
	}
	return $out;
}

/** Standings rows for a competition, sorted. */
function ka_standings( $competition_id ) {
	$rows = array();
	foreach ( preg_split( '/\r\n|\n/', (string) get_post_meta( $competition_id, 'ka_standings', true ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( count( $p ) < 7 || ! (int) $p[0] ) {
			continue;
		}
		$team = (int) $p[0];
		$w    = (int) $p[2];
		$d    = (int) $p[3];
		$rows[] = array(
			'team' => $team,
			'p'    => (int) $p[1],
			'w'    => $w,
			'd'    => $d,
			'l'    => (int) $p[4],
			'gf'   => (int) $p[5],
			'ga'   => (int) $p[6],
			'gd'   => (int) $p[5] - (int) $p[6],
			'pts'  => $w * 3 + $d,
			'form' => strtoupper( $p[7] ?? '' ),
		);
	}
	usort( $rows, function ( $a, $b ) {
		return array( $b['pts'], $b['gd'], $b['gf'] ) <=> array( $a['pts'], $a['gd'], $a['gf'] );
	} );
	return $rows;
}

/** Inline SVG shield crest generated from team colours and short name. */
function ka_crest( $team_id, $size = 24 ) {
	if ( ! $team_id ) {
		return '';
	}
	$logo = get_post_meta( $team_id, 'ka_ps_logo', true );
	if ( $logo && ctype_digit( (string) $logo ) ) {
		return sprintf( '<img class="ka-crest ka-crest--img" src="%1$s" width="%2$d" height="%2$d" alt="%3$s" loading="lazy" decoding="async">', esc_url( 'https://livescores.pro/logo/a/' . $logo . '/75.png' ), (int) $size, esc_attr( get_the_title( $team_id ) ) );
	}
	$c1    = sanitize_hex_color( get_post_meta( $team_id, 'ka_color', true ) ) ?: '#9e9e9e';
	$c2    = sanitize_hex_color( get_post_meta( $team_id, 'ka_color2', true ) ) ?: '#ffffff';
	$short = get_post_meta( $team_id, 'ka_short', true );
	$short = $short ? mb_substr( $short, 0, 3 ) : mb_substr( get_the_title( $team_id ), 0, 1 );
	$label = esc_attr( get_the_title( $team_id ) );
	return sprintf(
		'<svg class="ka-crest" width="%1$d" height="%1$d" viewBox="0 0 40 40" role="img" aria-label="%2$s"><path d="M20 2 36 7v12c0 9.5-6.6 16.4-16 19C10.6 35.4 4 28.5 4 19V7z" fill="%3$s" stroke="rgba(0,0,0,.15)"/><path d="M20 2v36c9.4-2.6 16-9.5 16-19V7z" fill="%4$s" opacity=".35"/><text x="20" y="24" text-anchor="middle" font-size="%5$d" font-weight="700" fill="%6$s" font-family="Arial,sans-serif">%7$s</text></svg>',
		(int) $size,
		$label,
		esc_attr( $c1 ),
		esc_attr( $c2 ),
		mb_strlen( $short ) > 2 ? 10 : 13,
		esc_attr( ka_contrast( $c1 ) ),
		esc_html( $short )
	);
}

function ka_contrast( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r = hexdec( substr( $hex, 0, 2 ) );
	$g = hexdec( substr( $hex, 2, 2 ) );
	$b = hexdec( substr( $hex, 4, 2 ) );
	return ( $r * 299 + $g * 587 + $b * 114 ) / 1000 > 150 ? '#1a1a1a' : '#ffffff';
}

/** Uploaded league logo (KooraPress), or ''. */
function ka_competition_logo_url( $competition_id, $size = 'thumbnail' ) {
	$logo = (int) get_post_meta( $competition_id, 'ka_logo', true );
	$url  = $logo ? wp_get_attachment_image_url( $logo, $size ) : '';
	return $url ? $url : '';
}

/** Country flag the scores widget shows for this league, or ''. */
function ka_competition_flag_url( $competition_id ) {
	if ( ! function_exists( 'ka_ps_seen' ) ) {
		return '';
	}
	$m = array();
	if ( ! preg_match( '#/a/(\d+)/#', (string) get_post_meta( $competition_id, 'ka_ps_path', true ), $m ) ) {
		return '';
	}
	$seen = ka_ps_seen();
	$lid  = (int) $m[1];
	$f    = isset( $seen[ $lid ]['f'] ) ? (int) $seen[ $lid ]['f'] : 0;
	if ( ! $f && ! empty( $seen[ $lid ]['c'] ) ) {
		/* Same country, same flag: borrow it from another league of that country. */
		foreach ( $seen as $l ) {
			if ( ! empty( $l['f'] ) && $l['c'] === $seen[ $lid ]['c'] ) {
				$f = (int) $l['f'];
				break;
			}
		}
	}
	return $f ? 'https://livescores.pro/flag/a/' . $f . '.svg' : '';
}

/** League icon: uploaded logo, else the widget's country flag, else the emoji. */
function ka_competition_icon( $competition_id ) {
	$logo = ka_competition_logo_url( $competition_id );
	if ( $logo ) {
		return '<span class="ka-comp-icon ka-comp-icon--logo" aria-hidden="true"><img src="' . esc_url( $logo ) . '" alt="" loading="lazy" decoding="async"></span>';
	}
	$flag = ka_competition_flag_url( $competition_id );
	if ( $flag ) {
		return '<span class="ka-comp-icon ka-comp-icon--flag" aria-hidden="true"><img src="' . esc_url( $flag ) . '" alt="" loading="lazy" decoding="async"></span>';
	}
	$icon = get_post_meta( $competition_id, 'ka_icon', true );
	return '<span class="ka-comp-icon" aria-hidden="true">' . esc_html( $icon ? $icon : '🏆' ) . '</span>';
}

/** Day label: أمس / اليوم / غداً or "الاثنين 09 نوفمبر". */
function ka_day_label( $ymd ) {
	$tz    = wp_timezone();
	$today = new DateTimeImmutable( 'today', $tz );
	$day   = new DateTimeImmutable( $ymd, $tz );
	$diff  = (int) $today->diff( $day )->format( '%r%a' );
	if ( 0 === $diff ) {
		return 'اليوم';
	}
	if ( -1 === $diff ) {
		return 'أمس';
	}
	if ( 1 === $diff ) {
		return 'غداً';
	}
	return wp_date( 'l d F', $day->getTimestamp() );
}

/** Matches query helper. */
function ka_get_matches( $args = array() ) {
	$args = wp_parse_args( $args, array(
		'from'        => '',
		'to'          => '',
		'competition' => 0,
		'team'        => 0,
		'status'      => '',
		'limit'       => 200,
		'order'       => 'ASC',
		'exclude'     => array(),
	) );
	$meta = array( 'relation' => 'AND' );
	if ( $args['from'] ) {
		$meta[] = array( 'key' => 'ka_kickoff', 'value' => $args['from'], 'compare' => '>=' );
	}
	if ( $args['to'] ) {
		$meta[] = array( 'key' => 'ka_kickoff', 'value' => $args['to'], 'compare' => '<=' );
	}
	if ( $args['competition'] ) {
		$meta[] = array( 'key' => 'ka_competition', 'value' => (int) $args['competition'] );
	}
	if ( $args['status'] ) {
		$meta[] = array( 'key' => 'ka_status', 'value' => $args['status'] );
	}
	if ( $args['team'] ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => 'ka_home', 'value' => (int) $args['team'] ),
			array( 'key' => 'ka_away', 'value' => (int) $args['team'] ),
		);
	}
	return get_posts( array(
		'post_type'      => 'ka_match',
		'posts_per_page' => (int) $args['limit'],
		'meta_key'       => 'ka_kickoff',
		'orderby'        => 'meta_value',
		'order'          => $args['order'],
		'meta_query'     => $meta,
		'post__not_in'   => $args['exclude'],
		'no_found_rows'  => true,
	) );
}

/** Tag linked to a team/competition/country (by name), for news. */
function ka_linked_tag_id( $name ) {
	$term = get_term_by( 'name', $name, 'post_tag' );
	return $term ? (int) $term->term_id : 0;
}

function ka_time_ago_or_date( $post_id ) {
	return esc_html( get_the_date( 'H:i', $post_id ) . ' · ' . get_the_date( 'j F Y', $post_id ) );
}

/* Old page addresses (removed or moved pages) send visitors to their replacement. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( rawurldecode( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$map  = array(
		'كرة-القدم'               => 'قائمة-الدوريات',
		'كرة-القدم/مباريات-اليوم' => 'مباريات-اليوم',
		'كرة-القدم/جداول-الترتيب' => 'جدول-الترتيب',
		'كل-البطولات'             => 'قائمة-الدوريات',
		'أحداث-رياضية'            => 'مباريات-اليوم',
		'أحداث-رياضية/كرة-القدم'  => 'مباريات-اليوم',
		'اتصل-بنا'                => '',
	);
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( '/' . ( $map[ $path ] ? $map[ $path ] . '/' : '' ) ), 301 );
		exit;
	}
} );
