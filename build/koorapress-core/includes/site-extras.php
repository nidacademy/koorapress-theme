<?php
/**
 * Front-end pieces for the Customizer options that need more than CSS:
 * extra fonts (Fonts & text), and the reading extras (back-to-top, progress bar, breadcrumbs, dark mode).
 * The look of all of them is in assets/designs.css; the behaviour in assets/front.js.
 */

defined( 'ABSPATH' ) || exit;

/** Google Fonts families for the fonts that are not bundled (Plex comes with the theme, Cairo and Tajawal with this plugin). */
function ka_google_fonts() {
	return array(
		'almarai' => 'Almarai:wght@400;700;800',
		'kufi'    => 'Noto+Kufi+Arabic:wght@400;500;700;800;900',
		'readex'  => 'Readex+Pro:wght@400;500;600;700',
		'messiri' => 'El+Messiri:wght@400;500;600;700',
		'rubik'   => 'Rubik:wght@400;500;700;800;900',
	);
}

/* Load the chosen fonts only (all of them inside the Customizer, so switching is instant). */
add_action( 'wp_enqueue_scripts', function () {
	$all  = ka_google_fonts();
	$want = is_customize_preview() ? array_keys( $all ) : array( (string) ka_cz_get( 'font' ), (string) ka_cz_get( 'font_head' ), (string) ka_cz_get( 'mm_font' ), (string) ka_cz_get( 'si_font' ) );
	$fams = array();
	foreach ( array_unique( $want ) as $f ) {
		if ( isset( $all[ $f ] ) ) {
			$fams[] = 'family=' . $all[ $f ];
		}
	}
	if ( $fams ) {
		wp_enqueue_style( 'ka-fonts-extra', 'https://fonts.googleapis.com/css2?' . implode( '&', $fams ) . '&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
}, 20 );

/** Is a Reading extras switch on? */
function ka_extra_on( $id ) {
	return (bool) ka_sanitize_checkbox( ka_cz_get( $id ) );
}

/* Dark mode: decide before the page paints, so it never flashes white. */
add_action( 'wp_head', function () {
	$mode = (string) ka_cz_get( 'dark' );
	if ( ! in_array( $mode, array( 'auto', 'button', 'both' ), true ) ) {
		return;
	}
	$follow = in_array( $mode, array( 'auto', 'both' ), true ) ? 'true' : 'false';
	echo "<script>(function(){var d=document.documentElement,s=null;try{s=localStorage.getItem('ka-dark')}catch(e){}var on=s?s==='1':(" . $follow . "&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches);if(on){d.classList.add('ka-dark')}})();</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 1 );

/* Buttons and the progress bar, at the end of the page. */
add_action( 'wp_footer', function () {
	if ( ka_extra_on( 'progress' ) && is_singular( 'post' ) ) {
		echo '<div class="ka-progress" aria-hidden="true"><span></span></div>';
	}
	if ( ka_extra_on( 'totop' ) ) {
		echo '<button type="button" class="ka-totop" aria-label="العودة إلى الأعلى" hidden><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 5l-7 7 1.4 1.4L11 8.8V20h2V8.8l4.6 4.6L19 12z" fill="currentColor"/></svg></button>';
	}
	if ( in_array( (string) ka_cz_get( 'dark' ), array( 'button', 'both' ), true ) ) {
		/* front.js moves it into the header, next to the search button. */
		echo '<button type="button" class="ka-dark-btn" aria-label="الوضع الليلي" aria-pressed="false"><svg class="ka-dark-btn__moon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z" fill="currentColor"/></svg><svg class="ka-dark-btn__sun" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path d="M12 1.5v3M12 19.5v3M1.5 12h3M19.5 12h3M4.6 4.6l2.1 2.1M17.3 17.3l2.1 2.1M4.6 19.4l2.1-2.1M17.3 6.7l2.1-2.1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
	}
} );

/** Breadcrumb trail for the article being viewed: Home › category (with parents) › title. */
function ka_breadcrumbs_html( $post_id ) {
	$items = array( '<a href="' . esc_url( home_url( '/' ) ) . '">الرئيسية</a>' );
	$cats  = get_the_category( $post_id );
	if ( $cats ) {
		$cat = $cats[0];
		$primary = (int) get_post_meta( $post_id, 'rank_math_primary_category', true );
		if ( $primary && get_term( $primary, 'category' ) instanceof WP_Term ) {
			$cat = get_term( $primary, 'category' );
		}
		foreach ( array_reverse( get_ancestors( $cat->term_id, 'category' ) ) as $parent ) {
			$t = get_term( $parent, 'category' );
			if ( $t instanceof WP_Term ) {
				$items[] = '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
			}
		}
		$items[] = '<a href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
	}
	$items[] = '<span aria-current="page">' . esc_html( wp_html_excerpt( get_the_title( $post_id ), 60, '…' ) ) . '</span>';
	return '<nav class="ka-crumbs" aria-label="مسار التنقل">' . implode( '<span class="ka-crumbs__sep" aria-hidden="true">‹</span>', $items ) . '</nav>';
}

/* Breadcrumbs go right above the category label of the article itself (not other posts' cards). */
add_filter( 'render_block_core/post-terms', function ( $html, $block, $instance ) {
	static $done = false;
	if ( $done || ! is_singular( 'post' ) || is_admin() || ! ka_extra_on( 'crumbs' ) ) {
		return $html;
	}
	$id = (int) ( $instance->context['postId'] ?? 0 );
	if ( $id !== (int) get_queried_object_id() ) {
		return $html;
	}
	$done = true;
	return ka_breadcrumbs_html( $id ) . $html;
}, 10, 3 );
