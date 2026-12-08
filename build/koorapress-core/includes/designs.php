<?php
/**
 * Ready designs: Customizer → Ready designs (top of the list).
 *
 * A design fills in the colour settings of the other Customizer sections (so everything can still be
 * adjusted afterwards) and stores its name in ka_design. The name goes on <html data-ka-design="…">,
 * and assets/designs.css adds the font and the details the colour settings can't do.
 * Posts, menus, leagues, ads, the logo and the header and footer layouts are not changed.
 * Like any Customizer change, nothing is live until Publish.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The designs. 'set' = Customizer setting id (without the ka_cz_ prefix) => value; '' means the default.
 * 'look' = colours for the small picture on the card: header, page, card, brand, text, footer.
 */
function ka_designs() {
	return array(
		'premium' => array(
			'name' => 'Premium',
			'desc' => 'The theme\'s default. League-hub layout: a big main story with the top competitions beside it, a title bar over each league with six stories, and the most-read box beside every section. Purple.',
			'font' => 'Tajawal',
			'look' => array( '#ffffff', '#f3f2f7', '#ffffff', '#5b2a9c', '#1b1230', '#1b0f33' ),
			'set'  => array( 'lay_hero' => 'classic', 'lay_leagues' => 'list', 'lay_news' => 'grid', 'lay_side' => 'left', 'lay_archive' => 'grid', 'look' => 'premium', 'font' => 'tajawal', 'logo' => 'normal', 'c_on_brand' => '#ffffff', 'c_brand' => '#5b2a9c', 'c_live' => '#e11d48', 'c_text' => '#1b1230', 'c_page' => '#f3f2f7', 'c_card' => '#ffffff', 'c_radius' => 8, 'header_bg' => '#ffffff', 'header_text' => '#1b1230', 'foot_bg' => '#1b0f33', 'foot_text' => '#d8d0ea', 'art_link' => '#5b2a9c', 'cols' => 'auto', 'header_shrink' => 'on', 'home_ticker' => 1, 'lt_carousel' => 0, 'n_card_bw' => 'none', 'pg_style' => 'unboxed', 'pg_top' => 84, 'pg_bot' => 120 ),
		),
		'portal'  => array(
			'name' => 'Sports Portal',
			'desc' => 'News-portal layout: day tabs and a match strip with the league above each match, four stories per row with the category on the photo, numbered most-read list. Blue, black labels.',
			'font' => 'Noto Kufi Arabic',
			'look' => array( '#ffffff', '#f2f2f2', '#ffffff', '#0c78c2', '#111111', '#111111' ),
			'set'  => array( 'lay_hero' => 'classic', 'lay_leagues' => 'list', 'lay_news' => 'grid', 'lay_side' => 'below', 'lay_archive' => 'grid', 'look' => 'portal', 'font' => 'kufi', 'logo' => 'normal', 'c_on_brand' => '#ffffff', 'c_brand' => '#0c78c2', 'c_live' => '#d32f2f', 'c_text' => '#111111', 'c_page' => '#f2f2f2', 'c_card' => '#ffffff', 'c_radius' => 6, 'header_bg' => '#ffffff', 'header_text' => '#111111', 'foot_bg' => '#111111', 'foot_text' => '#d6d6d6', 'art_link' => '#0c78c2', 'cols' => '4' ),
		),
		'classic' => array(
			'name' => 'Classic',
			'desc' => 'The original layout: main story with two beside it, news grid with a sidebar on the left. Yellow accent.',
			'font' => 'IBM Plex Sans Arabic',
			'look' => array( '#ffffff', '#f5f5f5', '#ffffff', '#e7c023', '#1a1a1a', '#ffffff' ),
			'set'  => array( 'lay_hero' => 'classic', 'lay_leagues' => 'list', 'lay_news' => 'grid', 'lay_side' => 'left', 'lay_archive' => 'list', 'look' => 'classic', 'font' => 'plex', 'logo' => 'normal', 'c_on_brand' => '#000000', 'c_brand' => '#e7c023', 'c_live' => '#c2292b', 'c_text' => '#1a1a1a', 'c_page' => '#f5f5f5', 'c_card' => '#ffffff', 'c_radius' => 16, 'header_bg' => '', 'header_text' => '', 'foot_bg' => '', 'foot_text' => '', 'art_link' => '', 'cols' => 'auto' ),
		),
		'night'   => array(
			'name' => 'Stadium Night',
			'desc' => 'Cinema layout: full-width main story, stories two per row, league chips. Dark, headlines on photos.',
			'font' => 'IBM Plex Sans Arabic',
			'look' => array( '#0b0f14', '#0d1117', '#161b22', '#e7c023', '#e6edf3', '#0b0f14' ),
			'set'  => array( 'lay_hero' => 'wide', 'lay_leagues' => 'chips', 'lay_news' => 'feature', 'lay_side' => 'left', 'lay_archive' => 'grid', 'look' => 'night', 'font' => 'plex', 'logo' => 'white', 'c_on_brand' => '#000000', 'c_brand' => '#e7c023', 'c_live' => '#ff4d4f', 'c_text' => '#e6edf3', 'c_page' => '#0d1117', 'c_card' => '#161b22', 'c_radius' => 14, 'header_bg' => '#0b0f14', 'header_text' => '#e6edf3', 'foot_bg' => '#0b0f14', 'foot_text' => '#a6b0bd', 'art_link' => '#f0cf4a', 'cols' => 'auto' ),
		),
		'pitch'   => array(
			'name' => 'Pitch Green',
			'desc' => 'Sidebar-first layout: leagues and sidebar on the right, news on the left. Green, scoreboard scores.',
			'font' => 'Cairo',
			'look' => array( '#0b6e3a', '#f1f6f2', '#ffffff', '#a3e635', '#12261a', '#0a3d22' ),
			'set'  => array( 'lay_hero' => 'classic', 'lay_leagues' => 'list', 'lay_news' => 'grid', 'lay_side' => 'right', 'lay_archive' => 'list', 'look' => 'pitch', 'font' => 'cairo', 'logo' => 'white', 'c_on_brand' => '#000000', 'c_brand' => '#a3e635', 'c_live' => '#dc2626', 'c_text' => '#12261a', 'c_page' => '#f1f6f2', 'c_card' => '#ffffff', 'c_radius' => 12, 'header_bg' => '#0b6e3a', 'header_text' => '#ffffff', 'foot_bg' => '#0a3d22', 'foot_text' => '#d1fae5', 'art_link' => '#0b6e3a', 'cols' => 'auto' ),
		),
		'daily'   => array(
			'name' => 'Sports Daily',
			'desc' => 'Newspaper layout: split front-page story, news as lists with photo beside the headline. Red, no boxes.',
			'font' => 'Cairo',
			'look' => array( '#ffffff', '#ffffff', '#ffffff', '#c8102e', '#111111', '#f4f4f4' ),
			'set'  => array( 'lay_hero' => 'split', 'lay_leagues' => 'tiles', 'lay_news' => 'list', 'lay_side' => 'left', 'lay_archive' => 'list', 'look' => 'daily', 'font' => 'cairo', 'logo' => 'normal', 'c_on_brand' => '#ffffff', 'c_brand' => '#c8102e', 'c_live' => '#c8102e', 'c_text' => '#111111', 'c_page' => '#ffffff', 'c_card' => '#ffffff', 'c_radius' => 2, 'header_bg' => '#ffffff', 'header_text' => '#111111', 'foot_bg' => '#f4f4f4', 'foot_text' => '#111111', 'art_link' => '#c8102e', 'cols' => 'auto' ),
		),
		'clean'   => array(
			'name' => 'Clean Light',
			'desc' => 'Magazine layout: no sidebar beside the news, wide card grids, boxes lined up underneath. Blue, airy.',
			'font' => 'Tajawal',
			'look' => array( '#ffffff', '#eef1f5', '#ffffff', '#1d4ed8', '#0f172a', '#ffffff' ),
			'set'  => array( 'lay_hero' => 'half', 'lay_leagues' => 'tiles', 'lay_news' => 'grid', 'lay_side' => 'below', 'lay_archive' => 'grid', 'look' => 'clean', 'font' => 'tajawal', 'logo' => 'normal', 'c_on_brand' => '#ffffff', 'c_brand' => '#1d4ed8', 'c_live' => '#e11d48', 'c_text' => '#0f172a', 'c_page' => '#eef1f5', 'c_card' => '#ffffff', 'c_radius' => 20, 'header_bg' => '#ffffff', 'header_text' => '#0f172a', 'foot_bg' => '#ffffff', 'foot_text' => '#334155', 'art_link' => '#1d4ed8', 'cols' => '4' ),
		),
	);
}

/**
 * New sites start with the Premium design exactly as on the KooraPress demo site (owner's choice 2026-12-07,
 * updated to the live look 2026-12-08; was Sports Portal from 2026-12-03).
 * Runs once, and only on a site with no KooraPress look settings saved yet, so existing sites keep theirs.
 */
function ka_seed_default_look() {
	if ( get_option( 'ka_look_seeded' ) ) {
		return;
	}
	global $wpdb;
	$fresh = false === get_option( 'ka_design' ) && ! $wpdb->get_var( "SELECT option_id FROM {$wpdb->options} WHERE option_name LIKE 'ka\\_cz\\_%' LIMIT 1" );
	$fresh = (bool) apply_filters( 'ka_seed_fresh', $fresh );
	update_option( 'ka_look_seeded', $fresh ? 'premium' : 'kept', false );
	if ( ! $fresh ) {
		return;
	}
	update_option( 'ka_design', 'premium' );
	// The Premium set (it already holds the demo site's look: slimmer header, news ticker, no crests row, no News
	// card border, unboxed pages) plus the demo site's other choices: comments off on articles and match pages,
	// and match lists showing only the site's own leagues (owner, 2026-12-08).
	$set = array_merge(
		ka_designs()['premium']['set'],
		array(
			'art_comments' => 0,
			'cm_match'     => 0,
			'ps_mine'      => 1,
		)
	);
	foreach ( $set as $id => $v ) {
		if ( '' !== $v ) {
			update_option( 'ka_cz_' . $id, $v );
		}
	}
	update_option( 'ka_layout_migrated', 1 );
}
add_action( 'init', 'ka_seed_default_look', 1 );

/** The design in use ('classic' when none was chosen). */
function ka_design_current() {
	$d = (string) get_option( 'ka_design', 'classic' );
	return array_key_exists( $d, ka_designs() ) ? $d : 'classic';
}

/* Layout and style settings as attributes on <html>, for assets/designs.css. */
add_filter( 'language_attributes', function ( $attrs ) {
	if ( is_admin() ) {
		return $attrs;
	}
	foreach ( ka_cz_schema() as $sec ) {
		foreach ( $sec['controls'] as $c ) {
			if ( ! empty( $c['attr'] ) ) {
				/* News page cards: their own values on the News page, Cards & photos everywhere else. */
				if ( ! empty( $c['only'] ) && ( 'news' === $c['only'] ) !== is_home() ) {
					continue;
				}
				$v = (string) ka_cz_get( $c['id'] );
				$v = array_key_exists( $v, $c['choices'] ) ? $v : $c['default'];
				$attrs .= ' data-ka-' . $c['attr'] . '="' . esc_attr( $v ) . '"';
			}
		}
	}
	return $attrs;
} );

/* Sites that picked a design before the layout settings existed: fill them in once from that design. */
add_action( 'init', function () {
	if ( get_option( 'ka_layout_migrated' ) ) {
		return;
	}
	$d = ka_design_current();
	if ( 'classic' !== $d ) {
		$set = ka_designs()[ $d ]['set'];
		foreach ( array( 'lay_hero', 'lay_leagues', 'lay_news', 'lay_side', 'lay_archive', 'look', 'font', 'logo', 'c_on_brand' ) as $k ) {
			if ( false === get_option( 'ka_cz_' . $k ) ) {
				update_option( 'ka_cz_' . $k, $set[ $k ] );
			}
		}
	}
	update_option( 'ka_layout_migrated', 1 );
} );

/* Layout and style rules (small; fonts inside load only when used). */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ka-designs', KA_URL . 'assets/designs.css', array(), KA_VERSION );
}, 20 );

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {

	/** The design cards. Clicking one fills in the other sections' colour settings (script below). */
	class KA_Designs_Control extends WP_Customize_Control {
		public $type = 'ka_designs';
		protected function render_content() {
			$saved = ka_design_current();
			?>
			<div class="ka-dz" role="radiogroup" aria-label="Ready designs">
				<?php foreach ( ka_designs() as $id => $d ) : ?>
					<?php list( $head, $page, $card, $brand, $text, $foot ) = $d['look']; ?>
					<button type="button" class="ka-dz__card" role="radio" aria-checked="false" data-design="<?php echo esc_attr( $id ); ?>">
						<span class="ka-dz__pic" aria-hidden="true" style="--h:<?php echo esc_attr( $head ); ?>;--p:<?php echo esc_attr( $page ); ?>;--c:<?php echo esc_attr( $card ); ?>;--b:<?php echo esc_attr( $brand ); ?>;--t:<?php echo esc_attr( $text ); ?>;--f:<?php echo esc_attr( $foot ); ?>">
							<span class="ka-dz__bar"><i></i><b></b></span>
							<span class="ka-dz__body"><span class="ka-dz__tile"><i></i><b></b><b></b></span><span class="ka-dz__tile"><i></i><b></b><b></b></span><span class="ka-dz__tile"><i></i><b></b><b></b></span></span>
							<span class="ka-dz__foot"></span>
						</span>
						<span class="ka-dz__text">
							<span class="ka-dz__name"><?php echo esc_html( $d['name'] ); ?>
								<span class="ka-dz__badge ka-dz__badge--live"<?php echo $id === $saved ? '' : ' hidden'; ?>>In use</span>
								<span class="ka-dz__badge ka-dz__badge--pick" hidden>Selected</span>
							</span>
							<span class="ka-dz__desc"><?php echo esc_html( $d['desc'] ); ?></span>
							<span class="ka-dz__font"><?php echo esc_html( 'Font: ' . $d['font'] ); ?></span>
						</span>
					</button>
				<?php endforeach; ?>
			</div>
			<p class="ka-dz__note">A design is a starting point: it fills in Layout &amp; style, Colours and the other sections. Afterwards you can change anything there: page arrangement, card style, font, text sizes, colours. Your header and footer layouts, posts, menus, ads and logo stay as they are. Nothing is live until you press Publish.</p>
			<?php
		}
	}

	$wp_customize->add_section( 'ka_designs', array(
		'title'       => 'Ready designs',
		'description' => 'Pick a starting look for the whole site. Your content stays the same.',
		'priority'    => 1,
	) );
	$wp_customize->add_setting( 'ka_design', array(
		'type'              => 'option',
		'default'           => 'classic',
		'capability'        => 'edit_theme_options',
		'transport'         => 'postMessage',
		'sanitize_callback' => function ( $v ) {
			return array_key_exists( (string) $v, ka_designs() ) ? (string) $v : 'classic';
		},
	) );
	$wp_customize->add_control( new KA_Designs_Control( $wp_customize, 'ka_design', array(
		'section'  => 'ka_designs',
		'settings' => 'ka_design',
	) ) );
}, 30 );

/* Preview: switch the design name on <html> as soon as a card is picked. */
add_action( 'customize_preview_init', function () {
	wp_register_script( 'ka-designs-preview', '', array( 'customize-preview' ), KA_VERSION, true );
	wp_enqueue_script( 'ka-designs-preview' );
	$js = <<<'JS'
( function ( api ) {
	api( 'ka_design', function ( setting ) {
		setting.bind( function ( v ) {
			if ( v && v !== 'classic' ) { document.documentElement.setAttribute( 'data-ka-design', v ); }
			else { document.documentElement.removeAttribute( 'data-ka-design' ); }
		} );
	} );
} )( wp.customize );
JS;
	wp_add_inline_script( 'ka-designs-preview', $js );
} );

/* Customizer sidebar: the cards' look and what a click does. */
add_action( 'customize_controls_enqueue_scripts', function () {
	$css = <<<'CSS'
.ka-dz { display: grid; gap: 12px; }
.ka-dz__card { display: grid; gap: 10px; width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .06); text-align: start; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
.ka-dz__card:hover { border-color: #e7c023; }
.ka-dz__card:focus-visible { outline: 0; box-shadow: 0 0 0 3px rgba(231, 192, 35, .45); }
.ka-dz__card[aria-checked="true"] { border-color: #e7c023; box-shadow: 0 0 0 2px #e7c023, 0 4px 16px rgba(15, 23, 42, .06); }
.ka-dz__pic { display: grid; grid-template-rows: 16px 1fr 12px; height: 108px; overflow: hidden; border: 1px solid rgba(15, 23, 42, .08); border-radius: 8px; background: var(--p); direction: rtl; }
.ka-dz__bar { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 0 8px; background: var(--h); border-bottom: 1px solid rgba(15, 23, 42, .06); }
.ka-dz__bar i { width: 26px; height: 6px; border-radius: 2px; background: var(--b); }
.ka-dz__bar b { width: 46px; height: 4px; border-radius: 2px; background: var(--t); opacity: .35; }
.ka-dz__body { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; padding: 8px; }
.ka-dz__tile { display: grid; align-content: start; gap: 4px; padding: 6px; border-radius: 5px; background: var(--c); box-shadow: 0 0 0 1px rgba(15, 23, 42, .05); }
.ka-dz__tile i { height: 22px; border-radius: 3px; background: var(--t); opacity: .12; }
.ka-dz__tile b { height: 4px; border-radius: 2px; background: var(--t); opacity: .5; }
.ka-dz__tile b + b { width: 60%; background: var(--b); opacity: 1; }
.ka-dz__foot { background: var(--f); border-top: 1px solid rgba(15, 23, 42, .06); }
.ka-dz__text { display: grid; gap: 2px; }
.ka-dz__name { display: flex; align-items: center; gap: 6px; color: #0f172a; font-size: 14px; font-weight: 700; }
.ka-dz__badge { margin-inline-start: auto; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; line-height: 18px; }
.ka-dz__badge + .ka-dz__badge { margin-inline-start: 0; }
.ka-dz__badge--live { background: #dcfce7; color: #15803d; }
.ka-dz__badge--pick { background: #fdf7df; color: #7a640d; }
.ka-dz__badge[hidden] { display: none; }
.ka-dz__desc { color: #475569; font-size: 12px; line-height: 1.45; }
.ka-dz__font { color: #94a3b8; font-size: 11px; }
.ka-dz__note { margin: 14px 0 0; padding: 10px 12px; border: 1px solid #f8edbd; border-radius: 10px; background: #fdf7df; color: #4d4310; font-size: 12px; line-height: 1.5; }
CSS;
	wp_add_inline_style( 'customize-controls', $css );

	$sets = array();
	foreach ( ka_designs() as $id => $d ) {
		$sets[ $id ] = $d['set'];
	}
	$js = 'window.KA_DESIGNS = ' . wp_json_encode( $sets ) . ";\n" . <<<'JS'
( function ( api, $ ) {
	/* Icon on the section card, like the other sections. */
	api.bind( 'ready', function () {
		var btn = document.querySelector( '#accordion-section-ka_designs > .accordion-section-title .accordion-trigger' );
		if ( btn && ! btn.querySelector( '.ka-cz-ico' ) ) {
			btn.insertAdjacentHTML( 'afterbegin', '<span class="ka-cz-ico dashicons dashicons-admin-appearance" aria-hidden="true"></span>' );
		}
	} );
	api.control( 'ka_design', function ( control ) {
		var box = control.container;
		var paint = function ( v ) {
			box.find( '.ka-dz__card' ).each( function () {
				var on = this.getAttribute( 'data-design' ) === v;
				this.setAttribute( 'aria-checked', on ? 'true' : 'false' );
				$( this ).find( '.ka-dz__badge--pick' ).prop( 'hidden', ! on || ! $( this ).find( '.ka-dz__badge--live' ).prop( 'hidden' ) );
			} );
		};
		/* "In use" follows what is published. */
		var live = function () {
			if ( api.state( 'saved' ).get() ) {
				var saved = control.setting.get();
				box.find( '.ka-dz__card' ).each( function () {
					$( this ).find( '.ka-dz__badge--live' ).prop( 'hidden', this.getAttribute( 'data-design' ) !== saved );
				} );
			}
			paint( control.setting.get() );
		};
		box.on( 'click', '.ka-dz__card', function () {
			var id = this.getAttribute( 'data-design' );
			var set = window.KA_DESIGNS[ id ];
			if ( ! set ) { return; }
			/* Fill in every colour setting quietly, then show the result once. */
			window.kaCzQuiet = true;
			/* "When you pick a design, change": everything, layout only (no colours) or colours only. */
			var mode = api( 'ka_cz_design_mode' ) ? api( 'ka_cz_design_mode' ).get() : 'all';
			Object.keys( set ).forEach( function ( k ) {
				var colour = k.indexOf( 'c_' ) === 0;
				if ( ( mode === 'layout' && colour ) || ( mode === 'colours' && ! colour ) ) { return; }
				var s = api( 'ka_cz_' + k );
				if ( s ) { s.set( set[ k ] ); }
			} );
			control.setting.set( id );
			setTimeout( function () { window.kaCzQuiet = false; }, 0 );
			paint( id );
			if ( window.kaCzShow ) { window.kaCzShow( { sel: 'main', label: this.querySelector( '.ka-dz__name' ).firstChild.textContent.trim() } ); }
		} );
		control.setting.bind( paint );
		api.state( 'saved' ).bind( live );
		paint( control.setting.get() );
	} );
} )( wp.customize, jQuery );
JS;
	wp_add_inline_script( 'customize-controls', $js );
} );

/**
 * Premium on the home page: one big main story, the next five as the latest-news list beside it,
 * then six stories per section (two rows of three). Only the home page's own queries are changed,
 * recognised by their saved counts; edited queries are left alone.
 */
add_filter( 'query_loop_block_query_vars', function ( $q, $block ) {
	if ( ! is_front_page() || 'premium' !== ka_cz_get( 'look' ) ) {
		return $q;
	}
	$a   = isset( $block->context['query'] ) ? (array) $block->context['query'] : array();
	$per = (int) ( $a['perPage'] ?? 0 );
	$off = (int) ( $a['offset'] ?? 0 );
	$tax = ! empty( $a['taxQuery'] );
	if ( ! empty( $a['inherit'] ) ) {
		return $q;
	}
	if ( ! $tax && 2 === $per && 0 === $off ) {
		$q['posts_per_page'] = 1;
	} elseif ( ! $tax && 2 === $per && 2 === $off ) {
		$q['posts_per_page'] = 5;
		$q['offset']         = 1;
	} elseif ( ! $tax && 8 === $per && 4 === $off ) {
		// The hero's second column (the list above) is hidden in Premium,
		// so the latest news follow the main story directly (posts 2-7).
		$q['posts_per_page'] = 6;
		$q['offset']         = 1;
	} elseif ( $tax && 4 === $per ) {
		$q['posts_per_page'] = 6;
	}
	return $q;
}, 10, 2 );
