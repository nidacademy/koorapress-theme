<?php
defined( 'ABSPATH' ) || exit;

function ka_meta_fields() {
	return array(
		'ka_match'       => array(
			'title'  => 'بيانات المباراة',
			'fields' => array(
				'ka_competition' => array( 'المسابقة', 'post:ka_competition' ),
				'ka_round'       => array( 'الجولة', 'text' ),
				'ka_home'        => array( 'الفريق المضيف', 'post:ka_team' ),
				'ka_away'        => array( 'الفريق الضيف', 'post:ka_team' ),
				'ka_kickoff'     => array( 'موعد الانطلاق', 'datetime' ),
				'ka_status'      => array( 'الحالة', 'select:scheduled=لم تبدأ,live=مباشر,finished=انتهت' ),
				'ka_minute'      => array( 'الدقيقة (أثناء البث المباشر)', 'text' ),
				'ka_home_score'  => array( 'أهداف المضيف', 'number' ),
				'ka_away_score'  => array( 'أهداف الضيف', 'number' ),
				'ka_venue'       => array( 'الملعب', 'text' ),
				'ka_tv'          => array( 'القنوات الناقلة (سطر لكل قناة: الاسم|الرابط)', 'textarea' ),
			),
		),
		'ka_competition' => array(
			'title'  => 'بيانات المسابقة',
			'fields' => array(
				'ka_icon'      => array( 'الأيقونة (رمز تعبيري)', 'text' ),
				'ka_short'     => array( 'الاسم المختصر', 'text' ),
				'ka_season'    => array( 'الموسم', 'text' ),
				'ka_featured'  => array( 'تظهر في "أهم المسابقات"', 'checkbox' ),
				'ka_ps_path'   => array( 'رابط الدوري في ProScores (مثال: /a/50/league/england-premier-league/ من livescores.pro)', 'text' ),
				'ka_standings' => array( 'جدول الترتيب (سطر لكل فريق: رقم الفريق|لعب|فوز|تعادل|خسارة|له|عليه|آخر 5 مثل WWDLW)', 'textarea' ),
			),
		),
		'ka_team'        => array(
			'title'  => 'بيانات الفريق',
			'fields' => array(
				'ka_short'       => array( 'الاختصار (يظهر على الشعار)', 'text' ),
				'ka_color'       => array( 'اللون الأساسي', 'color' ),
				'ka_color2'      => array( 'اللون الثانوي', 'color' ),
				'ka_competition' => array( 'الدوري الأساسي', 'post:ka_competition' ),
				'ka_founded'     => array( 'سنة التأسيس', 'text' ),
				'ka_stadium'     => array( 'الملعب', 'text' ),
				'ka_ps_name'     => array( 'اسم الفريق في ProScores (بالإنجليزية كما يظهر في الموقع، مثال: Man City)', 'text' ),
				'ka_ps_logo'     => array( 'رقم شعار الفريق في ProScores (مثال: 645)', 'text' ),
				'ka_ps_path'     => array( 'رابط الدوري في ProScores لصفحة الفريق (اختياري، يُستخدم بدلاً من رابط الدوري الأساسي)', 'text' ),
			),
		),
	);
}

add_action( 'add_meta_boxes', function () {
	foreach ( ka_meta_fields() as $type => $box ) {
		add_meta_box( 'ka_' . $type . '_data', $box['title'], 'ka_render_meta_box', $type, 'normal', 'high', array( 'type' => $type ) );
	}
} );

function ka_render_meta_box( $post, $args ) {
	$box = ka_meta_fields()[ $args['args']['type'] ];
	wp_nonce_field( 'ka_meta', 'ka_meta_nonce' );
	echo '<table class="form-table" role="presentation">';
	foreach ( $box['fields'] as $key => $def ) {
		list( $label, $kind ) = $def;
		$val = get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( str_starts_with( $kind, 'post:' ) ) {
			$items = get_posts( array( 'post_type' => substr( $kind, 5 ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
			echo '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '"><option value="0">—</option>';
			foreach ( $items as $it ) {
				printf( '<option value="%d"%s>%s</option>', (int) $it->ID, selected( (int) $val, $it->ID, false ), esc_html( $it->post_title ) );
			}
			echo '</select>';
		} elseif ( str_starts_with( $kind, 'select:' ) ) {
			echo '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '">';
			foreach ( explode( ',', substr( $kind, 7 ) ) as $opt ) {
				list( $v, $l ) = explode( '=', $opt );
				printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $val, $v, false ), esc_html( $l ) );
			}
			echo '</select>';
		} elseif ( 'textarea' === $kind ) {
			echo '<textarea class="large-text code" rows="8" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '">' . esc_textarea( $val ) . '</textarea>';
		} elseif ( 'checkbox' === $kind ) {
			echo '<input type="checkbox" value="1" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" ' . checked( (bool) $val, true, false ) . ' />';
		} elseif ( 'datetime' === $kind ) {
			$v = $val ? str_replace( ' ', 'T', $val ) : '';
			echo '<input type="datetime-local" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '" />';
		} else {
			$type = in_array( $kind, array( 'number', 'color' ), true ) ? $kind : 'text';
			echo '<input class="regular-text" type="' . esc_attr( $type ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" />';
		}
		echo '</td></tr>';
	}
	echo '</table>';
	if ( 'ka_team' === $args['args']['type'] ) {
		echo '<p>رقم هذا الفريق (لاستخدامه في جدول الترتيب): <code>' . (int) $post->ID . '</code></p>';
	}
}

add_action( 'save_post', function ( $post_id, $post ) {
	$all = ka_meta_fields();
	if ( ! isset( $all[ $post->post_type ], $_POST['ka_meta_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ka_meta_nonce'] ) ), 'ka_meta' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	foreach ( $all[ $post->post_type ]['fields'] as $key => $def ) {
		$kind = $def[1];
		$raw  = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( 'checkbox' === $kind ) {
			update_post_meta( $post_id, $key, $raw ? 1 : 0 );
		} elseif ( str_starts_with( $kind, 'post:' ) ) {
			update_post_meta( $post_id, $key, absint( $raw ) );
		} elseif ( 'textarea' === $kind ) {
			update_post_meta( $post_id, $key, sanitize_textarea_field( $raw ) );
		} elseif ( 'datetime' === $kind ) {
			update_post_meta( $post_id, $key, sanitize_text_field( str_replace( 'T', ' ', $raw ) ) );
		} elseif ( 'color' === $kind ) {
			update_post_meta( $post_id, $key, sanitize_hex_color( $raw ) );
		} else {
			update_post_meta( $post_id, $key, sanitize_text_field( $raw ) );
		}
	}
}, 10, 2 );
