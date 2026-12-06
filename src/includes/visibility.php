<?php

namespace NewsletterWorkspace;

defined( 'ABSPATH' ) || exit;

add_action( 'init', __NAMESPACE__ . '\\register_newsletter_flag' );
add_filter( 'rest_pre_insert_post', __NAMESPACE__ . '\\save_flag_before_publication', 10, 2 );
add_action( 'pre_get_posts', __NAMESPACE__ . '\\filter_site_and_admin_queries', 20 );
add_filter( 'rest_post_query', __NAMESPACE__ . '\\filter_public_post_collection', 20, 2 );
add_filter( 'rest_post_search_query', __NAMESPACE__ . '\\exclude_newsletter_args' );
add_filter( 'wp_sitemaps_posts_query_args', __NAMESPACE__ . '\\exclude_newsletter_args' );
add_filter( 'wp_robots', __NAMESPACE__ . '\\newsletter_robots' );
add_filter( 'get_previous_post_where', __NAMESPACE__ . '\\exclude_adjacent_newsletters' );
add_filter( 'get_next_post_where', __NAMESPACE__ . '\\exclude_adjacent_newsletters' );
add_filter( 'comment_feed_where', __NAMESPACE__ . '\\exclude_newsletter_comments' );
add_filter( 'jetpack_relatedposts_filter_exclude_post_ids', __NAMESPACE__ . '\\exclude_jetpack_related_posts' );

foreach ( array( 'jetpack_sitemap_skip_post', 'jetpack_sitemap_image_skip_post', 'jetpack_sitemap_video_skip_post', 'jetpack_sitemap_news_skip_post' ) as $hook ) {
	add_filter( $hook, __NAMESPACE__ . '\\skip_jetpack_sitemap_post', 10, 2 );
}

function register_newsletter_flag() {
	register_post_meta(
		'post',
		FLAG,
		array(
			'type'          => 'boolean',
			'single'        => true,
			'default'       => false,
			'show_in_rest'  => true,
			'auth_callback' => static function ( $allowed, $key, $post_id, $user_id ) {
				return user_can( $user_id, 'edit_post', $post_id );
			},
		)
	);
}

function is_newsletter( $post_id ) {
	return (bool) get_post_meta( $post_id, FLAG, true );
}

function save_flag_before_publication( $post, $request ) {
	$meta = $request->get_param( 'meta' );
	// Core's REST editor saves additional fields after post-status hooks. Put the
	// flag in meta_input too so a first publication sees it during those hooks.
	if ( is_array( $meta ) && array_key_exists( FLAG, $meta ) ) {
		$post->meta_input[ FLAG ] = rest_sanitize_boolean( $meta[ FLAG ] );
	}
	return $post;
}

function newsletter_only_clause() {
	return array( 'key' => FLAG, 'value' => '1' );
}

function exclude_newsletter_args( $args ) {
	foreach ( (array) ( $args['meta_query'] ?? array() ) as $clause ) {
		if ( is_array( $clause ) && isset( $clause['nlw_not_newsletter'] ) ) {
			return $args;
		}
	}

	$exclusion = array(
		'relation'           => 'OR',
		'nlw_not_newsletter' => array( 'key' => FLAG, 'compare' => 'NOT EXISTS' ),
		array( 'key' => FLAG, 'value' => '1', 'compare' => '!=' ),
	);

	$existing = $args['meta_query'] ?? array();
	$args['meta_query'] = empty( $existing ) ? array( $exclusion ) : array( 'relation' => 'AND', $existing, $exclusion );
	return $args;
}

function filter_site_and_admin_queries( $query ) {
	if ( $query->get( 'nlw_related_ids' ) ) {
		return;
	}
	if ( is_admin() ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-post' !== $screen->id || ! $query->is_main_query() ) {
			return;
		}
	} elseif ( wp_is_serving_rest_request() || wp_doing_cron() || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		// Keep Jetpack synchronization and internal background queries available.
		return;
	} elseif ( $query->is_singular() && ! $query->is_feed() ) {
		return;
	} elseif ( ! $query->is_feed() && ! $query->is_search() && $query->get( 'post_type' ) && ! array_intersect( array( 'post', 'any' ), (array) $query->get( 'post_type' ) ) ) {
		return;
	}

	$args = exclude_newsletter_args( array( 'meta_query' => $query->get( 'meta_query' ) ) );
	$query->set( 'meta_query', $args['meta_query'] );
}

function filter_public_post_collection( $args, $request ) {
	return 'edit' === $request['context'] ? $args : exclude_newsletter_args( $args );
}

function newsletter_robots( $robots ) {
	if ( is_singular( 'post' ) && is_newsletter( get_queried_object_id() ) ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
	}
	return $robots;
}

function skip_jetpack_sitemap_post( $skip, $post ) {
	return $skip || is_newsletter( $post->ID );
}

function exclude_jetpack_related_posts( $exclude ) {
	$ids = get_posts(
		array(
			'fields'              => 'ids',
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => -1,
			'ignore_sticky_posts' => true,
			'meta_query'          => array( newsletter_only_clause() ),
			'nlw_related_ids'     => true,
		)
	);
	return array_values( array_unique( array_merge( $exclude, $ids ) ) );
}

function exclude_newsletter_comments( $where ) {
	global $wpdb;

	return $where . $wpdb->prepare(
		" AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS nlw_comment_meta WHERE nlw_comment_meta.post_id = {$wpdb->comments}.comment_post_ID AND nlw_comment_meta.meta_key = %s AND nlw_comment_meta.meta_value = '1')",
		FLAG
	);
}

function exclude_adjacent_newsletters( $where ) {
	global $wpdb;

	return $where . $wpdb->prepare(
		" AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} AS nlw_adjacent_meta WHERE nlw_adjacent_meta.post_id = p.ID AND nlw_adjacent_meta.meta_key = %s AND nlw_adjacent_meta.meta_value = '1')",
		FLAG
	);
}
