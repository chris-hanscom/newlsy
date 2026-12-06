<?php
/**
 * Plugin Name: Newsly
 * Description: Publish unlisted newsletters with Jetpack and manage them separately from regular posts.
 * Version: 2.2.1
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: newsly
 * Update URI: false
 */

namespace NewsletterWorkspace;

defined( 'ABSPATH' ) || exit;

const VERSION = '2.2.1';
const FLAG = '_nlw_newsletter';
const MENU = 'newsly';

require __DIR__ . '/includes/visibility.php';
require __DIR__ . '/includes/admin.php';
require __DIR__ . '/includes/reporting.php';
require __DIR__ . '/includes/analytics.php';

add_action( 'init', __NAMESPACE__ . '\\register_newsletter_pattern' );
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editor' );

function register_newsletter_pattern() {
	register_block_pattern(
		'newsletter-workspace/section',
		array(
			'title'       => __( 'Newsletter section', 'newsly' ),
			'description' => __( 'A heading and short introduction for a group of stories or links.', 'newsly' ),
			'postTypes'   => array( 'post' ),
			'content'     => sprintf(
				"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->",
				esc_html__( 'Section title', 'newsly' ),
				esc_html__( 'Add a short introduction to this section.', 'newsly' )
			),
		)
	);
}

function enqueue_editor() {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_script(
		'newsly-issue-tools',
		plugins_url( 'assets/issue-tools.js', __FILE__ ),
		array( 'wp-blocks', 'wp-i18n', 'wp-rich-text' ),
		VERSION,
		true
	);
	wp_enqueue_script(
		'newsletter-workspace-editor',
		plugins_url( 'assets/editor.js', __FILE__ ),
		array( 'newsly-issue-tools', 'wp-api-fetch', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-notices', 'wp-plugins' ),
		VERSION,
		true
	);
	wp_localize_script(
		'newsletter-workspace-editor',
		'newslyEditorSettings',
		array( 'siteUrl' => home_url( '/' ), 'newsletterList' => workspace_url() )
	);
	wp_set_script_translations( 'newsly-issue-tools', 'newsly' );
	wp_set_script_translations( 'newsletter-workspace-editor', 'newsly' );
}
