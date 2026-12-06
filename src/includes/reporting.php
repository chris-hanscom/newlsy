<?php

namespace NewsletterWorkspace;

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', __NAMESPACE__ . '\\register_email_settings_route' );

function register_email_settings_route() {
	register_rest_route(
		'newsly/v1',
		'/email-settings/(?P<id>[1-9][0-9]*)',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'permission_callback' => static function ( $request ) {
				$post = get_post( (int) $request['id'] );
				return $post && 'post' === $post->post_type && current_user_can( 'edit_post', $post->ID );
			},
			'callback'            => __NAMESPACE__ . '\\get_email_settings',
		)
	);
}

function get_email_settings() {
	$is_wpcom  = defined( 'IS_WPCOM' ) && IS_WPCOM;
	$jetpack   = is_callable( array( '\Jetpack', 'is_module_active' ) );
	$newsletter_active = $is_wpcom || ( $jetpack && \Jetpack::is_module_active( 'subscriptions' ) );

	$excerpt = get_option( 'wpcom_subscription_emails_use_excerpt', null );
	$image   = get_option( 'wpcom_featured_image_in_email', null );
	return rest_ensure_response(
		array(
			'newsletterActive' => $newsletter_active,
			'emailFormat'      => $newsletter_active ? ( rest_sanitize_boolean( $excerpt ) ? 'excerpt' : 'full' ) : null,
			'featuredImage'   => $newsletter_active && ( ! $is_wpcom || null !== $image ) ? rest_sanitize_boolean( $image ) : null,
		)
	);
}

function clear_issue_tracking( $content ) {
	$processor = new \WP_HTML_Tag_Processor( $content );
	while ( $processor->next_tag() ) {
		$link = $processor->get_attribute( 'href' );
		if ( ! is_string( $link ) ) {
			continue;
		}
		$site = wp_parse_url( home_url( '/' ) );
		$url  = wp_parse_url( $link );
		if ( ! isset( $site['host'], $url['host'], $url['query'] )
			|| strtolower( $site['host'] ) !== strtolower( $url['host'] )
			|| ( $site['scheme'] ?? '' ) !== ( $url['scheme'] ?? '' )
			|| ( $site['port'] ?? null ) !== ( $url['port'] ?? null ) ) {
			continue;
		}
		wp_parse_str( $url['query'], $query );
		if ( 'newsly' === ( $query['utm_source'] ?? '' ) && 'email' === ( $query['utm_medium'] ?? '' ) && ! empty( $query['utm_campaign'] ) ) {
			$processor->set_attribute( 'href', remove_query_arg( array( 'utm_source', 'utm_medium', 'utm_campaign' ), $link ) );
		}
	}
	return $processor->get_updated_html();
}
