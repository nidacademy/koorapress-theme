<?php
/**
 * Header & footer builder.
 *
 * The header and footer are rendered from a layout (rows × zones × items) saved in the
 * Customizer: separate layouts for computers and for tablets/phones. The theme's header
 * and footer template parts contain the kora-arabs/site-header and site-footer blocks.
 * The default layouts reproduce the original header and footer.
 */
defined( 'ABSPATH' ) || exit;

function ka_hb_rows() {
	/* One row only (owner, 2026-12-03): the top and bottom rows were never used. Saved items there are no longer shown. */
	return array( 'main' => 'Main row' );
}

function ka_hb_zones() {
	return array( 'start', 'center', 'end' );
}

/** Items: label, dashicon, where it can be used, settings fields [type, label, default, options]. */
function ka_hb_catalog() {
	$menus = array( 'primary' => 'Main menu', 'footer' => 'Footer menu' );
	return array(
		'logo'        => array( 'Logo', 'format-image', array( 'header', 'footer' ), array() ),
		'menu'        => array( 'Menu links', 'menu', array( 'header', 'footer' ), array( 'source' => array( 'select', 'Menu', 'primary', $menus ) ) ),
		'menu_button' => array( 'Menu button', 'menu-alt', array( 'header' ), array( 'source' => array( 'select', 'Menu', 'primary', $menus ) ) ),
		'search'      => array( 'Search', 'search', array( 'header' ), array() ),
		'live'        => array( 'Live button', 'marker', array( 'header' ), array(
			'label' => array( 'text', 'Label', 'مباشر' ),
			'url'   => array( 'url', 'Link', '/مباريات-اليوم/' ),
		) ),
		'login'       => array( 'Login link', 'admin-users', array( 'header' ), array() ),
		'social'      => array( 'Social icons', 'share', array( 'header', 'footer' ), array(
			'youtube'   => array( 'url', 'YouTube', '#' ),
			'facebook'  => array( 'url', 'Facebook', '#' ),
			'instagram' => array( 'url', 'Instagram', '#' ),
			'x'         => array( 'url', 'X', '#' ),
			'tiktok'    => array( 'url', 'TikTok', '#' ),
			'snapchat'  => array( 'url', 'Snapchat', '' ),
			'telegram'  => array( 'url', 'Telegram', '' ),
			'whatsapp'  => array( 'url', 'WhatsApp', '' ),
		) ),
		'badges'      => array( 'App badges', 'smartphone', array( 'header', 'footer' ), array(
			'play'     => array( 'url', 'Google Play link', '#' ),
			'appstore' => array( 'url', 'App Store link', '#' ),
		) ),
		'copyright'   => array( 'Copyright', 'info-outline', array( 'footer' ), array( 'text' => array( 'text', 'Text', 'كل الحقوق محفوظة KooraPress © 2026' ) ) ),
		'about'       => array( 'About & contact', 'id-alt', array( 'header', 'footer' ), array( 'email' => array( 'checkbox', 'Show the contact email', 1 ) ) ),
		'links'       => array( 'Footer links', 'editor-ul', array( 'footer' ), array() ),
		'button'      => array( 'Button', 'button', array( 'header', 'footer' ), array(
			'label'  => array( 'text', 'Label', 'اشترك' ),
			'url'    => array( 'url', 'Link', '#' ),
			'style'  => array( 'select', 'Style', 'brand', array( 'brand' => 'Brand', 'dark' => 'Dark', 'outline' => 'Outline' ) ),
			'newtab' => array( 'checkbox', 'Open in a new tab', 0 ),
		) ),
		'html'        => array( 'HTML / text', 'editor-code', array( 'header', 'footer' ), array( 'content' => array( 'textarea', 'Content', '' ) ) ),
		'date'        => array( 'Today\'s date', 'calendar-alt', array( 'header', 'footer' ), array() ),
		'ticker'      => array( 'News ticker', 'megaphone', array( 'header' ), array( 'label' => array( 'text', 'Label', 'عاجل' ) ) ),
	);
}

function ka_hb_empty_device() {
	$d = array();
	foreach ( array_keys( ka_hb_rows() ) as $r ) {
		$d[ $r ] = array( 'start' => array(), 'center' => array(), 'end' => array() );
	}
	return $d;
}

/** Default layouts (the KooraPress demo look, owner's choice 2026-12-03): search, menu and logo in the header; pages, logo and copyright in the footer. */
function ka_hb_default_layout( $type ) {
	$desk = ka_hb_empty_device();
	$mob  = ka_hb_empty_device();
	if ( 'header' === $type ) {
		/* Computers: search on the right, menu in the middle, logo on the left (RTL: start = right). */
		$desk['main']['start']  = array( 'search' );
		$desk['main']['center'] = array( 'menu' );
		$desk['main']['end']    = array( 'logo' );
		/* Phones: menu button on the right, logo on the left (RTL: start = right). */
		$mob['main']['start']  = array( 'menu_button' );
		$mob['main']['end']    = array( 'logo' );
	} else {
		/* One row: footer pages on the right, logo in the middle, copyright on the left (RTL: start = right). */
		$desk['main']['start']  = array( 'links' );
		$desk['main']['center'] = array( 'logo' );
		$desk['main']['end']    = array( 'copyright' );
		/* Phones: stacked, with the app badges and social icons. */
		$mob['main']['center']  = array( 'logo', 'copyright', 'badges', 'social', 'links' );
	}
	$rows = array();
	foreach ( array_keys( ka_hb_rows() ) as $r ) {
		$rows[ $r ] = array( 'bg' => '', 'color' => '', 'pad' => '' );
	}
	if ( 'header' === $type ) {
		$rows['main']['pad'] = 20;
	}
	return array( 'desktop' => $desk, 'mobile' => $mob, 'rows' => $rows );
}

function ka_hb_item_defaults() {
	$out = array();
	foreach ( ka_hb_catalog() as $id => $def ) {
		foreach ( $def[3] as $key => $f ) {
			$out[ $id ][ $key ] = $f[2];
		}
	}
	return $out;
}

/** Clean a layout (array or JSON) for one builder. */
function ka_hb_clean_layout( $value, $type ) {
	$in  = is_array( $value ) ? $value : json_decode( (string) $value, true );
	$def = ka_hb_default_layout( $type );
	if ( ! is_array( $in ) ) {
		return $def;
	}
	$allowed = array();
	foreach ( ka_hb_catalog() as $id => $d ) {
		if ( in_array( $type, $d[2], true ) ) {
			$allowed[] = $id;
		}
	}
	$out = array();
	foreach ( array( 'desktop', 'mobile' ) as $dev ) {
		$used        = array();
		$out[ $dev ] = ka_hb_empty_device();
		foreach ( array_keys( ka_hb_rows() ) as $r ) {
			foreach ( ka_hb_zones() as $z ) {
				foreach ( (array) ( $in[ $dev ][ $r ][ $z ] ?? array() ) as $item ) {
					$item = (string) $item;
					if ( in_array( $item, $allowed, true ) && ! in_array( $item, $used, true ) ) {
						$out[ $dev ][ $r ][ $z ][] = $item;
						$used[]                    = $item;
					}
				}
			}
		}
	}
	foreach ( array_keys( ka_hb_rows() ) as $r ) {
		$row               = (array) ( $in['rows'][ $r ] ?? array() );
		$pad               = $row['pad'] ?? '';
		$out['rows'][ $r ] = array(
			'bg'    => ka_sanitize_color_t( $row['bg'] ?? '' ),
			'color' => ka_sanitize_color_t( $row['color'] ?? '' ),
			'pad'   => ( '' === $pad || null === $pad ) ? '' : max( 0, min( 80, (int) $pad ) ),
		);
	}
	return $out;
}

/** Clean item settings (array or JSON). */
function ka_hb_clean_items( $value ) {
	$in  = is_array( $value ) ? $value : json_decode( (string) $value, true );
	$in  = is_array( $in ) ? $in : array();
	$out = ka_hb_item_defaults();
	foreach ( ka_hb_catalog() as $id => $d ) {
		foreach ( $d[3] as $key => $f ) {
			if ( ! isset( $in[ $id ][ $key ] ) ) {
				continue;
			}
			$v = $in[ $id ][ $key ];
			switch ( $f[0] ) {
				case 'url':
					$v = esc_url_raw( trim( (string) $v ) );
					break;
				case 'textarea':
					$v = wp_kses_post( (string) $v );
					break;
				case 'select':
					$v = isset( $f[3][ $v ] ) ? $v : $f[2];
					break;
				case 'checkbox':
					$v = ( $v && 'false' !== $v ) ? 1 : 0;
					break;
				default:
					$v = sanitize_text_field( (string) $v );
			}
			$out[ $id ][ $key ] = $v;
		}
	}
	return $out;
}

function ka_hb_layout( $type ) {
	return ka_hb_clean_layout( get_option( 'ka_hb_' . $type, '' ), $type );
}

function ka_hb_items() {
	return ka_hb_clean_items( get_option( 'ka_hb_items', '' ) );
}

function ka_hb_nav( $source, $mode, $type, $class = '' ) {
	$ref   = function_exists( 'koorapress_nav_ref' ) ? koorapress_nav_ref( 'footer' === $source ? 'footer-menu' : 'primary-menu' ) : 0;
	$attrs = array( 'overlayMenu' => $mode, 'icon' => 'menu' );
	if ( $ref ) {
		$attrs = array( 'ref' => $ref ) + $attrs;
	}
	if ( 'footer' === $type ) {
		$attrs += array( 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center', 'flexWrap' => 'wrap' ), 'style' => array( 'spacing' => array( 'blockGap' => '24px' ), 'typography' => array( 'fontWeight' => '500' ) ), 'fontSize' => 'small' );
	} else {
		$attrs += array( 'layout' => array( 'type' => 'flex', 'justifyContent' => 'right', 'flexWrap' => 'nowrap' ), 'style' => array( 'spacing' => array( 'blockGap' => '20px' ) ), 'fontSize' => 'medium' );
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	return do_blocks( '<!-- wp:navigation ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->' );
}

/**
 * Menu button extras (Customizer → Phone menu): the button's word, and the logo / search box at the top of the open menu.
 */
function ka_hb_menu_button( $html ) {
	$word = function_exists( 'ka_cz_text_or' ) ? ka_cz_text_or( 'mm_label', 'القائمة' ) : 'القائمة';
	$html = preg_replace( '#(<button[^>]*wp-block-navigation__responsive-container-open[^>]*>.*?</svg>)#s', '$1<span class="ka-mmenu__label">' . esc_html( $word ) . '</span>', $html, 1 );
	$top  = '';
	if ( function_exists( 'ka_opt_on' ) && ka_opt_on( 'mm_logo' ) ) {
		$logo = absint( get_option( 'site_logo' ) );
		$img  = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'class' => 'ka-mmenu__logo-img', 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy' ) ) : '';
		$top .= '<a class="ka-mmenu__logo" href="' . esc_url( home_url( '/' ) ) . '">' . ( $img ? $img : esc_html( get_bloginfo( 'name' ) ) ) . '</a>';
	}
	if ( function_exists( 'ka_opt_on' ) && ka_opt_on( 'mm_search' ) ) {
		$top .= '<form class="ka-mmenu__search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><input type="search" name="s" placeholder="ابحث في الأخبار…" aria-label="بحث"><button type="submit" aria-label="بحث"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M13 5c-3.3 0-6 2.7-6 6 0 1.4.5 2.7 1.3 3.7l-3.8 3.8 1.1 1.1 3.8-3.8c1 .8 2.3 1.3 3.7 1.3 3.3 0 6-2.7 6-6S16.3 5 13 5zm0 10.5c-2.5 0-4.5-2-4.5-4.5s2-4.5 4.5-4.5 4.5 2 4.5 4.5-2 4.5-4.5 4.5z"/></svg></button></form>';
	}
	if ( '' !== $top ) {
		$html = preg_replace( '#(<div[^>]*class="wp-block-navigation__responsive-container-content"[^>]*>)#', '$1<div class="ka-mmenu__top">' . str_replace( '$', '\$', $top ) . '</div>', $html, 1 );
	}
	return $html;
}

/** Social accounts saved in Site Identity (SI4): service => URL, only the filled ones. */
function ka_si_accounts() {
	$out = array();
	if ( function_exists( 'ka_si_services' ) && function_exists( 'ka_cz_get' ) ) {
		foreach ( array_keys( ka_si_services() ) as $key ) {
			$url = esc_url_raw( trim( (string) ka_cz_get( 'si_' . $key ) ) );
			if ( '' !== $url ) {
				$out[ $key ] = $url;
			}
		}
	}
	return $out;
}

/**
 * Header logo extras from Site Identity: the dark mode logo (SI2) next to the logo, shown by CSS while html.ka-dark is on,
 * and the site name as text beside the logo or instead of it (SI3).
 */
function ka_si_header_logo( $logo ) {
	$mode = function_exists( 'ka_cz_get' ) ? (string) ka_cz_get( 'si_text' ) : 'off';
	$dark = absint( get_option( 'ka_dark_logo' ) );
	if ( 'only' !== $mode && $dark && '' !== trim( $logo ) && wp_attachment_is_image( $dark ) ) {
		$img   = wp_get_attachment_image( $dark, 'full', false, array( 'class' => 'custom-logo', 'alt' => get_bloginfo( 'name' ), 'decoding' => 'async' ) );
		$logo .= '<div class="wp-block-site-logo ka-logo-dark"><a href="' . esc_url( home_url( '/' ) ) . '" class="custom-logo-link" rel="home">' . $img . '</a></div>';
	}
	if ( ! in_array( $mode, array( 'beside', 'only' ), true ) ) {
		return $logo;
	}
	$tag  = ka_opt_on( 'si_tag' ) ? trim( (string) get_bloginfo( 'description' ) ) : '';
	$text = '<a class="ka-brandtext" href="' . esc_url( home_url( '/' ) ) . '" rel="home"><span class="ka-brandtext__name">' . esc_html( get_bloginfo( 'name' ) ) . '</span>' . ( '' !== $tag ? '<span class="ka-brandtext__tag">' . esc_html( $tag ) . '</span>' : '' ) . '</a>';
	if ( 'only' === $mode || '' === trim( $logo ) ) {
		return '<div class="ka-brand ka-brand--text">' . $text . '</div>';
	}
	return '<div class="ka-brand ka-brand--beside">' . $logo . $text . '</div>';
}

/** HTML of one item. */
function ka_hb_item( $id, $type, $s ) {
	switch ( $id ) {
		case 'logo':
			$own = 'footer' === $type ? absint( get_option( 'ka_footer_logo' ) ) : 0;
			if ( $own && wp_attachment_is_image( $own ) ) {
				/* The footer's own logo (Customizer → Footer): the Site Logo block, pointed at that image. */
				$swap = function () use ( $own ) {
					return $own;
				};
				add_filter( 'pre_option_site_logo', $swap );
				add_filter( 'theme_mod_custom_logo', $swap, 99 );
				$html = do_blocks( '<!-- wp:site-logo {"width":150,"shouldSyncIcon":false} /-->' );
				remove_filter( 'pre_option_site_logo', $swap );
				remove_filter( 'theme_mod_custom_logo', $swap, 99 );
				return $html;
			}
			$html = do_blocks( '<!-- wp:site-logo {"width":150,"shouldSyncIcon":false} /-->' );
			return 'header' === $type ? ka_si_header_logo( $html ) : $html;
		case 'menu':
			return ka_hb_nav( $s['source'], 'never', $type );
		case 'menu_button':
			return ka_hb_menu_button( ka_hb_nav( $s['source'], 'always', $type, 'ka-mmenu' ) );
		case 'links':
			return do_blocks( '<!-- wp:pattern {"slug":"kora-arabs/footer-legal"} /-->' );
		case 'search':
			return do_blocks( '<!-- wp:search {"label":"بحث","showLabel":false,"placeholder":"ابحث في الأخبار…","buttonText":"بحث","buttonPosition":"button-only","buttonUseIcon":true,"isSearchFieldHidden":true} /-->' );
		case 'login':
			return do_blocks( '<!-- wp:loginout /-->' );
		case 'live':
			return '<p class="ka-live-pill"><a href="' . esc_url( $s['url'] ) . '">' . esc_html( $s['label'] ) . '</a></p>';
		case 'social':
			$links = '';
			$acc   = ka_si_accounts();
			foreach ( array_keys( ka_hb_catalog()['social'][3] ) as $service ) {
				$url = isset( $s[ $service ] ) ? (string) $s[ $service ] : '';
				/* An empty or "#" link in the item takes the account from Site Identity. */
				if ( ( '' === $url || '#' === $url ) && ! empty( $acc[ $service ] ) ) {
					$url = $acc[ $service ];
				}
				if ( '' !== $url ) {
					$links .= '<!-- wp:social-link ' . wp_json_encode( array( 'url' => $url, 'service' => $service ), JSON_UNESCAPED_SLASHES ) . ' /-->';
				}
			}
			if ( '' === $links ) {
				return '';
			}
			return do_blocks( '<!-- wp:social-links {"iconColor":"base","iconColorValue":"#ffffff","iconBackgroundColor":"contrast","iconBackgroundColorValue":"#1a1a1a","layout":{"type":"flex","justifyContent":"center"}} --><ul class="wp-block-social-links has-icon-color has-icon-background-color">' . $links . '</ul><!-- /wp:social-links -->' );
		case 'badges':
			$out = '';
			if ( '' !== $s['play'] ) {
				$out .= '<p class="ka-store-badge"><a href="' . esc_url( $s['play'] ) . '">▶ Google Play</a></p>';
			}
			if ( '' !== $s['appstore'] ) {
				$out .= '<p class="ka-store-badge"><a href="' . esc_url( $s['appstore'] ) . '"> App Store</a></p>';
			}
			return $out ? '<div class="ka-hb-badges">' . $out . '</div>' : '';
		case 'copyright':
			$text = function_exists( 'ka_cz_get' ) ? trim( (string) ka_cz_get( 'si_copy' ) ) : '';
			$text = strtr( '' !== $text ? $text : (string) $s['text'], array( '{year}' => wp_date( 'Y' ), '{site}' => get_bloginfo( 'name' ) ) );
			return '<p class="ka-copyright has-text-align-center has-muted-color has-text-color has-small-font-size">' . esc_html( $text ) . '</p>';
		case 'about':
			$about = function_exists( 'ka_cz_get' ) ? trim( (string) ka_cz_get( 'si_about' ) ) : '';
			$mail  = function_exists( 'ka_cz_get' ) ? sanitize_email( (string) ka_cz_get( 'si_email' ) ) : '';
			$out   = '' !== $about ? '<p class="ka-hb-about__text">' . nl2br( esc_html( $about ) ) . '</p>' : '';
			if ( $mail && ! empty( $s['email'] ) ) {
				$safe = antispambot( $mail );
				$out .= '<p class="ka-hb-about__mail"><a href="mailto:' . $safe . '" dir="ltr">' . $safe . '</a></p>';
			}
			return '' !== $out ? '<div class="ka-hb-about">' . $out . '</div>' : '';
		case 'button':
			if ( '' === $s['label'] ) {
				return '';
			}
			return '<p class="ka-hb-button"><a class="ka-btn ka-hb-btn--' . esc_attr( $s['style'] ) . '" href="' . esc_url( $s['url'] ) . '"' . ( $s['newtab'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $s['label'] ) . '</a></p>';
		case 'html':
			return '' !== trim( $s['content'] ) ? '<div class="ka-hb-html">' . wp_kses_post( $s['content'] ) . '</div>' : '';
		case 'date':
			return '<p class="ka-hb-date">' . esc_html( wp_date( 'l، j F Y' ) ) . '</p>';
		case 'ticker':
			return function_exists( 'ka_news_ticker_html' ) ? ka_news_ticker_html( $s['label'] ) : '';
	}
	return '';
}

/** Full header / footer markup. */
function ka_hb_render( $type ) {
	$type   = 'footer' === $type ? 'footer' : 'header';
	$layout = ka_hb_layout( $type );
	$items  = ka_hb_items();
	$html   = '';
	foreach ( array( 'desktop', 'mobile' ) as $dev ) {
		$first = true;
		foreach ( array_keys( ka_hb_rows() ) as $r ) {
			$zones = $layout[ $dev ][ $r ];
			if ( ! $zones['start'] && ! $zones['center'] && ! $zones['end'] ) {
				continue;
			}
			$inner = '';
			foreach ( ka_hb_zones() as $z ) {
				$inner .= '<div class="ka-hb-zone ka-hb-zone--' . $z . '">';
				foreach ( $zones[ $z ] as $id ) {
					$inner .= ka_hb_item( $id, $type, $items[ $id ] ?? array() );
				}
				$inner .= '</div>';
			}
			$row   = $layout['rows'][ $r ];
			$cls   = 'alignwide ka-hb-row ka-hb-row--' . $r . ' ka-hb--' . $dev . ( $first ? ' is-first' : '' ) . ( $zones['center'] ? ' has-center' : '' );
			$style = '';
			if ( $row['bg'] ) {
				$cls   .= ' has-bg';
				$style .= '--ka-row-bg:' . $row['bg'] . ';';
			}
			if ( $row['color'] ) {
				$cls   .= ' has-color';
				$style .= '--ka-row-color:' . $row['color'] . ';';
			}
			if ( '' !== $row['pad'] ) {
				$style .= 'padding-top:' . (int) $row['pad'] . 'px;padding-bottom:' . (int) $row['pad'] . 'px;';
			}
			$html .= '<div class="' . esc_attr( $cls ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' . $inner . '</div>';
			$first = false;
		}
	}
	if ( 'header' === $type ) {
		$out = '<header class="wp-block-group ka-site-header has-base-background-color has-background has-global-padding is-layout-constrained wp-block-group-is-layout-constrained" style="padding-top:0;padding-bottom:0">' . $html . '</header>';
	} else {
		$out = '<footer class="wp-block-group ka-site-footer has-base-background-color has-background has-global-padding is-layout-constrained wp-block-group-is-layout-constrained" style="margin-top:var(--wp--preset--spacing--70);padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">' . $html . '</footer>';
	}
	/* Selective refresh in the Customizer: include the layout CSS of the blocks just rendered. */
	if ( is_customize_preview() && ! empty( $_POST['wp_customize_render_partials'] ) && function_exists( 'wp_style_engine_get_stylesheet_from_context' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$css = wp_style_engine_get_stylesheet_from_context( 'block-supports', array( 'prettify' => false ) );
		if ( $css ) {
			$out .= '<style>' . wp_strip_all_tags( $css ) . '</style>';
		}
	}
	return $out;
}

/* Blocks used by the theme's header and footer template parts. */
add_action( 'init', function () {
	$blocks = array(
		'site-header' => array( 'الترويسة (من أداة التخصيص)', 'table-row-before', 'header' ),
		'site-footer' => array( 'التذييل (من أداة التخصيص)', 'table-row-after', 'footer' ),
	);
	$config = array();
	foreach ( $blocks as $slug => $b ) {
		register_block_type( 'kora-arabs/' . $slug, array(
			'api_version'     => 3,
			'title'           => $b[0],
			'description'     => 'Edit it in Appearance → Customize.',
			'category'        => 'kora-arabs',
			'icon'            => $b[1],
			'attributes'      => array( 'className' => array( 'type' => 'string' ) ),
			'editor_script'   => 'ka-editor',
			'supports'        => array( 'html' => false, 'multiple' => false ),
			'render_callback' => function () use ( $b ) {
				return ka_hb_render( $b[2] );
			},
		) );
		$config[ 'kora-arabs/' . $slug ] = array( 'title' => $b[0], 'icon' => $b[1], 'fields' => array() );
	}
	wp_add_inline_script( 'ka-editor', 'window.KA_BLOCKS=Object.assign(window.KA_BLOCKS||{},' . wp_json_encode( $config ) . ');', 'before' );
}, 20 );

/* Customizer settings, builder controls and live partials. */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {

	/** Button that opens the builder panel (the panel itself is built by the script). */
	class KA_Builder_Control extends WP_Customize_Control {
		public $type    = 'ka_builder';
		public $builder = 'header';
		public function to_json() {
			parent::to_json();
			$this->json['builder'] = $this->builder;
		}
		protected function render_content() {
			?>
			<div class="ka-hb-open">
				<span class="ka-hb-open__icon dashicons dashicons-<?php echo 'footer' === $this->builder ? 'table-row-after' : 'table-row-before'; ?>" aria-hidden="true"></span>
				<span class="ka-hb-open__text">
					<span class="ka-hb-open__title"><?php echo esc_html( $this->label ); ?></span>
					<span class="ka-hb-open__desc"><?php echo esc_html( $this->description ); ?></span>
				</span>
				<button type="button" class="button button-primary ka-hb-open__btn">Open</button>
			</div>
			<?php
		}
	}

	$wp_customize->add_setting( 'ka_hb_items', array(
		'type'              => 'option',
		'capability'        => 'edit_theme_options',
		'default'           => '',
		'transport'         => 'postMessage',
		'sanitize_callback' => function ( $v ) {
			return wp_json_encode( ka_hb_clean_items( $v ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		},
	) );

	foreach ( array( 'header' => 'ka_header', 'footer' => 'ka_footer' ) as $type => $section ) {
		$wp_customize->add_setting( 'ka_hb_' . $type, array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'default'           => '',
			'transport'         => 'postMessage',
			'sanitize_callback' => function ( $v ) use ( $type ) {
				return wp_json_encode( ka_hb_clean_layout( $v, $type ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			},
		) );
		$wp_customize->add_control( new KA_Builder_Control( $wp_customize, 'ka_hb_ctl_' . $type, array(
			'section'     => $section,
			'label'       => 'header' === $type ? 'Header builder' : 'Footer builder',
			'description' => 'Drag items into rows for computers and phones.',
			'builder'     => $type,
			'priority'    => 1,
			'settings'    => array(
				'layout' => 'ka_hb_' . $type,
				'items'  => 'ka_hb_items',
			),
		) ) );
		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial( 'ka_hb_' . $type . '_partial', array(
				'selector'            => '.ka-site-' . $type,
				'settings'            => array( 'ka_hb_' . $type, 'ka_hb_items' ),
				'container_inclusive' => true,
				'fallback_refresh'    => true,
				'render_callback'     => function () use ( $type ) {
					return ka_hb_render( $type );
				},
			) );
		}
	}
}, 30 );

/* Builder panel (Customizer sidebar + bottom panel). */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_enqueue_script( 'jquery-ui-sortable' );
	$catalog = array();
	foreach ( ka_hb_catalog() as $id => $d ) {
		$fields = array();
		foreach ( $d[3] as $key => $f ) {
			$fields[] = array( 'key' => $key, 'type' => $f[0], 'label' => $f[1], 'options' => $f[3] ?? null );
		}
		$catalog[ $id ] = array( 'label' => $d[0], 'icon' => $d[1], 'where' => $d[2], 'fields' => $fields );
	}
	$data = array(
		'catalog'  => $catalog,
		'defaults' => array( 'header' => ka_hb_default_layout( 'header' ), 'footer' => ka_hb_default_layout( 'footer' ) ),
		'items'    => ka_hb_item_defaults(),
		'rows'     => ka_hb_rows(),
	);
	wp_add_inline_script( 'customize-controls', 'window.KA_HB=' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) . ';', 'before' );

	$css = <<<'CSS'
.customize-control-ka_builder { padding: 0 !important; border: 0 !important; background: none !important; }
.ka-hb-open { display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 12px; background: #fff; border: 1px solid #e2e4e7; }
.ka-hb-open__icon { flex: none; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 9px; background: #fdf7df; color: #7a640d; font-size: 20px; }
.ka-hb-open__text { flex: 1; display: grid; gap: 2px; }
.ka-hb-open__title { font-size: 13px; font-weight: 600; color: #1d2327; }
.ka-hb-open__desc { font-size: 12px; color: #646970; }
.ka-hb-open__btn { border-radius: 7px !important; }
/* Bottom panel. */
.ka-hb-panel { position: absolute; left: 0; right: 0; bottom: 0; z-index: 30; background: #fff; border-top: 1px solid #dcdcde; box-shadow: 0 -10px 30px rgba(0,0,0,.12); color: #1d2327; font-size: 13px; }
.ka-hb-panel[hidden] { display: none; }
/* Shorten the preview so the page ends above the panel (WordPress sets height: 100%, so bottom alone is not enough). */
.wp-full-overlay.ka-hb-on #customize-preview { bottom: var(--ka-hb-h, 0px); height: calc(100% - var(--ka-hb-h, 0px)); }
.wp-full-overlay.ka-hb-on.preview-mobile #customize-preview { height: min(860px, calc(100% - var(--ka-hb-h, 0px) - 40px)); }
.wp-full-overlay.ka-hb-on.preview-tablet #customize-preview { height: min(1104px, calc(100% - var(--ka-hb-h, 0px) - 40px)); }
.ka-hb-bar { display: flex; align-items: center; gap: 16px; padding: 0 14px; border-bottom: 1px solid #f0f0f1; }
.ka-hb-tabs { display: flex; gap: 6px; }
.ka-hb-tabs button { display: flex; align-items: center; gap: 8px; padding: 14px 14px 12px; border: 0; border-bottom: 2px solid transparent; background: none; color: #3c434a; font: 700 12px/1 inherit; letter-spacing: .06em; text-transform: uppercase; cursor: pointer; }
.ka-hb-tabs button.is-active { color: #7a640d; border-bottom-color: #7a640d; }
.ka-hb-tabs .dashicons { width: 18px; height: 18px; font-size: 18px; }
.ka-hb-name { font-weight: 600; color: #1d2327; }
.ka-hb-hint { flex: 1; color: #787c82; }
.ka-hb-bar .button { display: inline-flex; align-items: center; gap: 4px; border-radius: 6px; }
.ka-hb-bar .button .dashicons { width: 16px; height: 16px; font-size: 16px; }
.ka-hb-reset { border: 0 !important; background: none !important; box-shadow: none !important; color: #1d2327 !important; }
.ka-hb-grid { display: grid; grid-template-columns: 150px repeat(3, minmax(0, 1fr)); gap: 8px; padding: 12px 14px 14px; max-height: 42vh; overflow: auto; }
.ka-hb-rowhead { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 0 10px 0 14px; border-radius: 8px; background: #f0f0f1; font-weight: 600; font-size: 14px; }
.ka-hb-zone { position: relative; display: flex; align-items: center; gap: 6px; min-height: 52px; padding: 6px 8px; border: 1px dashed #c3c4c7; border-radius: 8px; background: #fbfbfc; transition: border-color .15s, background .15s; }
.ka-hb-zone.is-over, .ka-hb-zone:hover { border-color: #7a640d; background: #fffbea; }
.ka-hb-items { flex: 1; min-width: 0; min-height: 36px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; direction: rtl; }
.ka-hb-items[data-zone=end] { justify-content: flex-end; }
.ka-hb-items[data-zone=center] { justify-content: center; }
.ka-hb-items:empty::before { content: attr(data-label); direction: ltr; color: #a7aaad; padding: 0 4px; }
.ka-hb-add, .ka-hb-icon { flex: none; display: inline-flex; align-items: center; justify-content: center; padding: 0; border: 0; background: none; color: #50575e; cursor: pointer; border-radius: 50%; }
.ka-hb-add { width: 28px; height: 28px; border: 1px solid #c3c4c7; background: #fff; color: #7a640d; }
.ka-hb-add:hover { background: #7a640d; border-color: #7a640d; color: #fff; }
.ka-hb-icon { width: 24px; height: 24px; }
.ka-hb-icon:hover { background: #f0f0f1; color: #1d2327; }
.ka-hb-add .dashicons, .ka-hb-icon .dashicons { width: 18px; height: 18px; font-size: 18px; }
.ka-hb-chip { direction: ltr; display: inline-flex; align-items: center; gap: 6px; padding: 5px 4px 5px 10px; border: 1px solid #c3c4c7; border-radius: 6px; background: #fff; box-shadow: 0 1px 1px rgba(0,0,0,.04); font-size: 13px; font-weight: 500; white-space: nowrap; cursor: grab; user-select: none; }
.ka-hb-chip:hover { border-color: #8c8f94; }
.ka-hb-chip { max-width: 100%; min-width: 0; box-sizing: border-box; }
.ka-hb-chip > span:not(.dashicons) { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
.ka-hb-chip > .dashicons, .ka-hb-chip > .ka-hb-icon { flex: none; }
.ka-hb-zone { min-width: 0; overflow: hidden; }
.ka-hb-zone { container-type: inline-size; }
@container (max-width: 190px) { .ka-hb-zone .ka-hb-chip { gap: 2px; padding-left: 8px; } .ka-hb-zone .ka-hb-chip > .dashicons:first-child { display: none; } .ka-hb-zone .ka-hb-icon { width: 20px; } }
.ka-hb-chip > .dashicons { width: 18px; height: 18px; font-size: 18px; color: #50575e; }
.ka-hb-chip.ui-sortable-helper { cursor: grabbing; box-shadow: 0 8px 20px rgba(0,0,0,.18); border-color: #7a640d; }
.ka-hb-ph { display: inline-block; width: 90px; height: 32px; border: 2px dashed #7a640d; border-radius: 6px; background: #fdf7df; visibility: visible !important; }
.ka-hb-poolhead { display: flex; align-items: center; padding: 0 14px; font-weight: 600; color: #3c434a; font-size: 14px; }
.ka-hb-pool { grid-column: span 3; display: flex; flex-wrap: wrap; gap: 6px; min-height: 44px; padding: 6px 8px; border-radius: 8px; background: #f6f7f7; align-items: center; }
.ka-hb-pool:empty::before { content: "All items are in use."; color: #a7aaad; }
.ka-hb-pool.ka-hb-items { direction: ltr; justify-content: flex-start; }
.ka-hb-pop { position: absolute; z-index: 40; width: 280px; max-height: 60vh; overflow: auto; padding: 12px; border: 1px solid #dcdcde; border-radius: 10px; background: #fff; box-shadow: 0 12px 34px rgba(0,0,0,.2); }
.ka-hb-pop[hidden] { display: none; }
.ka-hb-pop h4 { margin: 0 0 10px; font-size: 13px; }
.ka-hb-pop label { display: grid; gap: 4px; margin-bottom: 10px; font-weight: 600; font-size: 12px; color: #3c434a; }
.ka-hb-pop label.is-check { display: flex; align-items: center; gap: 8px; }
.ka-hb-pop input[type=text], .ka-hb-pop input[type=url], .ka-hb-pop input[type=number], .ka-hb-pop select, .ka-hb-pop textarea { width: 100%; max-width: none; border-radius: 6px; font-weight: 400; }
.ka-hb-pop textarea { min-height: 90px; font: 12px/1.5 Menlo, Consolas, monospace; }
.ka-hb-pop .ka-hb-color { display: flex; align-items: center; gap: 8px; }
.ka-hb-pop input[type=color] { width: 44px; height: 30px; padding: 2px; border: 1px solid #dcdcde; border-radius: 6px; background: #fff; cursor: pointer; }
.ka-hb-pop .ka-hb-color.is-empty input[type=color] { opacity: .35; }
.ka-hb-pop .ka-hb-color small { color: #787c82; font-weight: 400; }
.ka-hb-pop .ka-hb-color.is-transparent input[type=color] { opacity: .35; background-image: linear-gradient(45deg, #ccc 25%, transparent 25%, transparent 75%, #ccc 75%), linear-gradient(45deg, #ccc 25%, #fff 25%, #fff 75%, #ccc 75%); background-size: 10px 10px; background-position: 0 0, 5px 5px; }
.ka-hb-menu { display: grid; gap: 2px; }
.ka-hb-menu button { display: flex; align-items: center; gap: 8px; padding: 8px; border: 0; border-radius: 6px; background: none; text-align: left; font: 500 13px/1.2 inherit; cursor: pointer; }
.ka-hb-menu button:hover { background: #fdf7df; color: #7a640d; }
.ka-hb-pop .ka-hb-empty { color: #787c82; }
@media (max-width: 1200px) { .ka-hb-hint { display: none; } .ka-hb-grid { grid-template-columns: 96px repeat(3, minmax(0, 1fr)); } .ka-hb-rowhead { font-size: 13px; padding: 0 6px 0 10px; } }
CSS;
	wp_add_inline_style( 'customize-controls', $css );

	$js = <<<'JS'
( function ( api, $ ) {
	var D = window.KA_HB, ROWS = D.rows;
	var ZONES = [ [ 'end', 'Left' ], [ 'center', 'Center' ], [ 'start', 'Right' ] ]; /* Shown as on the (right-to-left) site. */
	var esc = function ( s ) { return String( s == null ? '' : s ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } ); };
	var clone = function ( o ) { return JSON.parse( JSON.stringify( o ) ); };
	var parse = function ( v, def ) {
		var o = null;
		try { o = typeof v === 'string' && v ? JSON.parse( v ) : ( v && typeof v === 'object' ? v : null ); } catch ( e ) {}
		o = o || clone( def );
		[ 'desktop', 'mobile' ].forEach( function ( d ) {
			o[ d ] = o[ d ] || {};
			Object.keys( ROWS ).forEach( function ( r ) {
				o[ d ][ r ] = o[ d ][ r ] || {};
				[ 'start', 'center', 'end' ].forEach( function ( z ) { o[ d ][ r ][ z ] = ( o[ d ][ r ][ z ] || [] ).slice(); } );
			} );
		} );
		o.rows = o.rows || {};
		Object.keys( ROWS ).forEach( function ( r ) { o.rows[ r ] = $.extend( { bg: '', color: '', pad: '' }, o.rows[ r ] ); } );
		return o;
	};
	var panels = [];

	api.controlConstructor.ka_builder = api.Control.extend( {
		ready: function () {
			var c = this, type = c.params.builder, def = D.defaults[ type ];
			var layout = parse( c.settings.layout.get(), def );
			var items = function () {
				var o = {};
				try { o = JSON.parse( c.settings.items.get() || '{}' ) || {}; } catch ( e ) {}
				var out = clone( D.items );
				Object.keys( o ).forEach( function ( k ) { out[ k ] = $.extend( out[ k ] || {}, o[ k ] ); } );
				return out;
			};
			var dev = 'desktop';
			var allowed = Object.keys( D.catalog ).filter( function ( id ) { return D.catalog[ id ].where.indexOf( type ) > -1; } );

			/* Panel markup. */
			var p = $( '<div class="ka-hb-panel" hidden></div>' );
			p.append( '<div class="ka-hb-bar"><div class="ka-hb-tabs" role="tablist"><button type="button" data-dev="desktop"><span class="dashicons dashicons-desktop"></span>Desktop</button><button type="button" data-dev="mobile"><span class="dashicons dashicons-smartphone"></span>Tablet / Mobile</button></div><span class="ka-hb-name">' + ( type === 'header' ? 'Header' : 'Footer' ) + '</span><span class="ka-hb-hint">Drag items between zones. Empty rows are hidden.</span><button type="button" class="button ka-hb-reset"><span class="dashicons dashicons-image-rotate"></span>Reset</button><button type="button" class="button ka-hb-hide"><span class="dashicons dashicons-arrow-down-alt2"></span>Hide</button></div>' );
			var grid = $( '<div class="ka-hb-grid"></div>' ).appendTo( p );
			Object.keys( ROWS ).forEach( function ( r ) {
				grid.append( '<div class="ka-hb-rowhead">' + esc( ROWS[ r ] ) + '<button type="button" class="ka-hb-icon ka-hb-rowset" data-row="' + r + '" title="Row settings" aria-label="' + esc( ROWS[ r ] ) + ' settings"><span class="dashicons dashicons-admin-generic"></span></button></div>' );
				ZONES.forEach( function ( z ) {
					grid.append( '<div class="ka-hb-zone"><div class="ka-hb-items" data-row="' + r + '" data-zone="' + z[ 0 ] + '" data-label="' + z[ 1 ] + '"></div><button type="button" class="ka-hb-add" data-row="' + r + '" data-zone="' + z[ 0 ] + '" title="Add item" aria-label="Add item to ' + esc( ROWS[ r ] ) + ', ' + z[ 1 ] + '"><span class="dashicons dashicons-plus-alt2"></span></button></div>' );
				} );
			} );
			grid.append( '<div class="ka-hb-poolhead">Available items</div><div class="ka-hb-pool ka-hb-items" data-pool="1"></div>' );
			var pop = $( '<div class="ka-hb-pop" hidden></div>' ).appendTo( p );
			$( '.wp-full-overlay' ).first().append( p );
			panels.push( p );

			var chip = function ( id, inZone ) {
				var it = D.catalog[ id ];
				return '<div class="ka-hb-chip" data-item="' + id + '"><span class="dashicons dashicons-' + it.icon + '"></span><span>' + esc( it.label ) + '</span>' +
					( it.fields.length ? '<button type="button" class="ka-hb-icon ka-hb-itemset" title="Settings" aria-label="' + esc( it.label ) + ' settings"><span class="dashicons dashicons-admin-generic"></span></button>' : '' ) +
					( inZone ? '<button type="button" class="ka-hb-icon ka-hb-remove" title="Remove" aria-label="Remove ' + esc( it.label ) + '"><span class="dashicons dashicons-no-alt"></span></button>' : '' ) + '</div>';
			};
			var used = function () {
				var u = [];
				Object.keys( ROWS ).forEach( function ( r ) { [ 'start', 'center', 'end' ].forEach( function ( z ) { u = u.concat( layout[ dev ][ r ][ z ] ); } ); } );
				return u;
			};
			var draw = function () {
				p.find( '.ka-hb-items[data-row]' ).each( function () {
					var list = layout[ dev ][ this.dataset.row ][ this.dataset.zone ];
					this.innerHTML = list.map( function ( id ) { return chip( id, true ); } ).join( '' );
				} );
				var u = used();
				p.find( '.ka-hb-pool' ).html( allowed.filter( function ( id ) { return u.indexOf( id ) < 0; } ).map( function ( id ) { return chip( id, false ); } ).join( '' ) );
				p.find( '.ka-hb-tabs button' ).each( function () {
					var on = this.dataset.dev === dev;
					this.classList.toggle( 'is-active', on );
					this.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				} );
				p.find( '.ka-hb-items' ).sortable( 'refresh' );
			};
			var save = function () {
				c.settings.layout.set( JSON.stringify( layout ) );
				draw();
			};
			var collect = function () {
				p.find( '.ka-hb-items[data-row]' ).each( function () {
					layout[ dev ][ this.dataset.row ][ this.dataset.zone ] = $( this ).children( '.ka-hb-chip' ).map( function () { return this.dataset.item; } ).get();
				} );
				save();
			};
			p.find( '.ka-hb-items' ).sortable( {
				connectWith: p.find( '.ka-hb-items' ),
				items: '> .ka-hb-chip',
				cancel: 'button',
				placeholder: 'ka-hb-ph',
				tolerance: 'pointer',
				distance: 4,
				over: function () { $( this ).closest( '.ka-hb-zone' ).addClass( 'is-over' ); },
				out: function () { $( this ).closest( '.ka-hb-zone' ).removeClass( 'is-over' ); },
				stop: function () { p.find( '.ka-hb-zone' ).removeClass( 'is-over' ); collect(); }
			} );

			/* Popover (settings / add menu). */
			var closePop = function () { pop.attr( 'hidden', true ).empty(); };
			var openPop = function ( btn, html ) {
				pop.html( html ).removeAttr( 'hidden' );
				var pr = p[ 0 ].getBoundingClientRect(), br = btn.getBoundingClientRect();
				var left = Math.min( Math.max( 8, br.left - pr.left - 120 ), pr.width - pop.outerWidth() - 8 );
				pop.css( { left: left, bottom: pr.bottom - br.top + 6, top: 'auto' } );
				pop.find( 'input,select,textarea,button' ).first().trigger( 'focus' );
			};
			var field = function ( f, v ) {
				var id = 'ka-hb-f-' + f.key;
				if ( f.type === 'checkbox' ) { return '<label class="is-check"><input type="checkbox" data-key="' + f.key + '"' + ( v && v !== '0' ? ' checked' : '' ) + '>' + esc( f.label ) + '</label>'; }
				if ( f.type === 'select' ) { return '<label>' + esc( f.label ) + '<select data-key="' + f.key + '">' + Object.keys( f.options ).map( function ( k ) { return '<option value="' + esc( k ) + '"' + ( k === v ? ' selected' : '' ) + '>' + esc( f.options[ k ] ) + '</option>'; } ).join( '' ) + '</select></label>'; }
				if ( f.type === 'textarea' ) { return '<label>' + esc( f.label ) + '<textarea data-key="' + f.key + '" dir="auto">' + esc( v ) + '</textarea></label>'; }
				if ( f.type === 'color' ) { var tr = 'transparent' === v; return '<label>' + esc( f.label ) + '<span class="ka-hb-color' + ( v ? '' : ' is-empty' ) + ( tr ? ' is-transparent' : '' ) + '"><input type="color" data-key="' + f.key + '" value="' + esc( v && ! tr ? v : '#ffffff' ) + '"><button type="button" class="button-link ka-hb-clear" data-key="' + f.key + '">Default</button><button type="button" class="button-link ka-hb-transparent" data-key="' + f.key + '">Transparent</button>' + ( v ? ( tr ? '<small>Transparent</small>' : '' ) : '<small>Using the default</small>' ) + '</span></label>'; }
				return '<label>' + esc( f.label ) + '<input type="' + ( f.type === 'number' ? 'number' : ( f.type === 'url' ? 'text' : 'text' ) ) + '" data-key="' + f.key + '" value="' + esc( v ) + '" dir="auto"' + ( f.type === 'url' ? ' placeholder="https://…"' : '' ) + '></label>';
			};
			var timer = 0, popTarget = null;
			p.on( 'click', '.ka-hb-itemset', function ( e ) {
				e.stopPropagation();
				var id = $( this ).closest( '.ka-hb-chip' ).data( 'item' ), it = D.catalog[ id ], vals = items()[ id ] || {};
				popTarget = { item: id };
				openPop( this, '<h4>' + esc( it.label ) + '</h4>' + it.fields.map( function ( f ) { return field( f, vals[ f.key ] ); } ).join( '' ) );
			} );
			p.on( 'click', '.ka-hb-rowset', function ( e ) {
				e.stopPropagation();
				var r = this.dataset.row, v = layout.rows[ r ];
				popTarget = { row: r };
				openPop( this, '<h4>' + esc( ROWS[ r ] ) + '</h4>' + field( { key: 'bg', type: 'color', label: 'Background' }, v.bg ) + field( { key: 'color', type: 'color', label: 'Text colour' }, v.color ) + field( { key: 'pad', type: 'number', label: 'Top & bottom spacing (px)' }, v.pad ) );
			} );
			p.on( 'click', '.ka-hb-add', function ( e ) {
				e.stopPropagation();
				var u = used(), free = allowed.filter( function ( id ) { return u.indexOf( id ) < 0; } );
				popTarget = { add: [ this.dataset.row, this.dataset.zone ] };
				openPop( this, '<h4>Add item</h4>' + ( free.length ? '<div class="ka-hb-menu">' + free.map( function ( id ) { return '<button type="button" data-add="' + id + '"><span class="dashicons dashicons-' + D.catalog[ id ].icon + '"></span>' + esc( D.catalog[ id ].label ) + '</button>'; } ).join( '' ) + '</div>' : '<p class="ka-hb-empty">All items are already in use.</p>' ) );
			} );
			pop.on( 'click', '[data-add]', function () {
				var t = popTarget.add;
				layout[ dev ][ t[ 0 ] ][ t[ 1 ] ].push( this.dataset.add );
				closePop();
				save();
			} );
			var setVal = function ( key, val ) {
				if ( ! popTarget ) { return; }
				if ( popTarget.row ) {
					layout.rows[ popTarget.row ][ key ] = val;
					c.settings.layout.set( JSON.stringify( layout ) );
				} else if ( popTarget.item ) {
					var all = {};
					try { all = JSON.parse( c.settings.items.get() || '{}' ) || {}; } catch ( e ) {}
					all[ popTarget.item ] = $.extend( items()[ popTarget.item ], all[ popTarget.item ] || {} );
					all[ popTarget.item ][ key ] = val;
					c.settings.items.set( JSON.stringify( all ) );
				}
			};
			pop.on( 'input change', 'input,select,textarea', function ( e ) {
				var el = this, val = el.type === 'checkbox' ? ( el.checked ? 1 : 0 ) : el.value;
				if ( el.type === 'color' ) { $( el ).closest( '.ka-hb-color' ).removeClass( 'is-empty is-transparent' ).find( 'small' ).remove(); }
				clearTimeout( timer );
				timer = setTimeout( function () { setVal( el.dataset.key, val ); }, e.type === 'change' ? 0 : 450 );
			} );
			pop.on( 'click', '.ka-hb-clear', function () {
				$( this ).closest( '.ka-hb-color' ).addClass( 'is-empty' ).removeClass( 'is-transparent' ).find( 'small' ).remove();
				$( this ).closest( '.ka-hb-color' ).append( '<small>Using the default</small>' );
				setVal( this.dataset.key, '' );
			} );
			pop.on( 'click', '.ka-hb-transparent', function () {
				var box = $( this ).closest( '.ka-hb-color' );
				box.removeClass( 'is-empty' ).addClass( 'is-transparent' ).find( 'small' ).remove();
				box.append( '<small>Transparent</small>' );
				setVal( this.dataset.key, 'transparent' );
			} );
			pop.on( 'click', function ( e ) { e.stopPropagation(); } );
			$( document ).on( 'click', function () { if ( ! pop.attr( 'hidden' ) ) { closePop(); } } );
			p.on( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { closePop(); } } );

			p.on( 'click', '.ka-hb-remove', function () {
				var id = $( this ).closest( '.ka-hb-chip' ).data( 'item' );
				Object.keys( ROWS ).forEach( function ( r ) { [ 'start', 'center', 'end' ].forEach( function ( z ) { layout[ dev ][ r ][ z ] = layout[ dev ][ r ][ z ].filter( function ( x ) { return x !== id; } ); } ); } );
				save();
			} );
			p.on( 'click', '.ka-hb-reset', function () {
				if ( window.confirm( 'Reset the ' + type + ' layout to the original design? Item settings (links, texts) are kept.' ) ) {
					layout = parse( null, def );
					save();
				}
			} );

			/* Device tabs follow the preview device and switch it. */
			p.on( 'click', '.ka-hb-tabs button', function () { if ( api.previewedDevice ) api.previewedDevice.set( this.dataset.dev === 'mobile' ? 'mobile' : 'desktop' ); } );
			var follow = function ( d ) { dev = d === 'desktop' ? 'desktop' : 'mobile'; closePop(); draw(); };
			var device = function () { return api.previewedDevice ? api.previewedDevice.get() : 'desktop'; };
			/* The preview device exists only once the Customizer is ready. */
			var whenReady = function ( fn ) { if ( api.previewedDevice ) { fn(); } else { api.bind( 'ready', fn ); } };
			whenReady( function () { api.previewedDevice.bind( follow ); } );

			/* Open with the section; Hide button; size the preview above it. */
			var overlay = $( '.wp-full-overlay' ).first();
			var fit = function () { overlay[ 0 ].style.setProperty( '--ka-hb-h', p.is( '[hidden]' ) ? '0px' : p.outerHeight() + 'px' ); };
			var open = function () {
				panels.forEach( function ( q ) { if ( q !== p ) { q.attr( 'hidden', true ); } } );
				p.removeAttr( 'hidden' );
				overlay.addClass( 'ka-hb-on' );
				follow( device() );
				fit();
			};
			var close = function () {
				closePop();
				p.attr( 'hidden', true );
				if ( ! panels.some( function ( q ) { return ! q.is( '[hidden]' ); } ) ) { overlay.removeClass( 'ka-hb-on' ); }
				fit();
			};
			p.on( 'click', '.ka-hb-hide', close );
			c.container.on( 'click', '.ka-hb-open__btn', open );
			$( window ).on( 'resize', function () { if ( ! p.is( '[hidden]' ) ) { fit(); } } );
			api.section( c.section(), function ( s ) { s.expanded.bind( function ( on ) { if ( on ) { open(); } else { close(); } } ); } );

			c.settings.layout.bind( function ( v ) { var n = parse( v, def ); if ( JSON.stringify( n ) !== JSON.stringify( layout ) ) { layout = n; draw(); } } );
			draw();
		}
	} );
} )( wp.customize, jQuery );
JS;
	wp_add_inline_script( 'customize-controls', $js );
} );
