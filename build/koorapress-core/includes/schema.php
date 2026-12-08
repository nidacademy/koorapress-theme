<?php
/**
 * JSON-LD. Rank Math (when active) handles Organization/WebSite/Article/Breadcrumbs;
 * this file always adds SportsEvent / SportsTeam and fills in the rest when Rank Math is absent.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', function () {
	$graph     = array();
	$rank_math = defined( 'RANK_MATH_VERSION' );
	$site      = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organization' ),
		'name'  => get_bloginfo( 'name' ),
		'alternateName' => 'KooraPress',
		'url'   => home_url( '/' ),
		'logo'  => get_site_icon_url( 512 ) ?: null,
	);
	/* Site Identity (SI4, SI5): social accounts and contact email. */
	if ( function_exists( 'ka_si_accounts' ) && ka_si_accounts() ) {
		$site['sameAs'] = array_values( ka_si_accounts() );
	}
	if ( function_exists( 'ka_cz_get' ) && is_email( (string) ka_cz_get( 'si_email' ) ) ) {
		$site['email'] = (string) ka_cz_get( 'si_email' );
	}

	if ( ! $rank_math && is_front_page() ) {
		$graph[] = array_filter( $site );
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'url'             => home_url( '/' ),
			'name'            => get_bloginfo( 'name' ),
			'inLanguage'      => 'ar',
			'publisher'       => array( '@id' => home_url( '/#organization' ) ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	if ( ! $rank_math && is_singular( 'post' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array_filter( array(
			'@type'            => 'NewsArticle',
			'headline'         => get_the_title( $id ),
			'datePublished'    => get_the_date( 'c', $id ),
			'dateModified'     => get_the_modified_date( 'c', $id ),
			'image'            => get_the_post_thumbnail_url( $id, 'full' ) ?: null,
			'author'           => array( '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', get_post_field( 'post_author', $id ) ), 'url' => get_author_posts_url( get_post_field( 'post_author', $id ) ) ),
			'publisher'        => array_filter( $site ),
			'mainEntityOfPage' => get_permalink( $id ),
			'inLanguage'       => 'ar',
		) );
	}

	if ( is_singular( 'ka_match' ) ) {
		$id      = get_queried_object_id();
		$home    = (int) get_post_meta( $id, 'ka_home', true );
		$away    = (int) get_post_meta( $id, 'ka_away', true );
		$comp    = (int) get_post_meta( $id, 'ka_competition', true );
		$status  = ka_match_status( $id );
		$event   = array(
			'@type'       => 'SportsEvent',
			'name'        => get_the_title( $id ),
			'sport'       => 'Soccer',
			'startDate'   => wp_date( 'c', ka_kickoff_ts( $id ) ),
			'eventStatus' => 'https://schema.org/EventScheduled',
			'url'         => get_permalink( $id ),
			'homeTeam'    => $home ? array( '@type' => 'SportsTeam', 'name' => get_the_title( $home ), 'url' => get_permalink( $home ) ) : null,
			'awayTeam'    => $away ? array( '@type' => 'SportsTeam', 'name' => get_the_title( $away ), 'url' => get_permalink( $away ) ) : null,
			'superEvent'  => $comp ? array( '@type' => 'SportsEvent', 'name' => get_the_title( $comp ), 'url' => get_permalink( $comp ) ) : null,
		);
		$venue = get_post_meta( $id, 'ka_venue', true );
		if ( $venue ) {
			$event['location'] = array( '@type' => 'Place', 'name' => $venue );
		}
		if ( 'finished' === $status ) {
			$event['description'] = sprintf( '%s %s - %s %s', get_the_title( $home ), get_post_meta( $id, 'ka_home_score', true ), get_post_meta( $id, 'ka_away_score', true ), get_the_title( $away ) );
		}
		$graph[] = array_filter( $event );
	}

	if ( is_singular( 'ka_team' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array( '@type' => 'SportsTeam', 'name' => get_the_title( $id ), 'sport' => 'Soccer', 'url' => get_permalink( $id ) );
	}

	if ( is_singular( 'ka_competition' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array( '@type' => 'SportsOrganization', 'name' => get_the_title( $id ), 'sport' => 'Soccer', 'url' => get_permalink( $id ) );
	}

	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}
}, 20 );

/* Basic meta description fallback when no SEO plugin is active. */
add_action( 'wp_head', function () {
	if ( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ) {
		return;
	}
	$desc = is_singular() ? get_the_excerpt() : get_bloginfo( 'description' );
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
	}
}, 1 );
