<?php
/**
 * Dynamic (server-rendered) blocks. Each block is editable in the Site Editor;
 * its settings appear in the block sidebar.
 */
defined( 'ABSPATH' ) || exit;

function ka_block_definitions() {
	$int  = array( 'type' => 'integer' );
	$bool = array( 'type' => 'boolean' );
	$str  = array( 'type' => 'string' );
	return array(
		'standings-hub'       => array( 'جداول الترتيب – كل الدوريات', 'editor-table', array( 'ids' => $str + array( 'default' => '' ) ), 'ka_render_standings_hub', array( 'ids' => 'text:أرقام المسابقات (اتركه فارغاً لاستخدام Kora Dash)' ) ),
		'match-strip'         => array( 'شريط المباريات', 'calendar-alt', array( 'days' => $int + array( 'default' => 15 ) ), 'ka_render_match_strip', array( 'days' => 'number:عدد الأيام قبل وبعد اليوم' ) ),
		'match-list'          => array( 'قائمة المباريات', 'list-view', array( 'daysBefore' => $int + array( 'default' => 3 ), 'daysAfter' => $int + array( 'default' => 3 ), 'showTv' => $bool + array( 'default' => false ) ), 'ka_render_match_list', array( 'daysBefore' => 'number:أيام سابقة', 'daysAfter' => 'number:أيام قادمة', 'showTv' => 'toggle:عرض القنوات الناقلة فقط (جدول البث)' ) ),
		'standings'           => array( 'جدول الترتيب', 'editor-table', array( 'competitionId' => $int + array( 'default' => 0 ), 'limit' => $int + array( 'default' => 0 ), 'showForm' => $bool + array( 'default' => true ), 'showTitle' => $bool + array( 'default' => true ) ), 'ka_render_standings', array( 'competitionId' => 'competition:المسابقة (اتركه للمسابقة الحالية)', 'limit' => 'number:عدد الفرق (0 = الكل)', 'showForm' => 'toggle:عرض آخر 5 نتائج', 'showTitle' => 'toggle:عرض العنوان' ) ),
		'competition-list'    => array( 'قائمة المسابقات', 'awards', array( 'title' => $str + array( 'default' => 'أهم المسابقات' ), 'limit' => $int + array( 'default' => 12 ), 'all' => $bool + array( 'default' => false ), 'linked' => $bool + array( 'default' => false ) ), 'ka_render_competition_list', array( 'title' => 'text:العنوان', 'limit' => 'number:العدد', 'all' => 'toggle:كل المسابقات (شبكة)', 'linked' => 'toggle:المتاحة فقط (لها مباريات وجدول)' ) ),
		'trending'            => array( 'الأكثر رواجًا', 'chart-line', array( 'title' => $str + array( 'default' => 'الأكثر رواجًا' ), 'limit' => $int + array( 'default' => 8 ), 'days' => $int + array( 'default' => 30 ) ), 'ka_render_trending', array( 'title' => 'text:العنوان', 'limit' => 'number:العدد', 'days' => 'number:خلال آخر (أيام)' ) ),
		'ad-slot'             => array( 'مساحة إعلانية', 'megaphone', array( 'size' => $str + array( 'default' => 'leaderboard' ) ), 'ka_render_ad_slot', array( 'size' => 'select:الحجم:leaderboard=أفقي 970×250,rectangle=مربع 300×250,skyscraper=عمودي 300×600,mobile=جوال 320×100,leagues=تحت قائمة الدوريات 300×250' ) ),
		'share'               => array( 'زر المشاركة', 'share', array(), 'ka_render_share', array() ),
		'related-chips'       => array( 'روابط ذات صلة', 'tag', array(), 'ka_render_related_chips', array() ),
		'related-news'        => array( 'أخبار ذات صلة', 'media-document', array( 'title' => $str + array( 'default' => 'آخر الأخبار' ), 'limit' => $int + array( 'default' => 6 ) ), 'ka_render_related_news', array( 'title' => 'text:العنوان', 'limit' => 'number:العدد' ) ),
		'match-header'        => array( 'رأس المباراة', 'shield', array(), 'ka_render_match_header', array() ),
		'match-h2h'           => array( 'نتائج الفريقين', 'backup', array(), 'ka_render_match_h2h', array() ),
		'match-tv'            => array( 'القنوات الناقلة', 'video-alt3', array(), 'ka_render_match_tv', array() ),
		'match-details'       => array( 'تفاصيل المباراة', 'info', array(), 'ka_render_match_details', array() ),
		'match-poll'          => array( 'توقع الفائز', 'chart-pie', array(), 'ka_render_match_poll', array() ),
		'competition-header'  => array( 'رأس المسابقة', 'flag', array(), 'ka_render_competition_header', array() ),
		'fixtures'            => array( 'مباريات المسابقة/الفريق', 'calendar', array( 'title' => $str + array( 'default' => 'المباريات' ), 'limit' => $int + array( 'default' => 10 ), 'competitionId' => $int + array( 'default' => 0 ) ), 'ka_render_fixtures', array( 'title' => 'text:العنوان', 'limit' => 'number:العدد', 'competitionId' => 'competition:المسابقة (اتركه للحالية)' ) ),
		'team-header'         => array( 'رأس الفريق', 'shield-alt', array(), 'ka_render_team_header', array() ),
		'country-overview'    => array( 'نظرة على الدولة', 'admin-site', array(), 'ka_render_country_overview', array() ),
		'contact-form'        => array( 'نموذج التواصل', 'email', array(), 'ka_render_contact_form', array() ),
		'ps-scores'           => array( 'نتائج مباشرة (ProScores)', 'clock', array( 'list' => $str + array( 'default' => 'today' ), 'layout' => $str + array( 'default' => 'list' ), 'tabs' => $bool + array( 'default' => true ), 'path' => $str + array( 'default' => '' ), 'competitionId' => $int + array( 'default' => 0 ), 'title' => $str + array( 'default' => '' ) ), 'ka_render_ps_scores', array( 'list' => 'select:القائمة:today=مباريات اليوم,live=المباشرة الآن,yesterday=الأمس,tomorrow=الغد,league=مباريات مسابقة', 'layout' => 'select:الشكل:list=قائمة,strip=شريط بطاقات', 'tabs' => 'toggle:إظهار أزرار الأيام (أمس/اليوم/غداً/مباشر)', 'competitionId' => 'competition:المسابقة (لقائمة مباريات مسابقة)', 'path' => 'text:أو رابط الدوري في livescores.pro', 'title' => 'text:العنوان' ) ),
		'ps-standings'        => array( 'جدول الترتيب (ProScores)', 'editor-table', array( 'competitionId' => $int + array( 'default' => 0 ), 'path' => $str + array( 'default' => '' ), 'compact' => $bool + array( 'default' => false ), 'title' => $str + array( 'default' => 'جدول الترتيب' ) ), 'ka_render_ps_standings', array( 'competitionId' => 'competition:المسابقة (اتركه للحالية)', 'path' => 'text:أو رابط الدوري في livescores.pro', 'compact' => 'toggle:عرض مختصر (النقاط فقط)', 'title' => 'text:العنوان' ) ),
	);
}

add_action( 'init', function () {
	wp_register_script( 'ka-editor', KA_URL . 'assets/editor.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), KA_VERSION, true );
	$config = array();
	foreach ( ka_block_definitions() as $slug => $def ) {
		list( $title, $icon, $attrs, $cb, $fields ) = $def;
		register_block_type( 'kora-arabs/' . $slug, array(
			'api_version'     => 3,
			'title'           => $title,
			'category'        => 'kora-arabs',
			'icon'            => $icon,
			'attributes'      => $attrs + array( 'className' => array( 'type' => 'string' ) ),
			'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ), 'spacing' => array( 'margin' => true, 'padding' => true ) ),
			'editor_script'   => 'ka-editor',
			'render_callback' => function ( $atts ) use ( $cb, $slug ) {
				$html = call_user_func( $cb, $atts );
				if ( '' === $html ) {
					return '';
				}
				$wrapper = get_block_wrapper_attributes( array( 'class' => 'ka-block ka-block--' . $slug ) );
				return '<div ' . $wrapper . '>' . $html . '</div>';
			},
		) );
		$config[ 'kora-arabs/' . $slug ] = array( 'title' => $title, 'icon' => $icon, 'fields' => $fields );
	}
	wp_add_inline_script( 'ka-editor', 'window.KA_BLOCKS=' . wp_json_encode( $config ) . ';', 'before' );
} );

add_action( 'enqueue_block_editor_assets', function () {
	$comps = array( array( 'value' => 0, 'label' => '— الحالية —' ) );
	foreach ( get_posts( array( 'post_type' => 'ka_competition', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $c ) {
		$comps[] = array( 'value' => $c->ID, 'label' => $c->post_title );
	}
	wp_add_inline_script( 'ka-editor', 'window.KA_COMPETITIONS=' . wp_json_encode( $comps ) . ';', 'before' );
	wp_enqueue_style( 'ka-front-editor', KA_URL . 'assets/front.css', array(), KA_VERSION );
} );

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => 'kora-arabs', 'title' => 'KooraPress' ) );
	return $cats;
} );
