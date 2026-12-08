<?php
/**
 * KooraPress Theme setup (Nid Academy).
 */
defined( 'ABSPATH' ) || exit;

// Updates from GitHub releases (same file as in the KooraPress Core).
require_once get_template_directory() . '/inc/github-updater.php';
KA_GitHub_Releases::init( 'theme' );

// Popup that installs and activates KooraPress Core when it is missing.
require_once get_template_directory() . '/inc/core-installer.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;700&display=swap', 'style.css' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'ka-font', 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'koorapress', get_stylesheet_uri(), array(), $ver );
} );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

add_action( 'init', function () {
	register_block_pattern_category( 'kora-arabs', array( 'label' => 'KooraPress' ) );
} );

/** Find a navigation menu post by its slug (used by header/footer patterns). */
function koorapress_nav_ref( $slug ) {
	$nav = get_posts( array( 'post_type' => 'wp_navigation', 'name' => $slug, 'numberposts' => 1, 'post_status' => 'publish', 'fields' => 'ids' ) );
	return $nav ? (int) $nav[0] : 0;
}

/*
 * KooraPress Core is required: the header, footer, ads, scores, leagues and teams come from it.
 * When it is not active, tell the people who can fix it (dashboard notice, and a bar on the site for them only).
 */
function koorapress_core_missing_message() {
	if ( defined( 'KA_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
		return '';
	}
	$label = 'installed' === koorapress_core_state() ? __( 'Activate it now', 'koorapress' ) : __( 'Install and activate it now', 'koorapress' );
	$link  = '<a href="' . esc_url( koorapress_core_action_url() ) . '">' . esc_html( $label ) . '</a>';
	return '<strong>' . esc_html__( 'KooraPress Core is not active.', 'koorapress' ) . '</strong> '
		. esc_html__( 'The KooraPress Theme needs it for the header, footer, scores, leagues and teams.', 'koorapress' ) . ' ' . $link;
}

add_action( 'admin_notices', function () {
	$msg = koorapress_core_missing_message();
	if ( $msg ) {
		echo '<div class="notice notice-error"><p>' . wp_kses_post( $msg ) . '</p></div>';
	}
} );

add_action( 'wp_body_open', function () {
	$msg = koorapress_core_missing_message();
	if ( $msg ) {
		echo '<div dir="ltr" style="background:#b32d2e;color:#fff;padding:10px 16px;font:14px/1.5 sans-serif;text-align:center">'
			. str_replace( '<a ', '<a style="color:#fff;text-decoration:underline" ', wp_kses_post( $msg ) ) . '</div>';
	}
} );

/* Posts per page for archives. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && ( $q->is_home() || $q->is_archive() || $q->is_search() ) && ! $q->is_post_type_archive() ) {
		$q->set( 'posts_per_page', 20 );
	}
} );
