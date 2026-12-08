<?php
/**
 * ProScores league links, found from the free widget itself.
 *
 * The widget only shows a league's ID while that league has matches in yesterday's,
 * today's or tomorrow's list. When a logged-in editor views a page with scores, the
 * browser reports the leagues it sees; competitions without a league link get one when
 * a matching league appears. Competitions → League links shows the status and lets you
 * pick a league by hand.
 */
defined( 'ABSPATH' ) || exit;

/** Competition title => pattern for "Country | League" as the widget names it (English). */
function ka_ps_league_rules() {
	return array(
		'دوري روشن السعودي'           => '/^saudi arabia \| (saudi )?pro(fessional)? league$/i',
		'دوري أبطال إفريقيا'          => '/caf champions league/i',
		'الدوري الأوروبي'             => '/^europe \| (uefa )?europa league$/i',
		'الدوري المغربي الممتاز'      => '/^morocco \| (botola( pro)?( 1)?|premier league|pro league)$/i',
		'كأس العالم'                  => '/^(world|international|fifa) \| (fifa )?world cup$/i',
		'كأس العالم للأندية'          => '/club world cup/i',
		'تصفيات كأس العالم - إفريقيا' => '/world cup.*qualif.*(caf|africa)|(caf|africa).*world cup.*qualif/i',
		'تصفيات كأس العالم - آسيا'    => '/world cup.*qualif.*(afc|asia)|(afc|asia).*world cup.*qualif/i',
		'كأس آسيا'                    => '/^(asia|international) \| (afc )?asian cup$/i',
		'كأس أمم إفريقيا'             => '/^(africa|international) \| (africa cup of nations|african nations championship|africa nations cup)$/i',
		'كوبا أمريكا'                 => '/copa am[eé]rica/i',
		'بطولة أمم أوروبا'            => '/^europe \| (uefa )?(euro|european championship)( \d{4})?$/i',
	);
}

/** Countries whose leagues and matches the site never shows (owner's choice). English names, as the widget writes them. */
function ka_ps_hidden_countries() {
	return (array) apply_filters( 'ka_ps_hidden_countries', array( 'Israel' ) );
}

function ka_ps_is_hidden_country( $country ) {
	return in_array( strtolower( trim( (string) $country ) ), array_map( 'strtolower', ka_ps_hidden_countries() ), true );
}

function ka_ps_seen() {
	$seen = get_option( 'ka_ps_seen', array() );
	$seen = is_array( $seen ) ? $seen : array();
	return array_filter( $seen, fn( $l ) => ! ka_ps_is_hidden_country( $l['c'] ?? '' ) );
}

/** League numbers of hidden countries the widget has shown (learned before they were hidden, or kept for hiding). */
function ka_ps_hidden_leagues() {
	$ids = get_option( 'ka_ps_hidden_leagues', array() );
	return array_values( array_map( 'absint', is_array( $ids ) ? $ids : array() ) );
}

/** League numbers of the site's own competitions (published, with a league link): "my leagues". */
function ka_ps_my_leagues() {
	$ids = array();
	foreach ( get_posts( array( 'post_type' => 'ka_competition', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) as $cid ) {
		if ( preg_match( '#/a/(\d+)/#', (string) get_post_meta( $cid, 'ka_ps_path', true ), $m ) ) {
			$ids[] = (int) $m[1];
		}
	}
	return array_values( array_unique( $ids ) );
}

function ka_ps_path_for( $id, $name ) {
	$slug = sanitize_title( $name );
	$slug = preg_replace( '/[^a-z0-9-]/', '', $slug );
	return '/a/' . (int) $id . '/league/' . ( $slug ? $slug : 'league' ) . '/';
}

/** Give competitions without a league link the matching league, if it has been seen. */
function ka_ps_apply_seen() {
	$seen  = ka_ps_seen();
	$rules = ka_ps_league_rules();
	$done  = array();
	foreach ( get_posts( array( 'post_type' => 'ka_competition', 'numberposts' => -1, 'post_status' => 'publish' ) ) as $comp ) {
		if ( get_post_meta( $comp->ID, 'ka_ps_path', true ) || empty( $rules[ $comp->post_title ] ) ) {
			continue;
		}
		foreach ( $seen as $id => $l ) {
			if ( preg_match( $rules[ $comp->post_title ], $l['c'] . ' | ' . $l['n'] ) ) {
				update_post_meta( $comp->ID, 'ka_ps_path', ka_ps_path_for( $id, $l['n'] ) );
				update_post_meta( $comp->ID, 'ka_ps_auto', current_time( 'mysql' ) );
				$done[] = $comp->post_title;
				break;
			}
		}
	}
	return $done;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ka/v1', '/ps-seen', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$seen = ka_ps_seen();
			$new  = 0;
			foreach ( array_slice( (array) $req->get_param( 'leagues' ), 0, 300 ) as $l ) {
				$id = isset( $l['id'] ) ? absint( $l['id'] ) : 0;
				$n  = isset( $l['n'] ) ? sanitize_text_field( wp_unslash( $l['n'] ) ) : '';
				$c  = isset( $l['c'] ) ? sanitize_text_field( wp_unslash( $l['c'] ) ) : '';
				if ( ! $id || '' === $n || $id > 999999 ) {
					continue;
				}
				if ( ka_ps_is_hidden_country( $c ) ) {
					$hidden = ka_ps_hidden_leagues();
					if ( ! in_array( $id, $hidden, true ) ) {
						$hidden[] = $id;
						update_option( 'ka_ps_hidden_leagues', array_slice( $hidden, -200 ), false );
					}
					continue;
				}
				if ( ! isset( $seen[ $id ] ) ) {
					$new++;
				}
				$f = isset( $l['f'] ) ? absint( $l['f'] ) : 0;
				if ( ! $f && ! empty( $seen[ $id ]['f'] ) ) {
					$f = (int) $seen[ $id ]['f'];
				}
				$seen[ $id ] = array( 'c' => mb_substr( $c, 0, 60 ), 'n' => mb_substr( $n, 0, 80 ), 'f' => $f > 99999 ? 0 : $f, 't' => time() );
			}
			if ( count( $seen ) > 1500 ) {
				uasort( $seen, fn( $a, $b ) => $b['t'] <=> $a['t'] );
				$seen = array_slice( $seen, 0, 1500, true );
			}
			update_option( 'ka_ps_seen', $seen, false );
			/* Crest numbers seen in league tables: English team name => number. */
			$crests = ka_ps_crests_seen();
			$added  = 0;
			foreach ( array_slice( (array) $req->get_param( 'crests' ), 0, 600 ) as $c ) {
				$n  = isset( $c['n'] ) ? mb_substr( sanitize_text_field( wp_unslash( $c['n'] ) ), 0, 80 ) : '';
				$id = isset( $c['id'] ) ? absint( $c['id'] ) : 0;
				if ( '' === $n || ! $id || $id > 9999999 || false !== strpos( $n, '|' ) ) {
					continue;
				}
				if ( ! isset( $crests[ $n ] ) || (int) $crests[ $n ] !== $id ) {
					$added++;
				}
				$crests[ $n ] = $id;
			}
			if ( $added ) {
				update_option( 'ka_ps_crests', array_slice( $crests, -5000, null, true ), false );
			}

			/* Leagues whose teams still have no crest: queued for the hidden tables page. */
			$want = get_option( 'ka_ps_crest_want', array() );
			$want = is_array( $want ) ? $want : array();
			foreach ( array_slice( (array) $req->get_param( 'want' ), 0, 100 ) as $lid ) {
				$lid = absint( $lid );
				if ( $lid && $lid < 999999 && ! isset( $want[ $lid ] ) && ! in_array( $lid, ka_ps_hidden_leagues(), true ) ) {
					$want[ $lid ] = 0; // 0 = not loaded yet, otherwise when it was loaded.
				}
			}
			update_option( 'ka_ps_crest_want', array_slice( $want, -400, null, true ), false );

			return array( 'new' => $new, 'linked' => ka_ps_apply_seen(), 'crests' => $added, 'pending' => count( ka_ps_crest_queue() ) );
		},
	) );
} );

/** Crest numbers learned from league tables: English team name => number. */
function ka_ps_crests_seen() {
	$c = get_option( 'ka_ps_crests', array() );
	return is_array( $c ) ? $c : array();
}

/** Leagues to load on the hidden tables page: not tried yet, or tried over 3 days ago. */
function ka_ps_crest_queue() {
	$want = get_option( 'ka_ps_crest_want', array() );
	$out  = array();
	foreach ( is_array( $want ) ? $want : array() as $lid => $t ) {
		if ( ! $t || $t < time() - 3 * DAY_IN_SECONDS ) {
			$out[] = (int) $lid;
		}
	}
	return $out;
}

/* Editors' browsers report leagues and crests (nonce for the REST request above). */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		wp_add_inline_script( 'ka-front', 'window.KA_PS_LEARN=' . wp_json_encode( array(
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'crestUrl' => add_query_arg( 'ka_crests', 1, home_url( '/' ) ),
		) ) . ';', 'before' );
	}
}, 20 );

/*
 * Hidden tables page for editors (?ka_crests=1): shows the league tables of up to 12 queued
 * leagues with the free widget, so the browser can read the crest numbers. Not indexed.
 */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['ka_crests'] ) || ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) || ! shortcode_exists( 'prostandings' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$queue = array_slice( ka_ps_crest_queue(), 0, 12 );
	$want  = get_option( 'ka_ps_crest_want', array() );
	foreach ( $queue as $lid ) {
		$want[ $lid ] = time();
	}
	update_option( 'ka_ps_crest_want', $want, false );
	if ( function_exists( 'ka_ps_mark_used' ) ) {
		ka_ps_mark_used();
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="robots" content="noindex,nofollow"><?php wp_head(); ?></head>
<body><div class="ka-ps-table">
	<?php
	foreach ( $queue as $lid ) {
		echo do_shortcode( '[prostandings path="/a/' . (int) $lid . '/league/league/standings" compact="1" logos="1" legends="0"]' );
	}
	?>
</div><?php wp_footer(); ?></body></html>
	<?php
	exit;
} );

/* Admin page: Competitions → League links. */
add_action( 'admin_menu', function () {
	add_submenu_page( KA_DASH_SLUG, 'League links', 'League links', 'edit_posts', 'ka-ps-leagues', 'ka_ps_leagues_page' );
} );

add_action( 'admin_post_ka_ps_league', function () {
	check_admin_referer( 'ka_ps_league' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Not allowed.' );
	}
	$seen = ka_ps_seen();
	foreach ( (array) ( $_POST['league'] ?? array() ) as $cid => $lid ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$cid = absint( $cid );
		$lid = absint( $lid );
		if ( ! $cid || 'ka_competition' !== get_post_type( $cid ) || ! $lid || empty( $seen[ $lid ] ) ) {
			continue;
		}
		update_post_meta( $cid, 'ka_ps_path', ka_ps_path_for( $lid, $seen[ $lid ]['n'] ) );
		delete_post_meta( $cid, 'ka_ps_auto' );
	}
	wp_safe_redirect( add_query_arg( 'updated', 1, admin_url( 'admin.php?page=ka-ps-leagues' ) ) );
	exit;
} );

function ka_ps_leagues_page() {
	$seen = ka_ps_seen();
	uasort( $seen, fn( $a, $b ) => strcmp( $a['c'] . $a['n'], $b['c'] . $b['n'] ) );
	$comps   = get_posts( array( 'post_type' => 'ka_competition', 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
	$missing = 0;
	?>
	<div class="wrap kd kd-plain">
		<?php ka_dash_topbar( 'links', 'League links', 'Which scores-widget league each competition page shows.' ); ?>
		<p class="kd-info" style="max-width:none"><span class="dashicons dashicons-info-outline"></span>Each competition page shows its fixtures and table from the free ProScores widget, using a league link. The widget only reveals a league while it has matches yesterday, today or tomorrow. While you are logged in, every page with scores you open reports the leagues it shows, and competitions without a link get one automatically when their league appears. You can also pick a league below.</p>
		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p>League links saved.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ka_ps_league">
			<?php wp_nonce_field( 'ka_ps_league' ); ?>
			<table class="widefat striped kd-table">
				<thead><tr><th>Competition</th><th>Status</th><th>League link</th><th>Pick a league seen by the widget</th></tr></thead>
				<tbody>
				<?php
				foreach ( $comps as $c ) :
					$path = get_post_meta( $c->ID, 'ka_ps_path', true );
					$auto = get_post_meta( $c->ID, 'ka_ps_auto', true );
					if ( ! $path ) {
						$missing++;
					}
					?>
					<tr>
						<td><a href="<?php echo esc_url( get_permalink( $c ) ); ?>" target="_blank"><?php echo esc_html( $c->post_title ); ?></a></td>
						<td><?php echo $path ? ( $auto ? '✅ Linked automatically' : '✅ Linked' ) : '⏳ Waiting for its league to play'; ?></td>
						<td><code><?php echo esc_html( $path ? $path : '—' ); ?></code></td>
						<td>
							<select name="league[<?php echo (int) $c->ID; ?>]" style="max-width:340px">
								<option value="">— keep —</option>
								<?php foreach ( $seen as $id => $l ) : ?>
									<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $l['c'] . ' | ' . $l['n'] . ' (#' . $id . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><?php echo (int) $missing; ?> competitions are waiting for a link. <?php echo (int) count( $seen ); ?> leagues seen so far.</p>
			<?php submit_button( 'Save league links' ); ?>
		</form>
	</div>
	<?php
}
