<?php
/**
 * KooraPress → Demo content: one button that imports the demo (includes/demo-import.php)
 * on a new, empty site. Each step runs in its own request (the host stops requests after
 * ~120 s); the photos step repeats until every photo is in.
 */
defined( 'ABSPATH' ) || exit;

const KA_DEMO_PAGE = 'ka-demo';

/** Labels of the import steps, in order. */
function ka_demo_step_labels() {
	return array(
		'media'    => 'Logo and icon',
		'terms'    => 'Categories and countries',
		'content'  => 'Leagues, teams and posts',
		'photos'   => 'Post photos from Pexels',
		'pages'    => 'Pages and home page',
		'menus'    => 'Menus',
		'plugins'  => 'Plugins from WordPress.org',
		'settings' => 'Look, language and settings',
	);
}

/**
 * Content that makes a site "not empty": published posts other than WordPress's sample
 * post, and any competition or team. Returns counts; all zero = safe to import.
 */
function ka_demo_site_content() {
	global $wpdb;
	$posts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','future','draft','private') AND post_name <> 'hello-world'" );
	$comps = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('ka_competition','ka_team') AND post_status <> 'trash' AND post_status <> 'auto-draft'" );
	return array( 'posts' => $posts, 'leagues' => $comps );
}

/** idle (empty site), running (an import was started here), done, or busy (site has content). */
function ka_demo_state() {
	if ( get_option( 'ka_demo_done' ) ) {
		return 'done';
	}
	if ( get_option( 'ka_demo_running' ) ) {
		return 'running';
	}
	$c = ka_demo_site_content();
	return ( $c['posts'] || $c['leagues'] ) ? 'busy' : 'idle';
}

add_action( 'admin_menu', function () {
	add_submenu_page( KA_DASH_SLUG, 'Demo content · KooraPress', 'Demo content', 'manage_options', KA_DEMO_PAGE, 'ka_demo_page' );
}, 20 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( KA_DASH_SLUG . '_page_' . KA_DEMO_PAGE !== $hook ) {
		return;
	}
	wp_enqueue_style( 'ka-dash', KA_URL . 'assets/kora-dash.css', array(), KA_VERSION );
	wp_enqueue_script( 'ka-demo', KA_URL . 'assets/demo-admin.js', array(), KA_VERSION, true );
	wp_localize_script( 'ka-demo', 'KA_DEMO', array(
		'rest'   => esc_url_raw( rest_url( 'ka/v1/demo' ) ),
		'remove' => esc_url_raw( rest_url( 'ka/v1/demo-remove' ) ),
		'nonce'  => wp_create_nonce( 'wp_rest' ),
		'steps'  => ka_demo_step_labels(),
		'total'  => count( (array) ( ka_demo_load() ? ka_demo_data()['posts'] : array() ) ),
	) );
} );

/** Loads the importer (it is only needed here). */
function ka_demo_load() {
	require_once KA_DIR . 'includes/demo-import.php';
	return is_array( ka_demo_data() );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ka/v1', '/demo', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$step  = sanitize_key( (string) $r->get_param( 'step' ) );
			$state = ka_demo_state();
			if ( ! ka_demo_load() ) {
				return new WP_Error( 'ka_demo', 'The demo files are missing from the KooraPress Core plugin.', array( 'status' => 500 ) );
			}
			if ( ! isset( ka_demo_step_labels()[ $step ] ) ) {
				return new WP_Error( 'ka_demo', 'Unknown step.', array( 'status' => 400 ) );
			}
			if ( 'done' === $state ) {
				return new WP_Error( 'ka_demo', 'The demo is already imported.', array( 'status' => 409 ) );
			}
			if ( 'busy' === $state ) {
				return new WP_Error( 'ka_demo', 'This site already has content, so the demo was not imported.', array( 'status' => 409 ) );
			}
			if ( 'idle' === $state ) {
				if ( 'media' !== $step ) {
					return new WP_Error( 'ka_demo', 'Start from the first step.', array( 'status' => 409 ) );
				}
				update_option( 'ka_demo_running', time(), false );
			}
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 110 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			if ( 'pages' === $step ) {
				// WordPress's own "Sample Page" goes to the Trash (it can be restored).
				$sample = get_page_by_path( 'sample-page' );
				if ( $sample ) {
					wp_trash_post( $sample->ID );
				}
			}
			$res = ka_demo_import( $step );
			if ( is_wp_error( $res ) ) {
				return new WP_Error( 'ka_demo', $res->get_error_message(), array( 'status' => 500 ) );
			}
			if ( 'settings' === $step ) {
				delete_option( 'ka_demo_running' );
				update_option( 'ka_demo_done', time(), false );
				do_action( 'litespeed_purge_all' );
			}
			return array( 'step' => $step, 'result' => $res );
		},
	) );
	register_rest_route( 'ka/v1', '/demo-remove', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'callback'            => function () {
			if ( ! ka_demo_load() ) {
				return new WP_Error( 'ka_demo', 'The demo files are missing from the KooraPress Core plugin.', array( 'status' => 500 ) );
			}
			if ( ! ka_demo_has_items() ) {
				return new WP_Error( 'ka_demo', 'There is no demo content to remove.', array( 'status' => 409 ) );
			}
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 110 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			$res = ka_demo_remove();
			do_action( 'litespeed_purge_all' );
			return array( 'result' => $res );
		},
	) );
} );

/*
 * Welcome: right after KooraPress Core is activated (by hand or by the theme), open Demo content
 * once, but only on an empty site and only on a normal admin page load of a single activation.
 */
add_action( 'admin_init', function () {
	if ( ! get_option( 'ka_welcome_redirect' ) ) {
		return;
	}
	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! current_user_can( 'manage_options' ) ) {
		return; // Wait for an admin's normal page load.
	}
	delete_option( 'ka_welcome_redirect' );
	global $pagenow;
	if ( isset( $_GET['activate-multi'] ) || 'admin-post.php' === $pagenow || is_network_admin() || 'idle' !== ka_demo_state() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=' . KA_DEMO_PAGE . '&ka-welcome=1' ) );
	exit;
} );

function ka_demo_page() {
	$state   = ka_demo_state();
	$c       = ka_demo_site_content();
	$welcome = isset( $_GET['ka-welcome'] ) || isset( $_GET['koorapress-core'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap kd kd-plain kd-demo">
		<?php ka_dash_topbar( 'demo', 'Demo content', 'Fill a new site with sample news, leagues, teams and pages.' ); ?>
		<?php if ( $welcome ) : ?>
			<div class="notice notice-success inline kd-demo__welcome"><p><strong>KooraPress Core is installed and active.</strong> Start with the demo content, or skip it and add your own.</p></div>
		<?php endif; ?>
		<div class="kd-card">
			<h2>Import the demo</h2>
			<?php if ( 'done' === $state ) : ?>
				<p class="kd-demo__lead">The demo is imported. Edit or delete the sample posts like any other post.</p>
				<div class="kd-actions"><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">View the site</a><a class="button" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">Posts</a></div>
			<?php elseif ( 'busy' === $state ) : ?>
				<p class="kd-demo__lead">This site already has content, so the demo can't be imported here. It only runs on a new site, so nothing of yours is overwritten.</p>
				<p class="kd-note"><?php echo esc_html( sprintf( 'Found: %d posts, %d leagues and teams.', $c['posts'], $c['leagues'] ) ); ?></p>
			<?php else : ?>
				<p class="kd-demo__lead">Adds 36 sample football news posts with photos, 20 leagues, 12 teams, the home page, match and table pages, and the menus. It installs ProScores for live scores (and LiteSpeed Cache on LiteSpeed servers), and sets the demo's look, logo, site icon, Arabic language, Casablanca time zone (unless you already chose one) and link format. Your site title is kept.</p>
				<ul class="kd-demo__steps" id="kd-demo-steps">
					<?php foreach ( ka_demo_step_labels() as $key => $label ) : ?>
						<li data-step="<?php echo esc_attr( $key ); ?>"><span class="kd-demo__dot" aria-hidden="true"></span><span class="kd-demo__label"><?php echo esc_html( $label ); ?></span><span class="kd-demo__info"></span></li>
					<?php endforeach; ?>
				</ul>
				<div class="kd-demo__bar" hidden><span id="kd-demo-fill"></span></div>
				<p class="kd-error" id="kd-demo-error" role="alert" hidden></p>
				<div class="kd-actions">
					<button type="button" class="button button-primary" id="kd-demo-run"><?php echo 'running' === $state ? 'Continue the import' : 'Import demo content'; ?></button>
					<a class="button" id="kd-demo-view" href="<?php echo esc_url( home_url( '/' ) ); ?>" hidden>View the site</a>
					<?php if ( 'idle' === $state ) : ?>
						<a class="kd-demo__skip" id="kd-demo-skip" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ka_demo_skip' ), 'ka_demo_skip' ) ); ?>">Skip, I'll add my own content</a>
					<?php endif; ?>
				</div>
				<p class="kd-note" id="kd-demo-note">Takes 1–3 minutes. Keep this page open. Photos come from Pexels and are downloaded by your site.</p>
			<?php endif; ?>
		</div>
		<?php
		$items = ( 'idle' !== $state && ka_demo_load() ) ? ka_demo_items() : array();
		if ( $items && array_filter( $items ) ) :
			?>
			<div class="kd-card kd-demo__remove">
				<h2>Remove demo content</h2>
				<p class="kd-demo__lead">Deletes the sample content for good: <?php echo esc_html( sprintf( '%d posts, %d pages, %d leagues and teams, %d menus and %d photos and logos', count( $items['post'] ), count( $items['page'] ), count( $items['league'] ), count( $items['menu'] ), count( $items['media'] ) ) ); ?>, plus the categories and countries left empty.</p>
				<p class="kd-note">Anything you edited after the import is kept, and so is your own content. The look, site settings and plugins stay as they are.</p>
				<p class="kd-error" id="kd-demo-remove-error" role="alert" hidden></p>
				<p class="kd-demo__done" id="kd-demo-remove-done" role="status" hidden></p>
				<div class="kd-actions">
					<button type="button" class="button kd-demo__danger" id="kd-demo-remove">Remove demo content</button>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/** Hides the dashboard's demo notice for this user (Skip link or the notice's close button). */
function ka_demo_hide_notice() {
	update_user_meta( get_current_user_id(), 'ka_demo_notice_hidden', 1 );
}

add_action( 'admin_post_ka_demo_skip', function () {
	check_admin_referer( 'ka_demo_skip' );
	ka_demo_hide_notice();
	wp_safe_redirect( admin_url( 'admin.php?page=' . KA_DASH_SLUG ) );
	exit;
} );

add_action( 'wp_ajax_ka_demo_hide_notice', function () {
	check_ajax_referer( 'ka_demo_hide_notice' );
	ka_demo_hide_notice();
	wp_send_json_success();
} );

// On a new, empty site, point admins to the import from the WordPress dashboard (closable).
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id || ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), 'ka_demo_notice_hidden', true ) || 'idle' !== ka_demo_state() ) {
		return;
	}
	printf(
		'<div class="notice notice-info is-dismissible" id="ka-demo-notice"><p>%s <a href="%s">%s</a></p></div>',
		esc_html__( 'Your site is empty. Fill it with KooraPress sample news, leagues and pages in one click.', 'koorapress-core' ),
		esc_url( admin_url( 'admin.php?page=' . KA_DEMO_PAGE ) ),
		esc_html__( 'Import demo content', 'koorapress-core' )
	);
	?>
	<script>
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( '#ka-demo-notice .notice-dismiss' ) ) { return; }
		fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( { action: 'ka_demo_hide_notice', _ajax_nonce: <?php echo wp_json_encode( wp_create_nonce( 'ka_demo_hide_notice' ) ); ?> } ) } );
	} );
	</script>
	<?php
} );
