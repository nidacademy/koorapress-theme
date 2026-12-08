<?php
/**
 * Page settings (owner, 2026-12-08, PS1-PS12 in analysis/customizer-options.md).
 *
 * Customizer → Pages (pages) and Article page (news articles) set the look of every page;
 * the "Page settings" panel in the editor (assets/page-settings.js) overrides it for one page.
 * Every editor choice starts on "" = Default = the Customizer value.
 *
 * Output: classes on <body> (read by front.css "Page settings"), plus server-side removal of
 * the header, footer, sidebar and featured image blocks the settings turn off.
 */
defined( 'ABSPATH' ) || exit;

/** Editor choices per meta key: value => label. "" (Default) is added by the editor. */
function ka_ps_choices( $type ) {
	$layout = 'post' === $type
		? array( 'side' => 'As the site', 'left' => 'Left sidebar', 'right' => 'Right sidebar', 'full' => 'Full width', 'narrow' => 'Narrow' )
		: array( 'normal' => 'Normal', 'narrow' => 'Narrow', 'full' => 'Full width', 'left' => 'Left sidebar', 'right' => 'Right sidebar' );
	return array(
		'_ka_ps_th'     => array( 'on' => 'Enable', 'off' => 'Disable' ),
		'_ka_ps_title'  => array( 'show' => 'Enable', 'hide' => 'Disable' ),
		'_ka_ps_layout' => $layout,
		'_ka_ps_style'  => array( 'boxed' => 'Boxed', 'unboxed' => 'Unboxed' ),
		'_ka_ps_space'  => array( 'both' => 'Enable', 'none' => 'Disable', 'top' => 'Top only', 'bottom' => 'Bottom only' ),
		'_ka_ps_img'    => array( 'show' => 'Enable', 'hide' => 'Disable' ),
	);
}

/* Meta: one string per choice, plus classes and the header/footer switches. */
add_action( 'init', function () {
	foreach ( array( 'page', 'post' ) as $type ) {
		foreach ( ka_ps_choices( $type ) as $key => $choices ) {
			register_post_meta( $type, $key, array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => function ( $v ) use ( $choices ) {
					$v = (string) $v;
					return isset( $choices[ $v ] ) ? $v : '';
				},
				'auth_callback'     => function ( $allowed, $key, $id ) {
					return current_user_can( 'edit_post', $id );
				},
			) );
		}
		register_post_meta( $type, '_ka_ps_class', array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => function ( $v ) {
				return implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $v ) ) ) );
			},
			'auth_callback'     => function ( $allowed, $key, $id ) {
				return current_user_can( 'edit_post', $id );
			},
		) );
		foreach ( array( '_ka_ps_nohead', '_ka_ps_nofoot' ) as $key ) {
			register_post_meta( $type, $key, array(
				'type'          => 'boolean',
				'single'        => true,
				'default'       => false,
				'show_in_rest'  => true,
				'auth_callback' => function ( $allowed, $key, $id ) {
					return current_user_can( 'edit_post', $id );
				},
			) );
		}
	}
} );

/** Settings of the page being shown, or null on other screens. Customizer value unless the page has its own. */
function ka_ps_state() {
	static $state = false;
	if ( false !== $state ) {
		return $state;
	}
	$state = null;
	if ( is_admin() || ! function_exists( 'ka_cz_get' ) || ! ( is_page() || is_singular( 'post' ) ) || is_front_page() ) {
		return $state;
	}
	$id   = (int) get_queried_object_id();
	$type = is_page() ? 'page' : 'post';
	$pre  = 'page' === $type ? 'pg_' : 'ap_';
	$own  = function ( $key ) use ( $id, $type ) {
		$v       = (string) get_post_meta( $id, $key, true );
		$choices = ka_ps_choices( $type )[ $key ];
		return isset( $choices[ $v ] ) ? $v : '';
	};
	$pick = function ( $key, $setting, $default ) use ( $own ) {
		$v = $own( $key );
		if ( '' !== $v ) {
			return $v;
		}
		$v = (string) ka_cz_get( $setting );
		return '' !== $v ? $v : $default;
	};
	/* Pages on another template (home, matches, tables) keep their own layout: only the header, spacing and switches apply. */
	$wide = 'page' === $type && '' !== (string) get_page_template_slug( $id ) && 'default' !== get_page_template_slug( $id );
	$img  = $own( '_ka_ps_img' );
	if ( '' === $img ) {
		$img = 'page' === $type ? ( 'show' === ka_cz_get( 'pg_img' ) ? 'show' : 'hide' ) : ( ka_opt_on( 'art_image' ) ? 'show' : 'hide' );
	}
	$state = array(
		'type'   => $type,
		'wide'   => $wide,
		'th'     => $pick( '_ka_ps_th', $pre . 'th', 'off' ),
		'title'  => $pick( '_ka_ps_title', $pre . 'title', 'show' ),
		'layout' => $pick( '_ka_ps_layout', $pre . 'layout', 'post' === $type ? 'side' : 'normal' ),
		'style'  => $pick( '_ka_ps_style', $pre . 'style', 'boxed' ),
		'space'  => $pick( '_ka_ps_space', $pre . 'space', 'both' ),
		'img'    => $img,
		'own'    => '' !== $own( '_ka_ps_img' ),
		'class'  => (string) get_post_meta( $id, '_ka_ps_class', true ),
		'nohead' => (bool) get_post_meta( $id, '_ka_ps_nohead', true ),
		'nofoot' => (bool) get_post_meta( $id, '_ka_ps_nofoot', true ),
	);
	/* The photo goes full width behind a see-through header (when there is one). */
	$state['hero'] = ! $wide && 'on' === $state['th'] && 'show' === $state['img'] && ! $state['nohead'] && has_post_thumbnail( $id );
	return $state;
}

/* Body classes for front.css. */
add_filter( 'body_class', function ( $c ) {
	$s = ka_ps_state();
	if ( ! $s ) {
		return $c;
	}
	$c[] = 'ka-ps';
	$c[] = 'ka-psp-' . $s['space'];
	if ( 'on' === $s['th'] && ! $s['nohead'] ) {
		$c[] = 'ka-th';
		if ( $s['hero'] ) {
			$c[] = 'ka-th-hero';
		}
		if ( ka_opt_on( 'header_sticky' ) ) {
			$c[] = 'ka-th-sticky';
		}
	}
	if ( ! $s['wide'] ) {
		$c[] = 'ka-pl-' . $s['layout'];
		$c[] = 'ka-pst-' . $s['style'];
		if ( 'hide' === $s['title'] ) {
			$c[] = 'ka-pt-hide';
		}
		/* An article's own choice beats Article page → Featured image (a CSS rule). */
		if ( 'post' === $s['type'] && $s['own'] ) {
			$c[] = 'ka-pimg-' . $s['img'];
		}
	}
	if ( $s['nohead'] ) {
		$c[] = 'ka-no-header';
	}
	if ( $s['nofoot'] ) {
		$c[] = 'ka-no-footer';
	}
	foreach ( preg_split( '/\s+/', $s['class'] ) as $cls ) {
		if ( '' !== $cls ) {
			$c[] = sanitize_html_class( $cls );
		}
	}
	return $c;
} );

/* Header and footer switches. */
add_filter( 'render_block_kora-arabs/site-header', function ( $html ) {
	$s = ka_ps_state();
	return ( $s && $s['nohead'] ) ? '' : $html;
}, 20 );
add_filter( 'render_block_kora-arabs/site-footer', function ( $html ) {
	$s = ka_ps_state();
	return ( $s && $s['nofoot'] ) ? '' : $html;
}, 20 );

/* Sidebar: pages show it only with a sidebar layout; articles drop it with Full width and Narrow (so its ads don't load hidden). */
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	if ( 'sidebar' !== ( $block['attrs']['slug'] ?? '' ) ) {
		return $html;
	}
	$s = ka_ps_state();
	if ( ! $s || $s['wide'] ) {
		return $html;
	}
	if ( 'page' === $s['type'] && false !== strpos( $block['attrs']['className'] ?? '', 'ka-page-side' ) ) {
		return in_array( $s['layout'], array( 'left', 'right' ), true ) ? $html : '';
	}
	if ( 'post' === $s['type'] && in_array( $s['layout'], array( 'full', 'narrow' ), true ) ) {
		return '';
	}
	return $html;
}, 10, 2 );

/* Featured image: the page's photo (in the box, or full width at the top behind a see-through header). */
add_filter( 'render_block_core/post-featured-image', function ( $html, $block ) {
	$cls  = (string) ( $block['attrs']['className'] ?? '' );
	$hero = false !== strpos( $cls, 'ka-page-hero' );
	if ( ! $hero && false === strpos( $cls, 'ka-page-img' ) ) {
		return $html;
	}
	$s = ka_ps_state();
	if ( ! $s ) {
		return '';
	}
	if ( $hero ) {
		return $s['hero'] ? $html : '';
	}
	return ( 'show' === $s['img'] && ! $s['hero'] ) ? $html : '';
}, 5, 2 );

/* Customizer: a "Pages" section, and the same choices for articles in "Article page". */
add_filter( 'ka_cz_schema_base', function ( $schema ) {
	$sizes = function ( $pre, $body, $hero_sel ) {
		return array(
			array( 'id' => $pre . 'narrow', 'type' => 'range', 'tab' => 'design', 'label' => 'Narrow layout width', 'desc' => 'Text width with the Narrow layout.', 'device' => 'all', 'min' => 480, 'max' => 900, 'step' => 10, 'unit' => 'px', 'default' => 640, 'css' => array( $body, '--ka-ps-narrow', true ) ),
			array( 'id' => $pre . 'top', 'type' => 'range', 'tab' => 'design', 'label' => 'Space above the content', 'device' => 'both', 'min' => 0, 'max' => 120, 'step' => 2, 'unit' => 'px', 'default' => 24, 'default_m' => 24, 'css' => array( $body, '--ka-ps-top', true ) ),
			array( 'id' => $pre . 'bot', 'type' => 'range', 'tab' => 'design', 'label' => 'Space below the content', 'desc' => 'Between the content and the footer.', 'device' => 'both', 'min' => 0, 'max' => 120, 'step' => 2, 'unit' => 'px', 'default' => 48, 'default_m' => 48, 'css' => array( $body, '--ka-ps-bot', true ) ),
			array( 'id' => $pre . 'hero_h', 'type' => 'range', 'tab' => 'design', 'label' => 'Photo height behind the header', 'desc' => 'With Transparent header and Featured image on.', 'device' => 'both', 'min' => 200, 'max' => 800, 'step' => 10, 'unit' => 'px', 'default' => 460, 'default_m' => 280, 'focus' => $hero_sel, 'css' => array( $body, '--ka-ps-hero', true ) ),
		);
	};
	$th_look = array(
		array( 'id' => 'th_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Transparent header: text colour', 'desc' => 'Menu, icons and site name while the header is see-through. White suits a photo at the top.', 'default' => '', 'focus' => '.ka-site-header', 'css' => array( 'body.ka-th:not(.ka-th-solid) .ka-site-header, body.ka-th:not(.ka-th-solid) .ka-site-header :is(a, button, .wp-block-navigation-item__content, .ka-brandtext__name, .ka-brandtext__tag)', 'color', true ) ),
		array( 'id' => 'th_logo', 'type' => 'select', 'tab' => 'design', 'label' => 'Transparent header: logo', 'default' => 'normal', 'focus' => '.ka-site-header .wp-block-site-logo', 'decl' => array( 'body.ka-th:not(.ka-th-solid) .ka-site-header .wp-block-site-logo img', array( 'white' => 'filter:brightness(0) invert(1)!important' ) ), 'choices' => array( 'normal' => 'As uploaded', 'white' => 'White' ) ),
		array( 'id' => 'th_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Transparent header: background after scrolling', 'desc' => 'With Sticky header on. Empty = the header\'s own colour.', 'default' => '', 'focus' => '.ka-site-header', 'css' => array( 'body.ka-th.ka-th-solid .ka-site-header', 'background-color', true ) ),
	);
	$schema['ka_plain'] = array(
		'title'    => 'Pages',
		'icon'     => 'admin-page',
		'desc'     => 'About, contact, privacy and other pages. Each page can change these in the editor, in Page settings. Home, matches and tables pages keep their own layout.',
		'priority' => 25,
		'focus'    => 'main .ka-page-box',
		'url'      => 'page',
		'go'       => true,
		'controls' => array_merge(
			array(
				array( 'id' => 'pg_th', 'type' => 'select', 'tab' => 'general', 'label' => 'Transparent header', 'desc' => 'The header sits over the top of the page with no background, and gets it back when you scroll. Best with Featured image on: the photo then goes full width behind the header.', 'default' => 'off', 'refresh' => true, 'focus' => '.ka-site-header', 'choices' => array( 'off' => 'Off', 'on' => 'On' ) ),
				array( 'id' => 'pg_title', 'type' => 'select', 'tab' => 'general', 'label' => 'Page title', 'default' => 'show', 'refresh' => true, 'focus' => 'main .ka-page-box .wp-block-post-title', 'choices' => array( 'show' => 'Show', 'hide' => 'Hide' ) ),
				array( 'id' => 'pg_layout', 'type' => 'select', 'tab' => 'general', 'label' => 'Page layout', 'desc' => 'The sidebar is the site sidebar (ads and trending). On phones it goes under the page.', 'default' => 'normal', 'refresh' => true, 'choices' => array( 'normal' => 'Normal', 'narrow' => 'Narrow', 'full' => 'Full width', 'left' => 'Left sidebar', 'right' => 'Right sidebar' ) ),
				array( 'id' => 'pg_style', 'type' => 'select', 'tab' => 'general', 'label' => 'Content style', 'default' => 'boxed', 'refresh' => true, 'choices' => array( 'boxed' => 'Boxed (white card)', 'unboxed' => 'Unboxed (on the page background)' ) ),
				array( 'id' => 'pg_space', 'type' => 'select', 'tab' => 'general', 'label' => 'Content vertical spacing', 'default' => 'both', 'refresh' => true, 'choices' => array( 'both' => 'Top and bottom', 'top' => 'Top only', 'bottom' => 'Bottom only', 'none' => 'None' ) ),
				array( 'id' => 'pg_img', 'type' => 'select', 'tab' => 'general', 'label' => 'Featured image', 'desc' => 'Above the title.', 'default' => 'hide', 'refresh' => true, 'choices' => array( 'hide' => 'Hide', 'show' => 'Show' ) ),
				array( 'id' => 'pg_c_page', 'same' => 'plain_bg', 'tab' => 'design', 'label' => 'Page background colour' ),
				array( 'id' => 'pg_box_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Box background', 'desc' => 'Boxed style. Empty = Colours → Card background.', 'default' => '', 'focus' => 'main .ka-page-box', 'css' => array( 'body.page.ka-pst-boxed .ka-page-box', 'background-color', true ) ),
				array( 'id' => 'pg_pad', 'type' => 'range', 'tab' => 'design', 'label' => 'Space inside the box', 'device' => 'both', 'min' => 0, 'max' => 64, 'step' => 2, 'unit' => 'px', 'default' => 32, 'default_m' => 32, 'focus' => 'main .ka-page-box', 'css' => array( 'body.page .ka-page-box', 'padding', true ) ),
				array( 'id' => 'pg_title_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Title size', 'device' => 'both', 'min' => 18, 'max' => 56, 'step' => 1, 'unit' => 'px', 'default' => 32, 'default_m' => 26, 'focus' => 'main .ka-page-box .wp-block-post-title', 'css' => array( 'body.page .ka-page-box .wp-block-post-title', 'font-size', true ) ),
				array( 'id' => 'pg_side_w', 'type' => 'range', 'tab' => 'design', 'label' => 'Sidebar width', 'desc' => 'With a sidebar layout, on computers.', 'device' => 'all', 'min' => 240, 'max' => 480, 'step' => 10, 'unit' => 'px', 'default' => 340, 'css' => array( 'body.page', '--ka-ps-side', true ) ),
				array( 'id' => 'pg_img_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Featured image corners', 'device' => 'all', 'min' => 0, 'max' => 32, 'step' => 1, 'unit' => 'px', 'default' => 8, 'focus' => 'main .ka-page-img', 'css' => array( 'body.page .ka-page-img img', 'border-radius', true ) ),
			),
			$sizes( 'pg_', 'body.page', '.ka-page-hero' ),
			$th_look
		),
	);
	if ( ! empty( $schema['ka_article'] ) ) {
		$same = array();
		foreach ( $th_look as $c ) {
			$same[] = array( 'id' => 'ap_' . $c['id'], 'same' => $c['id'], 'tab' => 'design', 'label' => $c['label'], 'desc' => 'Same setting as in Pages.' );
		}
		$schema['ka_article']['controls'] = array_merge(
			array(
				array( 'id' => 'ap_th', 'type' => 'select', 'tab' => 'general', 'label' => 'Transparent header', 'desc' => 'The header sits over the top of the article. With the featured image on, the photo goes full width behind it.', 'default' => 'off', 'refresh' => true, 'focus' => '.ka-site-header', 'choices' => array( 'off' => 'Off', 'on' => 'On' ) ),
				array( 'id' => 'ap_title', 'type' => 'select', 'tab' => 'general', 'label' => 'Article title', 'desc' => 'Hidden titles stay readable for search engines and screen readers.', 'default' => 'show', 'refresh' => true, 'focus' => '.ka-article .wp-block-post-title', 'choices' => array( 'show' => 'Show', 'hide' => 'Hide' ) ),
				array( 'id' => 'ap_layout', 'type' => 'select', 'tab' => 'general', 'label' => 'Article layout', 'desc' => '"As the site" follows Layout & style → Sidebar.', 'default' => 'side', 'refresh' => true, 'choices' => array( 'side' => 'As the site', 'left' => 'Left sidebar', 'right' => 'Right sidebar', 'full' => 'Full width, no sidebar', 'narrow' => 'Narrow, no sidebar' ) ),
				array( 'id' => 'ap_style', 'type' => 'select', 'tab' => 'general', 'label' => 'Content style', 'default' => 'boxed', 'refresh' => true, 'focus' => '.ka-article', 'choices' => array( 'boxed' => 'Boxed (white card)', 'unboxed' => 'Unboxed (on the page background)' ) ),
				array( 'id' => 'ap_space', 'type' => 'select', 'tab' => 'general', 'label' => 'Content vertical spacing', 'default' => 'both', 'refresh' => true, 'choices' => array( 'both' => 'Top and bottom', 'top' => 'Top only', 'bottom' => 'Bottom only', 'none' => 'None' ) ),
			),
			$schema['ka_article']['controls'],
			$sizes( 'ap_', 'body.single-post', '.ka-page-hero' ),
			$same
		);
	}
	return $schema;
} );

/* The editor panel. */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, array( 'page', 'post' ), true ) ) {
		return;
	}
	wp_enqueue_script( 'ka-page-settings', KA_URL . 'assets/page-settings.js', array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data' ), KA_VERSION, true );
	wp_add_inline_script( 'ka-page-settings', 'window.KA_PS = ' . wp_json_encode( array(
		'choices'   => array( 'page' => ka_ps_choices( 'page' ), 'post' => ka_ps_choices( 'post' ) ),
		'customize' => array(
			'page' => admin_url( 'customize.php?autofocus[section]=ka_plain' ),
			'post' => admin_url( 'customize.php?autofocus[section]=ka_article' ),
		),
	) ) . ';', 'before' );
} );
