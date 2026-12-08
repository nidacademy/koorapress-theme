<?php
/**
 * Customizer options that need PHP (Core 3.3.0): reading time and author on cards, news ticker,
 * related news count and placement, trending count, photo captions, phone browser colour,
 * 404 texts and latest news, phone bottom bar, and tidying WordPress's own sections.
 * The look of all of them is in assets/designs.css.
 */

defined( 'ABSPATH' ) || exit;

/** A text option, or the fallback when it is empty. */
function ka_cz_text_or( $id, $fallback ) {
	$v = function_exists( 'ka_cz_get' ) ? trim( (string) ka_cz_get( $id ) ) : '';
	return '' !== $v ? $v : $fallback;
}

/** Is a switch on? (Options that do not exist count as off.) */
function ka_opt_on( $id ) {
	return function_exists( 'ka_cz_get' ) && (bool) ka_sanitize_checkbox( ka_cz_get( $id ) );
}

/** Minutes to read an article (about 200 Arabic words a minute). */
function ka_reading_minutes( $post_id ) {
	static $cache = array();
	if ( ! isset( $cache[ $post_id ] ) ) {
		$words              = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) ), -1, PREG_SPLIT_NO_EMPTY ) );
		$cache[ $post_id ] = max( 1, (int) ceil( $words / 200 ) );
	}
	return $cache[ $post_id ];
}

function ka_reading_label( $post_id ) {
	$m = ka_reading_minutes( $post_id );
	return $m <= 1 ? 'دقيقة قراءة' : ( $m <= 10 ? $m . ' دقائق قراءة' : $m . ' دقيقة قراءة' );
}

/*
 * Dates: on cards add reading time and/or the author; on the article itself add reading time.
 * The article's own date is the first post-date block for the queried post.
 */
add_filter( 'render_block_core/post-date', function ( $html, $block, $instance ) {
	if ( is_admin() || '' === $html ) {
		return $html;
	}
	static $article_done = false;
	$id   = (int) ( $instance->context['postId'] ?? 0 );
	$main = is_singular( 'post' ) && $id === (int) get_queried_object_id();
	$add  = '';
	if ( $main ) {
		if ( $article_done || ! ka_opt_on( 'art_rtime' ) ) {
			return $html;
		}
		$article_done = true;
		$add          = '<span class="ka-rtime">' . esc_html( ka_reading_label( $id ) ) . '</span>';
	} elseif ( $id && 'post' === get_post_type( $id ) ) {
		if ( ka_opt_on( ( is_home() ? 'n_' : '' ) . 'card_author' ) ) {
			$add .= '<span class="ka-card-author">' . esc_html( get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ) ) . '</span>';
		}
		if ( ka_opt_on( ( is_home() ? 'n_' : '' ) . 'card_rtime' ) ) {
			$add .= '<span class="ka-rtime">' . esc_html( ka_reading_label( $id ) ) . '</span>';
		}
	}
	if ( '' === $add ) {
		return $html;
	}
	return preg_replace( '#</div>\s*$#', $add . '</div>', $html, 1 );
}, 10, 3 );

/** News ticker: the latest headlines, scrolling. Used by the header builder item and the home page bar. */
function ka_news_ticker_html( $label = 'عاجل' ) {
	$n     = (int) ( function_exists( 'ka_cz_get' ) ? ka_cz_get( 'ticker_n' ) : 5 );
	$posts = get_posts( array( 'post_type' => 'post', 'numberposts' => max( 3, min( 10, $n ? $n : 5 ) ), 'no_found_rows' => true ) );
	if ( ! $posts ) {
		return '';
	}
	$items = '';
	foreach ( $posts as $p ) {
		$items .= '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>';
	}
	/* The list is written twice so the loop has no gap; the copy is hidden from screen readers. */
	return '<div class="ka-ticker" role="region" aria-label="' . esc_attr( $label ) . '"><span class="ka-ticker__label">' . esc_html( $label ) . '</span><div class="ka-ticker__viewport"><div class="ka-ticker__track"><span class="ka-ticker__set">' . $items . '</span><span class="ka-ticker__set" aria-hidden="true">' . str_replace( '<a ', '<a tabindex="-1" ', $items ) . '</span></div></div></div>';
}

/* Home page: breaking news bar under the live scores strip. */
add_filter( 'render_block_kora-arabs/ps-scores', function ( $html, $block ) {
	static $done = false;
	if ( $done || is_admin() || ! is_front_page() || 'strip' !== ( $block['attrs']['layout'] ?? '' ) || ! ka_opt_on( 'home_ticker' ) ) {
		return $html;
	}
	$done = true;
	return $html . ka_news_ticker_html( 'عاجل' );
}, 10, 2 );

/* Related news on articles: how many (0 hides it). */
add_filter( 'render_block_data', function ( $block ) {
	if ( is_admin() || ! function_exists( 'ka_cz_get' ) ) {
		return $block;
	}
	$name = $block['blockName'] ?? '';
	if ( 'kora-arabs/related-news' === $name && is_singular( 'post' ) ) {
		$block['attrs']['limit'] = (int) ka_cz_get( 'rel_n' );
	} elseif ( 'kora-arabs/trending' === $name ) {
		$block['attrs']['limit'] = (int) ka_cz_get( 'side_trend_n' );
	}
	return $block;
} );
add_filter( 'pre_render_block', function ( $pre, $block ) {
	if ( null === $pre && 'kora-arabs/related-news' === ( $block['blockName'] ?? '' ) && is_singular( 'post' ) && function_exists( 'ka_cz_get' ) && ( 0 === (int) ka_cz_get( 'rel_n' ) || 'inside' === ka_cz_get( 'rel_pos' ) ) ) {
		return '';
	}
	return $pre;
}, 10, 2 );

/* Related news inside the text (instead of at the end): links from the same category after the third paragraph. */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || 'inside' !== ( function_exists( 'ka_cz_get' ) ? ka_cz_get( 'rel_pos' ) : '' ) ) {
		return $html;
	}
	$n = (int) ka_cz_get( 'rel_n' );
	if ( $n < 1 ) {
		return $html;
	}
	$id    = get_the_ID();
	$posts = get_posts( array( 'post_type' => 'post', 'numberposts' => min( $n, 12 ), 'category__in' => wp_get_post_categories( $id ), 'post__not_in' => array( $id ), 'no_found_rows' => true ) );
	if ( ! $posts ) {
		return $html;
	}
	$box = '<aside class="ka-inline-related"><strong>اقرأ أيضاً</strong><ul>';
	foreach ( $posts as $p ) {
		$box .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
	}
	$box .= '</ul></aside>';
	$pos = 0;
	for ( $i = 0; $i < 3; $i++ ) {
		$pos = strpos( $html, '</p>', $pos );
		if ( false === $pos ) {
			return $html . $box;
		}
		$pos += 4;
	}
	return substr( $html, 0, $pos ) . $box . substr( $html, $pos );
}, 22 );

/* Caption under the article's photo. */
add_filter( 'render_block_core/post-featured-image', function ( $html, $block, $instance ) {
	$id = (int) ( $instance->context['postId'] ?? 0 );
	if ( '' === $html || ! is_singular( 'post' ) || $id !== (int) get_queried_object_id() || ! ka_opt_on( 'art_caption' ) ) {
		return $html;
	}
	$cap = wp_get_attachment_caption( (int) get_post_thumbnail_id( $id ) );
	if ( ! $cap ) {
		return $html;
	}
	return preg_replace( '#</figure>\s*$#', '<figcaption class="ka-photo-caption">' . esc_html( $cap ) . '</figcaption></figure>', $html, 1 );
}, 10, 3 );

/* Phone browser bar colour. */
add_action( 'wp_head', function () {
	$c = function_exists( 'ka_cz_get' ) ? sanitize_hex_color( (string) ka_cz_get( 'theme_color' ) ) : '';
	if ( $c ) {
		echo '<meta name="theme-color" content="' . esc_attr( $c ) . '">' . "\n";
	}
}, 2 );

/* 404 page: own title and message, and the latest news under them. */
add_filter( 'render_block_core/group', function ( $html, $block ) {
	static $done = false;
	if ( $done || ! is_404() || false === strpos( $block['attrs']['className'] ?? '', 'ka-card-pad' ) ) {
		return $html;
	}
	$done  = true;
	$title = trim( (string) ka_cz_get( 'nf_title' ) );
	$msg   = trim( (string) ka_cz_get( 'nf_text' ) );
	if ( '' !== $title ) {
		$html = preg_replace( '#(<h1[^>]*>).*?(</h1>)#su', '$1' . esc_html( $title ) . '$2', $html, 1 );
	}
	if ( '' !== $msg ) {
		$html = preg_replace( '#(<p[^>]*>).*?(</p>)#su', '$1' . esc_html( $msg ) . '$2', $html, 1 );
	}
	if ( ka_opt_on( 'nf_latest' ) && function_exists( 'ka_render_related_news' ) ) {
		$html .= '<div class="ka-card-pad ka-404-latest">' . ka_render_related_news( array( 'title' => 'آخر الأخبار', 'limit' => 6 ) ) . '</div>';
	}
	return $html;
}, 10, 2 );

/* Phone bottom bar. */
add_action( 'wp_footer', function () {
	if ( ! ka_opt_on( 'pb_on' ) ) {
		return;
	}
	$news  = (int) get_option( 'page_for_posts' );
	$items = array(
		'pb_home'    => array( home_url( '/' ), 'الرئيسية', '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>' ),
		'pb_matches' => array( function_exists( 'ka_cz_matches_url' ) ? ka_cz_matches_url() : home_url( '/' ), 'المباريات', '<circle cx="12" cy="12" r="9"/><path d="M12 7l4 3-1.5 5h-5L8 10z"/>' ),
		'pb_news'    => array( $news ? get_permalink( $news ) : home_url( '/' ), 'الأخبار', '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/>' ),
		'pb_table'   => array( get_permalink( 187 ) ? get_permalink( 187 ) : home_url( '/' ), 'الترتيب', '<path d="M4 6h16M4 12h16M4 18h16M9 4v16"/>' ),
		'pb_search'  => array( home_url( '/?s=' ), 'بحث', '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>' ),
	);
	$here = home_url( add_query_arg( array() ) );
	$out  = '';
	foreach ( $items as $k => $it ) {
		if ( ! ka_opt_on( $k ) ) {
			continue;
		}
		$on   = untrailingslashit( strtok( $it[0], '?' ) ) === untrailingslashit( strtok( $here, '?' ) ) && 'pb_search' !== $k;
		$out .= '<a href="' . esc_url( $it[0] ) . '"' . ( $on ? ' class="is-active" aria-current="page"' : '' ) . ( 'pb_search' === $k ? ' data-ka-pb-search' : '' ) . '><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $it[2] . '</svg><span>' . esc_html( $it[1] ) . '</span></a>';
	}
	if ( $out ) {
		echo '<nav class="ka-phonebar" aria-label="التنقل السريع">' . $out . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
} );
add_filter( 'body_class', function ( $c ) {
	if ( ka_opt_on( 'pb_on' ) ) {
		$c[] = 'has-ka-phonebar';
	}
	return $c;
} );

/* WordPress's own sections: the site icon moves to Header → General; "Homepage settings" is hidden (the theme fixes the home page). */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$icon = $wp_customize->get_control( 'site_icon' );
	if ( $icon ) {
		$icon->section  = 'ka_header';
		$icon->priority = 25;
	}
	$wp_customize->remove_section( 'static_front_page' );
}, 40 );

/*
 * Editor-only note (owner, 2026-12-08): a paragraph with the class "ka-admin-note" shows only to people who can edit pages,
 * as a yellow box. Used on the Contact page to say where the site owner's own form goes. Visitors see nothing.
 */
add_filter( 'render_block_core/paragraph', function ( $html, $block ) {
	if ( false === strpos( (string) ( $block['attrs']['className'] ?? '' ), 'ka-admin-note' ) ) {
		return $html;
	}
	if ( ! current_user_can( 'edit_pages' ) ) {
		return '';
	}
	return '<div class="ka-admin-note" style="border:2px dashed #dba617;background:#fcf9e8;color:#1d2327;padding:14px 18px;border-radius:8px;margin:20px 0;font-size:15px" dir="auto">' . $html . '</div>';
}, 10, 2 );
