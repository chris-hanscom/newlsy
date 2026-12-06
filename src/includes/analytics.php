<?php

namespace NewsletterWorkspace;

use Automattic\Jetpack\Stats\WPCOM_Stats;
use Automattic\Jetpack\Stats_Admin\WPCOM_Client;

defined( 'ABSPATH' ) || exit;

const ANALYTICS_MENU = 'newsly-analytics';
const ISSUE_PAGE_SIZE = 20;
const EMAIL_SUMMARY_LIMIT = 100;

add_action( 'rest_api_init', __NAMESPACE__ . '\\register_analytics_route' );

function can_view_analytics() {
	return current_user_can( 'edit_posts' ) && ( current_user_can( 'view_stats' ) || current_user_can( 'manage_options' ) );
}

function register_analytics_route() {
	register_rest_route(
		'newsly/v1',
		'/analytics/(?P<kind>views|email)',
		array(
			'methods'             => \WP_REST_Server::READABLE,
			'permission_callback' => __NAMESPACE__ . '\\can_view_analytics',
			'callback'            => __NAMESPACE__ . '\\get_newsletter_analytics',
			'args'                => array(
				'ids' => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'integer', 'minimum' => 1 ),
					'minItems' => 1,
					'maxItems' => ISSUE_PAGE_SIZE,
					'required' => true,
				),
			),
		)
	);
}

function stats_site_id() {
	if ( is_callable( array( '\Jetpack_Options', 'get_option' ) ) ) {
		return absint( \Jetpack_Options::get_option( 'id' ) );
	}
	return 0;
}

function jetpack_stats_active() {
	return ( defined( 'IS_WPCOM' ) && IS_WPCOM )
		|| ( is_callable( array( '\Jetpack', 'is_module_active' ) ) && \Jetpack::is_module_active( 'stats' ) );
}

function newsletter_report_url( $post_id = 0 ) {
	$site_id = stats_site_id();
	if ( defined( 'IS_WPCOM' ) && IS_WPCOM ) {
		$url = 'https://wordpress.com/stats';
	} else {
		$url = admin_url( 'admin.php?page=stats' );
	}
	if ( $post_id && $site_id && ! ( defined( 'IS_WPCOM' ) && IS_WPCOM ) ) {
		$url .= '#!/stats/email/opens/day/' . $post_id . '/' . $site_id;
	}
	return apply_filters(
		'jetpack_stats_url',
		$url,
		$post_id ? array( 'view' => 'post', 'id' => $post_id, 'section' => 'email-opens' ) : array( 'view' => 'dashboard' )
	);
}

function newsletter_metric_columns() {
	return array(
		'views'      => __( 'Views (30 days)', 'newsly' ),
		'sent'       => __( 'Sent', 'newsly' ),
		'opens'      => __( 'Unique opens', 'newsly' ),
		'open_rate'  => __( 'Open rate', 'newsly' ),
		'clicks'     => __( 'Unique clicks', 'newsly' ),
		'click_rate' => __( 'Click rate', 'newsly' ),
	);
}

function get_newsletter_analytics( $request ) {
	$ids = array();
	foreach ( array_unique( $request['ids'] ) as $id ) {
		$post = get_post( $id );
		if ( $post && 'post' === $post->post_type && 'publish' === $post->post_status && is_newsletter( $id ) && current_user_can( 'edit_post', $id ) ) {
			$ids[] = (int) $id;
		}
	}
	if ( ! $ids ) {
		return rest_ensure_response( array( 'state' => 'ready', 'issues' => new \stdClass() ) );
	}
	if ( ! jetpack_stats_active() ) {
		return rest_ensure_response( array( 'state' => 'inactive', 'issues' => new \stdClass() ) );
	}

	sort( $ids, SORT_NUMERIC );
	$kind = $request['kind'];
	$data = 'views' === $kind ? fetch_newsletter_views( $ids ) : fetch_email_summary();
	if ( is_wp_error( $data ) || ! isset( $data['posts'] ) || ! is_array( $data['posts'] ) ) {
		$state = is_wp_error( $data ) && 'site_not_connected' === $data->get_error_code() ? 'disconnected' : 'unavailable';
		return rest_ensure_response( array( 'state' => $state, 'issues' => new \stdClass() ) );
	}

	$issues = array();
	foreach ( $data['posts'] as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = (int) ( $row['ID'] ?? $row['id'] ?? 0 );
		if ( ! in_array( $id, $ids, true ) ) {
			continue;
		}
		if ( 'views' === $kind ) {
			$issues[ $id ] = array( 'views' => stats_count( $row['views'] ?? null ) );
			continue;
		}
		$sends  = stats_count( $row['total_sends'] ?? null );
		$opens  = stats_count( $row['unique_opens'] ?? null );
		$clicks = stats_count( $row['unique_clicks'] ?? null );
		$issues[ $id ] = array(
			'sent'       => $sends,
			'opens'      => $opens,
			'open_rate'  => $sends && null !== $opens ? $opens / $sends : null,
			'clicks'     => $clicks,
			'click_rate' => $sends && null !== $clicks ? $clicks / $sends : null,
		);
	}

	return rest_ensure_response( array( 'state' => 'ready', 'issues' => (object) $issues ) );
}

function stats_count( $value ) {
	return is_numeric( $value ) && $value >= 0 ? (int) $value : null;
}

function fetch_newsletter_views( $ids ) {
	if ( ! method_exists( WPCOM_Stats::class, 'get_total_post_views' ) ) {
		return new \WP_Error( 'newsly_stats_unavailable' );
	}
	return ( new WPCOM_Stats() )->get_total_post_views( array( 'num' => 30, 'post_ids' => implode( ',', $ids ) ) );
}

function fetch_email_summary() {
	$site_id = stats_site_id();
	if ( ! $site_id ) {
		return new \WP_Error( 'site_not_connected' );
	}
	$path = '/sites/' . $site_id . '/stats/emails/summary';
	$args = array( 'quantity' => EMAIL_SUMMARY_LIMIT, 'sort_field' => 'post_date', 'sort_order' => 'desc', 'period' => 'alltime' );
	$request = new \WP_REST_Request( 'GET', '/jetpack/v4/stats-app' . $path );
	$request->set_query_params( $args );
	$result = rest_do_request( $request );
	if ( ! $result->is_error() ) {
		return $result->get_data();
	}
	if ( 'rest_no_route' === $result->as_error()->get_error_code() && is_callable( array( WPCOM_Client::class, 'request_as_blog_cached' ) ) ) {
		return WPCOM_Client::request_as_blog_cached( add_query_arg( $args, $path ), 'v1.1', array( 'timeout' => 5 ) );
	}
	return $result->as_error();
}
