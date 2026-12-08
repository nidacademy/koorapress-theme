<?php
/**
 * KooraPress Core installer and updater. When the theme is activated, or updated, KooraPress Core is
 * installed and activated by itself, or updated when the copy bundled with the theme (or the newest
 * GitHub release) is newer than the one on the site. Where that is not possible (WordPress needs FTP
 * details, multisite, a user who may not install plugins, a failed download) a popup in the dashboard
 * offers the same with one button.
 */
defined( 'ABSPATH' ) || exit;

const KOORAPRESS_CORE_FILE = 'koorapress-core/koorapress-core.php';

/** 'active', 'installed' (present but off) or 'missing'. */
function koorapress_core_state() {
	if ( defined( 'KA_VERSION' ) ) {
		return 'active';
	}
	return file_exists( WP_PLUGIN_DIR . '/' . KOORAPRESS_CORE_FILE ) ? 'installed' : 'missing';
}

/** Version of the KooraPress Core on the site ('' when missing). */
function koorapress_core_installed_version() {
	if ( defined( 'KA_VERSION' ) ) {
		return (string) KA_VERSION;
	}
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . KOORAPRESS_CORE_FILE ) ) {
		return '';
	}
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$data = get_plugin_data( WP_PLUGIN_DIR . '/' . KOORAPRESS_CORE_FILE, false, false );
	return (string) ( $data['Version'] ?? '' );
}

/** Path of the copy of KooraPress Core bundled with the theme. */
function koorapress_core_bundled_zip() {
	return get_template_directory() . '/inc/koorapress-core.zip';
}

/** Version of the bundled copy, read from the zip once per theme version ('' when unknown). */
function koorapress_core_bundled_version() {
	$zip = koorapress_core_bundled_zip();
	if ( ! file_exists( $zip ) || ! class_exists( 'ZipArchive' ) ) {
		return '';
	}
	$key    = md5( filemtime( $zip ) . ':' . filesize( $zip ) );
	$cached = get_option( 'koorapress_core_bundled' );
	if ( is_array( $cached ) && ( $cached['key'] ?? '' ) === $key ) {
		return (string) $cached['version'];
	}
	$version = '';
	$z       = new ZipArchive();
	if ( true === $z->open( $zip ) ) {
		$head = (string) $z->getFromName( KOORAPRESS_CORE_FILE );
		$z->close();
		if ( preg_match( '/^[ \t\/*#@]*Version:\s*([0-9][0-9.]*)/mi', $head, $m ) ) {
			$version = $m[1];
		}
	}
	update_option( 'koorapress_core_bundled', array( 'key' => $key, 'version' => $version ), false );
	return $version;
}

/** Whether the site has an older KooraPress Core than the one bundled with the theme. */
function koorapress_core_outdated() {
	$have = koorapress_core_installed_version();
	$ship = koorapress_core_bundled_version();
	return '' !== $have && '' !== $ship && version_compare( $have, $ship, '<' );
}

/** Whether the current user may install, update or activate the plugin. */
function koorapress_core_user_can() {
	$cap = 'missing' === koorapress_core_state() ? 'install_plugins' : 'activate_plugins';
	if ( koorapress_core_outdated() && ! current_user_can( 'update_plugins' ) ) {
		return false;
	}
	return current_user_can( $cap ) && current_user_can( 'activate_plugins' );
}

/** Whether there is anything to do: Core missing, off, or older than the bundled copy. */
function koorapress_core_needs_work() {
	return 'active' !== koorapress_core_state() || koorapress_core_outdated();
}

/** Link that installs or updates (if needed) and activates KooraPress Core. */
function koorapress_core_action_url() {
	return wp_nonce_url( admin_url( 'admin-post.php?action=koorapress_install_core' ), 'koorapress_install_core' );
}

/**
 * Where the plugin can come from, newest first: the newest GitHub release and the copy inside the
 * theme. With $newer_than, only packages newer than that version.
 */
function koorapress_core_packages( $newer_than = '' ) {
	$list = array();
	if ( class_exists( 'KA_GitHub_Releases' ) ) {
		$latest = KA_GitHub_Releases::latest( 'plugin' );
		if ( $latest && ! empty( $latest['package'] ) ) {
			$list[] = array( 'version' => (string) $latest['version'], 'package' => $latest['package'] );
		}
	}
	if ( file_exists( koorapress_core_bundled_zip() ) ) {
		$list[] = array( 'version' => koorapress_core_bundled_version(), 'package' => koorapress_core_bundled_zip() );
	}
	usort( $list, function ( $a, $b ) {
		return version_compare( $b['version'], $a['version'] );
	} );
	if ( '' !== $newer_than ) {
		$list = array_values( array_filter( $list, function ( $p ) use ( $newer_than ) {
			return '' !== $p['version'] && version_compare( $p['version'], $newer_than, '>' );
		} ) );
	}
	return array_column( $list, 'package' );
}

/**
 * Installs KooraPress Core if it is missing, or replaces it with a newer copy, then activates it.
 *
 * @return string|WP_Error 'installed', 'updated' or 'activated'.
 */
function koorapress_core_install() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	$missing = 'missing' === koorapress_core_state();
	$loaded  = defined( 'KA_VERSION' ); // The old copy is running in this request.
	$before  = koorapress_core_installed_version();
	$what    = 'activated';
	if ( $missing || koorapress_core_outdated() ) {
		if ( ! WP_Filesystem() ) {
			return new WP_Error( 'koorapress_core', __( 'WordPress cannot write to the plugins folder on this server.', 'koorapress' ) );
		}
		$last = __( 'No KooraPress Core package was found.', 'koorapress' );
		$ok   = false;
		foreach ( koorapress_core_packages( $missing ? '' : $before ) as $package ) {
			$upgrader = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
			$result   = $upgrader->install( $package, array( 'overwrite_package' => ! $missing ) );
			wp_clean_plugins_cache();
			if ( true === $result && file_exists( WP_PLUGIN_DIR . '/' . KOORAPRESS_CORE_FILE ) ) {
				$ok = true;
				break;
			}
			$errors = $upgrader->skin->get_errors();
			if ( is_wp_error( $result ) ) {
				$last = $result->get_error_message();
			} elseif ( $errors->has_errors() ) {
				$last = $errors->get_error_message();
			}
		}
		if ( ! $ok ) {
			return new WP_Error( 'koorapress_core', $last );
		}
		$what = $missing ? 'installed' : 'updated';
	}
	if ( $loaded && ! is_plugin_active( KOORAPRESS_CORE_FILE ) ) {
		// Replaced while running: switch it back on without loading it a second time in this request.
		$list   = (array) get_option( 'active_plugins', array() );
		$list[] = KOORAPRESS_CORE_FILE;
		update_option( 'active_plugins', array_values( array_unique( $list ) ) );
	} elseif ( ! is_plugin_active( KOORAPRESS_CORE_FILE ) ) {
		$active = activate_plugin( KOORAPRESS_CORE_FILE );
		if ( is_wp_error( $active ) ) {
			return $active;
		}
	}
	delete_user_meta( get_current_user_id(), 'koorapress_core_later' );
	return $what;
}

/** Where to go once the plugin is active: the KooraPress dashboard (Core opens Demo content from there on an empty site). */
function koorapress_core_ready_url() {
	return admin_url( 'admin.php?page=koorapress&koorapress-core=ready' );
}

/* The button: install or update if needed, then activate, then open the KooraPress dashboard. */
add_action( 'admin_post_koorapress_install_core', function () {
	check_admin_referer( 'koorapress_install_core' );
	if ( ! koorapress_core_user_can() ) {
		wp_die( esc_html__( 'You are not allowed to install plugins on this site.', 'koorapress' ), '', array( 'response' => 403 ) );
	}
	$done = koorapress_core_install();
	if ( is_wp_error( $done ) ) {
		set_transient( 'koorapress_core_error_' . get_current_user_id(), $done->get_error_message(), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'themes.php' ) );
		exit;
	}
	set_transient( 'koorapress_core_auto_done_' . get_current_user_id(), $done, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( koorapress_core_ready_url() );
	exit;
} );

/* Theme activated: install, update and activate Core by itself on the next normal admin page load. */
add_action( 'after_switch_theme', function () {
	update_option( 'koorapress_core_auto', 1, false );
} );

add_action( 'admin_init', function () {
	// Theme updated (a new version uploaded or installed): check Core once more.
	$theme = (string) wp_get_theme( get_template() )->get( 'Version' );
	if ( get_option( 'koorapress_theme_version' ) !== $theme ) {
		update_option( 'koorapress_theme_version', $theme, false );
		update_option( 'koorapress_core_auto', 1, false );
	}
	if ( ! get_option( 'koorapress_core_auto' ) ) {
		return;
	}
	if ( ! koorapress_core_needs_work() ) {
		delete_option( 'koorapress_core_auto' );
		return;
	}
	global $pagenow;
	if ( wp_doing_ajax() || wp_doing_cron() || 'admin-post.php' === $pagenow || 'update.php' === $pagenow || ! koorapress_core_user_can() ) {
		return; // Wait for an admin's normal page load.
	}
	delete_option( 'koorapress_core_auto' ); // One try only; the popup covers the rest.
	if ( is_multisite() ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( ( 'missing' === koorapress_core_state() || koorapress_core_outdated() ) && 'direct' !== get_filesystem_method() ) {
		return; // WordPress would ask for FTP details: leave it to the popup.
	}
	$done = koorapress_core_install();
	if ( is_wp_error( $done ) ) {
		set_transient( 'koorapress_core_error_' . get_current_user_id(), $done->get_error_message(), 10 * MINUTE_IN_SECONDS );
		return;
	}
	set_transient( 'koorapress_core_auto_done_' . get_current_user_id(), $done, 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( koorapress_core_ready_url() );
	exit;
}, 1 );

/* Installed or updated: say so once (Core's Demo content screen says it already when it opens). */
add_action( 'admin_notices', function () {
	$key  = 'koorapress_core_auto_done_' . get_current_user_id();
	$what = get_transient( $key );
	if ( ! $what ) {
		return;
	}
	delete_transient( $key );
	if ( isset( $_GET['ka-welcome'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$text = 'updated' === $what
		/* translators: %s: version number */
		? sprintf( __( 'KooraPress Core was updated to version %s.', 'koorapress' ), koorapress_core_installed_version() )
		: __( 'KooraPress Core, the theme\'s companion plugin, was installed and activated for you.', 'koorapress' );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
} );

/* "Later": hide the popup for a day (the notice stays). */
add_action( 'wp_ajax_koorapress_core_later', function () {
	check_ajax_referer( 'koorapress_core_later' );
	update_user_meta( get_current_user_id(), 'koorapress_core_later', time() + DAY_IN_SECONDS );
	wp_send_json_success();
} );

/* Error from the last try, shown once. */
add_action( 'admin_notices', function () {
	$key = 'koorapress_core_error_' . get_current_user_id();
	$why = get_transient( $key );
	if ( ! $why ) {
		return;
	}
	delete_transient( $key );
	echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'KooraPress Core could not be installed:', 'koorapress' ) . '</strong> ' . esc_html( $why ) . ' '
		. sprintf(
			/* translators: 1: releases page link, 2: upload plugin link */
			esc_html__( 'Download it from %1$s and upload it in %2$s.', 'koorapress' ),
			'<a href="https://github.com/nidacademy/koorapress-theme/releases" target="_blank" rel="noopener">GitHub</a>',
			'<a href="' . esc_url( admin_url( 'plugin-install.php?tab=upload' ) ) . '">' . esc_html__( 'Plugins → Add Plugin → Upload Plugin', 'koorapress' ) . '</a>'
		) . '</p></div>';
} );

/* The popup. */
add_action( 'admin_footer', function () {
	$preview = isset( $_GET['koorapress-popup'] ) && current_user_can( 'activate_plugins' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin preview of the popup.
	if ( ! $preview && ( ! koorapress_core_needs_work() || ! koorapress_core_user_can() ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->id, array( 'update', 'plugin-install', 'update-core' ), true ) ) {
		return;
	}
	$later   = (int) get_user_meta( get_current_user_id(), 'koorapress_core_later', true );
	$fresh   = isset( $_GET['activated'] ) && $screen && 'themes' === $screen->id; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $later > time() && ! $fresh && ! $preview ) {
		return;
	}
	$installed = 'installed' === koorapress_core_state();
	$outdated  = koorapress_core_outdated();
	$button    = $outdated ? __( 'Update KooraPress Core', 'koorapress' ) : ( $installed ? __( 'Activate KooraPress Core', 'koorapress' ) : __( 'Install and activate KooraPress Core', 'koorapress' ) );
	$busy      = $outdated ? __( 'Updating… this takes a few seconds', 'koorapress' ) : ( $installed ? __( 'Activating…', 'koorapress' ) : __( 'Installing… this takes a few seconds', 'koorapress' ) );
	$icon      = get_template_directory_uri() . '/screenshot.png';
	?>
	<div class="kp-core-pop" role="dialog" aria-modal="true" aria-labelledby="kp-core-pop-title">
		<div class="kp-core-pop__box">
			<div class="kp-core-pop__art" style="background-image:url(<?php echo esc_url( $icon ); ?>)"></div>
			<div class="kp-core-pop__body">
				<p class="kp-core-pop__kicker"><?php echo esc_html( $outdated ? __( 'Update available', 'koorapress' ) : __( 'One more step', 'koorapress' ) ); ?></p>
				<h2 id="kp-core-pop-title"><?php echo esc_html( $outdated ? __( 'Update KooraPress Core', 'koorapress' ) : ( $installed ? __( 'Activate KooraPress Core', 'koorapress' ) : __( 'Install KooraPress Core', 'koorapress' ) ) ); ?></h2>
				<?php if ( $outdated ) : ?>
					<p><?php echo esc_html( sprintf( /* translators: 1: version on the site, 2: version in the theme */ __( 'This site has KooraPress Core %1$s. The KooraPress Theme comes with version %2$s, which it needs for its newest features.', 'koorapress' ), koorapress_core_installed_version(), koorapress_core_bundled_version() ) ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'The KooraPress Theme needs its free companion plugin, KooraPress Core. It adds the header and footer, live scores, leagues, teams, ready designs and the KooraPress dashboard.', 'koorapress' ); ?></p>
				<?php endif; ?>
				<ul>
					<li><?php esc_html_e( 'Free, by Nid Academy', 'koorapress' ); ?></li>
					<li><?php echo esc_html( $outdated ? __( 'One click: your settings and content stay', 'koorapress' ) : __( 'One click: installed and activated for you', 'koorapress' ) ); ?></li>
				</ul>
				<div class="kp-core-pop__actions">
					<a class="button button-primary button-hero kp-core-pop__go" href="<?php echo esc_url( koorapress_core_action_url() ); ?>" data-busy="<?php echo esc_attr( $busy ); ?>"><?php echo esc_html( $button ); ?></a>
					<button type="button" class="button-link kp-core-pop__later"><?php esc_html_e( 'Remind me later', 'koorapress' ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<style>
	.kp-core-pop{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,38,.55);backdrop-filter:blur(2px)}
	.kp-core-pop__box{display:flex;width:min(720px,100%);overflow:hidden;border-radius:16px;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.25)}
	.kp-core-pop__art{flex:0 0 240px;background:#f4f6fb center/88% auto no-repeat;border-right:1px solid #eef0f4}
	.kp-core-pop__body{padding:28px 30px}
	.kp-core-pop__kicker{margin:0 0 4px;color:#f7a400;font-weight:700;font-size:12px;letter-spacing:.08em;text-transform:uppercase}
	.kp-core-pop h2{margin:0 0 10px;color:#1b3a7a;font-size:24px;line-height:1.25}
	.kp-core-pop p{margin:0 0 12px;color:#3c434a;font-size:14px;line-height:1.6}
	.kp-core-pop ul{margin:0 0 20px;padding:0;list-style:none}
	.kp-core-pop li{position:relative;margin:0 0 6px;padding-left:22px;color:#3c434a}
	.kp-core-pop li::before{content:"\f147";position:absolute;left:0;top:-1px;font:20px/1 dashicons;color:#1f9d55}
	.kp-core-pop__actions{display:flex;flex-wrap:wrap;align-items:center;gap:14px}
	.kp-core-pop .button-primary{background:#1b3a7a;border-color:#1b3a7a}
	.kp-core-pop .button-primary:hover,.kp-core-pop .button-primary:focus{background:#14306a;border-color:#14306a}
	.kp-core-pop .is-busy{pointer-events:none;opacity:.75}
	@media (max-width:640px){.kp-core-pop__art{display:none}}
	</style>
	<script>
	( function () {
		var pop = document.querySelector( '.kp-core-pop' );
		if ( ! pop ) { return; }
		var go = pop.querySelector( '.kp-core-pop__go' );
		go.addEventListener( 'click', function () { go.classList.add( 'is-busy' ); go.textContent = go.getAttribute( 'data-busy' ); } );
		pop.querySelector( '.kp-core-pop__later' ).addEventListener( 'click', function () {
			pop.remove();
			var body = new URLSearchParams( { action: 'koorapress_core_later', _ajax_nonce: <?php echo wp_json_encode( wp_create_nonce( 'koorapress_core_later' ) ); ?> } );
			fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } );
		} );
		go.focus();
	} )();
	</script>
	<?php
} );
