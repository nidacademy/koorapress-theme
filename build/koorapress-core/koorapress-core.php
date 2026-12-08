<?php
/**
 * Plugin Name: KooraPress Core
 * Plugin URI:  https://github.com/nidacademy/koorapress-theme
 * Description: Content types and interactive features for football sites using the KooraPress Theme: matches, competitions, teams, countries, standings, polls and a contact form.
 * Version:     3.3.90
 * Author:      Nid Academy
 * Author URI:  https://github.com/nidacademy
 * Text Domain: koorapress-core
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Update URI: https://github.com/nidacademy/koorapress-theme
 */

defined( 'ABSPATH' ) || exit;

define( 'KA_VERSION', '3.3.90' );
define( 'KA_DIR', plugin_dir_path( __FILE__ ) );
define( 'KA_URL', plugin_dir_url( __FILE__ ) );

require_once KA_DIR . 'includes/helpers.php';
require_once KA_DIR . 'includes/post-types.php';
require_once KA_DIR . 'includes/meta-boxes.php';
require_once KA_DIR . 'includes/render.php';
require_once KA_DIR . 'includes/blocks.php';
require_once KA_DIR . 'includes/rest.php';
require_once KA_DIR . 'includes/schema.php';
require_once KA_DIR . 'includes/customizer.php';
require_once KA_DIR . 'includes/customizer-design.php';
require_once KA_DIR . 'includes/builder.php';
require_once KA_DIR . 'includes/proscores.php';
require_once KA_DIR . 'includes/ps-names.php';
require_once KA_DIR . 'includes/ps-learn.php';
require_once KA_DIR . 'includes/kora-dash.php';
require_once KA_DIR . 'includes/demo-admin.php';
require_once KA_DIR . 'includes/ad-visibility.php';
require_once KA_DIR . 'includes/ad-placements.php';
require_once KA_DIR . 'includes/dashboard-widgets.php';
require_once KA_DIR . 'includes/dashboard-plugin.php';
require_once KA_DIR . 'includes/site-extras.php';
require_once KA_DIR . 'includes/site-options.php';
require_once KA_DIR . 'includes/page-settings.php';
require_once KA_DIR . 'includes/designs.php';
require_once KA_DIR . 'includes/github-updater.php';
KA_GitHub_Releases::init( 'plugin' );
if ( ( defined( 'WP_CLI' ) && WP_CLI ) || get_option( 'ka_demo_pending' ) || defined( 'KA_DEMO_IMPORT' ) ) {
	require_once KA_DIR . 'includes/demo-import.php';
}

register_activation_hook( __FILE__, function ( $network_wide = false ) {
	ka_register_content_types();
	flush_rewrite_rules();
	if ( ! $network_wide ) {
		update_option( 'ka_welcome_redirect', 1, false ); // Opens Demo content once on an empty site (demo-admin.php).
	}
} );
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ka-front', KA_URL . 'assets/front.css', array(), KA_VERSION );
	wp_enqueue_script( 'ka-front', KA_URL . 'assets/front.js', array(), KA_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script( 'ka-front', 'KA', array(
		'rest'    => esc_url_raw( rest_url( 'ka/v1/' ) ),
		'postId'  => is_singular() ? get_queried_object_id() : 0,
		'isPost'  => is_singular( 'post' ),
		'privacy' => esc_url( get_privacy_policy_url() ),
		'i18n'    => array(
			'follow'    => 'تابع',
			'following' => 'متابَع',
			'copied'    => 'تم نسخ الرابط',
			'voted'     => 'شكراً لتصويتك',
			'noMatches' => 'لا توجد مباريات في هذا اليوم',
			'sending'   => 'جارٍ الإرسال…',
		),
	) );
} );

/* Cookie banner (no tracking scripts are loaded by this site). */
add_action( 'wp_footer', function () {
	if ( ! get_option( 'ka_cookie_banner', 1 ) ) {
		return;
	}
	$msg     = trim( (string) get_option( 'ka_cz_cookie_text', '' ) );
	$msg     = '' !== $msg ? $msg : 'نستخدم ملفات تعريف الارتباط لتحسين تجربتك في الموقع وتحليل الاستخدام.';
	$privacy = get_privacy_policy_url();
	echo '<div class="ka-cookie" hidden role="dialog" aria-label="ملفات الارتباط"><p><span class="ka-cookie__text">' . esc_html( $msg ) . '</span>';
	if ( $privacy ) {
		echo ' <a href="' . esc_url( $privacy ) . '">سياسة الخصوصية</a>';
	}
	echo '</p><div class="ka-cookie__actions"><button type="button" class="ka-btn ka-btn--brand" data-ka-cookie="accept">' . esc_html( ka_cz_text_or( 'cookie_ok', 'موافق' ) ) . '</button><button type="button" class="ka-btn ka-btn--ghost" data-ka-cookie="reject">' . esc_html( ka_cz_text_or( 'cookie_no', 'رفض غير الضروري' ) ) . '</button></div></div>';
} );

/* New users get an English dashboard by default (the public site stays in the Site Language). */
add_action( 'user_register', function ( $user_id ) {
	if ( '' === (string) get_user_meta( $user_id, 'locale', true ) ) {
		update_user_meta( $user_id, 'locale', apply_filters( 'ka_default_admin_locale', 'en_US' ) );
	}
}, 5 );
