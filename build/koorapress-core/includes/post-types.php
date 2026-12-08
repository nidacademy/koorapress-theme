<?php
defined( 'ABSPATH' ) || exit;

function ka_register_content_types() {
	$common = array(
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'  => false,
		'menu_position'=> 5,
	);

	register_post_type( 'ka_match', $common + array(
		'labels'    => array(
			'name'          => 'المباريات',
			'singular_name' => 'مباراة',
			'add_new'       => 'إضافة مباراة',
			'add_new_item'  => 'إضافة مباراة جديدة',
			'edit_item'     => 'تحرير المباراة',
			'all_items'     => 'كل المباريات',
			'search_items'  => 'بحث في المباريات',
		),
		'menu_icon' => 'dashicons-awards',
		'supports'  => array( 'title', 'editor', 'comments', 'custom-fields', 'excerpt' ),
		'rewrite'   => array( 'slug' => 'كرة-القدم/مباراة', 'with_front' => false ),
	) );

	register_post_type( 'ka_competition', $common + array(
		'labels'    => array(
			'name'          => 'المسابقات',
			'singular_name' => 'مسابقة',
			'add_new'       => 'إضافة مسابقة',
			'add_new_item'  => 'إضافة مسابقة جديدة',
			'edit_item'     => 'تحرير المسابقة',
			'all_items'     => 'كل المسابقات',
		),
		'menu_icon' => 'dashicons-flag',
		'supports'  => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ),
		'rewrite'   => array( 'slug' => 'كرة-القدم/مسابقة', 'with_front' => false ),
	) );

	register_post_type( 'ka_team', $common + array(
		'labels'    => array(
			'name'          => 'الفرق',
			'singular_name' => 'فريق',
			'add_new'       => 'إضافة فريق',
			'add_new_item'  => 'إضافة فريق جديد',
			'edit_item'     => 'تحرير الفريق',
			'all_items'     => 'كل الفرق',
		),
		'menu_icon' => 'dashicons-shield',
		'supports'  => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
		'rewrite'   => array( 'slug' => 'كرة-القدم/فريق', 'with_front' => false ),
	) );

	register_taxonomy( 'ka_country', array( 'ka_team', 'ka_competition' ), array(
		'labels'            => array(
			'name'          => 'الدول',
			'singular_name' => 'دولة',
			'add_new_item'  => 'إضافة دولة',
			'edit_item'     => 'تحرير الدولة',
			'all_items'     => 'كل الدول',
		),
		'public'            => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => array( 'slug' => 'كرة-القدم/دولة', 'with_front' => false ),
	) );

	$meta = array(
		'ka_match'       => array(
			'ka_competition' => 'integer', 'ka_home' => 'integer', 'ka_away' => 'integer',
			'ka_kickoff' => 'string', 'ka_home_score' => 'string', 'ka_away_score' => 'string',
			'ka_status' => 'string', 'ka_minute' => 'string', 'ka_round' => 'string',
			'ka_venue' => 'string', 'ka_tv' => 'string', 
			'ka_poll_home' => 'integer', 'ka_poll_draw' => 'integer', 'ka_poll_away' => 'integer',
		),
		'ka_competition' => array(
			'ka_icon' => 'string', 'ka_short' => 'string', 'ka_featured' => 'boolean',
			'ka_standings' => 'string', 'ka_season' => 'string',
			'ka_ps_path' => 'string',
		),
		'ka_team'        => array(
			'ka_short' => 'string', 'ka_color' => 'string', 'ka_color2' => 'string',
			'ka_competition' => 'integer', 'ka_founded' => 'string', 'ka_stadium' => 'string',
			'ka_ps_name' => 'string', 'ka_ps_logo' => 'string', 'ka_ps_path' => 'string',

		),
		'post'           => array( 'ka_views' => 'integer' ),
	);
	foreach ( $meta as $type => $keys ) {
		foreach ( $keys as $key => $kind ) {
			register_post_meta( $type, $key, array(
				'type'          => $kind,
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			) );
		}
	}
	register_term_meta( 'ka_country', 'ka_flag', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
}
add_action( 'init', 'ka_register_content_types' );

/* Admin list columns for matches. */
add_filter( 'manage_ka_match_posts_columns', function ( $cols ) {
	$cols['ka_kickoff'] = 'الموعد';
	$cols['ka_score']   = 'النتيجة';
	$cols['ka_status']  = 'الحالة';
	return $cols;
} );
add_action( 'manage_ka_match_posts_custom_column', function ( $col, $id ) {
	if ( 'ka_kickoff' === $col ) {
		echo esc_html( get_post_meta( $id, 'ka_kickoff', true ) );
	} elseif ( 'ka_score' === $col ) {
		echo esc_html( get_post_meta( $id, 'ka_home_score', true ) . ' - ' . get_post_meta( $id, 'ka_away_score', true ) );
	} elseif ( 'ka_status' === $col ) {
		$map = array( 'scheduled' => 'لم تبدأ', 'live' => 'مباشر', 'finished' => 'انتهت' );
		echo esc_html( $map[ ka_match_status( $id ) ] );
	}
}, 10, 2 );

/* Country flag field on the term screens. */
add_action( 'ka_country_add_form_fields', function () {
	echo '<div class="form-field"><label for="ka_flag">العلم (رمز تعبيري)</label><input name="ka_flag" id="ka_flag" type="text" value="" /></div>';
} );
add_action( 'ka_country_edit_form_fields', function ( $term ) {
	printf( '<tr class="form-field"><th><label for="ka_flag">العلم (رمز تعبيري)</label></th><td><input name="ka_flag" id="ka_flag" type="text" value="%s" /></td></tr>', esc_attr( get_term_meta( $term->term_id, 'ka_flag', true ) ) );
} );
foreach ( array( 'created_ka_country', 'edited_ka_country' ) as $hook ) {
	add_action( $hook, function ( $term_id ) {
		if ( isset( $_POST['ka_flag'] ) && current_user_can( 'manage_categories' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_term_meta( $term_id, 'ka_flag', sanitize_text_field( wp_unslash( $_POST['ka_flag'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	} );
}
