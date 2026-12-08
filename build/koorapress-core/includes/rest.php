<?php
defined( 'ABSPATH' ) || exit;

function ka_client_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return md5( $ip . wp_salt( 'nonce' ) );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ka/v1', '/poll/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'args'                => array(
			'choice' => array( 'required' => true, 'type' => 'string', 'enum' => array( 'home', 'draw', 'away' ), 'validate_callback' => 'rest_validate_request_arg' ),
		),
		'callback'            => function ( WP_REST_Request $req ) {
			$id = (int) $req['id'];
			if ( 'ka_match' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return new WP_Error( 'ka_not_found', 'المباراة غير موجودة', array( 'status' => 404 ) );
			}
			if ( 'scheduled' !== ka_match_status( $id ) ) {
				return new WP_Error( 'ka_closed', 'انتهى التصويت', array( 'status' => 400 ) );
			}
			$lock = 'ka_poll_' . $id . '_' . ka_client_key();
			if ( ! get_transient( $lock ) ) {
				$key = 'ka_poll_' . $req['choice'];
				update_post_meta( $id, $key, (int) get_post_meta( $id, $key, true ) + 1 );
				set_transient( $lock, 1, DAY_IN_SECONDS );
			}
			$v = array();
			foreach ( array( 'home', 'draw', 'away' ) as $k ) {
				$v[ $k ] = (int) get_post_meta( $id, 'ka_poll_' . $k, true );
			}
			return array( 'votes' => $v, 'total' => array_sum( $v ) );
		},
	) );

	register_rest_route( 'ka/v1', '/view/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			$id = (int) $req['id'];
			if ( 'post' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return new WP_Error( 'ka_not_found', '', array( 'status' => 404 ) );
			}
			$lock = 'ka_view_' . $id . '_' . ka_client_key();
			if ( ! get_transient( $lock ) ) {
				update_post_meta( $id, 'ka_views', (int) get_post_meta( $id, 'ka_views', true ) + 1 );
				set_transient( $lock, 1, HOUR_IN_SECONDS );
				if ( function_exists( 'ka_views_record' ) ) {
					ka_views_record( $id ); // Daily totals for the dashboard widgets.
				}
			}
			return array( 'ok' => true );
		},
	) );

	register_rest_route( 'ka/v1', '/contact', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			if ( '' !== (string) $req->get_param( 'website' ) ) {
				return array( 'ok' => true ); // Honeypot: silently accept bots.
			}
			$name    = sanitize_text_field( (string) $req->get_param( 'name' ) );
			$email   = sanitize_email( (string) $req->get_param( 'email' ) );
			$subject = sanitize_text_field( (string) $req->get_param( 'subject' ) );
			$message = sanitize_textarea_field( (string) $req->get_param( 'message' ) );
			if ( ! $name || ! is_email( $email ) || mb_strlen( $message ) < 10 ) {
				return new WP_Error( 'ka_invalid', 'يرجى ملء جميع الحقول ببريد إلكتروني صحيح ورسالة لا تقل عن 10 أحرف.', array( 'status' => 400 ) );
			}
			$rate = 'ka_contact_' . ka_client_key();
			if ( (int) get_transient( $rate ) >= 3 ) {
				return new WP_Error( 'ka_rate', 'لقد أرسلت عدة رسائل. حاول لاحقاً.', array( 'status' => 429 ) );
			}
			set_transient( $rate, (int) get_transient( $rate ) + 1, HOUR_IN_SECONDS );
			$sent = wp_mail(
				get_option( 'admin_email' ),
				'[' . get_bloginfo( 'name' ) . '] ' . $subject,
				"الاسم: $name\nالبريد: $email\nالموضوع: $subject\n\n$message",
				array( 'Reply-To: ' . $name . ' <' . $email . '>' )
			);
			if ( ! $sent ) {
				return new WP_Error( 'ka_mail', 'تعذر إرسال الرسالة الآن. حاول لاحقاً.', array( 'status' => 500 ) );
			}
			return array( 'ok' => true, 'message' => 'شكراً لتواصلك معنا، سنرد عليك قريباً.' );
		},
	) );
} );
