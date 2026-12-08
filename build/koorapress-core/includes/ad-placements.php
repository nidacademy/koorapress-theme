<?php
/**
 * Ads the plugin places by itself, where readers already stop and scroll (best for AdSense earnings):
 *
 * - In-article (news posts): by default after the 2nd paragraph, then spread down the text to the end.
 *   The In-article card sets how many (1-4, default 3) and where: the first paragraph, the space between
 *   ads and an ad at the end, or set paragraph numbers. Short articles get fewer or none, so ads never
 *   outweigh the text.
 * - In-feed: between the news cards of the news page, categories, tags, authors and search (after the
 *   4th and 12th card), and between the sections of the home page (after the 3rd and 6th section).
 *
 * Each kind has its own card in Customizer → Ads (switch + ad code) and its own per-page switch.
 * The ad code only loads when the reader scrolls near it (front.js), and every slot keeps a fixed
 * height, so the page does not jump.
 */

defined( 'ABSPATH' ) || exit;

/** One automatic ad, or '' when that kind is switched off here. */
function ka_ad_auto( $size, $where ) {
	$html = ka_render_ad_slot( array( 'size' => $size ) );
	return $html ? '<div class="ka-ad-auto ka-ad-auto--' . esc_attr( $where ) . '">' . $html . '</div>' : '';
}

/** Is this the_content call the main content of the page being viewed (not an excerpt or a widget)? */
function ka_ad_is_main_content() {
	if ( is_admin() || is_feed() || wp_is_json_request() || is_embed() || doing_filter( 'get_the_excerpt' ) || doing_action( 'wp_head' ) ) {
		return false;
	}
	return is_singular() && (int) get_the_ID() === (int) get_queried_object_id();
}

/**
 * Byte offsets just after each top-level paragraph of an article's HTML.
 * Paragraphs inside quotes, lists, tables, figures or boxes are skipped, so an ad never lands inside them.
 */
function ka_ad_paragraph_ends( $html ) {
	$ends  = array();
	$depth = 0;
	if ( ! preg_match_all( '#<(/?)(p|div|blockquote|table|ul|ol|figure|details|section|aside|pre|iframe)\b[^>]*>#i', $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return $ends;
	}
	foreach ( $tags as $tag ) {
		$close = '/' === $tag[1][0];
		if ( 'p' === strtolower( $tag[2][0] ) ) {
			if ( $close && 0 === $depth ) {
				$ends[] = $tag[0][1] + strlen( $tag[0][0] );
			}
			continue;
		}
		$depth = max( 0, $depth + ( $close ? -1 : 1 ) );
	}
	return $ends;
}

/**
 * Which paragraphs (1-based) get an ad after them, for an article with $n paragraphs. 0 = at the very end.
 * Set in Customizer → Ads → In-article:
 * - Spread (default): the first ad after paragraph "First ad after" (default 2), then one every "Space between
 *   ads" paragraphs, or spread evenly at least 3 apart when Automatic, up to "Ads in each article" (default 3).
 *   "Last ad at the end" (default on) puts the last one after the last paragraph.
 * - After set paragraphs: up to 4 paragraph numbers; numbers past the end are skipped (equal to it = at the end).
 * Articles under 4 paragraphs get no ads.
 */
function ka_ad_article_spots( $n ) {
	$spots = array();
	if ( $n >= 4 ) {
		$opt = function ( $key, $default ) {
			return get_option( 'ka_ad_inarticle_' . $key, $default );
		};
		if ( 'exact' === $opt( 'mode', 'spread' ) ) {
			foreach ( array( 1 => 2, 2 => 5, 3 => 8, 4 => '' ) as $i => $default ) {
				$p = (int) $opt( 'at' . $i, $default );
				if ( $p >= 1 && $p <= $n ) {
					$spots[] = $p;
				}
			}
			$spots = array_unique( $spots );
			sort( $spots );
		} else {
			$spots = ka_ad_spread_spots( $n, min( 4, max( 1, (int) $opt( 'max', 3 ) ) ), min( 5, max( 1, (int) $opt( 'first', 2 ) ) ), (int) $opt( 'gap', 0 ), (bool) $opt( 'end', 1 ) );
		}
		$spots = array_map( function ( $p ) use ( $n ) {
			return $p >= $n ? 0 : $p; // After the last paragraph = at the very end.
		}, $spots );
	}
	return (array) apply_filters( 'ka_ad_article_spots', array_values( array_unique( $spots ) ), $n );
}

/**
 * Spread placement: paragraph numbers (1..$n, $n = at the end) for up to $max ads, the first after paragraph
 * $first. $gap = paragraphs between ads (0 = even spread, at least 3 apart). $end = last ad at the end.
 */
function ka_ad_spread_spots( $n, $max, $first, $gap, $end ) {
	if ( $first >= $n ) {
		return array();
	}
	$last = $end ? $n : $n - 1; // Without the end ad, keep at least one paragraph after the last ad.
	if ( $gap < 2 ) {
		$k = min( $max, (int) floor( ( $last - $first ) / 3 ) + 1 );
		$spots = array( $first );
		for ( $i = 1; $i < $k; $i++ ) {
			$spots[] = $first + (int) round( $i * ( $last - $first ) / ( $k - 1 ) );
		}
		return $spots;
	}
	$spots = array( $first );
	if ( $end ) {
		// Middle ads every $gap paragraphs, keeping one slot and $gap paragraphs of room for the end ad.
		for ( $p = $first + $gap; $p <= $n - $gap && count( $spots ) < $max - 1; $p += $gap ) {
			$spots[] = $p;
		}
		if ( count( $spots ) < $max && $n - end( $spots ) >= $gap ) {
			$spots[] = $n;
		}
		return $spots;
	}
	for ( $p = $first + $gap; $p <= $last && count( $spots ) < $max; $p += $gap ) {
		$spots[] = $p;
	}
	return $spots;
}

/* In-article ads (news posts). Runs after blocks, paragraphs and shortcodes are turned into HTML. */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! ka_ad_is_main_content() || ! ka_ads_enabled( 'inarticle' ) ) {
		return $content;
	}
	$ends  = ka_ad_paragraph_ends( $content );
	$spots = ka_ad_article_spots( count( $ends ) );
	if ( ! $spots ) {
		return $content;
	}
	$ad = ka_ad_auto( 'inarticle', 'article' );
	if ( '' === $ad ) {
		return $content;
	}
	if ( in_array( 0, $spots, true ) ) {
		$content .= $ad;
	}
	rsort( $spots ); // Insert from the bottom up so the earlier offsets stay right.
	foreach ( $spots as $p ) {
		if ( $p > 0 && isset( $ends[ $p - 1 ] ) ) {
			$content = substr_replace( $content, $ad, $ends[ $p - 1 ], 0 );
		}
	}
	return $content;
}, 20 );

/* In-feed ads between the home page sections (wide groups and columns of the front page content). */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_front_page() || ! is_page() || ! ka_ad_is_main_content() || ! has_blocks( $content ) || ! ka_ads_enabled( 'infeed' ) || ka_ad_hidden( 'infeed' ) ) {
		return $content;
	}
	$blocks   = parse_blocks( $content );
	$sections = array(); // Indexes of the top-level section blocks.
	foreach ( $blocks as $i => $b ) {
		if ( in_array( $b['blockName'], array( 'core/group', 'core/columns', 'core/query', 'core/cover' ), true ) && in_array( $b['attrs']['align'] ?? '', array( 'wide', 'full' ), true ) ) {
			$sections[] = $i;
		}
	}
	$after = (array) apply_filters( 'ka_ad_home_after_sections', array( 3, 6 ) );
	$ad    = array(
		'blockName'    => 'kora-arabs/ad-slot',
		'attrs'        => array( 'size' => 'infeed', 'align' => 'wide', 'className' => 'ka-ad-auto ka-ad-auto--section' ),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	);
	$count = count( $sections );
	foreach ( array_reverse( $after ) as $n ) {
		if ( $n < 1 || $n >= $count ) {
			continue; // Never after the last section, right above the footer.
		}
		$at   = $sections[ $n - 1 ] + 1;
		$next = $blocks[ $at ]['blockName'] ?? null;
		$near = $blocks[ $at + 1 ]['blockName'] ?? null;
		if ( 'kora-arabs/ad-slot' === $next || ( null === $next && 'kora-arabs/ad-slot' === $near ) ) {
			continue; // An ad is already there.
		}
		array_splice( $blocks, $at, 0, array( $ad ) );
	}
	return serialize_blocks( $blocks );
}, 8 );

/* In-feed ads between the news cards of the main news lists (news page, categories, tags, authors, search). */
add_filter( 'render_block_core/post-template', function ( $html, $block, $instance ) {
	if ( is_admin() || wp_is_json_request() || ! ( is_home() || is_archive() || is_search() ) || empty( $instance->context['query']['inherit'] ) ) {
		return $html;
	}
	$items = substr_count( $html, '</li>' );
	if ( $items < 6 || $items !== preg_match_all( '#<li\b[^>]*\bwp-block-post\b#', $html ) || ! ka_ads_enabled( 'infeed' ) || ka_ad_hidden( 'infeed' ) ) {
		return $html; // Short lists, or cards with lists inside them: leave alone.
	}
	$ad = ka_ad_auto( 'infeed', 'feed' );
	if ( '' === $ad ) {
		return $html;
	}
	$after = (array) apply_filters( 'ka_ad_feed_after_cards', array( 4, 12 ) );
	$parts = explode( '</li>', $html );
	$out   = '';
	foreach ( $parts as $i => $part ) {
		$out .= $part;
		if ( $i < $items ) {
			$out .= '</li>';
			if ( in_array( $i + 1, $after, true ) && $i + 1 < $items ) {
				$out .= '<li class="ka-feed-ad">' . $ad . '</li>';
			}
		}
	}
	return $out;
}, 10, 3 );
