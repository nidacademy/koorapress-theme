<?php
/**
 * Per-page switches for the ad slots: leaderboard (970×250), rectangle (300×250), skyscraper (300×600)
 * the mobile banner (320×100, which replaces the leaderboard on phones), and the in-article and in-feed ads
 * that ad-placements.php adds by itself.
 *
 * Each post, page, league, team and match gets one switch per size in the editor sidebar (KooraPress ads
 * panel), and Customizer → Ads has a "Hide on these pages" dropdown in each ad card. Both write the same
 * post meta. When a size is switched off for a page, no ad of that size shows there, including one placed
 * in the page content.
 */

defined( 'ABSPATH' ) || exit;

const KA_HIDE_LEADERBOARD = '_ka_hide_leaderboard';

/** The ad sizes that can be hidden per page. */
function ka_ad_hide_sizes() {
	return array( 'leaderboard', 'rectangle', 'skyscraper', 'mobile', 'inarticle', 'infeed', 'leagues' );
}

/** Post meta key for one size. The leaderboard keeps its original key. */
function ka_ad_hide_key( $size ) {
	return 'leaderboard' === $size ? KA_HIDE_LEADERBOARD : '_ka_hide_ad_' . $size;
}

/** Post types that get the switches. */
function ka_ad_switch_post_types() {
	return array( 'post', 'page', 'ka_match', 'ka_competition', 'ka_team' );
}

add_action( 'init', function () {
	foreach ( ka_ad_switch_post_types() as $type ) {
		foreach ( ka_ad_hide_sizes() as $size ) {
			register_post_meta( $type, ka_ad_hide_key( $size ), array(
				'type'          => 'boolean',
				'single'        => true,
				'default'       => false,
				'show_in_rest'  => true,
				'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			) );
		}
	}
}, 20 );

/**
 * IDs of every post, page, league, team and match with this ad size switched off.
 * The Customizer preview filters this list to show unsaved changes.
 */
function ka_ad_hidden_ids( $size ) {
	$ids = get_posts( array(
		'post_type'        => ka_ad_switch_post_types(),
		'post_status'      => 'any',
		'numberposts'      => -1,
		'fields'           => 'ids',
		'no_found_rows'    => true,
		'suppress_filters' => true,
		'meta_query'       => array( array( 'key' => ka_ad_hide_key( $size ), 'value' => '1' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	) );
	return array_map( 'intval', (array) apply_filters( 'ka_ad_hidden_ids', $ids, $size ) );
}

/**
 * Whether the page being viewed has this ad size switched off.
 * Works for single posts and pages, the front page, and the news page (page for posts).
 */
function ka_ad_hidden( $size ) {
	static $hidden = array();
	if ( isset( $hidden[ $size ] ) ) {
		return $hidden[ $size ];
	}
	$id = 0;
	if ( is_singular() ) {
		$id = (int) get_queried_object_id();
	} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
		$id = (int) get_option( 'page_for_posts' );
	}
	$hidden[ $size ] = $id && in_array( $id, ka_ad_hidden_ids( $size ), true );
	return $hidden[ $size ];
}

/** Older names, kept for anything that still calls them. */
function ka_leaderboard_hidden_ids() {
	return ka_ad_hidden_ids( 'leaderboard' );
}
function ka_leaderboard_hidden() {
	return ka_ad_hidden( 'leaderboard' );
}

/*
 * Customizer → Ads → each ad card: a dropdown of pages where that size is hidden (setting ka_{size}_pages).
 * It reads and writes the same per-page switches as the editor sidebar, so both always agree.
 * Registered before the ad cards (priority 9) so the cards can use these settings.
 */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {

	/** Stores the hidden IDs in post meta instead of an option. Value: comma-separated IDs. */
	class KA_Ad_Pages_Setting extends WP_Customize_Setting {
		public $type    = 'ka_ad_pages';
		public $ad_size = 'leaderboard';

		public function value() {
			$ids = ka_ad_hidden_ids( $this->ad_size );
			sort( $ids );
			return implode( ',', $ids );
		}

		public function preview() {
			$posted = $this->post_value();
			if ( null === $posted ) {
				return true;
			}
			$ids  = ka_parse_id_list( $posted );
			$size = $this->ad_size;
			add_filter( 'ka_ad_hidden_ids', function ( $current, $for ) use ( $ids, $size ) {
				return $for === $size ? $ids : $current;
			}, 10, 2 );
			return true;
		}

		protected function update( $value ) {
			$key  = ka_ad_hide_key( $this->ad_size );
			$want = ka_parse_id_list( $value );
			$have = ka_ad_hidden_ids( $this->ad_size );
			foreach ( array_diff( $want, $have ) as $id ) {
				if ( current_user_can( 'edit_post', $id ) && in_array( get_post_type( $id ), ka_ad_switch_post_types(), true ) ) {
					update_post_meta( $id, $key, true );
				}
			}
			foreach ( array_diff( $have, $want ) as $id ) {
				if ( current_user_can( 'edit_post', $id ) ) {
					delete_post_meta( $id, $key );
				}
			}
			return true;
		}
	}

	foreach ( ka_ad_hide_sizes() as $size ) {
		$wp_customize->add_setting( new KA_Ad_Pages_Setting( $wp_customize, 'ka_' . $size . '_pages', array(
			'ad_size'           => $size,
			'capability'        => 'edit_pages',
			'sanitize_callback' => function ( $v ) {
				return implode( ',', ka_parse_id_list( $v ) );
			},
		) ) );
	}
}, 9 );

/**
 * Page dropdown inside each ad card (Customizer → Ads): pick a page to hide that ad size there;
 * "Show again" undoes it. $control is the card (id ka_ad_card_{size}); its 'pages' setting is ka_{size}_pages.
 */
function ka_lb_render_picker( WP_Customize_Control $control ) {
	$size   = substr( $control->id, strlen( 'ka_ad_card_' ) );
	$sizes  = function_exists( 'ka_ad_sizes' ) ? ka_ad_sizes() : array();
	$ad     = isset( $sizes[ $size ] ) ? strtolower( $sizes[ $size ][0] ) : 'ad';
	$hidden = ka_parse_id_list( $control->value( 'pages' ) );
	$groups = array(
		'Pages'   => get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ),
		'Leagues' => get_posts( array( 'post_type' => 'ka_competition', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ),
		'Teams'   => get_posts( array( 'post_type' => 'ka_team', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ),
	);
	$listed = array();
	foreach ( $groups as $posts ) {
		foreach ( $posts as $p ) {
			$listed[] = $p->ID;
		}
	}
	$others = array_diff( $hidden, $listed );
	if ( $others ) {
		$groups['Other (switched off in the editor)'] = get_posts( array( 'post_type' => ka_ad_switch_post_types(), 'post_status' => 'any', 'post__in' => array_values( $others ), 'numberposts' => -1 ) );
	}
	$front = (int) get_option( 'page_on_front' );
	$news  = (int) get_option( 'page_for_posts' );
	$names = array(); // ID => name shown in the dropdown and the hidden list.
	foreach ( $groups as $posts ) {
		foreach ( $posts as $p ) {
			$title = get_the_title( $p ) ? wp_strip_all_tags( get_the_title( $p ) ) : '#' . $p->ID;
			if ( $p->ID === $front ) {
				$title .= ' (Home)';
			} elseif ( $p->ID === $news ) {
				$title .= ' (News)';
			}
			$names[ $p->ID ] = $title;
		}
	}
	?>
	<div class="ka-lb" data-size="<?php echo esc_attr( $size ); ?>" data-ad="<?php echo esc_attr( $ad ); ?>">
		<input type="hidden" class="ka-lb__value" <?php $control->link( 'pages' ); ?> value="<?php echo esc_attr( implode( ',', $hidden ) ); ?>">
		<label class="ka-cz-card__label" for="<?php echo esc_attr( $control->id ); ?>-pick">Hide on these pages</label>
		<select id="<?php echo esc_attr( $control->id ); ?>-pick" class="ka-lb__pick">
			<option value="">Choose a page…</option>
			<?php foreach ( $groups as $name => $posts ) : ?>
				<?php if ( ! $posts ) { continue; } ?>
				<optgroup label="<?php echo esc_attr( $name ); ?>">
					<?php foreach ( $posts as $p ) : ?>
						<option value="<?php echo (int) $p->ID; ?>" data-url="<?php echo esc_url( get_permalink( $p ) ); ?>" <?php disabled( in_array( $p->ID, $hidden, true ) ); ?>><?php echo esc_html( $names[ $p->ID ] ); ?></option>
					<?php endforeach; ?>
				</optgroup>
			<?php endforeach; ?>
		</select>
		<ul class="ka-lb__list">
			<?php foreach ( $hidden as $id ) : ?>
				<li class="ka-lb__item" data-id="<?php echo (int) $id; ?>" data-url="<?php echo esc_url( get_permalink( $id ) ); ?>"><span class="ka-lb__name"><?php echo esc_html( $names[ $id ] ?? ( '#' . $id ) ); ?></span><button type="button" class="ka-lb__remove" aria-label="<?php echo esc_attr( 'Show the ' . $ad . ' again on ' . ( $names[ $id ] ?? '#' . $id ) ); ?>">Show again</button></li>
			<?php endforeach; ?>
		</ul>
		<span class="ka-cz-card__hint ka-lb__empty"<?php echo $hidden ? ' hidden' : ''; ?>>Shown on every page.</span>
		<span class="ka-cz-card__hint"><?php echo esc_html( in_array( $size, array( 'rectangle', 'skyscraper' ), true ) ? 'Search and archive pages always show it.' : 'Search, archives and the 404 page always show it.' ); ?> For one news article, use the switch in its editor.</span>
	</div>
	<?php
}

/** "12,7,abc" or array → sorted list of unique positive IDs. */
function ka_parse_id_list( $v ) {
	$ids = array_filter( array_map( 'absint', is_array( $v ) ? $v : explode( ',', (string) $v ) ) );
	$ids = array_values( array_unique( $ids ) );
	sort( $ids );
	return $ids;
}

/* Look and behaviour of the list (Customizer sidebar only). */
add_action( 'customize_controls_enqueue_scripts', function () {
	$css = <<<'CSS'
.ka-lb { display: grid; gap: 6px; margin-top: 10px; padding-top: 14px; border-top: 1px solid #f0f0f1; }
.ka-lb__pick { width: 100%; max-width: none; min-height: 34px; border: 1px solid #dcdcde; border-radius: 8px; }
.ka-lb__list { display: grid; gap: 6px; margin: 2px 0 0; padding: 0; list-style: none; }
.ka-lb__list:empty { display: none; }
.ka-lb__item { display: flex; align-items: center; gap: 8px; margin: 0; padding: 7px 8px 7px 10px; border: 1px solid #e2e4e7; border-radius: 8px; background: #f6f7f7; }
.ka-lb__name { flex: 1; min-width: 0; font-size: 13px; color: #1d2327; overflow-wrap: anywhere; }
.ka-lb__remove { flex: none; padding: 3px 8px; border: 1px solid #c3c4c7; border-radius: 6px; background: #fff; color: #7a640d; font-size: 12px; cursor: pointer; }
.ka-lb__remove:hover, .ka-lb__remove:focus-visible { border-color: #7a640d; }
.ka-lb__empty[hidden] { display: none; }
CSS;
	wp_add_inline_style( 'customize-controls', $css );

	$js = <<<'JS'
( function ( api, $ ) {
	/* Hide-on-pages dropdown in each ad card. */
	var bindPicker = function ( size ) {
		api.control( 'ka_ad_card_' + size, function ( control ) {
			var box = control.container;
			var setting = api( 'ka_' + size + '_pages' );
			var wrap = box.find( '.ka-lb' );
			if ( ! setting || ! wrap.length ) { return; }
			var ad = wrap.attr( 'data-ad' ) || 'ad';
			var Ad = ad.charAt( 0 ).toUpperCase() + ad.slice( 1 );
			var device = 'mobile' === size ? 'mobile' : 'desktop';
			var sel = '.ka-ad--' + size + ( 'mobile' === size ? ', .ka-ad--has-mobile' : '' );
			var pick = box.find( '.ka-lb__pick' );
			var list = box.find( '.ka-lb__list' );
			var sync = function () {
				var ids = list.children( '.ka-lb__item' ).map( function () { return parseInt( this.getAttribute( 'data-id' ), 10 ); } ).get();
				ids.sort( function ( a, b ) { return a - b; } );
				setting.set( ids.join( ',' ) );
				box.find( '.ka-lb__empty' ).prop( 'hidden', ids.length > 0 );
			};
			/* Choosing a page in the dropdown hides this ad there. */
			pick.on( 'change', function () {
				var id = parseInt( this.value, 10 );
				var opt = this.options[ this.selectedIndex ];
				if ( ! id || ! opt ) { return; }
				var name = opt.text;
				var url = opt.getAttribute( 'data-url' ) || '';
				var li = $( '<li class="ka-lb__item"></li>' ).attr( 'data-id', id ).attr( 'data-url', url );
				li.append( $( '<span class="ka-lb__name"></span>' ).text( name ) );
				li.append( $( '<button type="button" class="ka-lb__remove">Show again</button>' ).attr( 'aria-label', 'Show the ' + ad + ' again on ' + name ) );
				list.append( li );
				opt.disabled = true;
				this.value = '';
				sync();
				/* Open that page in the preview, so you see it without this ad. */
				if ( window.kaCzShow && url ) { window.kaCzShow( { url: url, sel: 'main', label: Ad + ' hidden on this page', device: device } ); }
			} );
			/* "Show again" puts the page back in the dropdown. */
			list.on( 'click', '.ka-lb__remove', function () {
				var li = $( this ).closest( '.ka-lb__item' );
				pick.find( 'option[value="' + li.attr( 'data-id' ) + '"]' ).prop( 'disabled', false );
				var url = li.attr( 'data-url' ) || '';
				li.remove();
				sync();
				/* Open that page in the preview, with the ad back. */
				if ( window.kaCzShow && url ) { window.kaCzShow( { url: url, sel: sel, alt: 'main', label: Ad + ' shown again on this page', device: device } ); }
				pick.trigger( 'focus' );
			} );
		} );
	};
	api.bind( 'ready', function () {
		[ 'leaderboard', 'rectangle', 'skyscraper', 'mobile', 'inarticle', 'infeed', 'leagues' ].forEach( bindPicker );
	} );
} )( wp.customize, jQuery );
JS;
	wp_add_inline_script( 'customize-controls', $js );
} );

add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, ka_ad_switch_post_types(), true ) ) {
		return;
	}
	wp_enqueue_script( 'ka-ad-switch', KA_URL . 'assets/ad-switch.js', array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data' ), KA_VERSION, true );
} );
