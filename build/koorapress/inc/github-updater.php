<?php
/**
 * Updates from GitHub releases, for the KooraPress Core and the KooraPress Theme.
 *
 * The same file ships in the plugin (includes/) and in the theme (inc/), so each can update
 * on its own. Their headers say "Update URI: https://github.com/nidacademy/koorapress-theme",
 * so WordPress asks the update_plugins_github.com / update_themes_github.com filters instead
 * of WordPress.org.
 *
 * Releases: attach koorapress-core-X.Y.Z.zip and/or koorapress-X.Y.Z.zip to a GitHub release
 * (top folder in each zip = koorapress-core / koorapress). The version comes from the file
 * name, so the plugin and the theme can be released together or separately; the newest
 * release that contains a package wins. The repository must be public: WordPress has no
 * access key, so a private repository returns "not found" and no update is offered.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'KA_GitHub_Releases' ) ) {

	class KA_GitHub_Releases {

		const REPO  = 'nidacademy/koorapress-theme';
		const URI   = 'https://github.com/nidacademy/koorapress-theme';
		const CACHE = 'ka_github_releases';

		/** Package names: theme or plugin => file-name prefix. */
		private static $prefix = array(
			'plugin' => 'koorapress-core',
			'theme'  => 'koorapress',
		);

		private static $hooked = array();

		/** Hook one side (plugin or theme). Safe to call from both. */
		public static function init( $kind ) {
			if ( isset( self::$hooked[ $kind ] ) ) {
				return;
			}
			self::$hooked[ $kind ] = true;
			if ( 'plugin' === $kind ) {
				add_filter( 'update_plugins_github.com', array( __CLASS__, 'plugin_update' ), 10, 3 );
				add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
			} else {
				add_filter( 'update_themes_github.com', array( __CLASS__, 'theme_update' ), 10, 3 );
			}
			if ( 1 === count( self::$hooked ) ) {
				add_action( 'upgrader_process_complete', array( __CLASS__, 'forget' ) );
				add_action( 'load-update-core.php', array( __CLASS__, 'maybe_forget' ) );
			}
		}

		/**
		 * Published releases (newest first), asked at most every 12 hours.
		 *
		 * @return array
		 */
		public static function releases() {
			$cached = get_site_transient( self::CACHE );
			if ( false !== $cached ) {
				return is_array( $cached ) ? $cached : array();
			}
			$list = array();
			$res  = wp_remote_get(
				'https://api.github.com/repos/' . self::REPO . '/releases?per_page=20',
				array(
					'timeout' => 10,
					'headers' => array(
						'Accept'     => 'application/vnd.github+json',
						'User-Agent' => 'KooraPress updater',
					),
				)
			);
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
				$json = json_decode( wp_remote_retrieve_body( $res ), true );
				foreach ( is_array( $json ) ? $json : array() as $r ) {
					if ( empty( $r['draft'] ) && empty( $r['prerelease'] ) ) {
						$list[] = array(
							'url'    => (string) ( $r['html_url'] ?? self::URI . '/releases' ),
							'notes'  => (string) ( $r['body'] ?? '' ),
							'date'   => (string) ( $r['published_at'] ?? '' ),
							'assets' => array_map( function ( $a ) {
								return array( 'name' => (string) ( $a['name'] ?? '' ), 'url' => (string) ( $a['browser_download_url'] ?? '' ) );
							}, (array) ( $r['assets'] ?? array() ) ),
						);
					}
				}
			}
			// Cache failures for an hour so a private or unreachable repository isn't asked on every page.
			set_site_transient( self::CACHE, $list ? $list : 0, $list ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
			return $list;
		}

		/**
		 * The newest package of the plugin or the theme.
		 *
		 * @return array|null { version, package, url, notes, date }
		 */
		public static function latest( $kind ) {
			$pattern = '/^' . preg_quote( self::$prefix[ $kind ], '/' ) . '-(\d+(?:\.\d+){1,3})\.zip$/i';
			$best    = null;
			foreach ( self::releases() as $r ) {
				foreach ( $r['assets'] as $a ) {
					if ( preg_match( $pattern, $a['name'], $m ) && 0 === strpos( $a['url'], 'https://github.com/' . self::REPO . '/' )
						&& ( ! $best || version_compare( $m[1], $best['version'], '>' ) ) ) {
						$best = array( 'version' => $m[1], 'package' => $a['url'], 'url' => $r['url'], 'notes' => $r['notes'], 'date' => $r['date'] );
					}
				}
			}
			return $best;
		}

		public static function plugin_update( $update, $plugin_data, $plugin_file ) {
			if ( 'koorapress-core.php' !== basename( $plugin_file ) || self::URI !== ( $plugin_data['UpdateURI'] ?? '' ) ) {
				return $update;
			}
			$latest = self::latest( 'plugin' );
			if ( ! $latest ) {
				return $update;
			}
			return array(
				'id'           => self::URI,
				'slug'         => dirname( $plugin_file ),
				'plugin'       => $plugin_file,
				'version'      => $latest['version'],
				'new_version'  => $latest['version'],
				'url'          => $latest['url'],
				'package'      => $latest['package'],
				'requires'     => '6.5',
				'requires_php' => '8.0',
			);
		}

		public static function theme_update( $update, $theme_data, $theme_stylesheet ) {
			// WordPress passes a WP_Theme here (an array in older code paths).
			$uri = is_object( $theme_data ) && method_exists( $theme_data, 'get' ) ? $theme_data->get( 'UpdateURI' ) : ( $theme_data['UpdateURI'] ?? '' );
			if ( self::URI !== $uri ) {
				return $update;
			}
			$latest = self::latest( 'theme' );
			if ( ! $latest ) {
				return $update;
			}
			return array(
				'theme'        => $theme_stylesheet,
				'version'      => $latest['version'],
				'new_version'  => $latest['version'],
				'url'          => $latest['url'],
				'package'      => $latest['package'],
				'requires'     => '6.5',
				'requires_php' => '8.0',
			);
		}

		/** "View version details" in the plugin list: the release notes. */
		public static function plugin_info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || 'koorapress-core' !== $args->slug ) {
				return $result;
			}
			$latest = self::latest( 'plugin' );
			if ( ! $latest ) {
				return $result;
			}
			return (object) array(
				'name'          => 'KooraPress Core',
				'slug'          => 'koorapress-core',
				'version'       => $latest['version'],
				'author'        => 'Nid Academy',
				'homepage'      => self::URI,
				'requires'      => '6.5',
				'requires_php'  => '8.0',
				'last_updated'  => $latest['date'],
				'download_link' => $latest['package'],
				'sections'      => array( 'changelog' => '<pre>' . esc_html( $latest['notes'] ) . '</pre>' ),
			);
		}

		/** After an update, ask GitHub again next time. */
		public static function forget() {
			delete_site_transient( self::CACHE );
		}

		/** Dashboard → Updates → "Check again" also asks GitHub again. */
		public static function maybe_forget() {
			if ( isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				self::forget();
			}
		}
	}
}
