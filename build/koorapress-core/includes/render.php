<?php
/**
 * Server-side renderers for KooraPress blocks.
 */
defined( 'ABSPATH' ) || exit;

function ka_team_link( $team_id, $size = 20, $class = 'ka-team' ) {
	if ( ! $team_id ) {
		return '<span class="' . esc_attr( $class ) . '">—</span>';
	}
	return sprintf( '<span class="%s">%s<span class="ka-team__name">%s</span></span>', esc_attr( $class ), ka_crest( $team_id, $size ), esc_html( get_the_title( $team_id ) ) );
}

/** Match card used in the homepage strip. */
function ka_match_card( $id ) {
	$ts     = ka_kickoff_ts( $id );
	$status = ka_match_status( $id );
	$comp   = (int) get_post_meta( $id, 'ka_competition', true );
	$home   = (int) get_post_meta( $id, 'ka_home', true );
	$away   = (int) get_post_meta( $id, 'ka_away', true );
	$hs     = get_post_meta( $id, 'ka_home_score', true );
	$as     = get_post_meta( $id, 'ka_away_score', true );
	$scheduled = 'scheduled' === $status;
	$hs     = $scheduled || '' === $hs ? '-' : $hs;
	$as     = $scheduled || '' === $as ? '-' : $as;
	$note   = $scheduled ? (string) get_post_meta( $id, 'ka_minute', true ) : '';
	$right  = $scheduled ? ( '' !== $note ? $note : wp_date( 'H:i', $ts ) ) : ka_status_label( $status, get_post_meta( $id, 'ka_minute', true ) );
	ob_start();
	?>
	<a class="ka-mcard is-<?php echo esc_attr( $status ); ?>" href="<?php echo esc_url( get_permalink( $id ) ); ?>" data-date="<?php echo esc_attr( wp_date( 'Y-m-d', $ts ) ); ?>" data-comp="<?php echo (int) $comp; ?>" data-teams="<?php echo (int) $home . ',' . (int) $away; ?>">
		<span class="ka-mcard__head">
			<span class="ka-mcard__comp"><?php echo esc_html( $comp ? get_the_title( $comp ) : '' ); ?><small><?php echo esc_html( get_post_meta( $id, 'ka_round', true ) ); ?></small></span>
			<time class="ka-mcard__time" datetime="<?php echo esc_attr( wp_date( 'c', $ts ) ); ?>"><?php echo esc_html( $right ); ?></time>
		</span>
		<span class="ka-mcard__row"><?php echo ka_team_link( $home, 18 ); // phpcs:ignore ?><b><?php echo esc_html( $hs ); ?></b></span>
		<span class="ka-mcard__row"><?php echo ka_team_link( $away, 18 ); // phpcs:ignore ?><b><?php echo esc_html( $as ); ?></b></span>
		<span class="ka-mcard__foot"><?php echo $scheduled ? 'تقديم المباراة' : ( 'live' === $status ? 'تابع مباشرة' : 'ملخص المباراة' ); ?> ‹</span>
	</a>
	<?php
	return ob_get_clean();
}

/** Compact match row used in lists. */
function ka_match_row( $id, $show_tv = false ) {
	$ts     = ka_kickoff_ts( $id );
	$status = ka_match_status( $id );
	$home   = (int) get_post_meta( $id, 'ka_home', true );
	$away   = (int) get_post_meta( $id, 'ka_away', true );
	$comp   = (int) get_post_meta( $id, 'ka_competition', true );
	$center = 'scheduled' === $status
		? '<time datetime="' . esc_attr( wp_date( 'c', $ts ) ) . '">' . esc_html( wp_date( 'H:i', $ts ) ) . '</time>' . ( '' !== (string) get_post_meta( $id, 'ka_minute', true ) ? '<small>' . esc_html( get_post_meta( $id, 'ka_minute', true ) ) . '</small>' : '' )
		: '<b>' . esc_html( get_post_meta( $id, 'ka_home_score', true ) ) . ' - ' . esc_html( get_post_meta( $id, 'ka_away_score', true ) ) . '</b><small>' . esc_html( ka_status_label( $status, get_post_meta( $id, 'ka_minute', true ) ) ) . '</small>';
	$out  = '<li class="ka-mrow is-' . esc_attr( $status ) . '" data-date="' . esc_attr( wp_date( 'Y-m-d', $ts ) ) . '" data-comp="' . (int) $comp . '" data-status="' . esc_attr( $status ) . '" data-teams="' . (int) $home . ',' . (int) $away . '">';
	$out .= '<a href="' . esc_url( get_permalink( $id ) ) . '">';
	$out .= ka_team_link( $home, 22, 'ka-team ka-team--home' );
	$out .= '<span class="ka-mrow__center">' . $center . '</span>';
	$out .= ka_team_link( $away, 22, 'ka-team ka-team--away' );
	$out .= '</a>';
	if ( $show_tv ) {
		$tv = ka_tv_channels( $id );
		if ( $tv ) {
			$out .= '<span class="ka-mrow__tv">📺 ' . esc_html( implode( '، ', wp_list_pluck( $tv, 'name' ) ) ) . '</span>';
		}
	}
	return $out . '</li>';
}

function ka_date_tabs( $days_before, $days_after, $class = 'ka-dates' ) {
	$tz    = wp_timezone();
	$today = new DateTimeImmutable( 'today', $tz );
	$out   = '<div class="' . esc_attr( $class ) . '"><button type="button" class="ka-arrow ka-arrow--prev" aria-label="السابق">›</button><div class="ka-dates__track" role="tablist">';
	for ( $i = -$days_before; $i <= $days_after; $i++ ) {
		$d    = $today->modify( ( $i >= 0 ? '+' : '' ) . $i . ' day' );
		$ymd  = $d->format( 'Y-m-d' );
		$out .= sprintf( '<button type="button" role="tab" class="ka-date%s" data-date="%s" aria-selected="%s">%s</button>', 0 === $i ? ' is-active' : '', esc_attr( $ymd ), 0 === $i ? 'true' : 'false', esc_html( ka_day_label( $ymd ) ) );
	}
	return $out . '</div><button type="button" class="ka-arrow ka-arrow--next" aria-label="التالي">‹</button></div>';
}

function ka_render_match_strip( $atts ) {
	$tz      = wp_timezone();
	$today   = new DateTimeImmutable( 'today', $tz );
	$range   = max( 1, (int) ( $atts['days'] ?? 15 ) );
	$matches = ka_get_matches( array(
		'from' => $today->modify( "-$range day" )->format( 'Y-m-d 00:00' ),
		'to'   => $today->modify( "+$range day" )->format( 'Y-m-d 23:59' ),
	) );
	$comps = array();
	foreach ( $matches as $m ) {
		$c = (int) get_post_meta( $m->ID, 'ka_competition', true );
		if ( $c ) {
			$comps[ $c ] = get_the_title( $c );
		}
	}
	$out  = '<div class="ka-strip" data-ka="strip">';
	$out .= '<div class="ka-strip__bar"><label class="ka-select"><span class="screen-reader-text">المسابقة</span><select data-ka-filter="comp"><option value="0">جميع المسابقات</option>';
	foreach ( $comps as $cid => $name ) {
		$out .= '<option value="' . (int) $cid . '">' . esc_html( $name ) . '</option>';
	}
	$out .= '</select></label>' . ka_date_tabs( $range, $range ) . '</div>';
	$out .= '<div class="ka-strip__cards"><button type="button" class="ka-arrow ka-arrow--prev" aria-label="السابق">›</button><div class="ka-strip__track">';
	foreach ( $matches as $m ) {
		$out .= ka_match_card( $m->ID );
	}
	$out .= '<p class="ka-empty" hidden>لا توجد مباريات في هذا اليوم</p></div><button type="button" class="ka-arrow ka-arrow--next" aria-label="التالي">‹</button></div></div>';
	return $out;
}

/** Today's matches / broadcast schedule list grouped by competition. */
function ka_render_match_list( $atts ) {
	$tz      = wp_timezone();
	$today   = new DateTimeImmutable( 'today', $tz );
	$before  = (int) ( $atts['daysBefore'] ?? 3 );
	$after   = (int) ( $atts['daysAfter'] ?? 3 );
	$show_tv = ! empty( $atts['showTv'] );
	$matches = ka_get_matches( array(
		'from' => $today->modify( "-$before day" )->format( 'Y-m-d 00:00' ),
		'to'   => $today->modify( "+$after day" )->format( 'Y-m-d 23:59' ),
	) );
	if ( $show_tv ) {
		$matches = array_filter( $matches, fn( $m ) => (bool) ka_tv_channels( $m->ID ) );
	}
	$live   = count( array_filter( $matches, fn( $m ) => 'live' === ka_match_status( $m->ID ) ) );
	$groups = array();
	foreach ( $matches as $m ) {
		$groups[ (int) get_post_meta( $m->ID, 'ka_competition', true ) ][] = $m->ID;
	}
	$out  = '<div class="ka-mlist" data-ka="mlist">' . ka_date_tabs( $before, $after );
	$out .= '<div class="ka-mlist__filters"><button type="button" class="ka-chip is-active" data-ka-status="all">الكل</button><button type="button" class="ka-chip ka-chip--live" data-ka-status="live">مباشر (' . (int) $live . ')</button></div>';
	$out .= '<section class="ka-mgroup ka-mgroup--fav" hidden><h2 class="ka-mgroup__title">⭐ المفضلة (<span data-ka-fav-count>0</span>)</h2><ul class="ka-mgroup__list" data-ka-fav-list></ul></section>';
	foreach ( $groups as $cid => $ids ) {
		$out .= '<section class="ka-mgroup" data-comp="' . (int) $cid . '"><h2 class="ka-mgroup__title">';
		$out .= $cid ? ka_competition_icon( $cid ) . '<a href="' . esc_url( get_permalink( $cid ) ) . '">' . esc_html( get_the_title( $cid ) ) . '</a>' : 'أخرى';
		$out .= '</h2><ul class="ka-mgroup__list">';
		foreach ( $ids as $id ) {
			$out .= ka_match_row( $id, $show_tv );
		}
		$out .= '</ul></section>';
	}
	return $out . '<p class="ka-empty" hidden>لا توجد مباريات في هذا اليوم</p></div>';
}

/** Resolve competition from attribute or current context. */
function ka_context_competition( $atts ) {
	if ( ! empty( $atts['competitionId'] ) ) {
		return (int) $atts['competitionId'];
	}
	$id = get_the_ID();
	if ( 'ka_competition' === get_post_type( $id ) ) {
		return $id;
	}
	if ( 'ka_match' === get_post_type( $id ) || 'ka_team' === get_post_type( $id ) ) {
		return (int) get_post_meta( $id, 'ka_competition', true );
	}
	return 0;
}

function ka_render_standings( $atts ) {
	$cid = ka_context_competition( $atts );
	if ( ! $cid ) {
		return '';
	}
	$rows  = ka_standings( $cid );
	$limit = (int) ( $atts['limit'] ?? 0 );
	if ( ! $rows ) {
		return '<p class="ka-empty">لم يُضف جدول الترتيب بعد.</p>';
	}
	$total     = count( $rows );
	$highlight = array();
	foreach ( array( (int) get_post_meta( get_the_ID(), 'ka_home', true ), (int) get_post_meta( get_the_ID(), 'ka_away', true ) ) as $t ) {
		if ( $t ) {
			$highlight[] = $t;
		}
	}
	if ( 'ka_team' === get_post_type() ) {
		$highlight[] = get_the_ID();
	}
	$out  = '<div class="ka-standings">';
	if ( ! empty( $atts['showTitle'] ) ) {
		$out .= '<h3 class="ka-section-title">ترتيب ' . esc_html( get_the_title( $cid ) ) . '</h3>';
	}
	$out .= '<div class="ka-table-wrap"><table class="ka-table"><thead><tr><th>#</th><th class="ka-table__team">الفريق</th><th title="لعب">ل</th><th title="فوز">ف</th><th title="تعادل">ت</th><th title="خسارة">خ</th><th title="له" class="ka-hide-sm">له</th><th title="عليه" class="ka-hide-sm">عليه</th><th>+/-</th><th>نقاط</th>';
	if ( ! empty( $atts['showForm'] ) ) {
		$out .= '<th class="ka-hide-sm">آخر 5</th>';
	}
	$out .= '</tr></thead><tbody>';
	foreach ( $rows as $i => $r ) {
		if ( $limit && $i >= $limit ) {
			break;
		}
		$pos  = $i + 1;
		$zone = $pos <= 4 ? ' is-up' : ( $total >= 10 && $pos > $total - 3 ? ' is-down' : '' );
		$hl   = in_array( $r['team'], $highlight, true ) ? ' is-highlight' : '';
		$out .= '<tr class="' . esc_attr( trim( $zone . $hl ) ) . '"><td class="ka-table__pos">' . $pos . '</td><td class="ka-table__team"><a href="' . esc_url( get_permalink( $r['team'] ) ) . '">' . ka_crest( $r['team'], 20 ) . '<span>' . esc_html( get_the_title( $r['team'] ) ) . '</span></a></td>';
		$out .= '<td>' . $r['p'] . '</td><td>' . $r['w'] . '</td><td>' . $r['d'] . '</td><td>' . $r['l'] . '</td><td class="ka-hide-sm">' . $r['gf'] . '</td><td class="ka-hide-sm">' . $r['ga'] . '</td><td dir="ltr">' . ( $r['gd'] > 0 ? '+' : '' ) . $r['gd'] . '</td><td><b>' . $r['pts'] . '</b></td>';
		if ( ! empty( $atts['showForm'] ) ) {
			$out .= '<td class="ka-hide-sm"><span class="ka-form">';
			foreach ( str_split( substr( $r['form'], 0, 5 ) ) as $f ) {
				$map  = array( 'W' => array( 'ف', 'w' ), 'D' => array( 'ت', 'd' ), 'L' => array( 'خ', 'l' ) );
				$out .= isset( $map[ $f ] ) ? '<i class="ka-form__' . $map[ $f ][1] . '">' . $map[ $f ][0] . '</i>' : '';
			}
			$out .= '</span></td>';
		}
		$out .= '</tr>';
	}
	$out .= '</tbody></table></div>';
	if ( $limit && $total > $limit ) {
		$out .= '<a class="ka-more" href="' . esc_url( get_permalink( $cid ) . '#standings' ) . '">الجدول الكامل</a>';
	}
	return $out . '</div>';
}

/** Regions for grouping competitions (key => title), in display order. */
function ka_regions() {
	return array( 'europe' => 'أوروبية', 'arab' => 'عربية', 'world' => 'قارية ودولية', 'other' => 'أخرى' );
}

/** Region of a country by its name; competitions without a country are continental or international. Filter: ka_country_region. */
function ka_country_region( $country ) {
	$map    = array(
		'europe' => array( 'إنجلترا', 'إسبانيا', 'إيطاليا', 'ألمانيا', 'فرنسا', 'تركيا', 'البرتغال', 'هولندا', 'بلجيكا', 'اسكتلندا' ),
		'arab'   => array( 'مصر', 'السعودية', 'المغرب', 'الجزائر', 'تونس', 'ليبيا', 'الأردن', 'الإمارات', 'البحرين', 'العراق', 'الكويت', 'عُمان', 'عمان', 'قطر', 'لبنان', 'سوريا', 'فلسطين', 'السودان', 'اليمن' ),
	);
	$region = '' === $country ? 'world' : 'other';
	foreach ( $map as $key => $names ) {
		if ( in_array( $country, $names, true ) ) {
			$region = $key;
		}
	}
	return (string) apply_filters( 'ka_country_region', $region, $country );
}

/* News cards: the time after the date (shown only by looks that want it, designs.css). */
add_filter( 'render_block_core/post-date', function ( $html, $block, $instance ) {
	if ( 'j F Y' !== ( $block['attrs']['format'] ?? '' ) || empty( $instance->context['postId'] ) ) {
		return $html;
	}
	$time = '<span class="ka-pd-time">' . esc_html( get_the_time( 'g:i a', $instance->context['postId'] ) ) . '</span>';
	return preg_replace( '#</time>#', '</time>' . $time, $html, 1 );
}, 10, 3 );

function ka_render_competition_list( $atts ) {
	$items = get_posts( array(
		'post_type'   => 'ka_competition',
		'numberposts' => (int) ( $atts['limit'] ?? 12 ),
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'meta_query'  => array_merge(
			empty( $atts['all'] ) ? array( array( 'key' => 'ka_featured', 'value' => '1' ) ) : array(),
			/* "Available only": competitions whose scores-widget league is known (League links), so their pages have matches and tables. */
			empty( $atts['linked'] ) ? array() : array( array( 'key' => 'ka_ps_path', 'value' => '', 'compare' => '!=' ) )
		),
	) );
	$grid = ! empty( $atts['all'] );
	$out  = '<div class="ka-complist' . ( $grid ? ' ka-complist--grid' : '' ) . '">';
	if ( ! empty( $atts['title'] ) ) {
		$out .= '<h2 class="ka-section-title">' . esc_html( $atts['title'] ) . '</h2>';
	}
	$out .= '<ul>';
	$rows = array();
	foreach ( $items as $c ) {
		$terms  = get_the_terms( $c->ID, 'ka_country' );
		$has    = $terms && ! is_wp_error( $terms );
		$sub    = ( $grid && $has ) ? '<small>' . esc_html( $terms[0]->name ) . '</small>' : '';
		$rows[] = array( $grid ? ka_country_region( $has ? $terms[0]->name : '' ) : '', '<li><a href="' . esc_url( get_permalink( $c ) ) . '">' . ka_competition_icon( $c->ID ) . '<span>' . esc_html( $c->post_title ) . $sub . '</span></a></li>' );
	}
	if ( $grid ) {
		/* Full list: grouped by region. The group titles are list items that only some looks show (designs.css). */
		$order = array_flip( array_keys( ka_regions() ) );
		usort( $rows, function ( $x, $y ) use ( $order ) {
			return ( $order[ $x[0] ] ?? 99 ) <=> ( $order[ $y[0] ] ?? 99 );
		} );
	}
	$last = null;
	foreach ( $rows as $r ) {
		if ( $grid && $r[0] !== $last ) {
			$out .= '<li class="ka-complist__gh" aria-hidden="true">' . esc_html( ka_regions()[ $r[0] ] ?? $r[0] ) . '</li>';
			$last = $r[0];
		}
		$out .= $r[1];
	}
	return $out . '</ul></div>';
}

/** Trending: most-viewed posts in the last N days, falling back to comments then date. */
function ka_render_trending( $atts ) {
	$posts = get_posts( array(
		'post_type'   => 'post',
		'numberposts' => (int) ( $atts['limit'] ?? 8 ),
		'meta_key'    => 'ka_views',
		'orderby'     => array( 'meta_value_num' => 'DESC', 'comment_count' => 'DESC', 'date' => 'DESC' ),
		'date_query'  => array( array( 'after' => ( (int) ( $atts['days'] ?? 30 ) ) . ' days ago' ) ),
	) );
	if ( ! $posts ) {
		$posts = get_posts( array( 'post_type' => 'post', 'numberposts' => (int) ( $atts['limit'] ?? 8 ) ) );
	}
	$out = '<div class="ka-trending"><h3 class="ka-section-title">' . esc_html( $atts['title'] ?? 'الأكثر رواجًا' ) . '</h3><ol>';
	foreach ( $posts as $i => $p ) {
		$cat  = get_the_category( $p->ID );
		$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '"><span class="ka-trending__num">' . ( $i + 1 ) . '</span>';
		$out .= get_the_post_thumbnail( $p, 'thumbnail', array( 'class' => 'ka-trending__img', 'loading' => 'lazy' ) );
		$out .= '<span class="ka-trending__body">' . ( $cat ? '<small class="ka-kicker">' . esc_html( $cat[0]->name ) . '</small>' : '' ) . '<strong>' . esc_html( get_the_title( $p ) ) . '</strong><small class="ka-meta">' . ka_time_ago_or_date( $p->ID ) . '</small></span></a></li>';
	}
	return $out . '</ol></div>';
}

function ka_render_ad_slot( $atts ) {
	$size = in_array( $atts['size'] ?? '', array( 'leaderboard', 'rectangle', 'mobile', 'skyscraper', 'inarticle', 'infeed', 'leagues' ), true ) ? $atts['size'] : 'leaderboard';
	if ( ! ka_ads_enabled( $size ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ) ) ) {
		return '';
	}
	/* The page's own switches (editor sidebar or Customizer → Ads) turn a size off on that page. */
	$check  = function_exists( 'ka_ad_hidden' ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	$hidden = $check && ka_ad_hidden( $size );
	$ph     = '<span class="ka-ad__ph">مساحة إعلانية</span>';
	$mobile = 'leaderboard' === $size && ka_ads_enabled( 'mobile' );
	$m_off  = $mobile && $check && ka_ad_hidden( 'mobile' );
	if ( 'leaderboard' === $size && $hidden && $mobile && ! $m_off ) {
		/* Leaderboard off here but the mobile banner on: phones still get the mobile banner. */
		$mcode = trim( (string) get_option( 'ka_ad_mobile', '' ) );
		return '<aside class="ka-ad ka-ad--mobile ka-ad--phone-only" aria-label="إعلان"><span class="ka-ad__label">' . esc_html( ka_cz_text_or( 'ad_label', 'إعلان' ) ) . '</span><div class="ka-ad__box">' . ( $mcode ? $mcode : $ph ) . '</div></aside>';
	}
	if ( $hidden ) {
		return '';
	}
	$code = trim( (string) get_option( 'ka_ad_' . $size, '' ) );
	if ( in_array( $size, array( 'inarticle', 'infeed' ), true ) ) {
		/* Further down the page: the ad code waits in a <template> until the reader scrolls near it (front.js). */
		$box = $code ? '<div class="ka-ad__box" data-ka-lazy><template>' . $code . '</template></div>' : '<div class="ka-ad__box">' . $ph . '</div>';
		return '<aside class="ka-ad ka-ad--' . $size . '" aria-label="إعلان"><span class="ka-ad__label">' . esc_html( ka_cz_text_or( 'ad_label', 'إعلان' ) ) . '</span>' . $box . '</aside>';
	}
	/* On phones the wide slot shows the mobile ad (320×100) instead, when that size is switched on. */
	$swap  = $mobile && ! $m_off;
	$class = 'ka-ad ka-ad--' . esc_attr( $size ) . ( $swap ? ' ka-ad--has-mobile' : '' ) . ( $m_off ? ' ka-ad--desktop-only' : '' );
	$out   = '<aside class="' . $class . '" aria-label="إعلان"><span class="ka-ad__label">' . esc_html( ka_cz_text_or( 'ad_label', 'إعلان' ) ) . '</span>';
	$out .= '<div class="ka-ad__box' . ( $swap ? ' ka-ad__box--desktop' : '' ) . '">' . ( $code ? $code : $ph ) . '</div>';
	if ( $swap ) {
		$mcode = trim( (string) get_option( 'ka_ad_mobile', '' ) );
		$out  .= '<div class="ka-ad__box ka-ad__box--mobile">' . ( $mcode ? $mcode : $ph ) . '</div>';
	}
	return $out . '</aside>';
}

function ka_render_share() {
	$url   = rawurlencode( get_permalink() );
	$title = rawurlencode( get_the_title() );
	$on    = function ( $k ) {
		return ! function_exists( 'ka_cz_get' ) || (bool) ka_sanitize_checkbox( ka_cz_get( $k ) );
	};
	$links = '';
	if ( $on( 'sh_wa' ) ) {
		$links .= '<a class="ka-share__wa" target="_blank" rel="noopener" href="https://wa.me/?text=' . $title . '%20' . $url . '">واتساب</a>';
	}
	if ( $on( 'sh_x' ) ) {
		$links .= '<a class="ka-share__x" target="_blank" rel="noopener" href="https://x.com/intent/post?text=' . $title . '&url=' . $url . '">X</a>';
	}
	if ( $on( 'sh_fb' ) ) {
		$links .= '<a class="ka-share__fb" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' . $url . '">فيسبوك</a>';
	}
	if ( $on( 'sh_tg' ) ) {
		$links .= '<a class="ka-share__tg" target="_blank" rel="noopener" href="https://t.me/share/url?url=' . $url . '&text=' . $title . '">تيليجرام</a>';
	}
	if ( $on( 'sh_copy' ) ) {
		$links .= '<button type="button" class="ka-share__copy" data-ka-copy="' . esc_attr( get_permalink() ) . '">نسخ الرابط</button>';
	}
	if ( '' === $links ) {
		return '';
	}
	/* "Open row": the buttons show straight away instead of behind the Share button. */
	if ( function_exists( 'ka_cz_get' ) && 'row' === ka_cz_get( 'sh_mode' ) ) {
		return '<div class="ka-share ka-share--row"><div class="ka-share__menu">' . $links . '</div></div>';
	}
	return '<div class="ka-share" data-ka="share"><button type="button" class="ka-btn ka-btn--ghost ka-share__btn" aria-expanded="false">↗ مشاركة</button><div class="ka-share__menu" hidden>' . $links . '</div></div>';
}

/** Tag/category chips with follow buttons (article footer). */
function ka_render_related_chips() {
	$terms = array_merge( (array) get_the_category(), (array) get_the_tags() );
	if ( ! $terms ) {
		return '';
	}
	$out = '<div class="ka-chips"><h2 class="ka-section-title">روابط ذات صلة</h2><ul>';
	foreach ( $terms as $t ) {
		if ( ! $t instanceof WP_Term ) {
			continue;
		}
		$link = get_term_link( $t );
		// Prefer the matching team / competition page when one exists.
		foreach ( array( 'ka_team', 'ka_competition' ) as $pt ) {
			$p = get_posts( array( 'post_type' => $pt, 'title' => $t->name, 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( $p ) {
				$link = get_permalink( $p[0] );
				break;
			}
		}
		$out .= '<li><a href="' . esc_url( $link ) . '">' . esc_html( $t->name ) . '</a><button type="button" class="ka-follow" data-ka-follow="t' . (int) $t->term_id . '" data-label="' . esc_attr( $t->name ) . '">تابع</button></li>';
	}
	return $out . '</ul></div>';
}

/** News related to the current competition/team/country/post. */
function ka_render_related_news( $atts ) {
	$id    = get_the_ID();
	$type  = get_post_type( $id );
	$limit = (int) ( $atts['limit'] ?? 6 );
	$args  = array( 'post_type' => 'post', 'numberposts' => $limit, 'no_found_rows' => true );
	if ( is_tax( 'ka_country' ) ) {
		$tag = ka_linked_tag_id( single_term_title( '', false ) );
		$args['tag__in'] = array( $tag ?: -1 );
	} elseif ( in_array( $type, array( 'ka_competition', 'ka_team' ), true ) ) {
		$tag = ka_linked_tag_id( get_the_title( $id ) );
		$args['tag__in'] = array( $tag ?: -1 );
	} elseif ( 'ka_match' === $type ) {
		$tags = array_filter( array( ka_linked_tag_id( get_the_title( (int) get_post_meta( $id, 'ka_home', true ) ) ), ka_linked_tag_id( get_the_title( (int) get_post_meta( $id, 'ka_away', true ) ) ) ) );
		$args['tag__in'] = $tags ?: array( -1 );
	} elseif ( 'post' === $type ) {
		$args['category__in'] = wp_get_post_categories( $id );
		$args['post__not_in'] = array( $id );
	}
	$posts = get_posts( $args );
	$hub   = ! is_tax( 'ka_country' ) && in_array( $type, array( 'ka_competition', 'ka_team' ), true );
	if ( 'post' !== $type && count( $posts ) < ( $hub ? max( 3, $limit ) : 1 ) ) {
		// Top up with the latest site news so the box is never half empty.
		$posts = array_merge( $posts, get_posts( array( 'post_type' => 'post', 'numberposts' => ( $hub ? max( 3, $limit ) : $limit ) - count( $posts ), 'post__not_in' => wp_list_pluck( $posts, 'ID' ) ?: array( 0 ), 'no_found_rows' => true ) ) );
	}
	$out = '<div class="ka-news">';
	if ( ! empty( $atts['title'] ) ) {
		$out .= '<h3 class="ka-section-title">' . esc_html( $atts['title'] ) . '</h3>';
	}
	$out .= '<ul class="ka-news__list">';
	foreach ( $posts as $i => $p ) {
		$cat  = get_the_category( $p->ID );
		$out .= '<li' . ( $hub && $i >= 3 ? ' class="ka-news__more"' : '' ) . '><a href="' . esc_url( get_permalink( $p ) ) . '">' . get_the_post_thumbnail( $p, 'medium', array( 'loading' => 'lazy' ) ) . '<span>' . ( $cat ? '<small class="ka-kicker">' . esc_html( $cat[0]->name ) . '</small>' : '' ) . '<strong>' . esc_html( get_the_title( $p ) ) . '</strong><small class="ka-meta">' . ka_time_ago_or_date( $p->ID ) . '</small></span></a></li>';
	}
	return $out . '</ul></div>';
}

/* ---------- Match page ---------- */

function ka_render_match_header() {
	$id = get_the_ID();
	if ( 'ka_match' !== get_post_type( $id ) ) {
		return '';
	}
	$ts     = ka_kickoff_ts( $id );
	$status = ka_match_status( $id );
	$comp   = (int) get_post_meta( $id, 'ka_competition', true );
	$home   = (int) get_post_meta( $id, 'ka_home', true );
	$away   = (int) get_post_meta( $id, 'ka_away', true );
	$center = 'scheduled' === $status
		? '<span class="ka-mhead__date">' . esc_html( wp_date( 'j F Y', $ts ) ) . '</span><time class="ka-mhead__time" datetime="' . esc_attr( wp_date( 'c', $ts ) ) . '">' . esc_html( wp_date( 'H:i', $ts ) ) . '</time>' . ( '' !== (string) get_post_meta( $id, 'ka_minute', true ) ? '<span class="ka-mhead__status">' . esc_html( get_post_meta( $id, 'ka_minute', true ) ) . '</span>' : '' )
		: '<span class="ka-mhead__score">' . esc_html( get_post_meta( $id, 'ka_home_score', true ) ) . ' - ' . esc_html( get_post_meta( $id, 'ka_away_score', true ) ) . '</span><span class="ka-mhead__status is-' . esc_attr( $status ) . '">' . esc_html( ka_status_label( $status, get_post_meta( $id, 'ka_minute', true ) ) ) . '</span><span class="ka-mhead__date">' . esc_html( wp_date( 'j F Y', $ts ) ) . '</span>';
	$team   = function ( $t ) {
		return $t ? '<a class="ka-mhead__team" href="' . esc_url( get_permalink( $t ) ) . '">' . ka_crest( $t, 64 ) . '<span>' . esc_html( get_the_title( $t ) ) . '</span></a>' : '<span></span>';
	};
	$out  = '<header class="ka-mhead">';
	if ( $comp ) {
		$out .= '<a class="ka-mhead__comp" href="' . esc_url( get_permalink( $comp ) ) . '">' . ka_competition_icon( $comp ) . esc_html( get_the_title( $comp ) ) . ' · ' . esc_html( get_post_meta( $id, 'ka_round', true ) ) . '</a>';
	}
	$out .= '<h1 class="ka-mhead__title screen-reader-text">' . esc_html( get_the_title( $id ) ) . '</h1>';
	$out .= '<div class="ka-mhead__body">' . $team( $home ) . '<div class="ka-mhead__center">' . $center . '</div>' . $team( $away ) . '</div>';
	$out .= '<nav class="ka-tabs" data-ka="tabs" aria-label="أقسام المباراة"><button type="button" class="is-active" data-tab="overview">نظرة عامة</button><button type="button" data-tab="standings">ترتيب</button><button type="button" data-tab="discussion">مناقشة</button></nav>';
	return $out . '</header>';
}

function ka_render_match_h2h() {
	$id   = get_the_ID();
	$home = (int) get_post_meta( $id, 'ka_home', true );
	$away = (int) get_post_meta( $id, 'ka_away', true );
	if ( ! $home || ! $away ) {
		return '';
	}
	$out = '<div class="ka-h2h"><h3 class="ka-section-title">نتائج</h3><div class="ka-h2h__cols">';
	foreach ( array( $home, $away ) as $t ) {
		$games = ka_get_matches( array( 'team' => $t, 'status' => 'finished', 'limit' => 5, 'order' => 'DESC', 'exclude' => array( $id ) ) );
		$out  .= '<div class="ka-h2h__col"><h4>' . ka_crest( $t, 22 ) . esc_html( get_the_title( $t ) ) . '</h4>';
		if ( ! $games ) {
			$out .= '<p class="ka-empty">لا توجد نتائج سابقة.</p>';
		} else {
			$out .= '<ul class="ka-mgroup__list">';
			foreach ( $games as $g ) {
				$hs  = (int) get_post_meta( $g->ID, 'ka_home_score', true );
				$as  = (int) get_post_meta( $g->ID, 'ka_away_score', true );
				$is_home = (int) get_post_meta( $g->ID, 'ka_home', true ) === $t;
				$res = $hs === $as ? 'd' : ( ( $hs > $as ) === $is_home ? 'w' : 'l' );
				$row = ka_match_row( $g->ID );
				$out .= str_replace( '</a></li>', '</a><i class="ka-form__' . $res . '">' . array( 'w' => 'ف', 'd' => 'ت', 'l' => 'خ' )[ $res ] . '</i></li>', $row );
			}
			$out .= '</ul>';
		}
		$out .= '</div>';
	}
	return $out . '</div></div>';
}

function ka_render_match_tv() {
	$tv = ka_tv_channels( get_the_ID() );
	if ( ! $tv ) {
		return '';
	}
	$out = '<div class="ka-card ka-tv"><h3 class="ka-section-title">شاهد المباراة مباشرة</h3><ul>';
	foreach ( $tv as $ch ) {
		$inner = '<small>شاهد مباشرة على</small><strong>' . esc_html( $ch['name'] ) . '</strong><span aria-hidden="true">‹</span>';
		$out  .= '<li>' . ( $ch['url'] ? '<a href="' . esc_url( $ch['url'] ) . '" target="_blank" rel="noopener nofollow">' . $inner . '</a>' : '<span>' . $inner . '</span>' ) . '</li>';
	}
	return $out . '</ul></div>';
}

function ka_render_match_details() {
	$id   = get_the_ID();
	$comp = (int) get_post_meta( $id, 'ka_competition', true );
	$ts   = ka_kickoff_ts( $id );
	$out  = '<div class="ka-card ka-details"><h3 class="ka-section-title">تفاصيل</h3><ul>';
	if ( $comp ) {
		$out .= '<li>🏆 <a href="' . esc_url( get_permalink( $comp ) ) . '">' . esc_html( get_the_title( $comp ) . ' - ' . get_post_meta( $id, 'ka_round', true ) ) . '</a></li>';
	}
	$out .= '<li>📅 ' . esc_html( wp_date( 'j F Y، H:i', $ts ) ) . '</li>';
	$venue = get_post_meta( $id, 'ka_venue', true );
	if ( $venue ) {
		$out .= '<li>🏟️ ' . esc_html( $venue ) . '</li>';
	}
	return $out . '</ul></div>';
}

function ka_render_match_poll() {
	$id   = get_the_ID();
	$home = (int) get_post_meta( $id, 'ka_home', true );
	$away = (int) get_post_meta( $id, 'ka_away', true );
	if ( ! $home || ! $away ) {
		return '';
	}
	$v     = array( 'home' => (int) get_post_meta( $id, 'ka_poll_home', true ), 'draw' => (int) get_post_meta( $id, 'ka_poll_draw', true ), 'away' => (int) get_post_meta( $id, 'ka_poll_away', true ) );
	$total = max( 1, array_sum( $v ) );
	$btn   = function ( $key, $label, $inner ) use ( $v, $total ) {
		return '<button type="button" data-choice="' . $key . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '<span class="ka-poll__pct">' . round( $v[ $key ] * 100 / $total ) . '%</span></button>';
	};
	$closed = 'scheduled' !== ka_match_status( $id );
	$out    = '<div class="ka-card ka-poll' . ( $closed ? ' is-closed' : '' ) . '" data-ka="poll" data-match="' . (int) $id . '"><h3 class="ka-section-title">توقع الفائز</h3><div class="ka-poll__btns">';
	$out   .= $btn( 'home', get_the_title( $home ), ka_crest( $home, 36 ) );
	$out   .= $btn( 'draw', 'تعادل', '<span class="ka-poll__draw">X</span>' );
	$out   .= $btn( 'away', get_the_title( $away ), ka_crest( $away, 36 ) );
	$out   .= '</div><p class="ka-poll__note">' . ( $closed ? 'انتهى التصويت · ' : '' ) . '<span data-ka-total>' . (int) array_sum( $v ) . '</span> صوت</p></div>';
	return $out;
}

/* ---------- Competition / team / country ---------- */

function ka_render_competition_header() {
	$id = get_the_ID();
	if ( 'ka_competition' !== get_post_type( $id ) ) {
		return '';
	}
	$teams = wp_list_pluck( ka_standings( $id ), 'team' );
	$out   = '<header class="ka-chead">';
	if ( $teams ) {
		$out .= '<div class="ka-carousel" data-ka="carousel"><button type="button" class="ka-arrow ka-arrow--prev" aria-label="السابق">›</button><ul class="ka-carousel__track">';
		foreach ( $teams as $t ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $t ) ) . '" title="' . esc_attr( get_the_title( $t ) ) . '">' . ka_crest( $t, 40 ) . '</a></li>';
		}
		$out .= '</ul><button type="button" class="ka-arrow ka-arrow--next" aria-label="التالي">‹</button></div>';
	}
	$out .= '<div class="ka-chead__title">' . ka_competition_icon( $id ) . '<h1>' . esc_html( get_the_title( $id ) ) . '</h1>';
	$season = get_post_meta( $id, 'ka_season', true );
	if ( $season ) {
		$out .= '<span class="ka-chead__season">' . esc_html( $season ) . '</span>';
	}
	$out .= '</div><nav class="ka-tabs" data-ka="tabs" aria-label="أقسام المسابقة"><button type="button" class="is-active" data-tab="overview">معلومات</button><button type="button" data-tab="news">الأخبار</button><button type="button" data-tab="fixtures">المباريات</button><button type="button" data-tab="standings">ترتيب</button></nav>';
	return $out . '</header>';
}

function ka_render_fixtures( $atts ) {
	$id    = get_the_ID();
	$args  = array( 'limit' => (int) ( $atts['limit'] ?? 10 ) );
	if ( 'ka_team' === get_post_type( $id ) ) {
		$args['team'] = $id;
	} else {
		$args['competition'] = ka_context_competition( $atts );
	}
	$matches = ka_get_matches( $args );
	$out     = '<div class="ka-fixtures">';
	if ( ! empty( $atts['title'] ) ) {
		$out .= '<h3 class="ka-section-title">' . esc_html( $atts['title'] ) . '</h3>';
	}
	if ( ! $matches ) {
		return $out . '<p class="ka-empty">لا توجد مباريات.</p></div>';
	}
	$day = '';
	foreach ( $matches as $m ) {
		$d = wp_date( 'Y-m-d', ka_kickoff_ts( $m->ID ) );
		if ( $d !== $day ) {
			$out .= ( $day ? '</ul>' : '' ) . '<p class="ka-fixtures__day">' . esc_html( wp_date( 'l، j F', ka_kickoff_ts( $m->ID ) ) ) . '</p><ul class="ka-mgroup__list">';
			$day  = $d;
		}
		$out .= ka_match_row( $m->ID, true );
	}
	return $out . '</ul></div>';
}

function ka_render_team_header() {
	$id = get_the_ID();
	if ( 'ka_team' !== get_post_type( $id ) ) {
		return '';
	}
	$country = get_the_terms( $id, 'ka_country' );
	$comp    = (int) get_post_meta( $id, 'ka_competition', true );
	$out     = '<header class="ka-thead">' . ka_crest( $id, 88 ) . '<div><h1>' . esc_html( get_the_title( $id ) ) . '</h1><p class="ka-meta">';
	if ( $country && ! is_wp_error( $country ) ) {
		$flag = get_term_meta( $country[0]->term_id, 'ka_flag', true );
		$out .= '<a href="' . esc_url( get_term_link( $country[0] ) ) . '">' . esc_html( trim( $flag . ' ' . $country[0]->name ) ) . '</a>';
	}
	if ( $comp ) {
		$out .= ' · <a href="' . esc_url( get_permalink( $comp ) ) . '">' . esc_html( get_the_title( $comp ) ) . '</a>';
	}
	$founded = get_post_meta( $id, 'ka_founded', true );
	$stadium = get_post_meta( $id, 'ka_stadium', true );
	$out    .= '</p><p class="ka-meta">' . ( $founded ? 'تأسس ' . esc_html( $founded ) : '' ) . ( $stadium ? ' · 🏟️ ' . esc_html( $stadium ) : '' ) . '</p></div>';
	$out    .= '<button type="button" class="ka-follow ka-follow--lg" data-ka-follow="team' . (int) $id . '" data-team="' . (int) $id . '" data-label="' . esc_attr( get_the_title( $id ) ) . '">تابع</button>';
	return $out . '</header>';
}

function ka_render_country_overview() {
	if ( ! is_tax( 'ka_country' ) ) {
		return '';
	}
	$term  = get_queried_object();
	$flag  = get_term_meta( $term->term_id, 'ka_flag', true );
	$comps = get_posts( array( 'post_type' => 'ka_competition', 'numberposts' => -1, 'tax_query' => array( array( 'taxonomy' => 'ka_country', 'terms' => $term->term_id ) ) ) );
	$teams = get_posts( array( 'post_type' => 'ka_team', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => array( array( 'taxonomy' => 'ka_country', 'terms' => $term->term_id ) ) ) );
	$out   = '<header class="ka-thead"><span class="ka-flag">' . esc_html( $flag ?: '🏳️' ) . '</span><div><h1>' . esc_html( $term->name ) . '</h1>' . ( $term->description ? '<p class="ka-meta">' . esc_html( $term->description ) . '</p>' : '' ) . '</div></header>';
	if ( $comps ) {
		$out .= '<div class="ka-complist ka-complist--grid"><h2 class="ka-section-title">المسابقات</h2><ul>';
		foreach ( $comps as $c ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $c ) ) . '">' . ka_competition_icon( $c->ID ) . '<span>' . esc_html( $c->post_title ) . '</span></a></li>';
		}
		$out .= '</ul></div>';
	}
	if ( $teams ) {
		$out .= '<div class="ka-teamgrid"><h2 class="ka-section-title">الفرق</h2><ul>';
		foreach ( $teams as $t ) {
			$out .= '<li><a href="' . esc_url( get_permalink( $t ) ) . '">' . ka_crest( $t->ID, 40 ) . '<span>' . esc_html( $t->post_title ) . '</span></a></li>';
		}
		$out .= '</ul></div>';
	}
	return $out;
}

/* ---------- Contact form ---------- */

function ka_render_contact_form() {
	return '<form class="ka-form-contact" data-ka="contact" novalidate>
	<p><label>الاسم<input type="text" name="name" required autocomplete="name"></label></p>
	<p><label>البريد الإلكتروني<input type="email" name="email" required autocomplete="email" dir="ltr"></label></p>
	<p><label>الموضوع<select name="subject"><option>استفسار عام</option><option>تصحيح خبر</option><option>إعلانات وشراكات</option><option>مشكلة تقنية</option></select></label></p>
	<p><label>الرسالة<textarea name="message" rows="6" required></textarea></label></p>
	<p class="ka-hp" aria-hidden="true"><label>اترك هذا الحقل فارغاً<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
	<p><button type="submit" class="ka-btn ka-btn--brand">إرسال</button></p>
	<p class="ka-form-contact__msg" role="status" aria-live="polite"></p>
</form>';
}
