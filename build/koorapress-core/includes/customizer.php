<?php
/**
 * Customizer: Appearance → Customize → Ads.
 * A master on/off switch for every ad slot, and one card per ad size (switch + ad code).
 */
defined( 'ABSPATH' ) || exit;

function ka_ad_sizes() {
	return array(
		'leaderboard' => array( 'Leaderboard', '970×250', 'Top of pages and between sections', 970, 250 ),
		'rectangle'   => array( 'Rectangle', '300×250', 'Sidebar and inside articles', 300, 250 ),
		'skyscraper'  => array( 'Skyscraper', '300×600', 'Sidebar on long pages', 300, 600 ),
		'mobile'      => array( 'Mobile banner', '320×100', 'Replaces the leaderboard on phones', 320, 100 ),
		'inarticle'   => array( 'In-article', 'Responsive', 'Inside news articles: after the 2nd paragraph, then spread down the text', 336, 280 ),
		'infeed'      => array( 'In-feed', 'Responsive', 'Between news cards in lists and between home page sections', 728, 280 ),
		'leagues'     => array( 'Under the leagues list', '300×250', 'Home page: below the competitions list at the top', 300, 250 ),
	);
}

/** Is a given ad slot size switched on? */
function ka_ads_enabled( $size = '' ) {
	if ( ! get_option( 'ka_ads_enabled', 1 ) ) {
		return false;
	}
	return $size ? (bool) get_option( 'ka_ad_' . $size . '_enabled', 1 ) : true;
}

/** Most in-article ads in one article (Customizer → Ads → In-article): 1 to 4. */
function ka_ad_sanitize_max( $v ) {
	return min( 4, max( 1, (int) $v ) );
}

/** In-article placement: 'spread' (start, spacing, end) or 'exact' (set paragraphs). */
function ka_ad_sanitize_mode( $v ) {
	return 'exact' === $v ? 'exact' : 'spread';
}

/** First in-article ad after paragraph 1 to 5. */
function ka_ad_sanitize_first( $v ) {
	return min( 5, max( 1, (int) $v ) );
}

/** Paragraphs between in-article ads: 0 = automatic, else 2 to 6. */
function ka_ad_sanitize_gap( $v ) {
	$v = (int) $v;
	return $v < 2 ? 0 : min( 6, $v );
}

/** One set paragraph for an in-article ad: 1 to 30, or empty. */
function ka_ad_sanitize_at( $v ) {
	$v = (int) $v;
	return $v < 1 ? '' : min( 30, $v );
}

/** In-article placement options, with defaults. */
function ka_ad_inarticle_defaults() {
	return array(
		'max'   => array( 3, 'ka_ad_sanitize_max' ),
		'mode'  => array( 'spread', 'ka_ad_sanitize_mode' ),
		'first' => array( 2, 'ka_ad_sanitize_first' ),
		'gap'   => array( 0, 'ka_ad_sanitize_gap' ),
		'end'   => array( 1, 'ka_sanitize_checkbox' ),
		'at1'   => array( 2, 'ka_ad_sanitize_at' ),
		'at2'   => array( 5, 'ka_ad_sanitize_at' ),
		'at3'   => array( 8, 'ka_ad_sanitize_at' ),
		'at4'   => array( '', 'ka_ad_sanitize_at' ),
	);
}

function ka_sanitize_checkbox( $v ) {
	return ( $v && 'false' !== $v ) ? 1 : 0;
}

/** Ad code may contain scripts; only users allowed to post unfiltered HTML keep it raw. */
function ka_sanitize_ad_code( $v ) {
	return current_user_can( 'unfiltered_html' ) ? (string) $v : wp_kses_post( $v );
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {

	/** On/off switch. */
	class KA_Toggle_Control extends WP_Customize_Control {
		public $type = 'ka_toggle';
		protected function render_content() {
			?>
			<label class="ka-cz-toggle">
				<span class="ka-cz-toggle__text">
					<span class="ka-cz-toggle__title"><?php echo esc_html( $this->label ); ?></span>
					<?php if ( $this->description ) : ?><span class="ka-cz-toggle__desc"><?php echo esc_html( $this->description ); ?></span><?php endif; ?>
				</span>
				<input type="checkbox" class="ka-cz-switch" value="1" <?php $this->link(); ?> <?php checked( (bool) $this->value() ); ?>>
			</label>
			<?php
		}
	}

	/** One card per ad size: switch + ad code, with the slot's size drawn to scale. */
	class KA_Ad_Card_Control extends WP_Customize_Control {
		public $type = 'ka_ad_card';
		public $size_label = '';
		public $where = '';
		public $w = 300;
		public $h = 250;
		protected function render_content() {
			$ratio = max( 0.12, min( 1.6, $this->h / $this->w ) );
			?>
			<div class="ka-cz-card">
				<div class="ka-cz-card__head">
					<span class="ka-cz-card__shape" style="--r:<?php echo esc_attr( round( $ratio, 3 ) ); ?>"></span>
					<span class="ka-cz-card__text">
						<span class="ka-cz-card__title"><?php echo esc_html( $this->label ); ?> <span class="ka-cz-card__size" dir="ltr"><?php echo esc_html( $this->size_label ); ?></span></span>
						<span class="ka-cz-card__where"><?php echo esc_html( $this->where ); ?></span>
					</span>
					<input type="checkbox" class="ka-cz-switch" value="1" aria-label="<?php echo esc_attr( 'Turn on ' . $this->label ); ?>" <?php $this->link( 'enabled' ); ?> <?php checked( (bool) $this->value( 'enabled' ) ); ?>>
				</div>
				<div class="ka-cz-card__body">
					<label class="ka-cz-card__label" for="<?php echo esc_attr( $this->id ); ?>-code">Ad code</label>
					<textarea id="<?php echo esc_attr( $this->id ); ?>-code" class="ka-cz-card__code" rows="4" dir="ltr" spellcheck="false" placeholder="<script>…</script>" <?php $this->link( 'code' ); ?>><?php echo esc_textarea( $this->value( 'code' ) ); ?></textarea>
					<span class="ka-cz-card__hint">Leave empty to show a placeholder box.</span>
					<?php if ( isset( $this->settings['mode'] ) ) :
						$id = $this->id;
						?>
						<div class="ka-cz-card__max">
							<label class="ka-cz-card__label" for="<?php echo esc_attr( $id ); ?>-mode">Placement</label>
							<select id="<?php echo esc_attr( $id ); ?>-mode" class="ka-cz-card__select ka-cz-card__mode" <?php $this->link( 'mode' ); ?>>
								<option value="spread" <?php selected( $this->value( 'mode' ), 'spread' ); ?>>Spread down the text</option>
								<option value="exact" <?php selected( $this->value( 'mode' ), 'exact' ); ?>>After set paragraphs</option>
							</select>
							<div class="ka-cz-card__group ka-cz-card__spread">
								<label class="ka-cz-card__label" for="<?php echo esc_attr( $id ); ?>-max">Ads in each article</label>
								<select id="<?php echo esc_attr( $id ); ?>-max" class="ka-cz-card__select" <?php $this->link( 'max' ); ?>>
									<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
										<option value="<?php echo (int) $i; ?>" <?php selected( (int) $this->value( 'max' ), $i ); ?>><?php echo esc_html( 1 === $i ? 'Up to 1 ad' : 'Up to ' . $i . ' ads' ); ?></option>
									<?php endfor; ?>
								</select>
								<label class="ka-cz-card__label" for="<?php echo esc_attr( $id ); ?>-first">First ad after</label>
								<select id="<?php echo esc_attr( $id ); ?>-first" class="ka-cz-card__select" <?php $this->link( 'first' ); ?>>
									<?php for ( $i = 1; $i <= 5; $i++ ) : ?>
										<option value="<?php echo (int) $i; ?>" <?php selected( (int) $this->value( 'first' ), $i ); ?>><?php echo esc_html( 'Paragraph ' . $i ); ?></option>
									<?php endfor; ?>
								</select>
								<label class="ka-cz-card__label" for="<?php echo esc_attr( $id ); ?>-gap">Space between ads</label>
								<select id="<?php echo esc_attr( $id ); ?>-gap" class="ka-cz-card__select" <?php $this->link( 'gap' ); ?>>
									<option value="0" <?php selected( (int) $this->value( 'gap' ), 0 ); ?>>Automatic</option>
									<?php for ( $i = 2; $i <= 6; $i++ ) : ?>
										<option value="<?php echo (int) $i; ?>" <?php selected( (int) $this->value( 'gap' ), $i ); ?>><?php echo esc_html( $i . ' paragraphs' ); ?></option>
									<?php endfor; ?>
								</select>
								<label class="ka-cz-card__check">
									<input type="checkbox" value="1" <?php $this->link( 'end' ); ?> <?php checked( (bool) $this->value( 'end' ) ); ?>>
									<span>Last ad at the end</span>
								</label>
								<span class="ka-cz-card__hint">Automatic spreads the ads evenly, at least 3 paragraphs apart. Short articles get fewer.</span>
							</div>
							<div class="ka-cz-card__group ka-cz-card__exact">
								<span class="ka-cz-card__label">Ads after paragraphs</span>
								<div class="ka-cz-card__nums">
									<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
										<input type="number" min="1" max="30" step="1" inputmode="numeric" placeholder="–" aria-label="<?php echo esc_attr( 'Ad ' . $i . ' after paragraph' ); ?>" value="<?php echo esc_attr( $this->value( 'at' . $i ) ); ?>" <?php $this->link( 'at' . $i ); ?>>
									<?php endfor; ?>
								</div>
								<span class="ka-cz-card__hint">Up to 4 ads. Leave a box empty for fewer. A number past the article's end is skipped.</span>
							</div>
						</div>
					<?php endif; ?>
					<?php
					/* The pages where this size is hidden (ad-visibility.php). */
					if ( isset( $this->settings['pages'] ) && function_exists( 'ka_lb_render_picker' ) ) {
						ka_lb_render_picker( $this );
					}
					?>
				</div>
				<div class="ka-cz-card__off">Off — this ad is not shown on the site.</div>
			</div>
			<?php
		}
	}

	$wp_customize->add_section( 'ka_ads', array(
		'title'       => 'Ads',
		'description' => 'Turn ad slots on or off and paste the ad code for each size.',
		'priority'    => 26,
	) );

	$wp_customize->add_setting( 'ka_ads_enabled', array(
		'type'              => 'option',
		'default'           => 1,
		'capability'        => 'manage_options',
		'sanitize_callback' => 'ka_sanitize_checkbox',
	) );
	$wp_customize->add_control( new KA_Toggle_Control( $wp_customize, 'ka_ads_enabled', array(
		'section'     => 'ka_ads',
		'label'       => 'Show ads',
		'description' => 'Main switch for every ad on the site.',
		'priority'    => 5,
	) ) );

	$priority = 10;
	foreach ( ka_ad_sizes() as $size => $info ) {
		$wp_customize->add_setting( 'ka_ad_' . $size . '_enabled', array(
			'type'              => 'option',
			'default'           => 1,
			'capability'        => 'manage_options',
			'sanitize_callback' => 'ka_sanitize_checkbox',
		) );
		$wp_customize->add_setting( 'ka_ad_' . $size, array(
			'type'              => 'option',
			'default'           => '',
			'capability'        => 'manage_options',
			'sanitize_callback' => 'ka_sanitize_ad_code',
		) );
		$card_settings = array(
			'enabled' => 'ka_ad_' . $size . '_enabled',
			'code'    => 'ka_ad_' . $size,
		);
		if ( 'inarticle' === $size ) {
			foreach ( ka_ad_inarticle_defaults() as $key => $def ) {
				$wp_customize->add_setting( 'ka_ad_inarticle_' . $key, array(
					'type'              => 'option',
					'default'           => $def[0],
					'capability'        => 'manage_options',
					'sanitize_callback' => $def[1],
				) );
				$card_settings[ $key ] = 'ka_ad_inarticle_' . $key;
			}
		}
		if ( $wp_customize->get_setting( 'ka_' . $size . '_pages' ) ) {
			$card_settings['pages'] = 'ka_' . $size . '_pages';
		}
		$wp_customize->add_control( new KA_Ad_Card_Control( $wp_customize, 'ka_ad_card_' . $size, array(
			'section'    => 'ka_ads',
			'label'      => $info[0],
			'size_label' => $info[1],
			'where'      => $info[2],
			'w'          => $info[3],
			'h'          => $info[4],
			'priority'   => $priority,
			'settings'   => $card_settings,
		) ) );
		$priority += 10;
	}
} );

/* Look of the ad section + desktop/mobile preview switcher (Customizer sidebar only). */
add_action( 'customize_controls_enqueue_scripts', function () {
	$css = <<<'CSS'
#sub-accordion-section-ka_ads { background: #f3f4f6; }
#sub-accordion-section-ka_ads .customize-section-description-container .description { font-size: 13px; line-height: 1.7; }
.ka-cz-toggle { display: flex; align-items: center; gap: 12px; padding: 12px 14px; background: #fff; border: 1px solid #e2e4e7; border-radius: 12px; color: #1d2327; cursor: pointer; }
.ka-cz-toggle__text { flex: 1; display: grid; gap: 2px; }
.ka-cz-toggle__title { font-size: 13px; font-weight: 600; color: #1d2327; }
.ka-cz-toggle__desc { font-size: 12px; color: #646970; }
.ka-cz-card { background: #fff; border: 1px solid #dcdcde; border-radius: 12px; overflow: hidden; transition: border-color .2s, box-shadow .2s; }
.ka-cz-card:hover { border-color: #c3c4c7; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.ka-cz-card__head { display: flex; align-items: center; gap: 12px; padding: 14px 16px; }
.ka-cz-card__shape { flex: none; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; background: #fdf7df; border-radius: 8px; }
.ka-cz-card__shape::after { content: ""; width: 22px; height: calc(22px * var(--r)); max-height: 28px; min-height: 4px; background: #7a640d; border-radius: 2px; }
.ka-cz-card__text { flex: 1; display: grid; gap: 3px; min-width: 0; }
.ka-cz-card__title { font-size: 14px; font-weight: 700; color: #1d2327; }
.ka-cz-card__size { margin-inline-start: 4px; padding: 1px 6px; border-radius: 4px; background: #f0f0f1; color: #50575e; font-size: 11px; font-weight: 600; }
.ka-cz-card__where { font-size: 12px; color: #646970; }
.ka-cz-card__body { display: grid; gap: 6px; padding: 0 16px 16px; }
.ka-cz-card__label { font-size: 12px; font-weight: 600; color: #50575e; }
.ka-cz-card__code { width: 100%; min-height: 84px; padding: 10px !important; border: 1px solid #dcdcde !important; border-radius: 8px !important; background: #f6f7f7 !important; font: 12px/1.6 Menlo, Consolas, monospace !important; resize: vertical; }
.ka-cz-card__code:focus { background: #fff !important; border-color: #7a640d !important; box-shadow: 0 0 0 1px #7a640d !important; }
.ka-cz-card__hint { font-size: 11px; color: #8c8f94; }
.ka-cz-card__max { display: grid; gap: 6px; margin-top: 10px; padding-top: 14px; border-top: 1px solid #f0f0f1; }
.ka-cz-card__select { width: 100%; max-width: none; min-height: 34px; border: 1px solid #dcdcde; border-radius: 8px; }
.ka-cz-card__group { display: grid; gap: 6px; margin-top: 6px; }
.ka-cz-card__max:has(.ka-cz-card__mode option[value="exact"]:checked) .ka-cz-card__spread,
.ka-cz-card__max:has(.ka-cz-card__mode option[value="spread"]:checked) .ka-cz-card__exact { display: none; }
.ka-cz-card__check { display: flex; align-items: center; gap: 8px; margin-top: 4px; font-size: 12px; font-weight: 600; color: #50575e; cursor: pointer; white-space: nowrap; }
.ka-cz-card__check input { margin: 0; }
.ka-cz-card__nums { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
.ka-cz-card__nums input { width: 100%; min-width: 0; min-height: 34px; padding: 0 4px; border: 1px solid #dcdcde; border-radius: 8px; text-align: center; }
.ka-cz-card__off { display: none; padding: 0 16px 14px; font-size: 12px; color: #8c8f94; }
.ka-cz-card:has(.ka-cz-switch:not(:checked)) .ka-cz-card__body { display: none; }
.ka-cz-card:has(.ka-cz-switch:not(:checked)) .ka-cz-card__off { display: block; }
.ka-cz-card:has(.ka-cz-switch:not(:checked)) .ka-cz-card__shape { filter: grayscale(1); opacity: .6; }
#sub-accordion-section-ka_ads.ka-ads-off .customize-control-ka_ad_card { opacity: .45; pointer-events: none; }
#sub-accordion-section-ka_ads .customize-control-ka_ad_card, #sub-accordion-section-ka_ads .customize-control-ka_toggle { margin-bottom: 12px; }
/* Device preview: phone / tablet frame on a dark stage (whole Customizer). */
.wp-full-overlay.preview-mobile, .wp-full-overlay.preview-tablet { background: #1e2328; }
.wp-full-overlay.preview-mobile #customize-preview, .wp-full-overlay.preview-tablet #customize-preview { box-sizing: border-box; overflow: visible; background: #0b0d10; box-shadow: 0 0 0 2px #3a3f45, 0 30px 70px rgba(0,0,0,.55); transition: width .25s, height .25s; }
.wp-full-overlay.preview-mobile #customize-preview { width: 414px; height: min(860px, calc(100% - 56px)); max-width: calc(100% - 32px); left: 50%; right: auto; margin: auto 0 auto -207px; border: 12px solid #0b0d10; border-top-width: 40px; border-bottom-width: 22px; border-radius: 52px; }
.rtl .wp-full-overlay.preview-mobile #customize-preview { right: 50%; left: auto; margin: auto -207px auto 0; }
.wp-full-overlay.preview-mobile #customize-preview::before { content: ""; position: absolute; top: -30px; left: 50%; z-index: 5; width: 92px; height: 22px; margin-left: -46px; border-radius: 999px; background: #000; box-shadow: inset 0 0 0 1px #2a2f35; pointer-events: none; }
.wp-full-overlay.preview-mobile #customize-preview iframe, .wp-full-overlay.preview-tablet #customize-preview iframe { border-radius: 14px 14px 32px 32px; background: #fff; }
.wp-full-overlay.preview-mobile #customize-preview::after { content: ""; position: absolute; bottom: -14px; left: 50%; z-index: 5; width: 120px; height: 5px; margin-left: -60px; border-radius: 999px; background: #3a3f45; pointer-events: none; }
.wp-full-overlay.preview-tablet #customize-preview { width: 792px; height: min(1104px, calc(100% - 56px)); max-width: calc(100% - 32px); left: 50%; right: auto; margin: auto 0 auto -396px; border: 12px solid #0b0d10; border-radius: 36px; }
.rtl .wp-full-overlay.preview-tablet #customize-preview { right: 50%; left: auto; margin: auto -396px auto 0; }
.wp-full-overlay.preview-tablet #customize-preview iframe { border-radius: 24px; }
CSS;
	wp_add_inline_style( 'customize-controls', $css );

	$js = <<<'JS'
( function ( api ) {
	api.bind( 'ready', function () {
		api.section( 'ka_ads', function ( section ) {
			var box = section.contentContainer;
			/* Master switch dims the size cards live. */
			api( 'ka_ads_enabled', function ( setting ) {
				var apply = function ( v ) { box.toggleClass( 'ka-ads-off', ! v || 'false' === v ); };
				apply( setting.get() );
				setting.bind( apply );
			} );
		} );
	} );
} )( wp.customize );
JS;
	wp_add_inline_script( 'customize-controls', $js );
} );
