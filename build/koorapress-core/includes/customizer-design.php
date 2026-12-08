<?php
/**
 * Customizer design sections (Appearance → Customize).
 *
 * One schema drives everything: the Customizer controls, the CSS printed on the site,
 * the live preview, and which part of the site each section shows in the preview.
 * Nothing changes on the site until a value differs from its default.
 */
defined( 'ABSPATH' ) || exit;

/** Page that shows the day's match list (falls back to the home page). */
function ka_cz_matches_url() {
	global $wpdb;
	$front = (int) get_option( 'page_on_front' );
	$id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s AND ID <> %d ORDER BY menu_order, ID LIMIT 1", '%kora-arabs/ps-scores%', $front ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return $id ? get_permalink( $id ) : home_url( '/' );
}

function ka_cz_article_url() {
	$p = get_posts( array( 'numberposts' => 1, 'fields' => 'ids' ) );
	return $p ? get_permalink( $p[0] ) : home_url( '/' );
}

/** Fonts for the text and headline font settings (assets/designs.css; Google fonts load only when chosen). */
/** A hex colour or the word "transparent" (Customizer colour controls and builder colours). Anything else is empty. */
function ka_sanitize_color_t( $v ) {
	$v = trim( (string) $v );
	if ( 'transparent' === strtolower( $v ) ) {
		return 'transparent';
	}
	return (string) sanitize_hex_color( $v );
}

/** Social accounts in Site Identity (SI4); keys match the Social icons builder item. */
function ka_si_services() {
	return array(
		'facebook'  => 'Facebook',
		'x'         => 'X',
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'tiktok'    => 'TikTok',
		'snapchat'  => 'Snapchat',
		'telegram'  => 'Telegram',
		'whatsapp'  => 'WhatsApp channel',
	);
}

function ka_cz_font_choices() {
	return array(
		'plex'    => 'IBM Plex Sans Arabic',
		'cairo'   => 'Cairo',
		'tajawal' => 'Tajawal',
		'almarai' => 'Almarai',
		'kufi'    => 'Noto Kufi Arabic',
		'readex'  => 'Readex Pro',
		'messiri' => 'El Messiri',
		'rubik'   => 'Rubik',
	);
}

/**
 * Sections and their controls.
 * Control keys: id, type (toggle|color|range|text|textarea|url|email|select|logo: image with crop tool, saved in 'option'), attr (select: sets data-ka-{attr} on <html>), choices, tab (general|design), label, desc,
 * default, default_m (phone default for ranges with 'device' => 'both'),
 * css  => [selector, property|[properties], important?, media?]  (color / range; media wraps the rule, e.g. '(min-width:782px)')
 * off  => [selector, declarations]                       (toggle: CSS used when switched off)
 * text => selector                                       (text shown live in the preview)
 * option => existing option name, refresh => reload preview instead of live CSS.
 * same => id of another control: a second control for the same saved value (only id, tab, label, desc, focus of its own).
 */
function ka_cz_schema_base() {
	$hide = 'display:none!important';
	/* A border set for one part: thickness (as now / none / 1-4px) and, unless $color is false, its colour. $side: top, bottom, inline-start... */
	$border = function ( $id, $label, $sel, $side = '', $color = true, $focus = '' ) {
		$pre = $side ? 'border-' . $side . '-' : 'border-';
		$map = array( 'none' => $pre . 'style:none!important' );
		foreach ( array( 1, 2, 3, 4 ) as $n ) {
			$map[ (string) $n ] = $pre . 'style:solid!important;' . $pre . 'width:' . $n . 'px!important';
		}
		$out = array(
			array( 'id' => $id . '_bw', 'type' => 'select', 'tab' => 'design', 'label' => $label, 'default' => 'auto', 'focus' => $focus ? $focus : $sel, 'decl' => array( $sel, $map ), 'choices' => array( 'auto' => 'As now', 'none' => 'No border', '1' => 'Thin (1px)', '2' => 'Medium (2px)', '3' => 'Thick (3px)', '4' => 'Extra thick (4px)' ) ),
		);
		if ( $color ) {
			$out[] = array( 'id' => $id . '_bc', 'type' => 'color', 'tab' => 'design', 'label' => $label . ' colour', 'desc' => 'Shows when there is a border (pick a thickness above to add one).', 'default' => '', 'focus' => $focus ? $focus : $sel, 'css' => array( $sel, $pre . 'color', true ) );
		}
		return $out;
	};
	/* Site Identity social accounts (SI4): one link each, used by every Social icons item. */
	$social = array();
	foreach ( ka_si_services() as $key => $name ) {
		$social[] = array( 'id' => 'si_' . $key, 'type' => 'url', 'tab' => 'general', 'label' => $name, 'desc' => 'facebook' === $key ? 'Social accounts: entered once, used by every Social icons item in the header and footer. A link typed in the item itself still wins.' : '', 'default' => '', 'placeholder' => 'https://', 'refresh' => true );
	}
	return array(
		'title_tagline' => array( // WordPress's own section, with KooraPress controls added (owner, 2026-12-03: SI1-SI8).
			'title'    => 'Site Identity',
			'icon'     => 'id',
			'priority' => 1,
			'focus'    => '.ka-site-header .wp-block-site-logo',
			'url'      => 'home',
			'existing' => true,
			'tag'      => array( 'blogname' => 'general', 'blogdescription' => 'general', 'ka_cz_ctl_si_icon' => 'general' ),
			'controls' => array_merge(
				array(
					array( 'id' => 'si_logo', 'same' => 'header_logo_img', 'tab' => 'general', 'label' => 'Logo', 'desc' => 'Same setting as in Header. Its width and padding are in Header.' ),
					array( 'id' => 'si_flogo', 'same' => 'foot_logo_img', 'tab' => 'general', 'label' => 'Footer logo', 'desc' => 'Same setting as in Footer. Leave empty to use the logo.' ),
					array( 'id' => 'si_dlogo', 'option' => 'ka_dark_logo', 'type' => 'logo', 'tab' => 'general', 'label' => 'Dark mode logo', 'desc' => 'Shown in the header instead of the logo while the page is dark. Leave empty to keep the logo. Dark mode is switched on in Reading extras.', 'default' => '', 'focus' => '.ka-site-header .wp-block-site-logo' ),
					array( 'id' => 'si_text', 'type' => 'select', 'tab' => 'general', 'label' => 'Site name in the header', 'default' => 'off', 'refresh' => true, 'focus' => '.ka-site-header', 'choices' => array( 'off' => 'Hidden (logo only)', 'beside' => 'Beside the logo', 'only' => 'Instead of the logo' ) ),
					array( 'id' => 'si_tag', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Tagline under the site name', 'desc' => 'Shows when the site name is in the header.', 'default' => 0, 'refresh' => true, 'focus' => '.ka-site-header' ),
				),
				$social,
				array(
					array( 'id' => 'si_email', 'type' => 'email', 'tab' => 'general', 'label' => 'Contact email', 'desc' => 'Shown by the "About & contact" item of the header and footer builders.', 'default' => '', 'placeholder' => 'name@example.com', 'refresh' => true ),
					array( 'id' => 'si_about', 'type' => 'textarea', 'tab' => 'general', 'label' => 'About the site', 'desc' => 'One or two lines, shown by the "About & contact" item.', 'default' => '', 'placeholder' => 'موقع عربي لأخبار كرة القدم والنتائج المباشرة.', 'refresh' => true ),
					array( 'id' => 'si_copy', 'type' => 'text', 'tab' => 'general', 'label' => 'Copyright text', 'desc' => 'Used by every Copyright item. {year} = this year, {site} = the site title. Empty = the text set in the item.', 'default' => '', 'placeholder' => '© {year} {site}. كل الحقوق محفوظة', 'refresh' => true, 'focus' => '.ka-copyright' ),
					array( 'id' => 'si_font', 'type' => 'select', 'tab' => 'design', 'label' => 'Site name font', 'attr' => 'brandfont', 'default' => 'same', 'focus' => '.ka-brandtext', 'choices' => array( 'same' => 'Same as the site' ) + ka_cz_font_choices() ),
					array( 'id' => 'si_size', 'type' => 'range', 'tab' => 'design', 'label' => 'Site name size', 'device' => 'both', 'min' => 14, 'max' => 48, 'step' => 1, 'unit' => 'px', 'default' => 24, 'default_m' => 20, 'focus' => '.ka-brandtext', 'css' => array( '.ka-brandtext__name', 'font-size', true ) ),
					array( 'id' => 'si_weight', 'type' => 'select', 'tab' => 'design', 'label' => 'Site name weight', 'default' => '800', 'focus' => '.ka-brandtext', 'decl' => array( '.ka-brandtext__name', array( '400' => 'font-weight:400!important', '500' => 'font-weight:500!important', '700' => 'font-weight:700!important', '800' => 'font-weight:800!important', '900' => 'font-weight:900!important' ) ), 'choices' => array( '400' => 'Regular', '500' => 'Medium', '700' => 'Bold', '800' => 'Extra bold', '900' => 'Black' ) ),
					array( 'id' => 'si_color', 'type' => 'color', 'tab' => 'design', 'label' => 'Site name colour', 'desc' => 'Empty = the header text colour.', 'default' => '', 'focus' => '.ka-brandtext', 'css' => array( '.ka-brandtext__name', 'color', true ) ),
					array( 'id' => 'si_tsize', 'type' => 'range', 'tab' => 'design', 'label' => 'Tagline size', 'device' => 'both', 'min' => 10, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 13, 'default_m' => 12, 'focus' => '.ka-brandtext', 'css' => array( '.ka-brandtext__tag', 'font-size', true ) ),
					array( 'id' => 'si_tcolor', 'type' => 'color', 'tab' => 'design', 'label' => 'Tagline colour', 'desc' => 'Empty = the site name colour, a little lighter.', 'default' => '', 'focus' => '.ka-brandtext', 'css' => array( '.ka-brandtext__tag', 'color', true ) ),
					array( 'id' => 'si_brand', 'same' => 'c_brand', 'tab' => 'design', 'label' => 'Brand colour', 'desc' => 'Same setting as in Colours.' ),
				)
			),
		),
		'ka_designs' => array( // Registered in designs.php.
			'title'    => 'Ready designs',
			'icon'     => 'admin-appearance',
			'priority' => 1,
			'focus'    => 'main',
			'url'      => 'home',
			'existing' => true,
			'tag'      => array( 'ka_design' => 'general' ),
			'controls' => array(
				array( 'id' => 'design_mode', 'type' => 'select', 'tab' => 'general', 'label' => 'When you pick a design, change', 'default' => 'all', 'choices' => array( 'all' => 'Everything (layout and colours)', 'layout' => 'Layout only (keep my colours)', 'colours' => 'Colours only (keep my layout)' ) ),
				array( 'id' => 'rd_look', 'same' => 'look', 'tab' => 'design', 'label' => 'Card and title style' ),
				array( 'id' => 'rd_brand', 'same' => 'c_brand', 'tab' => 'design', 'label' => 'Brand colour' ),
				array( 'id' => 'rd_font', 'same' => 'font', 'tab' => 'design', 'label' => 'Text font' ),
				array( 'id' => 'rd_preset', 'same' => 'c_preset', 'tab' => 'design', 'label' => 'Colour preset' ),
			),
		),
		'ka_layout'  => array(
			'title'    => 'Layout & style',
			'icon'     => 'layout',
			'desc'     => 'How the pages are arranged and how the pieces look. A ready design fills these in; change any of them afterwards. On phones the pages always stack.',
			'priority' => 2,
			'focus'    => 'main',
			'url'      => 'home',
			'controls' => array(
				array( 'id' => 'lay_hero', 'type' => 'select', 'tab' => 'general', 'label' => 'Top of the home page', 'attr' => 'hero', 'default' => 'classic', 'focus' => '.ka-home-hero', 'choices' => array( 'classic' => 'Main story, two beside it, leagues list', 'wide' => 'Main story full width, two under it', 'split' => 'Newspaper: photo beside a big headline', 'half' => 'Main story on one half, two on the other' ) ),
				array( 'id' => 'lay_leagues', 'type' => 'select', 'tab' => 'general', 'label' => 'Leagues list', 'attr' => 'leagues', 'default' => 'list', 'focus' => '.ka-home-hero .ka-complist', 'choices' => array( 'list' => 'List', 'chips' => 'Row of chips', 'tiles' => 'Tiles' ) ),
				array( 'id' => 'lay_news', 'type' => 'select', 'tab' => 'general', 'label' => 'News sections', 'attr' => 'news', 'default' => 'grid', 'focus' => '.wp-block-column .wp-block-post-template.columns-3', 'choices' => array( 'grid' => 'Grid, three per row', 'feature' => 'One big story, then two per row', 'list' => 'List, photo beside the headline' ) ),
				array( 'id' => 'lay_side', 'type' => 'select', 'tab' => 'general', 'label' => 'Sidebar', 'desc' => 'Article pages keep their sidebar beside the text when "Below the news" is chosen.', 'attr' => 'side', 'default' => 'left', 'focus' => '.wp-block-group.alignwide .ka-card-pad', 'choices' => array( 'left' => 'On the left', 'right' => 'On the right', 'below' => 'Below the news' ) ),
				array( 'id' => 'lay_archive', 'type' => 'select', 'tab' => 'general', 'label' => 'News and category pages', 'attr' => 'archive', 'default' => 'list', 'url' => 'news', 'focus' => 'main', 'choices' => array( 'list' => 'List of rows', 'grid' => 'Grid of cards' ) ),
				array( 'id' => 'wide_w', 'type' => 'range', 'tab' => 'general', 'label' => 'Site width', 'desc' => 'How wide the page gets on large screens.', 'device' => 'all', 'min' => 960, 'max' => 1800, 'step' => 10, 'unit' => 'px', 'default' => 1312, 'css' => array( 'body', '--wp--style--global--wide-size', true ) ),
				array( 'id' => 'content_w', 'type' => 'range', 'tab' => 'general', 'label' => 'Text width on plain pages', 'desc' => 'About us, privacy and other pages without a sidebar.', 'device' => 'all', 'min' => 600, 'max' => 1100, 'step' => 10, 'unit' => 'px', 'default' => 780, 'css' => array( 'body', '--wp--style--global--content-size', true ) ),
				array( 'id' => 'side_w', 'type' => 'range', 'tab' => 'general', 'label' => 'Sidebar width', 'desc' => 'On computers. The news column takes the rest.', 'device' => 'all', 'min' => 22, 'max' => 40, 'step' => 1, 'unit' => '%', 'default' => 32, 'focus' => 'main .wp-block-columns', 'css' => array( ':is(.entry-content > .wp-block-group.alignwide > .wp-block-columns, main > .wp-block-columns.alignwide):not(.ka-home-hero) > .wp-block-column:last-child', 'flex-basis', true, '(min-width:782px)' ) ),
				array( 'id' => 'col_gap', 'type' => 'range', 'tab' => 'general', 'label' => 'Space between columns', 'device' => 'all', 'min' => 8, 'max' => 64, 'step' => 2, 'unit' => 'px', 'default' => 24, 'css' => array( 'main .wp-block-columns.alignwide, .wp-block-post-content > .alignwide > .wp-block-columns', 'column-gap', true ) ),
				array( 'id' => 'sec_gap', 'type' => 'range', 'tab' => 'general', 'label' => 'Space between home sections', 'desc' => 'Makes every gap on the home page the same.', 'device' => 'both', 'min' => 8, 'max' => 96, 'step' => 2, 'unit' => 'px', 'default' => 32, 'default_m' => 24, 'css' => array( 'body.home .wp-block-post-content > .alignwide:not(:first-child)', 'margin-top', true ) ),
				array( 'id' => 'boxed', 'type' => 'select', 'tab' => 'general', 'label' => 'Boxed layout', 'desc' => 'The whole site in a centred box with space around it, on computers.', 'attr' => 'boxed', 'default' => 'off', 'choices' => array( 'off' => 'Off (full width)', 'on' => 'On' ) ),
				array( 'id' => 'cols', 'type' => 'select', 'tab' => 'general', 'label' => 'News cards per row', 'desc' => 'On computers, in the news sections with a grid.', 'attr' => 'cols', 'default' => 'auto', 'focus' => '.wp-block-post-template.columns-3', 'choices' => array( 'auto' => 'Three (as now)', '2' => 'Two', '4' => 'Four' ) ),
				array( 'id' => 'card_pad', 'type' => 'range', 'tab' => 'general', 'label' => 'Space inside cards', 'device' => 'both', 'min' => 8, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 16, 'default_m' => 16, 'css' => array( '.ka-card-pad, .ka-row-card, .ka-post-card .ka-post-card__body', 'padding', true ) ),
				array( 'id' => 'look', 'type' => 'select', 'tab' => 'design', 'label' => 'Card and title style', 'attr' => 'look', 'default' => 'classic', 'choices' => array( 'classic' => 'Classic: white cards', 'night' => 'Stadium: headlines on the photos, glowing scores (made for dark colours)', 'pitch' => 'Pitch: green labels, scoreboard scores', 'daily' => 'Newspaper: no boxes, lines between stories', 'clean' => 'Soft: floating cards, rounded photos, pill tabs', 'outline' => 'Outlined: thin border, no shadow, brand border on hover', 'magazine' => 'Magazine: no box, big rounded photo, coloured category', 'photo' => 'Photo cards: headline on the photo (any colours)', 'bold' => 'Bold: thick outline with a solid offset shadow', 'accent' => 'Accent: brand stripe on top, category chip', 'portal' => 'Portal: square cards, black labels on photos, grey title bars, match strip with league names', 'premium' => 'Premium: top competitions beside the main story, title bars over each league, sidebar beside every section' ), 'refresh' => true ),
				array( 'id' => 'lay_c_page', 'same' => 'c_page', 'tab' => 'design', 'label' => 'Page background', 'desc' => 'Behind the cards. Same setting as in Colours.' ),
				array( 'id' => 'plain_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Other pages background colour', 'desc' => 'مباريات اليوم, جدول الترتيب, قائمة الدوريات, about, privacy and other pages. Empty = the site colour (Colours → Page background).', 'default' => '', 'url' => 'matches', 'focus' => 'main', 'css' => array( 'body.page:not(.home)', '--wp--preset--color--page', true ) ),
				array( 'id' => 'bg_pat', 'type' => 'select', 'tab' => 'design', 'label' => 'Page background pattern', 'attr' => 'bgpat', 'default' => 'none', 'choices' => array( 'none' => 'None', 'dots' => 'Dots', 'lines' => 'Pitch lines', 'soft' => 'Soft brand glow at the top' ) ),
				array( 'id' => 'bg_img', 'type' => 'image', 'tab' => 'design', 'label' => 'Page background image', 'desc' => 'Shown behind the cards. Use a light, quiet image.', 'default' => '', 'css' => array( 'body', 'background-image', true ) ),
				array( 'id' => 'bg_fix', 'type' => 'select', 'tab' => 'design', 'label' => 'Background image', 'attr' => 'bgfix', 'default' => 'scroll', 'choices' => array( 'scroll' => 'Scrolls with the page', 'fixed' => 'Stays in place', 'cover' => 'Fills the screen once' ) ),
				array( 'id' => 'boxed_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Colour around the box', 'desc' => 'Only with Boxed layout.', 'default' => '#dde1e6', 'css' => array( 'html:root', '--ka-outer' ) ),
				array( 'id' => 'lay_c_card', 'same' => 'c_card', 'tab' => 'design', 'label' => 'Card background', 'focus' => '.ka-post-card, .ka-row-card, .ka-card-pad' ),
				array( 'id' => 'lay_c_text', 'same' => 'c_text', 'tab' => 'design', 'label' => 'Text colour' ),
				array( 'id' => 'lay_c_head', 'same' => 'c_head', 'tab' => 'design', 'label' => 'Headline colour', 'focus' => '.ka-section-head' ),
				array( 'id' => 'lay_c_muted', 'same' => 'c_muted', 'tab' => 'design', 'label' => 'Soft text colour', 'desc' => 'Summaries and secondary text.' ),
				array( 'id' => 'lay_c_brand', 'same' => 'c_brand', 'tab' => 'design', 'label' => 'Brand colour', 'desc' => 'Score badges, buttons, active tabs.', 'focus' => '.ka-ps__days' ),
				array( 'id' => 'lay_c_line', 'same' => 'c_line', 'tab' => 'design', 'label' => 'Lines and borders' ),
				array( 'id' => 'lay_radius', 'same' => 'c_radius', 'tab' => 'design', 'label' => 'Card corners', 'focus' => '.ka-post-card, .ka-row-card, .ka-card-pad' ),
				array( 'id' => 'lay_shadow', 'same' => 'card_shadow', 'tab' => 'design', 'label' => 'Card shadow', 'focus' => '.ka-post-card, .ka-row-card, .ka-card-pad' ),
				array( 'id' => 'lay_border', 'same' => 'card_border', 'tab' => 'design', 'label' => 'Card border', 'focus' => '.ka-post-card, .ka-row-card, .ka-card-pad' ),
				array( 'id' => 'logo', 'type' => 'select', 'tab' => 'design', 'label' => 'Logo colour', 'desc' => 'White suits a dark header or footer.', 'attr' => 'logo', 'default' => 'normal', 'focus' => '.ka-site-header .wp-block-site-logo', 'choices' => array( 'normal' => 'As uploaded', 'white' => 'White lettering' ) ),
				...$border( 'box', 'Content box border', '.ka-card-pad' ),
			),
		),
		'ka_type'    => array(
			'title'    => 'Fonts & text',
			'icon'     => 'editor-textcolor',
			'desc'     => 'Fonts and text sizes across the site.',
			'priority' => 3,
			'focus'    => 'main',
			'url'      => 'article',
			'controls' => array(
				array( 'id' => 'font', 'type' => 'select', 'tab' => 'design', 'label' => 'Text font', 'desc' => 'Fonts from Google load only when chosen.', 'attr' => 'font', 'default' => 'plex', 'choices' => ka_cz_font_choices() ),
				array( 'id' => 'font_head', 'type' => 'select', 'tab' => 'general', 'label' => 'Headline font', 'desc' => 'Titles and headlines. A different font here gives headlines more character.', 'attr' => 'hfont', 'default' => 'same', 'choices' => array( 'same' => 'Same as the text font' ) + ka_cz_font_choices() ),
				array( 'id' => 'head_w', 'type' => 'select', 'tab' => 'general', 'label' => 'Headline weight', 'attr' => 'hw', 'default' => '700', 'choices' => array( '500' => 'Medium', '600' => 'Semi-bold', '700' => 'Bold (as now)', '800' => 'Extra bold', '900' => 'Black' ) ),
				array( 'id' => 'nums', 'type' => 'select', 'tab' => 'general', 'label' => 'Numbers', 'desc' => 'Scores, dates, times and tables.', 'attr' => 'nums', 'default' => 'western', 'choices' => array( 'western' => 'Western: 0123456789 (as now)', 'arabic' => 'Arabic-Indic: ٠١٢٣٤٥٦٧٨٩' ) ),
				array( 'id' => 'base_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Text size across the site', 'device' => 'both', 'min' => 14, 'max' => 20, 'step' => 1, 'unit' => 'px', 'default' => 16, 'default_m' => 16, 'css' => array( 'body', 'font-size', true ) ),
				array( 'id' => 'news_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'News headline size', 'device' => 'both', 'min' => 13, 'max' => 26, 'step' => 1, 'unit' => 'px', 'default' => 16, 'default_m' => 16, 'css' => array( '.ka-post-card .wp-block-post-title, .ka-row-card .wp-block-post-title', 'font-size', true ) ),
				array( 'id' => 'sec_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Section title size', 'device' => 'both', 'min' => 15, 'max' => 32, 'step' => 1, 'unit' => 'px', 'default' => 21, 'default_m' => 21, 'css' => array( '.ka-section-head h2, .ka-section-head h3, .ka-section-title', 'font-size', true ) ),
				array( 'id' => 'base_lh', 'type' => 'range', 'tab' => 'design', 'label' => 'Line height across the site', 'device' => 'all', 'min' => 1.3, 'max' => 2.2, 'step' => 0.05, 'unit' => '', 'default' => 1.6, 'css' => array( 'body', 'line-height' ) ),
				array( 'id' => 'menu_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Menu text size', 'device' => 'all', 'min' => 12, 'max' => 22, 'step' => 1, 'unit' => 'px', 'default' => 16, 'focus' => '.ka-site-header', 'css' => array( '.ka-site-header .wp-block-navigation-item__content', 'font-size', true ) ),
				array( 'id' => 'menu_w', 'type' => 'select', 'tab' => 'design', 'label' => 'Menu text weight', 'attr' => 'mw', 'default' => 'auto', 'focus' => '.ka-site-header', 'choices' => array( 'auto' => 'As now', '400' => 'Regular', '600' => 'Semi-bold', '800' => 'Extra bold' ) ),
				array( 'id' => 'art_h1', 'type' => 'range', 'tab' => 'design', 'label' => 'Article title size', 'device' => 'both', 'min' => 20, 'max' => 48, 'step' => 1, 'unit' => 'px', 'default' => 32, 'default_m' => 24, 'url' => 'article', 'focus' => '.ka-article .wp-block-post-title', 'css' => array( '.ka-article h1.wp-block-post-title', 'font-size', true ) ),
				array( 'id' => 'art_h2', 'type' => 'range', 'tab' => 'design', 'label' => 'Article subheading size (H2)', 'device' => 'both', 'min' => 16, 'max' => 36, 'step' => 1, 'unit' => 'px', 'default' => 24, 'default_m' => 21, 'url' => 'article', 'focus' => '.ka-article .wp-block-post-content', 'css' => array( '.wp-block-post-content h2', 'font-size', true ) ),
				array( 'id' => 'art_h3', 'type' => 'range', 'tab' => 'design', 'label' => 'Article small subheading size (H3)', 'device' => 'both', 'min' => 15, 'max' => 30, 'step' => 1, 'unit' => 'px', 'default' => 20, 'default_m' => 19, 'url' => 'article', 'focus' => '.ka-article .wp-block-post-content', 'css' => array( '.wp-block-post-content h3', 'font-size', true ) ),
			),
		),
		'ka_cards'   => array(
			'title'    => 'Cards & photos',
			'icon'     => 'format-image',
			'desc'     => 'The news cards and their photos, everywhere on the site.',
			'priority' => 4,
			'focus'    => '.ka-post-card, .ka-row-card',
			'url'      => 'news',
			'go'       => true,
			'controls' => array(
				array( 'id' => 'img_ratio', 'type' => 'select', 'tab' => 'general', 'label' => 'Photo shape', 'attr' => 'ratio', 'default' => 'auto', 'choices' => array( 'auto' => 'Wide 16:9 (as now)', '32' => 'Photo 3:2', '43' => 'Classic 4:3', '11' => 'Square', '219' => 'Cinema 21:9' ) ),
				array( 'id' => 'card_cat', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Category label', 'default' => 1, 'off' => array( ':is(.ka-post-card, .ka-row-card, .ka-hero-card) .wp-block-post-terms', $hide ) ),
				array( 'id' => 'card_date', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Date', 'default' => 1, 'off' => array( ':is(.ka-post-card, .ka-row-card, .ka-hero-card) .wp-block-post-date', $hide ) ),
				array( 'id' => 'card_excerpt', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Short summary', 'desc' => 'Under the headline in news lists, on computers.', 'default' => 1, 'url' => 'news', 'off' => array( ':is(.ka-post-card, .ka-row-card) .wp-block-post-excerpt', $hide ) ),
				array( 'id' => 'card_rtime', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Reading time', 'desc' => 'Next to the date, e.g. "3 دقائق قراءة".', 'default' => 0, 'refresh' => true ),
				array( 'id' => 'card_author', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Author name', 'desc' => 'Next to the date.', 'default' => 0, 'refresh' => true ),
				array( 'id' => 'card_lines', 'type' => 'range', 'tab' => 'general', 'label' => 'Summary: most lines', 'device' => 'all', 'min' => 1, 'max' => 4, 'step' => 1, 'unit' => '', 'default' => 4, 'url' => 'news', 'css' => array( 'html:root', '--ka-xlines' ) ),
				array( 'id' => 'card_hover', 'type' => 'select', 'tab' => 'general', 'label' => 'When the mouse is over a card', 'attr' => 'hover', 'default' => 'auto', 'choices' => array( 'auto' => 'Underline the headline (as now)', 'zoom' => 'Zoom into the photo', 'lift' => 'Lift the card', 'none' => 'Nothing' ) ),
				array( 'id' => 'cards_c_page', 'same' => 'c_page', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'Behind the cards, on the whole site. Same setting as in Colours and Layout & style.' ),
				array( 'id' => 'card_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'News card background', 'desc' => 'Only the news cards. Empty = the site card colour (Layout & style → Card background), which also colours the header and other boxes.', 'default' => '', 'css' => array( ':is(.ka-post-card, .ka-row-card, .ka-news__list a)', 'background-color', true ) ),
				array( 'id' => 'img_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Photo corners', 'device' => 'all', 'min' => 0, 'max' => 30, 'step' => 1, 'unit' => 'px', 'default' => 10, 'css' => array( ':is(.ka-post-card, .ka-row-card) .wp-block-post-featured-image :is(img, a), .ka-news__list img', 'border-radius', true ) ),
				array( 'id' => 'cat_style', 'type' => 'select', 'tab' => 'design', 'label' => 'Category label style', 'attr' => 'catstyle', 'default' => 'auto', 'choices' => array( 'auto' => 'As the card style', 'text' => 'Coloured text', 'chip' => 'Chip', 'photo' => 'Chip on the photo' ) ),
				array( 'id' => 'img_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Photo background', 'desc' => 'Shown while photos load, and behind photos with see-through parts.', 'default' => '', 'css' => array( ':is(.ka-post-card, .ka-row-card) .wp-block-post-featured-image', 'background-color', true ) ),
				array( 'id' => 'card_shadow', 'type' => 'select', 'tab' => 'design', 'label' => 'Card shadow', 'attr' => 'shadow', 'default' => 'auto', 'choices' => array( 'auto' => 'As the card style', 'none' => 'None', 'soft' => 'Soft', 'strong' => 'Strong' ) ),
				array( 'id' => 'card_border', 'type' => 'select', 'tab' => 'design', 'label' => 'Card border', 'attr' => 'cborder', 'default' => 'auto', 'choices' => array( 'auto' => 'As the card style', 'none' => 'None', 'line' => 'Thin line' ) ),
				...$border( 'card', 'Card border', ':is(.ka-post-card, .ka-row-card)' ),
			),
		),
		'ka_titles'  => array(
			'title'    => 'Titles & buttons',
			'icon'     => 'heading',
			'desc'     => 'Section titles, buttons and "more" links.',
			'priority' => 5,
			'focus'    => '.ka-section-head',
			'url'      => 'home',
			'controls' => array(
				array( 'id' => 'sect_style', 'type' => 'select', 'tab' => 'general', 'label' => 'Section title style', 'attr' => 'sect', 'default' => 'auto', 'choices' => array( 'auto' => 'As the card style', 'line' => 'Line under the title row', 'bar' => 'Short coloured bar under the title', 'side' => 'Coloured stripe beside the title', 'block' => 'Title on a coloured block', 'plain' => 'Plain, no line' ) ),
				array( 'id' => 'more', 'type' => 'select', 'tab' => 'general', 'label' => '"More" links', 'desc' => 'The المزيد link beside section titles.', 'attr' => 'more', 'default' => 'auto', 'focus' => '.ka-more-link', 'choices' => array( 'auto' => 'Text with arrow (as now)', 'button' => 'Small rounded button', 'plain' => 'Text only' ) ),
				array( 'id' => 'btn_shape', 'type' => 'select', 'tab' => 'general', 'label' => 'Button shape', 'attr' => 'btn', 'default' => 'auto', 'focus' => '.wp-element-button, .ka-btn', 'choices' => array( 'auto' => 'As now', 'square' => 'Square corners', 'rounded' => 'Rounded', 'pill' => 'Pill' ) ),
				array( 'id' => 'btn_fill', 'type' => 'select', 'tab' => 'general', 'label' => 'Button style', 'attr' => 'btnfill', 'default' => 'auto', 'focus' => '.wp-element-button, .ka-btn', 'choices' => array( 'auto' => 'As now', 'filled' => 'Filled with the brand colour', 'outline' => 'Outline' ) ),
				array( 'id' => 'title_icon', 'type' => 'select', 'tab' => 'general', 'label' => 'Icon before section titles', 'attr' => 'ticon', 'default' => 'none', 'choices' => array( 'none' => 'None', 'ball' => 'Ball', 'trophy' => 'Trophy', 'dot' => 'Brand dot' ) ),
				array( 'id' => 'btn_size', 'type' => 'select', 'tab' => 'design', 'label' => 'Button size', 'attr' => 'bsize', 'default' => 'auto', 'focus' => '.wp-element-button, .ka-btn', 'choices' => array( 'auto' => 'As now', 'sm' => 'Small', 'lg' => 'Large' ) ),
				array( 'id' => 'btn_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Button background', 'desc' => 'Empty = brand colour.', 'default' => '', 'focus' => '.wp-element-button, .ka-btn', 'css' => array( ':is(.wp-element-button, .wp-block-button__link, .ka-btn--brand)', 'background-color', true ) ),
				array( 'id' => 'btn_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Button text', 'default' => '', 'focus' => '.wp-element-button, .ka-btn', 'css' => array( ':is(.wp-element-button, .wp-block-button__link, .ka-btn--brand)', 'color', true ) ),
				array( 'id' => 'btn_hover', 'type' => 'color', 'tab' => 'design', 'label' => 'Button background on hover', 'default' => '', 'focus' => '.wp-element-button, .ka-btn', 'css' => array( ':is(.wp-element-button, .wp-block-button__link, .ka-btn--brand):hover', 'background-color', true ) ),
				array( 'id' => 'sect_accent', 'type' => 'color', 'tab' => 'design', 'label' => 'Title accent colour', 'desc' => 'The line, bar, stripe or block of the section title style, also with "As the card style". Empty = as the style.', 'default' => '', 'css' => array( 'html:root', '--ka-accent' ) ),
			),
		),
		'ka_extras'  => array(
			'title'    => 'Reading extras',
			'icon'     => 'visibility',
			'desc'     => 'Small helpers for readers. Each one is light and loads nothing extra.',
			'priority' => 6,
			'focus'    => 'body',
			'url'      => 'article',
			'controls' => array(
				array( 'id' => 'totop', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Back-to-top button', 'desc' => 'Appears in the corner after scrolling down.', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'progress', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Reading progress bar', 'desc' => 'A thin bar at the top of articles that fills as you read.', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'crumbs', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Breadcrumbs', 'desc' => 'Home › category › article, above the article title.', 'default' => 1, 'refresh' => true, 'focus' => '.ka-crumbs' ),
				array( 'id' => 'art_rtime', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Reading time on articles', 'desc' => 'Next to the article date.', 'default' => 0, 'refresh' => true, 'focus' => '.ka-article .wp-block-post-date' ),
				array( 'id' => 'totop_side', 'type' => 'select', 'tab' => 'design', 'label' => 'Back-to-top: corner', 'attr' => 'tside', 'default' => 'left', 'focus' => '.ka-totop', 'choices' => array( 'left' => 'Bottom left', 'right' => 'Bottom right' ) ),
				array( 'id' => 'totop_shape', 'type' => 'select', 'tab' => 'design', 'label' => 'Back-to-top: shape', 'attr' => 'tshape', 'default' => 'round', 'focus' => '.ka-totop', 'choices' => array( 'round' => 'Round', 'square' => 'Rounded square' ) ),
				array( 'id' => 'totop_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Back-to-top: colour', 'default' => '', 'focus' => '.ka-totop', 'css' => array( '.ka-totop', 'background-color', true ) ),
				array( 'id' => 'totop_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Back-to-top: arrow colour', 'default' => '', 'focus' => '.ka-totop', 'css' => array( '.ka-totop', 'color', true ) ),
				array( 'id' => 'prog_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Progress bar colour', 'desc' => 'Empty = title accent or brand colour.', 'default' => '', 'focus' => '.ka-progress', 'css' => array( '.ka-progress span', 'background-color', true ) ),
				array( 'id' => 'prog_h', 'type' => 'range', 'tab' => 'design', 'label' => 'Progress bar thickness', 'device' => 'all', 'min' => 2, 'max' => 8, 'step' => 1, 'unit' => 'px', 'default' => 3, 'focus' => '.ka-progress', 'css' => array( '.ka-progress', 'height', true ) ),
				array( 'id' => 'crumb_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Breadcrumbs size', 'device' => 'all', 'min' => 11, 'max' => 18, 'step' => 1, 'unit' => 'px', 'default' => 13, 'focus' => '.ka-crumbs', 'css' => array( '.ka-crumbs', 'font-size', true ) ),
				array( 'id' => 'crumb_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Breadcrumbs colour', 'default' => '', 'focus' => '.ka-crumbs', 'css' => array( '.ka-crumbs, .ka-crumbs a', 'color', true ) ),
				array( 'id' => 'dk_page', 'type' => 'color', 'tab' => 'design', 'label' => 'Dark mode: page', 'default' => '#0f141a', 'css' => array( 'html.ka-dark:root', '--wp--preset--color--page', true ) ),
				array( 'id' => 'dk_card', 'type' => 'color', 'tab' => 'design', 'label' => 'Dark mode: cards', 'default' => '#171d25', 'css' => array( 'html.ka-dark:root', '--wp--preset--color--base', true ) ),
				array( 'id' => 'dk_text', 'type' => 'color', 'tab' => 'design', 'label' => 'Dark mode: text', 'default' => '#e6edf3', 'css' => array( 'html.ka-dark:root', '--wp--preset--color--contrast', true ) ),
				array( 'id' => 'dark', 'type' => 'select', 'tab' => 'general', 'label' => 'Dark mode', 'desc' => 'Colours you set in the Header and Footer sections stay as they are in dark mode.', 'attr' => 'dark', 'default' => 'off', 'refresh' => true, 'choices' => array( 'off' => 'Off', 'auto' => 'Follow the visitor’s phone or computer', 'button' => 'Moon button in the header (visitor chooses)', 'both' => 'Follow the device, with the moon button' ) ),
			),
		),
		'ka_header'  => array(
			'title'    => 'Header',
			'icon'     => 'menu-alt3',
			'desc'     => 'Arrange the header with the builder, then fine-tune it in Design.',
			'priority' => 21,
			'focus'    => '.ka-site-header',
			'tag'      => array( 'ka_hb_ctl_header' => 'general', 'site_icon' => 'general' ),
			'controls' => array(
				array( 'id' => 'header_sticky', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Sticky header', 'desc' => 'Keep the header at the top while scrolling.', 'default' => 1, 'off' => array( '.ka-site-header', 'position:static!important' ) ),
				array( 'id' => 'header_shrink', 'type' => 'select', 'tab' => 'general', 'label' => 'Shrink when scrolling', 'desc' => 'The sticky header gets slimmer after you scroll down.', 'attr' => 'hshrink', 'default' => 'off', 'choices' => array( 'off' => 'Off', 'on' => 'On' ) ),
				array( 'id' => 'ticker_n', 'type' => 'range', 'tab' => 'general', 'label' => 'News ticker: headlines', 'desc' => 'Add "News ticker" or "Today\'s date" to a row in the Header builder (the top row works well).', 'device' => 'all', 'min' => 3, 'max' => 10, 'step' => 1, 'unit' => '', 'default' => 5, 'refresh' => true ),
				array( 'id' => 'header_logo_img', 'option' => 'site_logo', 'type' => 'logo', 'tab' => 'general', 'label' => 'Logo', 'desc' => 'After choosing an image you can drag the box to crop it, or skip cropping. To crop the current logo again, click Change logo and pick the same image.', 'default' => '', 'focus' => '.ka-site-header .wp-block-site-logo' ),
				array( 'id' => 'header_logo', 'type' => 'range', 'tab' => 'general', 'label' => 'Logo width', 'device' => 'both', 'min' => 40, 'max' => 400, 'step' => 2, 'unit' => 'px', 'default' => 150, 'default_m' => 120, 'css' => array( '.ka-site-header .wp-block-site-logo img', 'width', true ) ),
				array( 'id' => 'header_logo_h', 'type' => 'range', 'tab' => 'general', 'label' => 'Logo maximum height', 'desc' => '0 = no limit. A lower limit shrinks the logo without stretching it.', 'device' => 'both', 'min' => 0, 'max' => 160, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo img', 'max-height', true ) ),
				array( 'id' => 'header_logo_py', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo padding: top & bottom', 'device' => 'both', 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo', array( 'padding-top', 'padding-bottom' ), true ) ),
				array( 'id' => 'header_logo_px', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo padding: sides', 'device' => 'both', 'min' => 0, 'max' => 60, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo', array( 'padding-left', 'padding-right' ), true ) ),
				array( 'id' => 'header_logo_y', 'type' => 'range', 'tab' => 'design', 'label' => 'Move logo up / down', 'device' => 'both', 'min' => -30, 'max' => 30, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo', 'top', true ) ),
				array( 'id' => 'header_logo_x', 'type' => 'range', 'tab' => 'design', 'label' => 'Move logo sideways', 'device' => 'both', 'min' => -60, 'max' => 60, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo', 'left', true ) ),
				array( 'id' => 'header_logo_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Logo background', 'desc' => 'A box behind the logo. Add padding to give it room.', 'default' => '', 'css' => array( '.ka-site-header .wp-block-site-logo', 'background-color', true ) ),
				array( 'id' => 'header_logo_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo corners', 'device' => 'all', 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-site-header .wp-block-site-logo, .ka-site-header .wp-block-site-logo img', 'border-radius', true ) ),
				array( 'id' => 'header_pad', 'type' => 'range', 'tab' => 'design', 'label' => 'Top & bottom spacing', 'device' => 'both', 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 6, 'default_m' => 6, 'css' => array( '.ka-site-header > .alignwide', array( 'padding-top', 'padding-bottom' ), true ) ),
				array( 'id' => 'header_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Background', 'default' => '', 'css' => array( '.ka-site-header', 'background-color', true ) ),
				array( 'id' => 'menu_hover', 'type' => 'color', 'tab' => 'design', 'label' => 'Menu: hover and current page colour', 'default' => '', 'css' => array( '.ka-site-header :is(.wp-block-navigation-item__content:hover, .current-menu-item > .wp-block-navigation-item__content, [aria-current="page"])', 'color', true ) ),
				array( 'id' => 'menu_mark', 'type' => 'select', 'tab' => 'design', 'label' => 'Menu: current page mark', 'attr' => 'mmark', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'line' => 'Line under', 'pill' => 'Soft pill', 'none' => 'None' ) ),
				array( 'id' => 'sub_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Dropdown menu background', 'default' => '', 'css' => array( '.ka-site-header .wp-block-navigation__submenu-container', 'background-color', true ) ),
				array( 'id' => 'sub_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Dropdown menu text', 'default' => '', 'css' => array( '.ka-site-header .wp-block-navigation__submenu-container .wp-block-navigation-item__content', 'color', true ) ),
				array( 'id' => 'header_line', 'type' => 'select', 'tab' => 'design', 'label' => 'Header bottom edge', 'attr' => 'hline', 'default' => 'auto', 'choices' => array( 'auto' => 'As the card style', 'none' => 'Nothing', 'line' => 'Thin line', 'brand' => 'Brand-coloured line', 'shadow' => 'Shadow' ) ),
				array( 'id' => 'header_text', 'type' => 'color', 'tab' => 'design', 'label' => 'Menu text', 'default' => '', 'css' => array( '.ka-site-header .wp-block-navigation-item__content, .ka-site-header .ka-live-pill a, .ka-site-header .wp-block-loginout a, .ka-site-header .wp-block-search__button, .ka-site-header .wp-block-navigation__responsive-container-open', 'color', true ) ),
				...$border( 'hsub', 'Dropdown menu border', '.ka-site-header .wp-block-navigation__submenu-container' ),
				...$border( 'hsrch', 'Search box border', '.ka-site-header .wp-block-search__input' ),
			),
		),
		'ka_colours' => array(
			'title'    => 'Colours',
			'icon'     => 'art',
			'desc'     => 'The main colours used across the whole site.',
			'priority' => 22,
			'focus'    => 'main',
			'controls' => array(
				array( 'id' => 'c_preset', 'type' => 'select', 'tab' => 'general', 'label' => 'Colour preset', 'desc' => 'One click sets the brand, text, page, card and line colours. Fine-tune them in Design.', 'default' => 'none', 'choices' => array( 'none' => 'Choose a preset…', 'gold' => 'Gold (original)', 'blue' => 'Royal blue', 'green' => 'Pitch green', 'crimson' => 'Crimson', 'purple' => 'Purple', 'night' => 'Night (dark)' ), 'presets' => array(
					'gold'    => array( 'c_brand' => '#e7c023', 'c_on_brand' => '#000000', 'c_text' => '#1a1a1a', 'c_page' => '#f5f5f5', 'c_card' => '#ffffff', 'c_line' => '#dfdfdf' ),
					'blue'    => array( 'c_brand' => '#1d4ed8', 'c_on_brand' => '#ffffff', 'c_text' => '#0f172a', 'c_page' => '#eef1f5', 'c_card' => '#ffffff', 'c_line' => '#dbe2ea' ),
					'green'   => array( 'c_brand' => '#15803d', 'c_on_brand' => '#ffffff', 'c_text' => '#12261a', 'c_page' => '#f1f6f2', 'c_card' => '#ffffff', 'c_line' => '#d8e6dc' ),
					'crimson' => array( 'c_brand' => '#c8102e', 'c_on_brand' => '#ffffff', 'c_text' => '#111111', 'c_page' => '#f6f6f6', 'c_card' => '#ffffff', 'c_line' => '#e2e2e2' ),
					'purple'  => array( 'c_brand' => '#6d28d9', 'c_on_brand' => '#ffffff', 'c_text' => '#1e1b2e', 'c_page' => '#f4f2fa', 'c_card' => '#ffffff', 'c_line' => '#e2ddf0' ),
					'night'   => array( 'c_brand' => '#e7c023', 'c_on_brand' => '#000000', 'c_text' => '#e6edf3', 'c_page' => '#0d1117', 'c_card' => '#161b22', 'c_line' => '#30363d' ),
				) ),
				array( 'id' => 'theme_color', 'type' => 'color', 'tab' => 'general', 'label' => 'Phone browser bar colour', 'desc' => 'The colour of the address bar on phones (Chrome on Android). Empty = browser default.', 'default' => '', 'refresh' => true ),
				array( 'id' => 'c_brand', 'type' => 'color', 'tab' => 'design', 'label' => 'Brand colour', 'desc' => 'Score badges, buttons, active tabs.', 'default' => '#e7c023', 'css' => array( 'html:root', '--wp--preset--color--brand' ) ),
				array( 'id' => 'c_on_brand', 'type' => 'color', 'tab' => 'design', 'label' => 'Text on brand colour', 'desc' => 'Text on buttons, badges and active tabs.', 'default' => '#000000', 'css' => array( 'html:root', '--ka-on-brand' ) ),
				array( 'id' => 'c_live', 'type' => 'color', 'tab' => 'design', 'label' => 'Live & alerts', 'default' => '#c2292b', 'css' => array( 'html:root', array( '--wp--preset--color--live', '--ka-loss' ) ) ),
				array( 'id' => 'c_text', 'type' => 'color', 'tab' => 'design', 'label' => 'Text', 'default' => '#1a1a1a', 'css' => array( 'html:root', '--wp--preset--color--contrast' ) ),
				array( 'id' => 'c_page', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background', 'default' => '#f5f5f5', 'css' => array( 'html:root', '--wp--preset--color--page' ) ),
				array( 'id' => 'c_card', 'type' => 'color', 'tab' => 'design', 'label' => 'Cards', 'default' => '#ffffff', 'css' => array( 'html:root', '--wp--preset--color--base' ) ),
				array( 'id' => 'c_head', 'type' => 'color', 'tab' => 'design', 'label' => 'Headlines', 'desc' => 'Titles and headlines. Empty = text colour.', 'default' => '', 'css' => array( ':is(h1, h2, h3, h4, h5, h6, .wp-block-post-title, .wp-block-post-title a, .ka-section-title)', 'color', true ) ),
				array( 'id' => 'c_link', 'type' => 'color', 'tab' => 'design', 'label' => 'Links in text', 'desc' => 'Links inside articles and pages.', 'default' => '', 'css' => array( '.wp-block-post-content a:not(.wp-element-button), .wp-block-comment-content a', 'color', true ) ),
				array( 'id' => 'c_muted', 'type' => 'color', 'tab' => 'design', 'label' => 'Soft text', 'desc' => 'Summaries and secondary text.', 'default' => '#5a5a5a', 'css' => array( 'html:root', '--wp--preset--color--muted' ) ),
				array( 'id' => 'c_meta', 'type' => 'color', 'tab' => 'design', 'label' => 'Dates and captions', 'default' => '#767676', 'css' => array( 'html:root', '--wp--preset--color--meta' ) ),
				array( 'id' => 'c_line', 'type' => 'color', 'tab' => 'design', 'label' => 'Lines and borders', 'default' => '#dfdfdf', 'css' => array( 'html:root', array( '--wp--preset--color--line', '--ka-line' ) ) ),
				array( 'id' => 'c_win', 'type' => 'color', 'tab' => 'design', 'label' => 'Win', 'desc' => 'League tables and team form.', 'default' => '#2db621', 'css' => array( 'html:root', '--ka-win' ) ),
				array( 'id' => 'c_draw', 'type' => 'color', 'tab' => 'design', 'label' => 'Draw', 'desc' => 'Scores of finished drawn matches in the match lists, and team form.', 'default' => '#9e9e9e', 'focus' => '.ka-block--ps-scores', 'css' => array( 'html:root', array( '--ka-draw', '--ka-draw-on' ) ) ),
				array( 'id' => 'c_loss', 'type' => 'color', 'tab' => 'design', 'label' => 'Loss', 'desc' => 'Empty or unchanged = the Live & alerts colour.', 'default' => '#c2292b', 'css' => array( 'html:root', '--ka-loss' ) ),
				array( 'id' => 'c_radius', 'type' => 'range', 'tab' => 'design', 'label' => 'Card corners', 'device' => 'all', 'min' => 0, 'max' => 28, 'step' => 1, 'unit' => 'px', 'default' => 16, 'css' => array( 'html:root', '--ka-radius' ) ),
			),
		),
		'ka_home'    => array(
			'title'    => 'Home page',
			'icon'     => 'admin-home',
			'desc'     => 'The live scores strip at the top of the home page.',
			'priority' => 23,
			'focus'    => '.ka-ps--strip',
			'url'      => 'home',
			'controls' => array(
				array( 'id' => 'home_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'The whole home page behind the cards. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body.home', '--wp--preset--color--page', true ) ),
				array( 'id' => 'strip_arrows', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Scroll arrows', 'default' => 1, 'off' => array( '.ka-ps--strip .ka-arrow', $hide ) ),
				array( 'id' => 'strip_days', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Day tabs', 'desc' => 'Yesterday / Today / Tomorrow / Live.', 'default' => 1, 'off' => array( '.ka-ps--strip .ka-ps__days', $hide ) ),
				array( 'id' => 'strip_on', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Show the live scores strip', 'default' => 1, 'off' => array( 'body.home .ka-ps--strip', $hide ) ),
				array( 'id' => 'strip_mine', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Only my leagues', 'desc' => 'Only the competitions in KooraPress → Leagues that have a league link. Other matches are hidden.', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'home_ticker', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Breaking news bar', 'desc' => 'The latest headlines scrolling under the strip. How many: Header → News ticker.', 'default' => 0, 'refresh' => true, 'focus' => '.ka-ticker' ),
				array( 'id' => 'strip_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Strip background', 'default' => '', 'css' => array( '.ka-ps--strip .ka-strip__cards', 'background-color', true ) ),
				array( 'id' => 'strip_card', 'type' => 'color', 'tab' => 'design', 'label' => 'Match card background', 'default' => '', 'css' => array( '.ka-ps--strip .promac', 'background-color', true ) ),
				array( 'id' => 'strip_score', 'type' => 'color', 'tab' => 'design', 'label' => 'Score colour', 'default' => '', 'css' => array( '.ka-ps--strip .promac pro_score::before, .ka-ps--strip .promac pro_score::after', 'color', true ) ),
				array( 'id' => 'ticker_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'News bar label colour', 'desc' => 'Empty = live colour.', 'default' => '', 'focus' => '.ka-ticker', 'css' => array( '.ka-ticker__label', 'background-color', true ) ),
				array( 'id' => 'strip_w', 'type' => 'range', 'tab' => 'design', 'label' => 'Match card width', 'device' => 'both', 'min' => 160, 'max' => 320, 'step' => 2, 'unit' => 'px', 'default' => 228, 'default_m' => 212, 'css' => array( '.ka-ps--strip .promac', 'flex-basis', true ) ),
				array( 'id' => 'strip_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Team name size', 'device' => 'both', 'min' => 11, 'max' => 18, 'step' => 1, 'unit' => 'px', 'default' => 14, 'default_m' => 13, 'css' => array( '.ka-ps--strip .promac', 'font-size', true ) ),
				...$border( 'strip', 'Match strip border', '.ka-strip__cards' ),
				...$border( 'stripdiv', 'Lines between matches', '.ka-ps--strip .promac', 'inline-start' ),
			),
		),
		'ka_matches' => array(
			'title'    => 'Match lists',
			'icon'     => 'calendar-alt',
			'desc'     => 'Today’s matches, TV guide, competition and team pages.',
			'priority' => 24,
			'focus'    => '.ka-ps--list',
			'url'      => 'matches',
			'controls' => array(
				array( 'id' => 'ps_crests', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Team crests', 'default' => 1, 'off' => array( '.ka-ps .ka-ps-crest', $hide ) ),
				array( 'id' => 'ps_arabic', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Arabic names', 'desc' => 'Translate teams and leagues using the Arabic Names list.', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'ps_mine', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Only my leagues', 'desc' => 'Today’s matches lists show only the competitions in KooraPress → Leagues. League and team pages always show their own.', 'default' => 0, 'refresh' => true ),
				array( 'id' => 'ps_days', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Day tabs', 'default' => 1, 'off' => array( '.ka-ps--list .ka-ps__days', $hide ) ),
				array( 'id' => 'ps_lhead', 'type' => 'select', 'tab' => 'general', 'label' => 'League name rows', 'attr' => 'lhead', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'band' => 'Soft band', 'brand' => 'Brand band', 'line' => 'Brand line beside' ) ),
				array( 'id' => 'ps_lhead_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'League name row background', 'default' => '', 'css' => array( '.ka-ps--list .prolig', 'background-color', true ) ),
				array( 'id' => 'ps_live_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Live match colour', 'default' => '', 'css' => array( '.ka-ps .promac[klass*="live"] :is(pro_saat, pro_score)', 'color', true ) ),
				array( 'id' => 'ps_time_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Kick-off time colour', 'default' => '', 'css' => array( '.ka-ps--list .promac[klass*="saat"] pro_saat', 'color', true ) ),
				array( 'id' => 'ps_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Team name size', 'device' => 'both', 'min' => 11, 'max' => 20, 'step' => 1, 'unit' => 'px', 'default' => 14, 'default_m' => 14, 'css' => array( '.ka-ps--list .promac', 'font-size', true ) ),
				array( 'id' => 'ps_crest', 'type' => 'range', 'tab' => 'design', 'label' => 'Crest size', 'device' => 'both', 'min' => 14, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 24, 'default_m' => 20, 'css' => array( '.ka-ps .ka-ps-crest', array( 'width', 'height' ), true ) ),
				array( 'id' => 'ps_row', 'type' => 'range', 'tab' => 'design', 'label' => 'Row spacing', 'device' => 'both', 'min' => 4, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 10, 'default_m' => 10, 'css' => array( '.ka-ps--list .promac', array( 'padding-top', 'padding-bottom' ), true ) ),
				...$border( 'ml', 'Lines under matches and leagues', '.ka-ps:not(.ka-ps--strip) :is(.promac, .prolig)', 'bottom' ),
			),
		),
		'ka_article' => array(
			'title'    => 'Article page',
			'icon'     => 'media-text',
			'desc'     => 'Single news articles.',
			'priority' => 25,
			'focus'    => '.ka-article',
			'url'      => 'article',
			'controls' => array(
				array( 'id' => 'art_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'The whole article page behind the text and sidebar. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body.single-post', '--wp--preset--color--page', true ) ),
				array( 'id' => 'art_share', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Share button', 'default' => 1, 'off' => array( '.ka-article .ka-share', $hide ) ),
				array( 'id' => 'art_image', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Featured image', 'default' => 1, 'off' => array( '.ka-article .wp-block-post-featured-image', $hide ) ),
				array( 'id' => 'art_chips', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Related links', 'default' => 1, 'off' => array( '.ka-article .ka-chips', $hide ) ),
				array( 'id' => 'art_author', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Author box', 'default' => 1, 'off' => array( '.ka-author-box', $hide ) ),
				array( 'id' => 'art_side', 'type' => 'select', 'tab' => 'general', 'label' => 'Sidebar on articles', 'attr' => 'aside', 'default' => 'show', 'choices' => array( 'show' => 'Show', 'hide' => 'Hide (the article takes the full width)' ) ),
				array( 'id' => 'art_caption', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Photo caption', 'desc' => 'Under the article photo, when the photo has a caption in the Media Library.', 'default' => 0, 'refresh' => true, 'focus' => '.ka-article .wp-block-post-featured-image' ),
				array( 'id' => 'rel_n', 'type' => 'range', 'tab' => 'general', 'label' => 'Related news: how many', 'desc' => '0 hides "اقرأ أيضاً" at the end.', 'device' => 'all', 'min' => 0, 'max' => 12, 'step' => 1, 'unit' => '', 'default' => 6, 'refresh' => true, 'focus' => '.ka-news' ),
				array( 'id' => 'rel_pos', 'type' => 'select', 'tab' => 'general', 'label' => 'Related news inside the text', 'default' => 'end', 'refresh' => true, 'focus' => '.ka-article .wp-block-post-content', 'choices' => array( 'end' => 'No, only at the end', 'inside' => 'Also 3 links after the third paragraph' ) ),
				array( 'id' => 'art_w', 'type' => 'range', 'tab' => 'design', 'label' => 'Text width', 'desc' => '0 = full column width.', 'device' => 'all', 'min' => 0, 'max' => 1000, 'step' => 10, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-article .wp-block-post-content', 'max-width', true ) ),
				array( 'id' => 'art_quote', 'type' => 'select', 'tab' => 'design', 'label' => 'Quote style', 'attr' => 'quote', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'line' => 'Brand line beside', 'box' => 'Soft box', 'mark' => 'Big quote mark' ) ),
				array( 'id' => 'art_h2s', 'type' => 'select', 'tab' => 'design', 'label' => 'Subheading (H2) style', 'attr' => 'h2s', 'default' => 'auto', 'choices' => array( 'auto' => 'Plain (as now)', 'line' => 'Line under', 'bar' => 'Brand bar beside' ) ),
				array( 'id' => 'art_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Text size', 'device' => 'both', 'min' => 14, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 17, 'default_m' => 17, 'css' => array( '.ka-article .wp-block-post-content', 'font-size' ) ),
				array( 'id' => 'art_lh', 'type' => 'range', 'tab' => 'design', 'label' => 'Line height', 'device' => 'all', 'min' => 1.3, 'max' => 2.4, 'step' => 0.05, 'unit' => '', 'default' => 1.9, 'css' => array( '.ka-article .wp-block-post-content', 'line-height' ) ),
				array( 'id' => 'art_link', 'type' => 'color', 'tab' => 'design', 'label' => 'Link colour', 'default' => '', 'css' => array( '.ka-article .wp-block-post-content a', 'color' ) ),
				...$border( 'art', 'Article box border', 'article.ka-article' ),
				...$border( 'chips', 'Related links border', '.ka-chips li' ),
			),
		),
		'ka_ads'     => array( // Registered in customizer.php.
			'title'    => 'Ads',
			'icon'     => 'megaphone',
			'priority' => 26,
			'focus'    => '.ka-ad',
			'url'      => 'home',
			'existing' => true,
			'tag'      => array( 'ka_ads_enabled' => 'general', 'ka_ad_card_leaderboard' => 'general', 'ka_ad_card_rectangle' => 'general', 'ka_ad_card_skyscraper' => 'general', 'ka_ad_card_mobile' => 'general', 'ka_ad_card_inarticle' => 'general', 'ka_ad_card_infeed' => 'general' ),
			'controls' => array(
				array( 'id' => 'ad_label_on', 'type' => 'toggle', 'tab' => 'design', 'label' => 'Show the label above ads', 'default' => 1, 'off' => array( '.ka-ad__label', $hide ) ),
				array( 'id' => 'ad_label', 'type' => 'text', 'tab' => 'design', 'label' => 'Label text', 'default' => '', 'placeholder' => 'إعلان', 'text' => '.ka-ad__label' ),
				array( 'id' => 'ad_space', 'type' => 'range', 'tab' => 'design', 'label' => 'Space under ads', 'device' => 'all', 'min' => 0, 'max' => 48, 'step' => 2, 'unit' => 'px', 'default' => 16, 'css' => array( '.ka-ad', 'margin-bottom', true ) ),
				array( 'id' => 'ad_space_t', 'type' => 'range', 'tab' => 'design', 'label' => 'Space above ads', 'device' => 'all', 'min' => 0, 'max' => 48, 'step' => 2, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-ad', 'margin-top', true ) ),
				array( 'id' => 'ad_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Ad box background', 'default' => '', 'css' => array( '.ka-ad__box', 'background-color', true ) ),
				array( 'id' => 'ad_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Ad box corners', 'device' => 'all', 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 8, 'css' => array( '.ka-ad__box', 'border-radius', true ) ),
				...$border( 'ad', 'Ad box border', '.ka-ad__box' ),
			),
		),
		'ka_footer'  => array(
			'title'    => 'Footer',
			'icon'     => 'editor-insertmore',
			'desc'     => 'Arrange the footer with the builder, then fine-tune it in Design.',
			'priority' => 27,
			'focus'    => '.ka-site-footer',
			'tag'      => array( 'ka_hb_ctl_footer' => 'general' ),
			'controls' => array(
				array( 'id' => 'foot_logo_img', 'option' => 'ka_footer_logo', 'type' => 'logo', 'tab' => 'general', 'label' => 'Footer logo', 'desc' => 'Leave empty to use the site logo. After choosing an image you can drag the box to crop it, or skip cropping.', 'default' => '', 'focus' => '.ka-site-footer .wp-block-site-logo' ),
				array( 'id' => 'foot_logo_color', 'type' => 'select', 'tab' => 'general', 'label' => 'Footer logo colour', 'attr' => 'flogo', 'default' => 'same', 'focus' => '.ka-site-footer .wp-block-site-logo', 'choices' => array( 'same' => 'Same as the header logo', 'normal' => 'As uploaded', 'white' => 'White lettering' ) ),
				array( 'id' => 'foot_logo', 'type' => 'range', 'tab' => 'general', 'label' => 'Logo width', 'device' => 'both', 'min' => 40, 'max' => 400, 'step' => 2, 'unit' => 'px', 'default' => 150, 'default_m' => 150, 'css' => array( '.ka-site-footer .wp-block-site-logo img', 'width', true ) ),
				array( 'id' => 'foot_logo_h', 'type' => 'range', 'tab' => 'general', 'label' => 'Logo maximum height', 'desc' => '0 = no limit. A lower limit shrinks the logo without stretching it.', 'device' => 'both', 'min' => 0, 'max' => 160, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo img', 'max-height', true ) ),
				array( 'id' => 'foot_flow', 'type' => 'select', 'tab' => 'general', 'label' => 'Footer layout on computers', 'desc' => 'How the builder\'s zones sit in each row.', 'attr' => 'fflow', 'default' => 'auto', 'choices' => array( 'auto' => 'Side by side (as now)', 'stack' => 'Stacked and centred' ) ),
				array( 'id' => 'foot_bottom', 'type' => 'select', 'tab' => 'general', 'label' => 'Copyright line', 'desc' => 'Puts the copyright on its own line at the bottom (computers).', 'attr' => 'fbottom', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'center' => 'Centred', 'line' => 'Centred, with a line above' ) ),
				array( 'id' => 'foot_logo_py', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo padding: top & bottom', 'device' => 'both', 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo', array( 'padding-top', 'padding-bottom' ), true ) ),
				array( 'id' => 'foot_logo_px', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo padding: sides', 'device' => 'both', 'min' => 0, 'max' => 60, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo', array( 'padding-left', 'padding-right' ), true ) ),
				array( 'id' => 'foot_logo_y', 'type' => 'range', 'tab' => 'design', 'label' => 'Move logo up / down', 'device' => 'both', 'min' => -30, 'max' => 30, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo', 'top', true ) ),
				array( 'id' => 'foot_logo_x', 'type' => 'range', 'tab' => 'design', 'label' => 'Move logo sideways', 'device' => 'both', 'min' => -60, 'max' => 60, 'step' => 1, 'unit' => 'px', 'default' => 0, 'default_m' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo', 'left', true ) ),
				array( 'id' => 'foot_logo_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Logo background', 'desc' => 'A box behind the logo. Add padding to give it room.', 'default' => '', 'css' => array( '.ka-site-footer .wp-block-site-logo', 'background-color', true ) ),
				array( 'id' => 'foot_logo_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Logo corners', 'device' => 'all', 'min' => 0, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-site-footer .wp-block-site-logo, .ka-site-footer .wp-block-site-logo img', 'border-radius', true ) ),
				array( 'id' => 'foot_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Background', 'default' => '', 'css' => array( '.ka-site-footer', 'background-color', true ) ),
				array( 'id' => 'foot_text', 'type' => 'color', 'tab' => 'design', 'label' => 'Text', 'default' => '', 'css' => array( '.ka-site-footer p:not(.ka-store-badge), .ka-site-footer .wp-block-navigation-item__content', 'color', true ) ),
				array( 'id' => 'foot_link', 'type' => 'color', 'tab' => 'design', 'label' => 'Link colour', 'default' => '', 'css' => array( '.ka-site-footer a:not(.wp-block-social-link-anchor)', 'color', true ) ),
				array( 'id' => 'foot_link_h', 'type' => 'color', 'tab' => 'design', 'label' => 'Link colour on hover', 'default' => '', 'css' => array( '.ka-site-footer a:not(.wp-block-social-link-anchor):hover', 'color', true ) ),
				array( 'id' => 'foot_bt_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Top border colour', 'default' => '', 'css' => array( '.ka-site-footer', 'border-top-color', true ) ),
				array( 'id' => 'foot_bt_w', 'type' => 'range', 'tab' => 'design', 'label' => 'Top border thickness', 'device' => 'all', 'min' => 0, 'max' => 8, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-site-footer', 'border-top-width', true ) ),
				array( 'id' => 'foot_pad', 'type' => 'range', 'tab' => 'design', 'label' => 'Inner spacing', 'device' => 'both', 'min' => 16, 'max' => 120, 'step' => 2, 'unit' => 'px', 'default' => 60, 'default_m' => 40, 'css' => array( '.ka-site-footer', array( 'padding-top', 'padding-bottom' ), true ) ),
			),
		),
		'ka_cookie'  => array(
			'title'    => 'Cookie banner',
			'icon'     => 'shield',
			'desc'     => 'The notice shown to new visitors at the bottom of the screen.',
			'priority' => 28,
			'focus'    => '.ka-cookie',
			'controls' => array(
				array( 'id' => 'cookie_on', 'option' => 'ka_cookie_banner', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Show cookie banner', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'cookie_text', 'type' => 'textarea', 'tab' => 'general', 'label' => 'Message', 'desc' => 'Leave empty to keep the current message.', 'default' => '', 'placeholder' => 'نستخدم ملفات تعريف الارتباط لتحسين تجربتك في الموقع وتحليل الاستخدام.', 'text' => '.ka-cookie__text' ),
				array( 'id' => 'cookie_ok', 'type' => 'text', 'tab' => 'general', 'label' => 'Accept button', 'default' => '', 'placeholder' => 'موافق', 'text' => '.ka-cookie [data-ka-cookie="accept"]' ),
				array( 'id' => 'cookie_no', 'type' => 'text', 'tab' => 'general', 'label' => 'Reject button', 'default' => '', 'placeholder' => 'رفض غير الضروري', 'text' => '.ka-cookie [data-ka-cookie="reject"]' ),
				array( 'id' => 'cookie_pos', 'type' => 'select', 'tab' => 'design', 'label' => 'Position', 'attr' => 'ckpos', 'default' => 'bar', 'choices' => array( 'bar' => 'Full-width bar at the bottom', 'corner' => 'Box in the corner' ) ),
				array( 'id' => 'cookie_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Background', 'default' => '', 'css' => array( '.ka-cookie', 'background-color', true ) ),
				array( 'id' => 'cookie_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Text', 'default' => '', 'css' => array( '.ka-cookie, .ka-cookie a', 'color', true ) ),
				array( 'id' => 'cookie_btn', 'type' => 'color', 'tab' => 'design', 'label' => 'Accept button colour', 'default' => '', 'css' => array( '.ka-cookie .ka-btn--brand', 'background-color', true ) ),
				array( 'id' => 'cookie_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Corners', 'desc' => 'As a bar, only the top corners round.', 'device' => 'all', 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-cookie', 'border-radius', true ) ),
				...$border( 'ck', 'Banner border', '.ka-cookie' ),
				...$border( 'ckbtn', 'Button border', '.ka-cookie button' ),
			),
		),
		'ka_sidebar' => array(
			'title'    => 'Sidebar',
			'icon'     => 'align-pull-left',
			'desc'     => 'The column beside the news (home, news, search and article pages).',
			'priority' => 7,
			'focus'    => 'aside.wp-block-template-part, .ka-trending',
			'url'      => 'news',
			'controls' => array(
				array( 'id' => 'side_trend', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Trending list', 'default' => 1, 'focus' => '.ka-trending', 'off' => array( '.ka-trending', $hide ) ),
				array( 'id' => 'side_trend_n', 'type' => 'range', 'tab' => 'general', 'label' => 'Trending: how many', 'device' => 'all', 'min' => 3, 'max' => 10, 'step' => 1, 'unit' => '', 'default' => 8, 'refresh' => true, 'focus' => '.ka-trending' ),
				array( 'id' => 'side_ads', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Ads in the sidebar', 'default' => 1, 'off' => array( 'aside.wp-block-template-part .ka-ad', $hide ) ),
				array( 'id' => 'side_sticky', 'type' => 'select', 'tab' => 'general', 'label' => 'Sticky sidebar', 'desc' => 'On computers the whole sidebar stays in view while you scroll (when it is shorter than the screen).', 'attr' => 'sstick', 'default' => 'off', 'choices' => array( 'off' => 'Off (only the last ad stays)', 'on' => 'On' ) ),
				array( 'id' => 'side_title', 'type' => 'select', 'tab' => 'design', 'label' => 'Box title style', 'attr' => 'swt', 'default' => 'auto', 'focus' => '.ka-trending', 'choices' => array( 'auto' => 'As the section titles', 'band' => 'Coloured band', 'line' => 'Line under' ) ),
				array( 'id' => 'side_num', 'type' => 'select', 'tab' => 'design', 'label' => 'Trending numbers', 'attr' => 'tnum', 'default' => 'auto', 'focus' => '.ka-trending', 'choices' => array( 'auto' => 'As the card style', 'circle' => 'In a circle', 'big' => 'Big outlined', 'none' => 'Hidden' ) ),
				array( 'id' => 'side_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Box background', 'default' => '', 'focus' => '.ka-trending', 'css' => array( 'aside.wp-block-template-part :is(.ka-trending, .ka-card-pad)', 'background-color', true ) ),
				...$border( 'tr', 'Trending box border', '.ka-trending' ),
			),
		),
		'ka_match'   => array(
			'title'    => 'Match page',
			'icon'     => 'awards',
			'desc'     => 'A single match: score, poll, TV channels and details.',
			'priority' => 30,
			'focus'    => '.ka-mhead',
			'url'      => 'match',
			'controls' => array(
				array( 'id' => 'match_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'The whole match page. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body.single-ka_match', '--wp--preset--color--page', true ) ),
				array( 'id' => 'mp_poll', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Who will win? poll', 'default' => 1, 'focus' => '.ka-poll', 'off' => array( '.ka-poll', $hide ) ),
				array( 'id' => 'mp_tv', 'type' => 'toggle', 'tab' => 'general', 'label' => 'TV channels', 'default' => 1, 'focus' => '.ka-tv', 'off' => array( '.ka-tv', $hide ) ),
				array( 'id' => 'mp_details', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Match details', 'default' => 1, 'focus' => '.ka-details', 'off' => array( '.ka-details', $hide ) ),
				array( 'id' => 'mp_news', 'type' => 'toggle', 'tab' => 'general', 'label' => 'News of both teams', 'default' => 1, 'focus' => '.single-ka_match .ka-news', 'off' => array( '.single-ka_match .ka-news', $hide ) ),
				array( 'id' => 'mp_head_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Scoreboard background', 'default' => '', 'css' => array( '.ka-mhead', 'background-color', true ) ),
				array( 'id' => 'mp_head_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Scoreboard text', 'default' => '', 'css' => array( '.ka-mhead, .ka-mhead a', 'color', true ) ),
				array( 'id' => 'mp_score', 'type' => 'range', 'tab' => 'design', 'label' => 'Score size', 'device' => 'both', 'min' => 20, 'max' => 72, 'step' => 2, 'unit' => 'px', 'default' => 40, 'default_m' => 32, 'focus' => '.ka-mhead', 'css' => array( '.ka-mhead__score, .ka-mhead__time', 'font-size', true ) ),
				array( 'id' => 'mp_poll_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Poll: chosen answer colour', 'default' => '', 'focus' => '.ka-poll', 'css' => array( '.ka-poll button.is-chosen', 'border-color', true ) ),
			),
		),
		'ka_pages'   => array(
			'title'    => 'League & team pages',
			'icon'     => 'flag',
			'desc'     => 'The page of each league and each team.',
			'priority' => 31,
			'focus'    => '.ka-chead, .ka-thead',
			'url'      => 'league',
			'controls' => array(
				array( 'id' => 'lt_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'League and team pages. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body:is(.single-ka_competition, .single-ka_team)', '--wp--preset--color--page', true ) ),
				array( 'id' => 'lt_table', 'type' => 'toggle', 'tab' => 'general', 'label' => 'League table', 'default' => 1, 'focus' => '.ka-block--ps-standings', 'off' => array( ':is(.single-ka_competition, .single-ka_team) .ka-block--ps-standings, .ka-chead [data-tab="standings"]', $hide ) ),
				array( 'id' => 'lt_fix', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Matches', 'default' => 1, 'focus' => '.ka-block--ps-scores', 'off' => array( ':is(.single-ka_competition, .single-ka_team) .ka-block--ps-scores, .ka-chead [data-tab="fixtures"]', $hide ) ),
				array( 'id' => 'lt_news', 'type' => 'toggle', 'tab' => 'general', 'label' => 'News', 'default' => 1, 'focus' => '.ka-news', 'off' => array( ':is(.single-ka_competition, .single-ka_team) .ka-news, .ka-chead [data-tab="news"]', $hide ) ),
				array( 'id' => 'lt_about', 'type' => 'toggle', 'tab' => 'general', 'label' => 'About box', 'default' => 1, 'off' => array( ':is(.single-ka_competition, .single-ka_team) .wp-block-column:last-child .ka-card-pad', $hide ) ),
				array( 'id' => 'lt_carousel', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Team crests row (league pages)', 'default' => 1, 'focus' => '.ka-chead', 'off' => array( '.ka-chead .ka-carousel', $hide ) ),
				array( 'id' => 'lt_head_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page header background', 'default' => '', 'css' => array( '.ka-chead, .ka-thead', 'background-color', true ) ),
				array( 'id' => 'lt_head_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page header text', 'default' => '', 'css' => array( '.ka-chead h1, .ka-thead h1, .ka-thead .ka-meta, .ka-thead .ka-meta a', 'color', true ) ),
				array( 'id' => 'lt_crest', 'type' => 'range', 'tab' => 'design', 'label' => 'Team crest size (team pages)', 'device' => 'all', 'min' => 48, 'max' => 140, 'step' => 4, 'unit' => 'px', 'default' => 88, 'url' => 'team', 'focus' => '.ka-thead', 'css' => array( '.ka-thead .ka-crest', array( 'width', 'height' ), true ) ),
				...$border( 'cl', 'Leagues list buttons border', '.ka-complist a' ),
			),
		),
		'ka_tables'  => array(
			'title'    => 'League tables',
			'icon'     => 'editor-table',
			'desc'     => 'Standings on league, team and match pages.',
			'priority' => 32,
			'focus'    => '.ka-ps-table, .ka-standings',
			'url'      => 'standings',
			'controls' => array(
				array( 'id' => 'tb_zones', 'type' => 'select', 'tab' => 'general', 'label' => 'Mark the top and bottom places', 'desc' => 'The first four and the last three places.', 'attr' => 'zones', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'bar' => 'Coloured bar beside the position', 'row' => 'Tinted rows', 'none' => 'No marks' ) ),
				array( 'id' => 'tb_cols', 'type' => 'select', 'tab' => 'general', 'label' => 'Columns', 'attr' => 'tcols', 'default' => 'all', 'choices' => array( 'all' => 'All', 'short' => 'Short: played, goal difference, points (full tables)' ) ),
				array( 'id' => 'tb_up', 'type' => 'color', 'tab' => 'design', 'label' => 'Top places colour', 'default' => '#2db621', 'focus' => '.ka-ps-table, .ka-table', 'css' => array( 'html:root', '--ka-zone-up' ) ),
				array( 'id' => 'tb_down', 'type' => 'color', 'tab' => 'design', 'label' => 'Relegation colour', 'default' => '#c2292b', 'focus' => '.ka-ps-table, .ka-table', 'css' => array( 'html:root', '--ka-zone-down' ) ),
				array( 'id' => 'tb_head', 'type' => 'color', 'tab' => 'design', 'label' => 'Header row text', 'default' => '', 'css' => array( ':is(.ka-ps-table, .ka-table) th, .ka-ps-table .prostandingsTHP > span', 'color', true ) ),
				array( 'id' => 'tb_row', 'type' => 'range', 'tab' => 'design', 'label' => 'Row height', 'device' => 'all', 'min' => 4, 'max' => 18, 'step' => 1, 'unit' => 'px', 'default' => 8, 'focus' => '.ka-ps-table, .ka-table', 'css' => array( 'html:root', '--ka-trow' ) ),
				...$border( 'tbl', 'Table box border', ':is(.ka-ps-table, .ka-sh__panels)' ),
				...$border( 'tblrow', 'Lines between rows', '.ka-ps-table .prostandingsPdrow > span', 'bottom' ),
			),
		),
		'ka_archive' => array(
			'title'    => 'News & category pages',
			'icon'     => 'list-view',
			'desc'     => 'The news page, categories, tags and authors.',
			'priority' => 33,
			'focus'    => '.wp-block-query-title',
			'url'      => 'category',
			'controls' => array(
				array( 'id' => 'arch_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'The news page and category, tag and date pages. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body:is(.blog, .archive)', '--wp--preset--color--page', true ) ),
				array( 'id' => 'nc_pager', 'type' => 'select', 'tab' => 'general', 'label' => 'More stories', 'attr' => 'pager', 'default' => 'numbers', 'focus' => '.wp-block-query-pagination', 'choices' => array( 'numbers' => 'Page numbers (as now)', 'more' => '"Load more" button' ) ),
				array( 'id' => 'nc_desc', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Category description', 'desc' => 'Under the title, when the category has one.', 'default' => 1, 'off' => array( '.wp-block-term-description', $hide ) ),
				array( 'id' => 'nc_title', 'type' => 'select', 'tab' => 'design', 'label' => 'Page title', 'attr' => 'atitle', 'default' => 'plain', 'choices' => array( 'plain' => 'Plain (as now)', 'band' => 'On a soft band', 'brand' => 'On a brand-coloured band' ) ),
				array( 'id' => 'nc_title_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Page title size', 'device' => 'both', 'min' => 18, 'max' => 44, 'step' => 1, 'unit' => 'px', 'default' => 28, 'default_m' => 24, 'css' => array( '.wp-block-query-title', 'font-size', true ) ),
			),
		),
		'ka_search'  => array(
			'title'    => 'Search & 404',
			'icon'     => 'search',
			'desc'     => 'The search results page and the "page not found" page.',
			'priority' => 34,
			'focus'    => 'body:is(.search, .error404) main .ka-card-pad, body:is(.search, .error404) main .wp-block-search',
			'url'      => 'notfound',
			'controls' => array(
				array( 'id' => 'srch_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Page background colour', 'desc' => 'Search results and the page-not-found page. Empty = the site colour (Colours → Page background).', 'default' => '', 'css' => array( 'body:is(.search, .error404)', '--wp--preset--color--page', true ) ),
				array( 'id' => 'nf_title', 'type' => 'text', 'tab' => 'general', 'label' => '404 title', 'default' => '', 'placeholder' => 'الصفحة غير موجودة', 'text' => 'body.error404 main .ka-card-pad h1' ),
				array( 'id' => 'nf_text', 'type' => 'textarea', 'tab' => 'general', 'label' => '404 message', 'default' => '', 'placeholder' => 'ربما تم نقل الصفحة أو حذفها.', 'text' => 'body.error404 main .ka-card-pad p' ),
				array( 'id' => 'nf_latest', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Latest news under the 404 message', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sr_box', 'type' => 'select', 'tab' => 'design', 'label' => 'Search box shape', 'attr' => 'sbox', 'default' => 'auto', 'focus' => 'body:is(.search, .error404) main .wp-block-search', 'choices' => array( 'auto' => 'As now', 'round' => 'Round (pill)', 'square' => 'Square' ) ),
				array( 'id' => 'sr_border', 'type' => 'color', 'tab' => 'design', 'label' => 'Search box border', 'default' => '', 'focus' => 'body:is(.search, .error404) main .wp-block-search', 'css' => array( 'main .wp-block-search__input', 'border-color', true ) ),
				array( 'id' => 'sr_btn', 'type' => 'color', 'tab' => 'design', 'label' => 'Search button colour', 'default' => '', 'focus' => 'body:is(.search, .error404) main .wp-block-search', 'css' => array( 'main .wp-block-search__button', 'background-color', true ) ),
				...$border( 'sr', 'Search box border thickness', 'main .wp-block-search__input', '', false, 'body:is(.search, .error404) main .wp-block-search' ),
			),
		),
		'ka_share'   => array(
			'title'    => 'Sharing',
			'icon'     => 'share',
			'desc'     => 'The share buttons on articles.',
			'priority' => 35,
			'focus'    => '.ka-share',
			'url'      => 'article',
			'controls' => array(
				array( 'id' => 'sh_mode', 'type' => 'select', 'tab' => 'general', 'label' => 'How they show', 'default' => 'menu', 'refresh' => true, 'choices' => array( 'menu' => 'Behind a "مشاركة" button (as now)', 'row' => 'Always visible in a row' ) ),
				array( 'id' => 'sh_wa', 'type' => 'toggle', 'tab' => 'general', 'label' => 'WhatsApp', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sh_x', 'type' => 'toggle', 'tab' => 'general', 'label' => 'X', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sh_fb', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Facebook', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sh_tg', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Telegram', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sh_copy', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Copy link', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'sh_style', 'type' => 'select', 'tab' => 'design', 'label' => 'Button style', 'attr' => 'shstyle', 'default' => 'auto', 'choices' => array( 'auto' => 'As now', 'pill' => 'Rounded pills', 'square' => 'Square buttons' ) ),
				array( 'id' => 'sh_color', 'type' => 'select', 'tab' => 'design', 'label' => 'Colours', 'attr' => 'shcolor', 'default' => 'one', 'choices' => array( 'one' => 'One colour (as now)', 'brand' => 'Each network\'s own colour' ) ),
				...$border( 'sh', 'Share button border', '.ka-share__btn' ),
			),
		),
		'ka_comments' => array(
			'title'    => 'Comments',
			'icon'     => 'admin-comments',
			'desc'     => 'The comments and the "اترك تعليقاً" form under articles and in the match page Discussion tab.',
			'priority' => 36,
			'focus'    => '#comments, .ka-panel-discussion',
			'url'      => 'article',
			'controls' => array(
				array( 'id' => 'art_comments', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Comments on articles', 'desc' => 'Off hides the comments and the "اترك تعليقاً" form, and no new comments are accepted.', 'default' => 1, 'focus' => '#comments', 'off' => array( 'body.single-post #comments', $hide ) ),
				array( 'id' => 'cm_match', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Comments on match pages', 'desc' => 'Off also removes the "مناقشة" tab.', 'default' => 1, 'off' => array( 'body.single-ka_match :is(.ka-panel-discussion, .ka-tabs [data-tab="discussion"])', $hide ) ),
				array( 'id' => 'cm_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Form background', 'default' => '', 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-respond', 'background-color', true ) ),
				array( 'id' => 'cm_pad', 'type' => 'range', 'tab' => 'design', 'label' => 'Form inner space', 'device' => 'all', 'min' => 0, 'max' => 40, 'step' => 2, 'unit' => 'px', 'default' => 0, 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-respond', 'padding', true ) ),
				array( 'id' => 'cm_field', 'type' => 'color', 'tab' => 'design', 'label' => 'Field border colour', 'default' => '', 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-form :is(input:not([type="submit"]):not([type="checkbox"]), textarea)', 'border-color', true ) ),
				array( 'id' => 'cm_fieldbg', 'type' => 'color', 'tab' => 'design', 'label' => 'Field background', 'default' => '', 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-form :is(input:not([type="submit"]):not([type="checkbox"]), textarea)', 'background-color', true ) ),
				array( 'id' => 'cm_r', 'type' => 'range', 'tab' => 'design', 'label' => 'Corners', 'desc' => 'Form box, fields and button.', 'device' => 'all', 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 6, 'css' => array( ':is(#comments, .ka-panel-discussion) :is(.comment-respond, .comment-form input:not([type="checkbox"]), .comment-form textarea)', 'border-radius', true ) ),
				array( 'id' => 'cm_btn', 'type' => 'color', 'tab' => 'design', 'label' => 'Button background', 'default' => '', 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-form [type="submit"]', 'background-color', true ) ),
				array( 'id' => 'cm_btn_t', 'type' => 'color', 'tab' => 'design', 'label' => 'Button text', 'default' => '', 'css' => array( ':is(#comments, .ka-panel-discussion) .comment-form [type="submit"]', 'color', true ) ),
				...$border( 'cm', 'Field border', ':is(#comments, .ka-panel-discussion) .comment-form :is(input:not([type="submit"]):not([type="checkbox"]), textarea)', '', false ),
			),
		),
		'ka_mmenu' => array(
			'title'    => 'Phone menu',
			'icon'     => 'menu-alt',
			'desc'     => 'The menu button in the phone header and the menu it opens. The preview switches to phone size; tap the button there to open the menu.',
			'priority' => 35,
			'focus'    => '.ka-mmenu .wp-block-navigation__responsive-container-open',
			'url'      => 'home',
			'device'   => 'mobile',
			'controls' => array(
				array( 'id' => 'mm_btn', 'type' => 'select', 'tab' => 'general', 'label' => 'Menu button', 'attr' => 'mmbtn', 'default' => 'icon', 'choices' => array( 'icon' => 'Icon only (as now)', 'both' => 'Icon and word', 'text' => 'Word only' ) ),
				array( 'id' => 'mm_label', 'type' => 'text', 'tab' => 'general', 'label' => 'Button word', 'desc' => 'Shown when the button has a word.', 'default' => '', 'placeholder' => 'القائمة', 'text' => '.ka-mmenu__label' ),
				array( 'id' => 'mm_open', 'type' => 'select', 'tab' => 'general', 'label' => 'How the menu opens', 'attr' => 'mmopen', 'default' => 'full', 'choices' => array( 'full' => 'Full screen (as now)', 'right' => 'Side panel from the right', 'left' => 'Side panel from the left' ) ),
				array( 'id' => 'mm_align', 'type' => 'select', 'tab' => 'general', 'label' => 'Text alignment', 'attr' => 'mmalign', 'default' => 'start', 'choices' => array( 'start' => 'Right', 'center' => 'Centre', 'end' => 'Left' ) ),
				array( 'id' => 'mm_logo', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Site logo at the top of the menu', 'default' => 0, 'refresh' => true ),
				array( 'id' => 'mm_search', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Search box at the top of the menu', 'default' => 0, 'refresh' => true ),
				array( 'id' => 'mm_sub', 'type' => 'select', 'tab' => 'general', 'label' => 'Sub-menus', 'desc' => 'قائمة الدوريات, فرق and other items with a list under them.', 'attr' => 'mmsub', 'default' => 'fold', 'choices' => array( 'fold' => 'Folded: tap the arrow to open', 'open' => 'Always open' ) ),
				array( 'id' => 'mm_ic', 'type' => 'color', 'tab' => 'design', 'label' => 'Button colour', 'desc' => 'Empty = the header row colour.', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-open', 'color', true ) ),
				array( 'id' => 'mm_bbg', 'type' => 'color', 'tab' => 'design', 'label' => 'Button background', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-open', 'background-color', true ) ),
				array( 'id' => 'mm_bsz', 'type' => 'range', 'tab' => 'design', 'label' => 'Button icon size', 'device' => 'all', 'min' => 16, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 24, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-open svg', array( 'width', 'height' ), true ) ),
				array( 'id' => 'mm_bpad', 'type' => 'range', 'tab' => 'design', 'label' => 'Space inside the button', 'desc' => 'Useful with a background colour.', 'device' => 'all', 'min' => 0, 'max' => 16, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-open', 'padding', true ) ),
				array( 'id' => 'mm_brad', 'type' => 'range', 'tab' => 'design', 'label' => 'Button corners', 'device' => 'all', 'min' => 0, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 0, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-open', 'border-radius', true ) ),
				array( 'id' => 'mm_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Menu background', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open', 'background-color', true ) ),
				array( 'id' => 'mm_dim', 'type' => 'range', 'tab' => 'design', 'label' => 'Darken the page behind a side panel', 'device' => 'all', 'min' => 0, 'max' => 80, 'step' => 5, 'unit' => '%', 'default' => 40, 'css' => array( 'html', '--ka-mm-dim', true ) ),
				array( 'id' => 'mm_pad', 'type' => 'range', 'tab' => 'design', 'label' => 'Space at the menu sides', 'device' => 'all', 'min' => 8, 'max' => 48, 'step' => 2, 'unit' => 'px', 'default' => 20, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open', array( 'padding-left', 'padding-right' ), true ) ),
				array( 'id' => 'mm_font', 'type' => 'select', 'tab' => 'design', 'label' => 'Menu font', 'attr' => 'mmfont', 'default' => 'same', 'choices' => array( 'same' => 'Same as the site (as now)' ) + ka_cz_font_choices() ),
				array( 'id' => 'mm_fs', 'type' => 'range', 'tab' => 'design', 'label' => 'Link size', 'device' => 'all', 'min' => 12, 'max' => 28, 'step' => 1, 'unit' => 'px', 'default' => 16, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__container > .wp-block-navigation-item > .wp-block-navigation-item__content', 'font-size', true ) ),
				array( 'id' => 'mm_fw', 'type' => 'select', 'tab' => 'design', 'label' => 'Link weight', 'attr' => 'mmfw', 'default' => 'auto', 'choices' => array( 'auto' => 'Bold (as now)', '400' => 'Regular', '500' => 'Medium', '600' => 'Semi-bold', '800' => 'Extra bold' ) ),
				array( 'id' => 'mm_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Link colour', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation-item__content', 'color', true ) ),
				array( 'id' => 'mm_act', 'type' => 'color', 'tab' => 'design', 'label' => 'Current page and tapped link colour', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open :is(.current-menu-item > a, a[aria-current="page"], a:hover, a:active)', 'color', true ) ),
				array( 'id' => 'mm_lines', 'type' => 'toggle', 'tab' => 'design', 'label' => 'Lines between links', 'default' => 1, 'off' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation-item', 'border-bottom:0!important;' ) ),
				array( 'id' => 'mm_line', 'type' => 'color', 'tab' => 'design', 'label' => 'Line colour', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__container > .wp-block-navigation-item', 'border-bottom-color', true ) ),
				array( 'id' => 'mm_gap', 'type' => 'range', 'tab' => 'design', 'label' => 'Space around each link', 'device' => 'all', 'min' => 4, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 12, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__container > .wp-block-navigation-item > .wp-block-navigation-item__content', array( 'padding-top', 'padding-bottom' ), true ) ),
				array( 'id' => 'mm_sfs', 'type' => 'range', 'tab' => 'design', 'label' => 'Sub-menu link size', 'device' => 'all', 'min' => 11, 'max' => 24, 'step' => 1, 'unit' => 'px', 'default' => 16, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__submenu-container .wp-block-navigation-item__content', 'font-size', true ) ),
				array( 'id' => 'mm_sfg', 'type' => 'color', 'tab' => 'design', 'label' => 'Sub-menu link colour', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__submenu-container .wp-block-navigation-item__content', 'color', true ) ),
				array( 'id' => 'mm_sind', 'type' => 'range', 'tab' => 'design', 'label' => 'Sub-menu indent', 'device' => 'all', 'min' => 0, 'max' => 48, 'step' => 2, 'unit' => 'px', 'default' => 16, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container.is-menu-open .wp-block-navigation__submenu-container', 'padding-inline-start', true ) ),
				array( 'id' => 'mm_xc', 'type' => 'color', 'tab' => 'design', 'label' => 'Close (×) colour', 'default' => '', 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-close', 'color', true ) ),
				array( 'id' => 'mm_xs', 'type' => 'range', 'tab' => 'design', 'label' => 'Close (×) size', 'device' => 'all', 'min' => 16, 'max' => 40, 'step' => 1, 'unit' => 'px', 'default' => 24, 'css' => array( '.ka-site-header .ka-mmenu .wp-block-navigation__responsive-container-close svg', array( 'width', 'height' ), true ) ),
			),
		),
		'ka_phonebar' => array(
			'title'    => 'Phone bottom bar',
			'icon'     => 'smartphone',
			'desc'     => 'A bar of quick links at the bottom of the screen on phones. It replaces the footer there.',
			'priority' => 36,
			'focus'    => '.ka-phonebar',
			'url'      => 'home',
			'controls' => array(
				array( 'id' => 'pb_on', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Show the bottom bar on phones', 'desc' => 'While it is on, the footer is hidden on phones.', 'default' => 1, 'refresh' => true, 'device_hint' => 'mobile' ),
				array( 'id' => 'pb_home', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Home', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'pb_matches', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Matches', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'pb_news', 'type' => 'toggle', 'tab' => 'general', 'label' => 'News', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'pb_table', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Standings', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'pb_search', 'type' => 'toggle', 'tab' => 'general', 'label' => 'Search', 'default' => 1, 'refresh' => true ),
				array( 'id' => 'pb_bg', 'type' => 'color', 'tab' => 'design', 'label' => 'Background', 'default' => '', 'css' => array( '.ka-phonebar', 'background-color', true ) ),
				array( 'id' => 'pb_fg', 'type' => 'color', 'tab' => 'design', 'label' => 'Icons and text', 'default' => '', 'css' => array( '.ka-phonebar a', 'color', true ) ),
				array( 'id' => 'pb_on_c', 'type' => 'color', 'tab' => 'design', 'label' => 'Current page colour', 'desc' => 'Empty = brand colour.', 'default' => '', 'css' => array( '.ka-phonebar a.is-active', 'color', true ) ),
				...$border( 'pb', 'Top line', '.ka-phonebar', 'top' ),
			),
		),
	);
}

/**
 * Schema with the News page cards split off: "News page cards" is a copy of Cards & photos that works only on
 * the News page (body.blog); the Cards & photos settings then skip that page. Owner's request (3.3.40).
 */
function ka_cz_schema() {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}
	$schema = apply_filters( 'ka_cz_schema_base', ka_cz_schema_base() ); // Page settings add their sections here (page-settings.php).
	if ( empty( $schema['ka_cards'] ) ) {
		return $schema;
	}
	$scope = function ( $sel, $pre ) {
		return 0 === strpos( $sel, 'html' ) ? 'body' . substr( $pre, 4 ) : $pre . ' :is(' . $sel . ')';
	};
	$news = array();
	foreach ( $schema['ka_cards']['controls'] as $i => $c ) {
		if ( ! empty( $c['same'] ) ) {
			continue;
		}
		$n = $c;
		$n['id']   = 'n_' . $c['id'];
		$n['only'] = 'news';
		unset( $n['url'] );
		foreach ( array( 'css', 'off', 'decl' ) as $k ) {
			if ( ! empty( $c[ $k ] ) ) {
				$n[ $k ][0] = $scope( $c[ $k ][0], 'body.blog' );
				$schema['ka_cards']['controls'][ $i ][ $k ][0] = $scope( $c[ $k ][0], 'body:not(.blog)' );
			}
		}
		if ( ! empty( $c['attr'] ) ) {
			$schema['ka_cards']['controls'][ $i ]['only'] = 'site';
		}
		if ( 'news' === ( $c['url'] ?? '' ) ) {
			$schema['ka_cards']['controls'][ $i ]['url'] = 'category';
		}
		$news[] = $n;
	}
	$schema['ka_cards']['desc'] = 'The news cards and their photos everywhere except the News page (that one has "News page cards").';
	$schema['ka_cards']['url']  = 'home';
	$out = array();
	foreach ( $schema as $k => $sec ) {
		$out[ $k ] = $sec;
		if ( 'ka_cards' === $k ) {
			$out['ka_ncards'] = array(
				'title'    => 'News page cards',
				'icon'     => 'grid-view',
				'desc'     => 'The cards on the News page (آخر الأخبار) only. They started as a copy of Cards & photos.',
				'priority' => 5,
				'focus'    => '.ka-row-card',
				'url'      => 'news',
				'go'       => true,
				'controls' => $news,
			);
		}
	}
	$schema = $out;
	return $schema;
}

/** Core sections: where to look in the preview. */
function ka_cz_core_targets() {
	return array(
		'custom_css'        => array( 'icon' => 'editor-code' ),
	);
}

/** A control with 'same' points at another control: give back that control's definition with this one's own label and place. */
function ka_cz_resolve( $c ) {
	if ( empty( $c['same'] ) ) {
		return $c;
	}
	foreach ( ka_cz_schema() as $sec ) {
		foreach ( $sec['controls'] as $src ) {
			if ( $src['id'] === $c['same'] && empty( $src['same'] ) ) {
				$own = array_intersect_key( $c, array_flip( array( 'tab', 'label', 'desc', 'focus' ) ) );
				if ( ! isset( $c['desc'] ) ) {
					unset( $src['desc'] );
				}
				return array_merge( $src, $own, array( 'linked' => $c['id'] ) );
			}
		}
	}
	return null;
}

function ka_cz_setting_id( $c, $phone = false ) {
	if ( ! empty( $c['option'] ) ) {
		return $c['option'];
	}
	return 'ka_cz_' . $c['id'] . ( $phone ? '_m' : '' );
}

/** Saved value of a control. */
function ka_cz_get( $id, $phone = false ) {
	static $index = null;
	if ( null === $index ) {
		$index = array();
		foreach ( ka_cz_schema() as $sec ) {
			foreach ( $sec['controls'] as $c ) {
				if ( empty( $c['same'] ) ) {
					$index[ $c['id'] ] = $c;
				}
			}
		}
	}
	if ( ! isset( $index[ $id ] ) ) {
		return null;
	}
	$c   = $index[ $id ];
	$def = $phone ? ( $c['default_m'] ?? $c['default'] ) : $c['default'];
	return get_option( ka_cz_setting_id( $c, $phone ), $def );
}

/** Schema without labels, for the preview script and the CSS builder. */
function ka_cz_rules() {
	$out = array();
	foreach ( ka_cz_schema() as $sec ) {
		foreach ( $sec['controls'] as $c ) {
			if ( ! empty( $c['same'] ) ) {
				continue;
			}
			if ( ! empty( $c['decl'] ) ) {
				$out[] = array( 'type' => 'decl', 's' => ka_cz_setting_id( $c ), 'd' => $c['default'], 'sel' => $c['decl'][0], 'map' => $c['decl'][1] );
				continue;
			}
			if ( ! empty( $c['attr'] ) ) {
				$out[] = array( 'type' => 'attr', 's' => ka_cz_setting_id( $c ), 'd' => $c['default'], 'attr' => 'data-ka-' . $c['attr'], 'only' => $c['only'] ?? '' );
				continue;
			}
			if ( empty( $c['css'] ) && empty( $c['off'] ) && empty( $c['text'] ) ) {
				continue;
			}
			$r = array(
				'type' => $c['type'],
				's'    => ka_cz_setting_id( $c ),
				'd'    => $c['default'],
			);
			if ( 'both' === ( $c['device'] ?? '' ) ) {
				$r['sm'] = ka_cz_setting_id( $c, true );
				$r['dm'] = $c['default_m'];
			}
			if ( ! empty( $c['css'] ) ) {
				$r['sel']  = $c['css'][0];
				$r['prop'] = (array) $c['css'][1];
				$r['imp']  = ! empty( $c['css'][2] );
				$r['unit'] = $c['unit'] ?? '';
				if ( ! empty( $c['css'][3] ) ) {
					$r['wrap'] = $c['css'][3];
				}
			}
			if ( ! empty( $c['off'] ) ) {
				$r['sel'] = $c['off'][0];
				$r['off'] = $c['off'][1];
			}
			if ( ! empty( $c['text'] ) ) {
				$r['text'] = $c['text'];
				$r['ph']   = $c['placeholder'] ?? '';
			}
			$out[] = $r;
		}
	}
	return $out;
}

/** CSS for the saved values (only values that differ from the defaults). */
function ka_cz_build_css() {
	$all = '';
	$dsk = '';
	$mob = '';
	$decl = function ( $r, $v ) {
		$s = '';
		foreach ( $r['prop'] as $p ) {
			$s .= $p . ':' . $v . $r['unit'] . ( $r['imp'] ? '!important' : '' ) . ';';
		}
		$s = $r['sel'] . '{' . $s . '}';
		return empty( $r['wrap'] ) ? $s : '@media ' . $r['wrap'] . '{' . $s . '}';
	};
	foreach ( ka_cz_rules() as $r ) {
		if ( empty( $r['sel'] ) ) {
			continue;
		}
		$v = get_option( $r['s'], $r['d'] );
		if ( 'decl' === $r['type'] ) {
			if ( (string) $v !== (string) $r['d'] && isset( $r['map'][ (string) $v ] ) ) {
				$all .= $r['sel'] . '{' . $r['map'][ (string) $v ] . '}';
			}
			continue;
		}
		if ( 'toggle' === $r['type'] ) {
			if ( ! empty( $r['off'] ) && ! ka_sanitize_checkbox( $v ) ) {
				$all .= $r['sel'] . '{' . $r['off'] . '}';
			}
			continue;
		}
		if ( 'image' === $r['type'] ) {
			$v = esc_url_raw( (string) $v );
			if ( '' !== $v ) {
				$all .= $decl( $r, 'url("' . $v . '")' );
			}
			continue;
		}
		if ( 'color' === $r['type'] ) {
			$v = ka_sanitize_color_t( $v );
			if ( $v && strtolower( $v ) !== strtolower( (string) $r['d'] ) ) {
				$all .= $decl( $r, $v );
			}
			continue;
		}
		if ( 'range' === $r['type'] ) {
			if ( isset( $r['sm'] ) ) {
				if ( '' !== (string) $v && (float) $v !== (float) $r['d'] ) {
					$dsk .= $decl( $r, (float) $v );
				}
				$m = get_option( $r['sm'], $r['dm'] );
				if ( '' !== (string) $m && (float) $m !== (float) $r['dm'] ) {
					$mob .= $decl( $r, (float) $m );
				}
			} elseif ( '' !== (string) $v && (float) $v !== (float) $r['d'] ) {
				$all .= $decl( $r, (float) $v );
			}
		}
	}
	return $all . ( $dsk ? '@media (min-width:768px){' . $dsk . '}' : '' ) . ( $mob ? '@media (max-width:767px){' . $mob . '}' : '' );
}

/* Print the CSS after the theme and plugin styles. */
add_action( 'wp_head', function () {
	$css = ka_cz_build_css();
	if ( '' !== $css || is_customize_preview() ) {
		echo '<style id="ka-cz-css">' . wp_strip_all_tags( $css ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}, 100 );

/* Settings and controls. */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {

	/** Light on/off row. */
	class KA_Switch_Control extends WP_Customize_Control {
		public $type = 'ka_switch';
		protected function render_content() {
			?>
			<label class="ka-cz-row">
				<span class="ka-cz-row__text">
					<span class="ka-cz-row__title"><?php echo esc_html( $this->label ); ?></span>
					<?php if ( $this->description ) : ?><span class="ka-cz-row__desc"><?php echo esc_html( $this->description ); ?></span><?php endif; ?>
				</span>
				<input type="checkbox" class="ka-cz-switch" value="1" <?php $this->link(); ?> <?php checked( (bool) ka_sanitize_checkbox( $this->value() ) ); ?>>
			</label>
			<?php
		}
	}

	/** Slider with value badge and reset button; one row per device when 'both'. */
	class KA_Range_Control extends WP_Customize_Control {
		public $type = 'ka_range';
		public $min = 0;
		public $max = 100;
		public $step = 1;
		public $unit = 'px';
		public $defaults = array();
		protected function render_content() {
			$icons = array( 'desktop' => 'desktop', 'phone' => 'smartphone', 'default' => 'image-flip-horizontal' );
			?>
			<div class="ka-cz-range">
				<span class="ka-cz-range__label"><?php echo esc_html( $this->label ); ?></span>
				<?php foreach ( $this->settings as $key => $setting ) : $val = $this->value( $key ); ?>
				<div class="ka-cz-range__row" data-key="<?php echo esc_attr( $key ); ?>" data-device="<?php echo esc_attr( $key ); ?>" data-default="<?php echo esc_attr( $this->defaults[ $key ] ?? '' ); ?>">
					<span class="ka-cz-range__dev dashicons dashicons-<?php echo esc_attr( $icons[ $key ] ?? 'admin-generic' ); ?>" aria-hidden="true"></span>
					<input type="range" min="<?php echo esc_attr( $this->min ); ?>" max="<?php echo esc_attr( $this->max ); ?>" step="<?php echo esc_attr( $this->step ); ?>" value="<?php echo esc_attr( $val ); ?>" aria-label="<?php echo esc_attr( $this->label . ( 'phone' === $key ? ' (phone)' : ( 'desktop' === $key ? ' (computer)' : '' ) ) ); ?>">
					<span class="ka-cz-badge"><output><?php echo esc_html( $val ); ?></output><?php echo esc_html( $this->unit ); ?></span>
					<button type="button" class="ka-cz-reset" title="Reset to default" aria-label="Reset <?php echo esc_attr( $this->label ); ?>"><span class="dashicons dashicons-image-rotate"></span></button>
				</div>
				<?php endforeach; ?>
			</div>
			<?php
		}
	}
	/* Not registered as a JS-drawn type: it has no JS template, and WordPress would draw an empty box instead of the PHP markup. */

	/* Linked controls share a setting: register each setting once. */
	$add_setting = function ( $id, $a ) use ( $wp_customize ) {
		if ( ! $wp_customize->get_setting( $id ) ) {
			$wp_customize->add_setting( $id, $a );
		}
	};

	foreach ( ka_cz_schema() as $sid => $sec ) {
		if ( empty( $sec['existing'] ) ) {
			$wp_customize->add_section( $sid, array(
				'title'       => $sec['title'],
				'description' => $sec['desc'] ?? '',
				'priority'    => $sec['priority'],
			) );
		}
		$p = 10;
		foreach ( $sec['controls'] as $c ) {
			$own_id = $c['id'];
			$c      = ka_cz_resolve( $c );
			if ( ! $c ) {
				continue;
			}
			$transport = ( ! empty( $c['refresh'] ) ) ? 'refresh' : 'postMessage';
			$base      = array(
				'type'       => 'option',
				'capability' => 'edit_theme_options',
				'transport'  => $transport,
			);
			$cid       = 'ka_cz_ctl_' . $own_id;
			$args      = array(
				'section'     => $sid,
				'label'       => $c['label'],
				'description' => $c['desc'] ?? '',
				'priority'    => $p,
			);
			$p += 10;
			switch ( $c['type'] ) {
				case 'toggle':
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => $c['default'], 'sanitize_callback' => 'ka_sanitize_checkbox' ) );
					$wp_customize->add_control( new KA_Switch_Control( $wp_customize, $cid, $args + array( 'settings' => ka_cz_setting_id( $c ) ) ) );
					break;
				case 'color':
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => $c['default'], 'sanitize_callback' => 'ka_sanitize_color_t' ) );
					$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $cid, $args + array( 'settings' => ka_cz_setting_id( $c ) ) ) );
					break;
				case 'range':
					$min   = $c['min'];
					$max   = $c['max'];
					$clamp = function ( $v ) use ( $min, $max ) {
						return ( '' === $v || null === $v ) ? '' : max( $min, min( $max, (float) $v ) );
					};
					$keys = 'both' === $c['device'] ? array( 'desktop' => false, 'phone' => true ) : array( 'default' => false );
					$sets = array();
					$defs = array();
					foreach ( $keys as $key => $phone ) {
						$def = $phone ? $c['default_m'] : $c['default'];
						$add_setting( ka_cz_setting_id( $c, $phone ), $base + array( 'default' => $def, 'sanitize_callback' => $clamp ) );
						$sets[ $key ] = ka_cz_setting_id( $c, $phone );
						$defs[ $key ] = $def;
					}
					$wp_customize->add_control( new KA_Range_Control( $wp_customize, $cid, $args + array(
						'settings' => $sets,
						'defaults' => $defs,
						'min'      => $c['min'],
						'max'      => $c['max'],
						'step'     => $c['step'],
						'unit'     => $c['unit'],
					) ) );
					break;
				case 'select':
					$choices = $c['choices'];
					$def     = $c['default'];
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => $def, 'sanitize_callback' => function ( $v ) use ( $choices, $def ) {
						return array_key_exists( (string) $v, $choices ) ? (string) $v : $def;
					} ) );
					$wp_customize->add_control( $cid, $args + array( 'type' => 'select', 'settings' => ka_cz_setting_id( $c ), 'choices' => $choices ) );
					break;
				case 'image':
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
					$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $cid, $args + array( 'settings' => ka_cz_setting_id( $c ) ) ) );
					break;
				case 'logo':
					/* The Site Logo block reads the site_logo option; choosing an image opens the crop tool. */
					$add_setting( ka_cz_setting_id( $c ), array( 'type' => 'option', 'capability' => 'edit_theme_options', 'transport' => 'refresh', 'default' => '', 'sanitize_callback' => 'absint' ) );
					$wp_customize->add_control( new WP_Customize_Cropped_Image_Control( $wp_customize, $cid, $args + array(
						'settings'      => ka_cz_setting_id( $c ),
						'width'         => 600,
						'height'        => 180,
						'flex_width'    => true,
						'flex_height'   => true,
						'button_labels' => array(
							'select'       => 'Choose logo',
							'change'       => 'Change logo',
							'remove'       => 'Remove',
							'default'      => 'Default',
							'placeholder'  => 'No logo chosen',
							'frame_title'  => 'Choose logo',
							'frame_button' => 'Choose logo',
						),
					) ) );
					break;
				case 'url':
				case 'email':
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => $c['default'], 'sanitize_callback' => 'url' === $c['type'] ? 'esc_url_raw' : 'sanitize_email' ) );
					$wp_customize->add_control( $cid, $args + array(
						'type'        => $c['type'],
						'settings'    => ka_cz_setting_id( $c ),
						'input_attrs' => array( 'placeholder' => $c['placeholder'] ?? '', 'dir' => 'ltr' ),
					) );
					break;
				case 'text':
				case 'textarea':
					$add_setting( ka_cz_setting_id( $c ), $base + array( 'default' => $c['default'], 'sanitize_callback' => 'textarea' === $c['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field' ) );
					$wp_customize->add_control( $cid, $args + array(
						'type'        => $c['type'],
						'settings'    => ka_cz_setting_id( $c ),
						'input_attrs' => array( 'placeholder' => $c['placeholder'] ?? '', 'dir' => 'rtl' ),
					) );
					break;
			}
		}
	}
}, 20 );

/** Preview page for a section ('home', 'matches', 'article'). */
function ka_cz_url( $key ) {
	switch ( $key ) {
		case 'home':
			return home_url( '/' );
		case 'matches':
			return ka_cz_matches_url();
		case 'article':
			return ka_cz_article_url();
		case 'news':
			$pid = (int) get_option( 'page_for_posts' );
			return $pid ? get_permalink( $pid ) : home_url( '/' );
		case 'match':
		case 'competition':
		case 'team':
			$p = get_posts( array( 'post_type' => 'ka_' . $key, 'numberposts' => 1, 'fields' => 'ids' ) );
			return $p ? get_permalink( $p[0] ) : home_url( '/' );
		case 'notfound':
			return home_url( '/ka-page-not-found-preview/' );
		case 'page':
			/* A plain page (default template), not the home or news page. */
			foreach ( get_pages( array( 'sort_column' => 'menu_order,ID', 'number' => 50 ) ) as $pg ) {
				$tpl = (string) get_page_template_slug( $pg->ID );
				if ( ( '' === $tpl || 'default' === $tpl ) && (int) $pg->ID !== (int) get_option( 'page_on_front' ) && (int) $pg->ID !== (int) get_option( 'page_for_posts' ) ) {
					return get_permalink( $pg->ID );
				}
			}
			return home_url( '/' );
		case 'league':
			/* A league page that has teams, so the crest row and the table show. */
			foreach ( get_posts( array( 'post_type' => 'ka_competition', 'numberposts' => 30, 'fields' => 'ids' ) ) as $cid ) {
				if ( function_exists( 'ka_standings' ) && ka_standings( $cid ) ) {
					return get_permalink( $cid );
				}
			}
			return ka_cz_url( 'competition' );
		case 'standings':
			/* The page with the big ProScores standings (the "جدول الترتيب" page). */
			global $wpdb;
			$pid = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%wp:kora-arabs/standings-hub%' ORDER BY menu_order, ID LIMIT 1" );
			return $pid ? get_permalink( $pid ) : ka_cz_url( 'league' );
		case 'category':
			/* The category with the most articles, so the title, its band and the page numbers show. */
			$cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 1, 'hide_empty' => true ) );
			return $cats ? get_category_link( $cats[0] ) : ka_cz_url( 'news' );
	}
	return '';
}

/** Data for the Customizer sidebar script. */
function ka_cz_controls_data() {
	$sections = array();
	$presets  = array();
	foreach ( ka_cz_schema() as $sid => $sec ) {
		$tabs = array();
		$dev  = false;
		$ctl  = array();
		foreach ( $sec['tag'] ?? array() as $tid => $tab ) {
			$tabs[ $tab ] = true;
			$ctl[ $tid ]  = $tab;
		}
		foreach ( $sec['controls'] as $c ) {
			$tabs[ $c['tab'] ]                 = true;
			$ctl[ 'ka_cz_ctl_' . $c['id'] ] = $c['tab'];
			if ( ! empty( $c['presets'] ) ) {
				$presets[ 'ka_cz_' . $c['id'] ] = $c['presets'];
			}
			if ( 'both' === ( $c['device'] ?? '' ) ) {
				$dev = true;
			}
		}
		$sections[ $sid ] = array(
			'title'    => $sec['title'],
			'icon'     => $sec['icon'],
			'focus'    => $sec['focus'] ?? '',
			'url'      => ka_cz_url( $sec['url'] ?? '' ),
			'tabs'     => count( $tabs ) > 1,
			'devices'  => $dev || ! empty( $sec['existing'] ),
			'device'   => $sec['device'] ?? '',
			'go'       => ! empty( $sec['go'] ),
			'controls' => $ctl,
		);
	}
	foreach ( ka_cz_core_targets() as $sid => $t ) {
		$t['url'] = ka_cz_url( $t['url'] ?? '' );
		$sections[ $sid ] = $t + array( 'focus' => '', 'url' => '', 'title' => '', 'tabs' => false, 'devices' => false, 'controls' => array() );
	}
	return array( 'sections' => $sections, 'targets' => ka_cz_control_targets(), 'presets' => $presets );
}

/**
 * Where each control's change shows in the preview: control ID => selector, page, label.
 * Controls not listed here fall back to their section's part of the page.
 * 'alt' is used when the part itself is hidden by the change (a switch turned off).
 */
function ka_cz_control_targets() {
	$out = array();
	foreach ( ka_cz_schema() as $sid => $sec ) {
		foreach ( $sec['controls'] as $c ) {
			$sel = '';
			if ( ! empty( $c['css'] ) ) {
				$sel = $c['css'][0];
			} elseif ( ! empty( $c['off'] ) ) {
				$sel = $c['off'][0];
			} elseif ( ! empty( $c['text'] ) ) {
				$sel = $c['text'];
			}
			if ( ! empty( $c['focus'] ) ) {
				$sel = $c['focus'];
			}
			$out[ 'ka_cz_ctl_' . $c['id'] ] = array(
				'sel'   => $sel ? $sel : ( $sec['focus'] ?? '' ),
				'alt'   => $sec['focus'] ?? '',
				'url'   => ka_cz_url( $c['url'] ?? ( $sec['url'] ?? '' ) ),
				'label' => $sec['title'] . ' · ' . $c['label'],
				'device' => $sec['device'] ?? '',
			);
		}
	}
	if ( function_exists( 'ka_ad_sizes' ) ) {
		$pages = array( 'leaderboard' => 'home', 'rectangle' => 'home', 'skyscraper' => 'article', 'mobile' => 'home', 'inarticle' => 'article', 'infeed' => 'home', 'leagues' => 'home' );
		foreach ( ka_ad_sizes() as $size => $info ) {
			$out[ 'ka_ad_card_' . $size ] = array(
				'sel'    => '.ka-ad--' . $size . ( 'mobile' === $size ? ', .ka-ad--has-mobile' : '' ),
				'alt'    => 'main',
				'url'    => ka_cz_url( $pages[ $size ] ?? 'home' ),
				'label'  => 'Ad · ' . $info[0] . ' ' . $info[1],
				'device' => 'mobile' === $size ? 'mobile' : '',
			);
		}
	}
	return $out;
}

add_action( 'customize_controls_enqueue_scripts', function () {
	$css = <<<'CSS'
/* Section list as cards. */
#customize-theme-controls .customize-pane-parent { padding: 14px 12px 28px; background: #f0f0f1; }
#customize-theme-controls .customize-pane-parent > .accordion-section { margin: 0 0 8px; border: 0; background: transparent; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title { margin: 0; padding: 0; border: 0; background: transparent; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 54px; padding: 12px 44px 12px 14px; border: 1px solid #e2e4e7; border-radius: 12px; background: #fff; color: #1d2327; font-size: 14px; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,.04); transition: border-color .15s, box-shadow .15s, transform .15s; }
.rtl #customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger { padding: 12px 14px 12px 44px; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover { border-color: #c3c4c7; box-shadow: 0 3px 10px rgba(0,0,0,.07); color: #1d2327; background: #fff; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:focus-visible { outline: 2px solid #7a640d; outline-offset: 1px; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title { position: relative; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title::after { position: absolute; top: 50%; right: 14px; left: auto; margin: -10px 0 0; width: 20px; height: 20px; font: normal 20px/1 dashicons; color: #8c8f94; }
.rtl #customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title::after { right: auto; left: 14px; content: "\f341"; }
.ka-cz-ico { flex: none; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 9px; background: #fdf7df; color: #7a640d; font-size: 18px; }
.ka-cz-ico::before { width: 18px; height: 18px; font-size: 18px; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover .ka-cz-ico { background: #7a640d; color: #fff; }

/* Inside our sections. */
.ka-cz-sec { background: #f6f7f7; }
.ka-cz-sec .customize-section-description-container { margin-bottom: 0 !important; }
.ka-cz-sec .customize-section-description { font-size: 13px; line-height: 1.6; }
.ka-cz-head { position: sticky; top: 0; z-index: 3; margin: 0 -12px 14px !important; padding: 0 12px 12px; background: #fff; border-bottom: 1px solid #e2e4e7; list-style: none; }
.ka-cz-tabs { display: flex; gap: 22px; margin: 0 0 12px; border-bottom: 1px solid #e2e4e7; }
.ka-cz-tabs button { position: relative; padding: 12px 0 10px; border: 0; background: none; color: #646970; font: 700 12px/1 inherit; letter-spacing: .06em; text-transform: uppercase; cursor: pointer; }
.ka-cz-tabs button::after { content: ""; position: absolute; inset: auto 0 -1px; height: 2px; background: transparent; border-radius: 2px; }
.ka-cz-tabs button.is-active { color: #1d2327; }
.ka-cz-tabs button.is-active::after { background: #7a640d; }
.ka-cz-tabs button:focus-visible { outline: 2px solid #7a640d; outline-offset: 2px; }
.ka-cz-devices { display: flex; padding: 3px; gap: 3px; background: #f0f0f1; border-radius: 9px; }
.ka-cz-devices button { flex: 1; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 6px; border: 0; border-radius: 7px; background: transparent; color: #50575e; font: 600 13px/1 inherit; cursor: pointer; transition: background .15s, color .15s; }
.ka-cz-devices button:hover { color: #1d2327; }
.ka-cz-devices button.is-active { background: #7a640d; color: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.15); }
.ka-cz-devices .dashicons { width: 17px; height: 17px; font-size: 17px; }
.ka-cz-sec .ka-cz-head:not(.has-tabs) .ka-cz-devices { margin-top: 12px; }
.ka-cz-sec.ka-tab-general .ka-cz-devices { display: none; }
.ka-cz-sec.ka-tab-general .ka-tab-design, .ka-cz-sec.ka-tab-design .ka-tab-general { display: none !important; }
.ka-cz-sec .customize-control { box-sizing: border-box; margin: 0 0 10px; padding: 12px 14px; background: #fff; border: 1px solid #e2e4e7; border-radius: 12px; }
.ka-cz-sec .customize-control-ka_ad_card, .ka-cz-sec .customize-control-ka_toggle { padding: 0; border: 0; background: none; }
.ka-cz-sec .customize-control .customize-control-title { font-size: 13px; font-weight: 600; margin-bottom: 6px; }
.ka-cz-sec .customize-control input[type=text], .ka-cz-sec .customize-control textarea { width: 100%; border-radius: 8px; border-color: #dcdcde; padding: 6px 10px; }
.ka-cz-sec .customize-control textarea { min-height: 76px; }
.ka-cz-row { display: flex; align-items: center; gap: 12px; cursor: pointer; }
.ka-cz-row__text { flex: 1; display: grid; gap: 2px; }
.ka-cz-row__title { font-size: 13px; font-weight: 600; color: #1d2327; }
.ka-cz-row__desc { font-size: 12px; color: #646970; }
.ka-cz-range__label { display: block; margin-bottom: 8px; font-size: 13px; font-weight: 600; color: #1d2327; }
.ka-cz-range__row { display: flex; align-items: center; gap: 10px; }
.ka-cz-range__dev { flex: none; color: #8c8f94; font-size: 18px; width: 18px; height: 18px; }
.ka-cz-range__row input[type=range] { flex: 1; min-width: 0; height: 4px; margin: 0; -webkit-appearance: none; appearance: none; border-radius: 99px; background: linear-gradient(to right, #e7c023 var(--p, 50%), #dcdcde var(--p, 50%)); cursor: pointer; }
.rtl .ka-cz-range__row input[type=range] { background: linear-gradient(to left, #e7c023 var(--p, 50%), #dcdcde var(--p, 50%)); }
.ka-cz-range__row input[type=range]::-webkit-slider-thumb { -webkit-appearance: none; width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 2px solid #7a640d; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
.ka-cz-range__row input[type=range]::-moz-range-thumb { width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 2px solid #7a640d; }
.ka-cz-range__row input[type=range]:focus-visible { outline: 2px solid #7a640d; outline-offset: 4px; }
.ka-cz-badge { flex: none; min-width: 52px; padding: 5px 8px; border: 1px solid #dcdcde; border-radius: 7px; background: #f6f7f7; color: #1d2327; font: 600 12px/1.2 inherit; text-align: center; font-variant-numeric: tabular-nums; }
.ka-cz-reset { flex: none; display: flex; align-items: center; justify-content: center; width: 30px; height: 30px; padding: 0; border: 1px solid #dcdcde; border-radius: 50%; background: #fff; color: #50575e; cursor: pointer; transition: background .15s, color .15s, opacity .15s; }
.ka-cz-reset:hover { background: #7a640d; border-color: #7a640d; color: #fff; }
.ka-cz-reset[disabled] { opacity: .35; pointer-events: none; }
.ka-cz-reset .dashicons { width: 16px; height: 16px; font-size: 16px; }
body.ka-dev-phone .ka-cz-range__row[data-device=desktop], body:not(.ka-dev-phone) .ka-cz-range__row[data-device=phone] { display: none; }
.ka-cz-sec .wp-picker-container .wp-color-result.button { border-radius: 8px; }
.wp-picker-container .ka-cz-transparent { margin-inline-start: 6px; }
.wp-picker-container.is-transparent .wp-color-result.button { background-image: linear-gradient(45deg, #ccc 25%, transparent 25%, transparent 75%, #ccc 75%), linear-gradient(45deg, #ccc 25%, #fff 25%, #fff 75%, #ccc 75%) !important; background-size: 10px 10px !important; background-position: 0 0, 5px 5px !important; }
.wp-picker-container.is-transparent .ka-cz-transparent { background: #7a640d; border-color: #7a640d; color: #fff; }
/* Switch. */
.ka-cz-switch { -webkit-appearance: none; appearance: none; flex: none; position: relative; width: 40px !important; height: 22px !important; margin: 0 !important; border: 0 !important; border-radius: 999px !important; background: #c3c4c7 !important; box-shadow: none !important; cursor: pointer; transition: background .2s; }
.ka-cz-switch::before { content: "" !important; position: absolute; top: 3px; left: 3px; width: 16px !important; height: 16px !important; margin: 0 !important; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.25); transition: transform .2s; }
.ka-cz-switch:checked { background: #7a640d !important; }
.ka-cz-switch:checked::before { transform: translateX(18px); }
.rtl .ka-cz-switch::before { left: auto; right: 3px; }
.rtl .ka-cz-switch:checked::before { transform: translateX(-18px); }
.ka-cz-switch:focus-visible { outline: 2px solid #7a640d; outline-offset: 2px; }
/* The option opened from a pen in the preview flashes once. */
@keyframes ka-cz-ping { 0%, 60% { box-shadow: 0 0 0 3px #7a640d; } 100% { box-shadow: 0 0 0 3px transparent; } }
.ka-cz-pinged { border-radius: 10px; animation: ka-cz-ping 1.6s ease-out; }
CSS;
	wp_add_inline_style( 'customize-controls', $css );

	wp_add_inline_script( 'customize-controls', 'window.KA_CZ=' . wp_json_encode( ka_cz_controls_data() ) . ';', 'before' );
	$js = <<<'JS'
( function ( api, $ ) {
	var S = window.KA_CZ.sections;

	/* Slider control. */
	api.controlConstructor.ka_range = api.Control.extend( {
		ready: function () {
			var control = this;
			control.container.find( '.ka-cz-range__row' ).each( function () {
				var row = $( this ), key = row.data( 'key' ), setting = control.settings[ key ];
				var input = row.find( 'input' ), out = row.find( 'output' ), reset = row.find( '.ka-cz-reset' ), def = String( row.data( 'default' ) );
				if ( ! setting ) { return; }
				var paint = function ( v ) {
					v = ( v === '' || v === null || v === undefined ) ? def : v;
					var min = parseFloat( input.attr( 'min' ) ), max = parseFloat( input.attr( 'max' ) );
					input.val( v );
					out.text( v );
					input[ 0 ].style.setProperty( '--p', ( ( parseFloat( v ) - min ) / ( max - min ) * 100 ) + '%' );
					reset.prop( 'disabled', parseFloat( v ) === parseFloat( def ) );
				};
				input.on( 'input change', function () { setting.set( input.val() ); } );
				reset.on( 'click', function () { setting.set( def ); } );
				setting.bind( paint );
				paint( setting.get() );
			} );
		}
	} );

	var current = null, navigated = {};
	var focus = function ( id ) {
		var s = S[ id ];
		if ( ! s || ! s.focus ) { return; }
		current = id;
		api.previewer.send( 'ka-focus', { id: id, sel: s.focus, label: s.title } );
	};
	var same = function ( a, b ) {
		var n = function ( u ) { try { u = decodeURIComponent( u ); } catch ( e ) {} return u.replace( /[?#].*$/, '' ).replace( /\/$/, '' ); };
		return n( a ) === n( b );
	};

	/*
	 * Show a change in the preview: open the page that has the part (if needed), scroll to it and outline it.
	 * t = { sel, alt, url, label, device }. Kept as "pending" so it is shown again after the preview reloads
	 * (settings that refresh the whole preview, or a page change).
	 */
	var pending = null;
	var show = function ( t ) {
		if ( ! t || ( ! t.sel && ! t.url ) ) { return; }
		/* Stay on the page being previewed when it has the part: the preview answers "ka-focus-miss" only when it doesn't, and then the page that has it opens. */
		pending = { sel: t.sel || 'main', alt: t.alt || '', url: t.url || '', label: t.label || '', time: Date.now(), moved: false, from: api.previewer.previewUrl.get() };
		if ( t.device && api.previewedDevice.get() !== t.device ) { api.previewedDevice.set( t.device ); }
		api.previewer.send( 'ka-focus', { id: 'change', sel: pending.sel, alt: pending.alt, label: pending.label } );
	};
	window.kaCzShow = show;
	var T = window.KA_CZ.targets || {};
	/* Settings that show their own change (the ad cards' page dropdowns open the page themselves). */
	var skip = { ka_leaderboard_pages: true, ka_rectangle_pages: true, ka_skyscraper_pages: true, ka_mobile_pages: true, ka_inarticle_pages: true, ka_infeed_pages: true, ka_design: true };
	var targetFor = function ( control ) {
		if ( T[ control.id ] ) { return T[ control.id ]; }
		var sid = control.section && control.section(), s = sid ? S[ sid ] : null;
		if ( s && ( s.focus || s.url ) ) { return { sel: s.focus, url: s.url, label: s.title + ( control.params && control.params.label ? ' · ' + control.params.label : '' ) }; }
		return null;
	};
	var lastKey = '', lastAt = 0;

	/* Colour presets: choosing one fills in several colour settings at once. */
	var P = window.KA_CZ.presets || {};
	Object.keys( P ).forEach( function ( sid ) {
		api( sid, function ( setting ) {
			setting.bind( function ( v ) {
				var set = P[ sid ][ v ];
				if ( ! set ) { return; }
				window.kaCzQuiet = true;
				Object.keys( set ).forEach( function ( k ) { var s = api( 'ka_cz_' + k ); if ( s ) { s.set( set[ k ] ); } } );
				setTimeout( function () { window.kaCzQuiet = false; }, 0 );
			} );
		} );
	} );

	/*
	 * Pen buttons in the preview: one on each part of the page that the open section can change
	 * (or one per section while no section is open). Clicking a pen opens that option here.
	 */
	var tabSetters = {};
	var broad = /(^|,)\s*(html|body|main)\s*(,|$)|:root/;
	var sendPens = function () {
		var open = null, list = [], seen = {};
		Object.keys( S ).forEach( function ( sid ) { var sec = api.section( sid ); if ( sec && sec.expanded() ) { open = sid; } } );
		var add = function ( it ) {
			if ( ! it.sel || broad.test( it.sel ) ) { return; }
			if ( seen[ it.sel ] ) { seen[ it.sel ].more = ( seen[ it.sel ].more || 0 ) + 1; return; }
			seen[ it.sel ] = it;
			list.push( it );
		};
		if ( open ) {
			var s = S[ open ];
			Object.keys( s.controls || {} ).forEach( function ( cid ) {
				var t = T[ cid ], c = api.control( cid );
				if ( ! t || ! c || ( c.active && ! c.active() ) ) { return; }
				add( { id: cid, sel: t.sel, label: ( c.params && c.params.label ) || t.label || '', tab: s.controls[ cid ] } );
			} );
		}
		/* No section open: no pens (owner, 2026-12-03). */
		api.previewer.send( 'ka-pens', list );
	};
	var openPen = function ( d ) {
		if ( d.section ) {
			var sec = api.section( d.section );
			if ( sec ) { sec.focus(); }
			return;
		}
		var c = api.control( d.id );
		if ( ! c ) { return; }
		var sid = c.section();
		var go = function () {
			if ( d.tab && tabSetters[ sid ] ) { tabSetters[ sid ]( d.tab ); }
			c.focus();
			var el = c.container[ 0 ];
			el.classList.remove( 'ka-cz-pinged' );
			void el.offsetWidth;
			el.classList.add( 'ka-cz-pinged' );
		};
		if ( api.section( sid ) && ! api.section( sid ).expanded() ) { api.section( sid ).expand( { completeCallback: go } ); } else { go(); }
	};

	api.bind( 'ready', function () {
		/* Hide WordPress's "Use Site Editor" notice: this site is edited here. */
		var dropNotice = function () { api.notifications.remove( 'site_editor_block_theme_notice' ); };
		dropNotice();
		setTimeout( dropNotice, 0 );
		api.notifications.bind( 'add', function ( n ) { if ( n && n.code === 'site_editor_block_theme_notice' ) { setTimeout( dropNotice, 0 ); } } );

		/* Device class for the sliders. */
		var devClass = function ( d ) { document.body.classList.toggle( 'ka-dev-phone', 'mobile' === d ); };
		api.previewedDevice.bind( devClass );
		devClass( api.previewedDevice.get() );

		/* Icons on the section cards. */
		Object.keys( S ).forEach( function ( id ) {
			if ( ! S[ id ].icon ) { return; }
			var btn = document.querySelector( '#accordion-section-' + id + ' > .accordion-section-title .accordion-trigger' );
			if ( btn && ! btn.querySelector( '.ka-cz-ico' ) ) {
				btn.insertAdjacentHTML( 'afterbegin', '<span class="ka-cz-ico dashicons dashicons-' + S[ id ].icon + '" aria-hidden="true"></span>' );
			}
		} );

		api.section.each( function ( section ) {
			var id = section.id, s = S[ id ];

			/* Show the matching part of the site in the preview. */
			section.expanded.bind( function ( open ) {
				if ( open ) {
					if ( s && s.device && api.previewedDevice.get() !== s.device ) { api.previewedDevice.set( s.device ); }
					navigated[ id ] = false;
					/* Sections that always open their own page, even when the part is on the page shown now. */
					if ( s && s.go && s.url && ! same( api.previewer.previewUrl.get(), s.url ) ) {
						navigated[ id ] = true;
						current = id;
						api.previewer.previewUrl.set( s.url );
						return;
					}
					focus( id );
				} else if ( current === id ) {
					current = null;
					api.previewer.send( 'ka-unfocus' );
				}
				setTimeout( sendPens, 0 );
			} );

			if ( ! s || ( ! s.tabs && ! s.devices ) ) {
				return;
			}
			var box = section.contentContainer;
			box.addClass( 'ka-cz-sec' );
			var head = $( '<li class="ka-cz-head' + ( s.tabs ? ' has-tabs' : '' ) + '"></li>' );
			if ( s.tabs ) {
				head.append( '<div class="ka-cz-tabs" role="tablist"><button type="button" role="tab" data-tab="general">General</button><button type="button" role="tab" data-tab="design">Design</button></div>' );
			}
			if ( s.devices ) {
				head.append( '<div class="ka-cz-devices" role="group" aria-label="Preview on"><button type="button" data-device="desktop"><span class="dashicons dashicons-desktop"></span>Computer</button><button type="button" data-device="mobile"><span class="dashicons dashicons-smartphone"></span>Phone</button></div>' );
			}
			box.find( '.section-meta' ).first().after( head );

			var setTab = function ( t ) {
				box.removeClass( 'ka-tab-general ka-tab-design' ).addClass( 'ka-tab-' + t );
				head.find( '.ka-cz-tabs button' ).each( function () {
					var on = this.dataset.tab === t;
					this.classList.toggle( 'is-active', on );
					this.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				} );
			};
			head.on( 'click', '.ka-cz-tabs button', function () { setTab( this.dataset.tab ); } );
			tabSetters[ id ] = setTab;
			if ( s.tabs ) { setTab( 'general' ); }

			Object.keys( s.controls ).forEach( function ( cid ) {
				api.control( cid, function ( c ) { c.container.addClass( 'ka-tab-' + s.controls[ cid ] ); } );
			} );

			var sync = function ( d ) {
				head.find( '.ka-cz-devices button' ).each( function () {
					var on = this.dataset.device === ( 'mobile' === d ? 'mobile' : 'desktop' );
					this.classList.toggle( 'is-active', on );
					this.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				} );
			};
			head.on( 'click', '.ka-cz-devices button', function () { api.previewedDevice.set( this.dataset.device ); } );
			api.previewedDevice.bind( sync );
			sync( api.previewedDevice.get() );
		} );

		/* "Transparent" button on every colour control (owner, 2026-12-03). The word is saved as the value. */
		var kaTransparent = function ( control ) {
			if ( ! control.params || 'color' !== control.params.type ) { return; }
			var go = function () {
				var box = control.container.find( '.wp-picker-container' );
				if ( ! box.length ) { return false; }
				if ( box.find( '.ka-cz-transparent' ).length ) { return true; }
				var btn = $( '<button type="button" class="button ka-cz-transparent">Transparent</button>' );
				var mark = function () {
					var t = 'transparent' === String( control.setting.get() ).toLowerCase();
					box.toggleClass( 'is-transparent', t );
					btn.attr( 'aria-pressed', t ? 'true' : 'false' );
					if ( t ) { box.find( '.wp-color-picker' ).val( 'transparent' ); }
				};
				btn.on( 'click', function () { control.setting.set( 'transparent' ); setTimeout( mark, 0 ); } );
				/* WordPress's Default / Clear buttons do not leave "transparent" on their own: set the value here. */
				box.on( 'click', '.wp-picker-default, .wp-picker-clear', function () {
					var def = $( this ).hasClass( 'wp-picker-default' ) ? ( control.params.defaultValue || '' ) : '';
					setTimeout( function () { if ( 'transparent' === String( control.setting.get() ).toLowerCase() ) { control.setting.set( def ); } mark(); }, 0 );
				} );
				box.find( '.wp-picker-input-wrap' ).append( btn );
				control.setting.bind( function () { setTimeout( mark, 0 ); } );
				mark();
				return true;
			};
			if ( ! go() ) { control.deferred.embedded.done( function () { setTimeout( go, 0 ); } ); }
		};
		api.control.each( kaTransparent );
		api.control.bind( 'add', kaTransparent );

		/* Every change: show the part it affects in the preview (all sections, all controls). */
		api.control.each( function ( control ) {
			var keys = Object.keys( control.settings || {} );
			keys.forEach( function ( k ) {
				var setting = control.settings[ k ];
				if ( ! setting || skip[ setting.id ] ) { return; }
				setting.bind( function () {
					/* A ready design changes many settings at once: it shows its own result (designs.php). */
					if ( window.kaCzQuiet ) { return; }
					var t = targetFor( control );
					if ( ! t ) { return; }
					/* Sliders and typing fire many changes: outline once, then let it follow. */
					var key = control.id, now = Date.now();
					if ( key === lastKey && now - lastAt < 1500 && setting.transport === 'postMessage' ) { lastAt = now; return; }
					lastKey = key;
					lastAt = now;
					show( t );
				} );
			} );
		} );

		/* The part is not on this page: open a page that has it (once per opening or change). */
		api.previewer.bind( 'ka-focus-miss', function ( d ) {
			if ( d.id === 'change' ) {
				if ( pending && pending.url && ! pending.moved && ! same( api.previewer.previewUrl.get(), pending.url ) ) {
					pending.moved = true;
					api.previewer.previewUrl.set( pending.url );
				} else if ( d.alt ) {
					/* Not on this page at all (for example an ad that was just switched off): outline the area instead. */
					api.previewer.send( 'ka-focus', { id: 'change-alt', sel: d.alt, label: d.label } );
				}
				return;
			}
			var s = S[ d.id ];
			if ( d.id !== current || ! s || ! s.url || navigated[ d.id ] ) { return; }
			navigated[ d.id ] = true;
			if ( ! same( api.previewer.previewUrl.get(), s.url ) ) {
				api.previewer.previewUrl.set( s.url );
			}
		} );
		/* After any preview load: show the latest change, or point at the open section again. */
		/* Tell the preview which device is chosen, so "Computer" shows the computer header and footer layouts
		   even when the preview is narrower than 1024px (the sidebar takes part of the screen). */
		var sendDevice = function () { api.previewer.send( 'ka-device', api.previewedDevice.get() ); };
		api.previewedDevice.bind( sendDevice );
		api.previewer.bind( 'ka-pen', openPen );
		/* A preview that is still loading cannot be heard yet: it asks for its pens once it is shown. */
		api.previewer.bind( 'ka-want-pens', sendPens );
		api.previewer.bind( 'ka-ready', function ( d ) {
			sendDevice();
			/* WordPress marks which sections are available right after this message: list the pens once it has. */
			setTimeout( sendPens, 400 );
			var here = d && d.url ? d.url : api.previewer.previewUrl.get();
			/* A reload of the old page can arrive before the page asked for: wait for the right one. */
			if ( pending && pending.time && pending.url && pending.moved && ! same( here, pending.url ) && Date.now() - pending.time < 15000 ) { return; }
			/* The page changed and we did not open it (a link clicked in the preview): forget the last change instead of pulling the preview back. */
			if ( pending && ! pending.moved && pending.from && ! same( here, pending.from ) ) { pending = null; }
			if ( pending && Date.now() - pending.time < 15000 ) {
				api.previewer.send( 'ka-focus', { id: 'change', sel: pending.sel, alt: pending.alt, label: pending.label } );
				pending.time = 0;
				return;
			}
			if ( current && api.section( current ) && api.section( current ).expanded() ) {
				focus( current );
			}
		} );
	} );
} )( wp.customize, jQuery );
JS;
	wp_add_inline_script( 'customize-controls', $js );
} );

/* Live preview: rebuild the CSS as values change, and highlight the open section. */
add_action( 'customize_preview_init', function () {
	wp_register_script( 'ka-cz-preview', false, array( 'customize-preview' ), KA_VERSION, true );
	wp_enqueue_script( 'ka-cz-preview' );
	wp_add_inline_script( 'ka-cz-preview', 'window.KA_CZ_RULES=' . wp_json_encode( ka_cz_rules(), JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	$js = <<<'JS'
( function ( api ) {
	var R = window.KA_CZ_RULES || [];
	var get = function ( id, d ) { var s = api( id ); var v = s ? s.get() : d; return ( v === undefined || v === null ) ? d : v; };
	var on = function ( v ) { return !! v && v !== 'false' && v !== '0' && v !== 0; };
	var decl = function ( r, v ) {
		var d = r.sel + '{' + r.prop.map( function ( p ) { return p + ':' + v + r.unit + ( r.imp ? '!important' : '' ) + ';'; } ).join( '' ) + '}';
		return r.wrap ? '@media ' + r.wrap + '{' + d + '}' : d;
	};
	var build = function () {
		var all = '', dsk = '', mob = '';
		R.forEach( function ( r ) {
			if ( ! r.sel ) { return; }
			var v = get( r.s, r.d );
			if ( r.type === 'decl' ) { if ( String( v ) !== String( r.d ) && r.map[ String( v ) ] ) { all += r.sel + '{' + r.map[ String( v ) ] + '}'; } return; }
			if ( r.type === 'toggle' ) { if ( r.off && ! on( v ) ) { all += r.sel + '{' + r.off + '}'; } return; }
			if ( r.type === 'color' ) { if ( v && String( v ).toLowerCase() !== String( r.d ).toLowerCase() ) { all += decl( r, v ); } return; }
			if ( r.type === 'image' ) { if ( v ) { all += decl( r, 'url("' + String( v ).replace( /["\\]/g, '' ) + '")' ); } return; }
			if ( r.type === 'range' ) {
				if ( r.sm ) {
					if ( v !== '' && parseFloat( v ) !== parseFloat( r.d ) ) { dsk += decl( r, parseFloat( v ) ); }
					var m = get( r.sm, r.dm );
					if ( m !== '' && parseFloat( m ) !== parseFloat( r.dm ) ) { mob += decl( r, parseFloat( m ) ); }
				} else if ( v !== '' && parseFloat( v ) !== parseFloat( r.d ) ) { all += decl( r, parseFloat( v ) ); }
			}
		} );
		var el = document.getElementById( 'ka-cz-css' );
		if ( ! el ) { el = document.createElement( 'style' ); el.id = 'ka-cz-css'; document.head.appendChild( el ); }
		el.textContent = all + ( dsk ? '@media (min-width:768px){' + dsk + '}' : '' ) + ( mob ? '@media (max-width:767px){' + mob + '}' : '' );
		if ( box ) { place(); }
	};
	/* The page's own text is kept only when read while the box was empty; otherwise clearing the box reloads the preview to get it back. */
	var text = function ( r ) {
		var v = String( get( r.s, '' ) ).trim(), reload = false;
		document.querySelectorAll( r.text ).forEach( function ( el ) {
			if ( el.dataset.kaSeen === undefined ) {
				el.dataset.kaSeen = '1';
				if ( ! v ) { el.dataset.kaOrig = el.textContent; }
			}
			if ( v ) { el.textContent = v; } else if ( el.dataset.kaOrig !== undefined ) { el.textContent = el.dataset.kaOrig; } else { reload = true; }
		} );
		if ( reload ) { api.preview.send( 'refresh' ); }
	};
	R.forEach( function ( r ) {
		[ r.s, r.sm ].forEach( function ( id ) {
			if ( id ) { api( id, function ( s ) { s.bind( function ( v ) { if ( r.attr ) { var blog = document.body.classList.contains( 'blog' ); if ( ( 'news' === r.only && ! blog ) || ( 'site' === r.only && blog ) ) { return; } document.documentElement.setAttribute( r.attr, v || r.d ); if ( box ) { place(); } } else if ( r.text ) { text( r ); } else { build(); } } ); } ); }
		} );
	} );

	/* The part being edited is scrolled into view (the box that tracks it is invisible: no highlight). */
	var box = null, target = null, timer = 0, raf = 0, want = null, until = 0, last = -1;
	var style = document.createElement( 'style' );
	style.textContent = '.ka-cz-hl{display:none!important}html.ka-cz-nocookie .ka-cookie{display:none!important}@media (max-width:1023px){html.ka-cz-desktop .ka-hb--mobile{display:none!important}html.ka-cz-desktop .ka-hb--desktop{display:flex!important}html.ka-cz-desktop .ka-hb--desktop.has-center{display:grid!important}}';
	document.head.appendChild( style );
	/*
	 * Scroll so the part is in view. A part at the end of the page (the footer) is brought up as far as it goes.
	 * Repeated while the page is still settling (images loading, the part redrawn, the preview resized by the
	 * builder panel), until you scroll yourself or 6 seconds pass.
	 */
	var reveal = function ( smooth ) {
		if ( ! target ) { return; }
		var r = target.getBoundingClientRect(), pos = getComputedStyle( target ).position;
		if ( pos === 'fixed' || pos === 'sticky' ) {
			if ( target.classList.contains( 'ka-site-header' ) ) { scrollTo( { top: 0, behavior: smooth ? 'smooth' : 'auto' } ); }
			return;
		}
		var top = r.top + scrollY - header() - 24;
		if ( r.height < innerHeight * 0.7 ) { top = r.top + scrollY - ( innerHeight - r.height ) / 2; }
		if ( target.matches( 'main' ) ) { top = 0; }
		var max = document.documentElement.scrollHeight - innerHeight;
		top = Math.max( 0, Math.min( top, max ) );
		if ( Math.abs( top - scrollY ) < 4 ) { return; }
		last = top;
		scrollTo( { top: top, behavior: smooth ? 'smooth' : 'auto' } );
	};
	var settling = function () { return want && Date.now() < until; };
	var stop = function () { until = 0; };
	[ 'wheel', 'touchmove', 'keydown', 'mousedown' ].forEach( function ( ev ) { addEventListener( ev, stop, { passive: true } ); } );
	addEventListener( 'resize', function () { if ( settling() ) { reveal( false ); } } );
	if ( window.ResizeObserver ) {
		new ResizeObserver( function () { if ( settling() ) { reveal( false ); } } ).observe( document.documentElement );
	}
	var place = function () {
		if ( ! box ) { return; }
		/* The part was redrawn (builder or other live change): follow the new one. */
		if ( want && ( ! target || ! target.isConnected ) ) {
			target = find( want.sel ) || ( want.alt ? find( want.alt ) : null );
			if ( target && settling() ) { reveal( false ); }
		}
		if ( ! target ) { box.style.opacity = '0'; return; }
		var r = target.getBoundingClientRect();
		box.style.top = Math.max( r.top, 2 ) + 'px';
		box.style.left = Math.max( r.left, 2 ) + 'px';
		box.style.width = Math.max( 0, Math.min( r.right, innerWidth - 2 ) - Math.max( r.left, 2 ) ) + 'px';
		box.style.height = Math.max( 0, Math.min( r.bottom, innerHeight - 2 ) - Math.max( r.top, 2 ) ) + 'px';
		box.classList.toggle( 'is-below', r.top < 28 );
		box.style.opacity = ( r.bottom < 0 || r.top > innerHeight ) ? '0' : '1';
	};
	var loop = function () { place(); raf = requestAnimationFrame( loop ); };
	var clear = function () {
		cancelAnimationFrame( raf );
		clearTimeout( timer );
		if ( box ) { box.remove(); }
		box = target = want = null;
		until = 0;
		document.documentElement.classList.remove( 'ka-cz-nocookie' );
	};
	var visible = function ( el ) { var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0; };
	var find = function ( sel ) {
		var list = Array.prototype.slice.call( document.querySelectorAll( sel ) );
		list.forEach( function ( el ) { if ( el.classList.contains( 'ka-cookie' ) ) { el.hidden = false; } } );
		return list.filter( visible )[ 0 ] || null;
	};
	var header = function () { var h = document.querySelector( '.ka-site-header' ); return h && getComputedStyle( h ).position !== 'static' ? h.getBoundingClientRect().height : 0; };

	/*
	 * Pens: a round edit button on each part the open section can change. It sits on the top-start corner of
	 * the first copy of the part that is on screen, and follows it while you scroll. Click = open that option.
	 */
	var pens = [], penLayer = null, penRaf = 0;
	var PEN = '<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M13.9 2.6a1.9 1.9 0 0 1 2.7 0l.8.8a1.9 1.9 0 0 1 0 2.7L7.2 16.3l-4.1 1 1-4.1L13.9 2.6zM12.7 5.9l1.4 1.4 1.5-1.5-1.4-1.4-1.5 1.5z"/></svg>';
	var penCss = document.createElement( 'style' );
	penCss.textContent = '.ka-cz-pens{position:fixed;inset:0;pointer-events:none;z-index:2147483000}'
		+ '.ka-cz-pen{position:absolute;display:flex;align-items:center;justify-content:center;width:30px;height:30px;margin:0;padding:0;border:2px solid #fff;border-radius:50%;background:#7a640d;color:#fff;box-shadow:0 2px 6px rgba(0,0,0,.35);cursor:pointer;pointer-events:auto;transition:transform .15s,background .15s;opacity:.95}'
		+ '.ka-cz-pen:hover,.ka-cz-pen:focus-visible{transform:scale(1.15);background:#5c4a06;outline:0;opacity:1}'
		+ '.ka-cz-pen[hidden]{display:none}'
		/* WordPress's own edit buttons (logo, header, footer) are hidden: the pens of the open section replace them. */
		+ '.customize-partial-edit-shortcut{display:none!important}';
	document.head.appendChild( penCss );
	var onScreen = function ( el ) { var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth; };
	var penTarget = function ( sel ) {
		var list;
		try { list = document.querySelectorAll( sel ); } catch ( e ) { return null; }
		for ( var i = 0; i < list.length; i++ ) {
			if ( ! list[ i ].closest( '.ka-cz-pens' ) && onScreen( list[ i ] ) && getComputedStyle( list[ i ] ).visibility !== 'hidden' ) { return list[ i ]; }
		}
		return null;
	};
	var placePens = function () {
		var rtl = document.documentElement.dir === 'rtl', taken = [];
		pens.forEach( function ( p ) {
			var el = penTarget( p.sel );
			if ( ! el ) { p.btn.hidden = true; return; }
			var r = el.getBoundingClientRect();
			var x = rtl ? Math.min( r.right, innerWidth ) - 34 : Math.max( r.left, 0 ) + 4;
			var y = Math.max( r.top, 0 ) + 4;
			/* Two parts that start at the same corner: put the next pen beside the first. */
			for ( var n = 0; n < 12 && taken.some( function ( t ) { return Math.abs( t[0] - x ) < 30 && Math.abs( t[1] - y ) < 30; } ); n++ ) { x += rtl ? -34 : 34; }
			x = Math.max( 2, Math.min( x, innerWidth - 32 ) );
			y = Math.min( y, innerHeight - 32 );
			taken.push( [ x, y ] );
			p.btn.style.left = x + 'px';
			p.btn.style.top = y + 'px';
			p.btn.hidden = false;
		} );
	};
	var penTick = function () { penRaf = 0; placePens(); };
	var penSoon = function () { if ( ! penRaf && pens.length ) { penRaf = requestAnimationFrame( penTick ); } };
	addEventListener( 'scroll', penSoon, { passive: true } );
	addEventListener( 'resize', penSoon );
	setInterval( penSoon, 700 );
	var setPens = function ( list ) {
		if ( penLayer ) { penLayer.remove(); }
		pens = [];
		penLayer = null;
		if ( ! list || ! list.length ) { return; }
		penLayer = document.createElement( 'div' );
		penLayer.className = 'ka-cz-pens';
		list.forEach( function ( it ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'ka-cz-pen';
			b.innerHTML = PEN;
			var label = String( it.label || '' ).replace( /<[^>]*>/g, '' );
			b.title = 'Edit: ' + label + ( it.more ? ' (+' + it.more + ')' : '' );
			b.setAttribute( 'aria-label', b.title );
			b.hidden = true;
			b.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				api.preview.send( 'ka-pen', { id: it.id || '', section: it.section || '', tab: it.tab || '' } );
			} );
			penLayer.appendChild( b );
			pens.push( { sel: it.sel, btn: b } );
		} );
		document.body.appendChild( penLayer );
		placePens();
	};

	api.bind( 'preview-ready', function () {
		api.preview.bind( 'ka-focus', function ( d ) {
			clear();
			var el = find( d.sel );
			/* The change hid the part itself (switch off): outline the area it was in. */
			if ( ! el && d.alt && document.querySelector( d.sel ) ) { el = find( d.alt ); }
			if ( ! el ) { api.preview.send( 'ka-focus-miss', d ); return; }
			target = el;
			box = document.createElement( 'div' );
			box.className = 'ka-cz-hl';
			if ( d.label ) { var tag = document.createElement( 'span' ); tag.textContent = d.label; box.appendChild( tag ); }
			document.body.appendChild( box );
			want = { sel: el.matches( d.sel ) ? d.sel : d.alt, alt: '' };
			/* The cookie notice is fixed at the bottom: keep it out of the way unless it is the part being edited. */
			var cookie = !! el.closest( '.ka-cookie' );
			document.documentElement.classList.toggle( 'ka-cz-nocookie', ! cookie );
			until = Date.now() + 6000;
			reveal( true );
			loop();
			timer = setTimeout( function () { if ( box ) { box.classList.add( 'is-calm' ); } }, 2200 );
		} );
		api.preview.bind( 'ka-unfocus', clear );
		api.preview.bind( 'ka-pens', setPens );
		api.preview.bind( 'active', function () { setTimeout( function () { api.preview.send( 'ka-want-pens' ); }, 300 ); } );
		api.preview.bind( 'ka-device', function ( dev ) {
			document.documentElement.classList.toggle( 'ka-cz-desktop', 'desktop' === dev );
			if ( box ) { place(); }
			penSoon();
		} );
		R.forEach( function ( r ) { if ( r.text ) { text( r ); } } );
		api.preview.send( 'ka-ready', { url: location.href } );
	} );
} )( wp.customize );
JS;
	wp_add_inline_script( 'ka-cz-preview', $js );
} );

/*
 * Design v2 for the theme's Customizer panels: the same look as the KooraPress and
 * KooraPress Plugin screens (soft cards, icon tiles, compact switches, one accent colour).
 * Loaded after the base styles above so it only refines them.
 */
add_action( 'customize_controls_enqueue_scripts', function () {
	$css = <<<'CSS'
#customize-theme-controls { --kav-accent: #7a640d; --kav-soft: #fdf7df; --kav-line: #e2e8f0; --kav-shell: #f8fafc; --kav-bg: #f0f0f1; --kav-ink: #0f172a; --kav-muted: #64748b; }
#customize-theme-controls .customize-pane-parent { background: var(--kav-bg); }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger { min-height: 58px; border-color: var(--kav-line); border-radius: 14px; box-shadow: 0 1px 3px rgba(20, 23, 28, .05); color: var(--kav-ink); }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover { border-color: var(--kav-accent); box-shadow: 0 0 0 3px var(--kav-soft); }
.ka-cz-ico { width: 36px; height: 36px; border-radius: 11px; background: var(--kav-soft); color: var(--kav-accent); }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover .ka-cz-ico { background: var(--kav-accent); }

/* Inside a section */
.ka-cz-sec, #sub-accordion-section-ka_ads { background: var(--kav-bg) !important; }
.ka-cz-head { background: #fff; border-bottom-color: var(--kav-line); box-shadow: 0 4px 12px rgba(20, 23, 28, .04); }
.ka-cz-tabs { border-bottom-color: var(--kav-line); }
.ka-cz-tabs button.is-active::after { background: var(--kav-accent); }
.ka-cz-devices { background: var(--kav-shell); border: 1px solid var(--kav-line); border-radius: 10px; }
.ka-cz-devices button.is-active { background: var(--kav-accent); }
.ka-cz-sec .customize-control { border-color: var(--kav-line); border-radius: 14px; box-shadow: 0 1px 2px rgba(20, 23, 28, .04); padding: 14px 16px; }
.ka-cz-sec .customize-control .customize-control-title { color: var(--kav-ink); font-weight: 700; }
.ka-cz-sec .customize-control .description { color: var(--kav-muted); }
.ka-cz-sec .customize-control input[type=text], .ka-cz-sec .customize-control input[type=url], .ka-cz-sec .customize-control input[type=number], .ka-cz-sec .customize-control select, .ka-cz-sec .customize-control textarea { border-color: #d5dae2; border-radius: 9px; min-height: 36px; }
.ka-cz-sec .customize-control input:focus, .ka-cz-sec .customize-control select:focus, .ka-cz-sec .customize-control textarea:focus { border-color: var(--kav-accent); box-shadow: 0 0 0 3px var(--kav-soft); }
.ka-cz-sec .customize-section-description { padding: 10px 12px; border-radius: 10px; background: var(--kav-soft); color: var(--kav-muted); }

/* Switches: compact, same as the admin screens */
.ka-cz-switch { width: 36px !important; height: 20px !important; }
.ka-cz-switch:checked { background: var(--kav-accent) !important; border-color: var(--kav-accent) !important; }
.ka-cz-switch { background: #e2e6ec !important; }
.ka-cz-switch:checked { background: var(--kav-accent) !important; }
.ka-cz-switch::before { top: 2px !important; left: 2px !important; }
.ka-cz-switch:checked::before { transform: translateX(16px) !important; }

/* Ads cards and toggles */
.ka-cz-toggle, .ka-cz-card { border-color: var(--kav-line); border-radius: 14px; box-shadow: 0 1px 2px rgba(20, 23, 28, .04); }
.ka-cz-card:hover { border-color: var(--kav-accent); box-shadow: 0 0 0 3px var(--kav-soft); }
.ka-cz-card__shape { background: var(--kav-soft); border-radius: 10px; }
.ka-cz-card__shape::after { background: var(--kav-accent); }
.ka-cz-card__code:focus { border-color: var(--kav-accent) !important; box-shadow: 0 0 0 3px var(--kav-soft) !important; }

/* Design v3: the Pin Poster look (slate text, soft-shadow cards, pill badges) in the KooraPress yellow. */
#customize-controls { --kav-brand: #e7c023; --kav-brand-hover: #d4ad12; --kav-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 4px 16px rgba(15, 23, 42, .06); --kav-ring: 0 0 0 3px rgba(231, 192, 35, .35); }
#customize-controls .button-primary, #customize-controls #save { border-color: var(--kav-brand) !important; background: var(--kav-brand) !important; color: #1a1a1a !important; font-weight: 600; text-shadow: none !important; box-shadow: none !important; border-radius: 8px; }
#customize-controls .button-primary:hover, #customize-controls #save:hover, #customize-controls .button-primary:focus, #customize-controls #save:focus { border-color: var(--kav-brand-hover) !important; background: var(--kav-brand-hover) !important; color: #000 !important; }
#customize-controls .button-primary:disabled, #customize-controls #save:disabled { opacity: .55; }
#customize-header-actions #publish-settings { border-radius: 0 8px 8px 0; }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger { border-radius: 12px; box-shadow: var(--kav-shadow); }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover { border-color: var(--kav-brand); box-shadow: var(--kav-ring); }
.ka-cz-ico { border: 1px solid var(--kav-line); border-radius: 9px; background: var(--kav-shell); color: var(--kav-accent); }
#customize-theme-controls .customize-pane-parent > .accordion-section > .accordion-section-title .accordion-trigger:hover .ka-cz-ico { border-color: var(--kav-brand); background: var(--kav-brand); color: #1a1a1a; }
.ka-cz-sec .customize-control, .ka-cz-toggle, .ka-cz-card { border-color: var(--kav-line); border-radius: 12px; box-shadow: var(--kav-shadow); }
.ka-cz-card:hover { border-color: var(--kav-brand); box-shadow: var(--kav-ring); }
.ka-cz-sec .customize-control input:focus, .ka-cz-sec .customize-control select:focus, .ka-cz-sec .customize-control textarea:focus, .ka-cz-card__code:focus { border-color: var(--kav-brand) !important; box-shadow: var(--kav-ring) !important; }
.ka-cz-devices button.is-active, .ka-cz-reset:hover { border-color: var(--kav-brand) !important; background: var(--kav-brand) !important; color: #1a1a1a !important; }
.ka-cz-devices button.is-active .dashicons { color: #1a1a1a; }
.ka-cz-switch:checked { border-color: var(--kav-brand) !important; background: var(--kav-brand) !important; }
.ka-cz-card__shape::after { background: var(--kav-brand); }
.ka-cz-sec .customize-section-description { border: 1px solid #f8edbd; background: var(--kav-soft); color: #4d4310; }
.ka-hb-open { border-color: var(--kav-line); border-radius: 12px; box-shadow: var(--kav-shadow); }
.ka-hb-open__icon { border: 1px solid var(--kav-line); background: var(--kav-shell); color: var(--kav-accent); }
.ka-hb-add:hover { border-color: var(--kav-brand); background: var(--kav-brand); color: #1a1a1a; }
.ka-hb-chip { border-radius: 8px; }
.ka-lb__item { border-color: var(--kav-line); background: var(--kav-shell); }
.ka-lb__remove { border-color: var(--kav-line); border-radius: 8px; }
CSS;
	wp_add_inline_style( 'customize-controls', $css );
}, 20 );

/*
 * Order of the Customizer sections (owner, 2026-12-03): the parts of a page from top to bottom,
 * Site Identity, then Ready designs (owner, 2026-12-03), then header first and footer last, then the site-wide looks. Sections not listed keep their own priority.
 */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$order = array(
		'title_tagline', 'ka_designs', 'ka_header', 'ka_mmenu', 'ka_home', 'ka_matches', 'ka_match', 'ka_tables', 'ka_pages',
		'ka_archive', 'ka_plain', 'ka_article', 'ka_share', 'ka_comments', 'ka_sidebar', 'ka_ads', 'ka_search', 'ka_footer', 'ka_phonebar', 'ka_cookie',
		'ka_layout', 'ka_colours', 'ka_type', 'ka_cards', 'ka_ncards', 'ka_titles', 'ka_extras',
	);
	foreach ( $order as $i => $id ) {
		$sec = $wp_customize->get_section( $id );
		if ( $sec ) {
			$sec->priority = 1 + $i;
		}
	}
}, 999 );

/* Site Identity: title and tagline first, and the site icon a second time (it also stays in Header). */
add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	foreach ( array( 'blogname' => 1, 'blogdescription' => 2 ) as $id => $p ) {
		$c = $wp_customize->get_control( $id );
		if ( $c ) {
			$c->priority = $p;
		}
	}
	if ( $wp_customize->get_setting( 'site_icon' ) && class_exists( 'WP_Customize_Site_Icon_Control' ) ) {
		$wp_customize->add_control( new WP_Customize_Site_Icon_Control( $wp_customize, 'ka_cz_ctl_si_icon', array(
			'label'       => 'Site icon',
			'description' => 'The small picture in the browser tab and on phone home screens. Square, at least 512 × 512 pixels. Same setting as in Header.',
			'section'     => 'title_tagline',
			'settings'    => 'site_icon',
			'priority'    => 35,
			'width'       => 512,
			'height'      => 512,
		) ) );
	}
}, 41 );

/* Comments switches also close comments on the server, so the form is gone and nothing new is accepted. */
add_filter( 'comments_open', function ( $open, $post_id ) {
	$type = get_post_type( $post_id );
	if ( 'post' === $type && ! ka_cz_get( 'art_comments' ) ) {
		return false;
	}
	if ( 'ka_match' === $type && ! ka_cz_get( 'cm_match' ) ) {
		return false;
	}
	return $open;
}, 20, 2 );
