<?php

namespace NewsletterWorkspace;

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', __NAMESPACE__ . '\\register_menu', 9 );
add_action( 'admin_post_nlw_create', __NAMESPACE__ . '\\create_newsletter_draft' );
add_action( 'admin_post_nlw_duplicate', __NAMESPACE__ . '\\duplicate_newsletter' );
add_action( 'admin_post_nlw_change_state', __NAMESPACE__ . '\\change_newsletter_state' );
add_action( 'load-edit.php', __NAMESPACE__ . '\\set_up_post_counts' );

function register_menu() {
	add_menu_page(
		__( 'Newsletters', 'newsly' ),
		__( 'Newsly', 'newsly' ),
		'edit_posts',
		MENU,
		__NAMESPACE__ . '\\render_newsletters',
		'dashicons-email-alt2',
		6
	);
	add_submenu_page( MENU, __( 'Newsletters', 'newsly' ), __( 'Newsletters', 'newsly' ), 'edit_posts', MENU );
	if ( can_view_analytics() ) {
		$screen = add_submenu_page(
			MENU, __( 'Newsletter Analytics', 'newsly' ), __( 'Analytics', 'newsly' ), 'edit_posts',
			ANALYTICS_MENU, __NAMESPACE__ . '\\render_analytics'
		);
		add_action( 'load-' . $screen, __NAMESPACE__ . '\\enqueue_analytics' );
		add_action( 'load-toplevel_page_' . MENU, __NAMESPACE__ . '\\enqueue_analytics' );
	}
}

function workspace_url( $args = array(), $menu = MENU ) {
	return add_query_arg( array_merge( array( 'page' => $menu ), $args ), admin_url( 'admin.php' ) );
}

function enqueue_analytics() {
	wp_enqueue_script( 'newsly-analytics', plugins_url( 'assets/analytics.js', dirname( __DIR__ ) . '/newsly.php' ), array( 'wp-api-fetch', 'wp-i18n' ), VERSION, true );
	wp_set_script_translations( 'newsly-analytics', 'newsly' );
}

function render_analytics() {
	if ( ! can_view_analytics() ) {
		wp_die( esc_html__( 'You cannot view newsletter analytics.', 'newsly' ), '', array( 'response' => 403 ) );
	}
	render_newsletters( true );
}

function draft_url() {
	return wp_nonce_url(
		add_query_arg( 'action', 'nlw_create', admin_url( 'admin-post.php' ) ),
		'nlw_create'
	);
}

function create_newsletter_draft() {
	check_admin_referer( 'nlw_create' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You cannot create newsletter drafts.', 'newsly' ), '', array( 'response' => 403 ) );
	}

	// The block editor promotes the auto-draft to a draft on first save.
	$post_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'post',
				'post_status' => 'auto-draft',
				'post_title'  => __( 'Auto Draft' ),
				'meta_input'  => array( FLAG => true ),
			)
		),
		true
	);
	if ( is_wp_error( $post_id ) || ! $post_id ) {
		wp_die( esc_html__( 'WordPress could not create the newsletter draft.', 'newsly' ) );
	}

	wp_safe_redirect( get_edit_post_link( $post_id, 'raw' ) );
	exit;
}

function duplicate_newsletter() {
	$post_id = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	check_admin_referer( 'nlw_duplicate_' . $post_id );
	$source = get_post( $post_id );
	if ( ! $source || 'post' !== $source->post_type || 'trash' === $source->post_status || ! is_newsletter( $post_id )
		|| ! current_user_can( 'edit_posts' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You cannot duplicate this newsletter.', 'newsly' ), '', array( 'response' => 403 ) );
	}

	$title = trim( $source->post_title );
	$copy = array(
		'post_type'    => 'post',
		'post_status'  => 'draft',
		/* translators: %s: newsletter title. */
		'post_title'   => $title !== '' ? sprintf( __( 'Copy of %s', 'newsly' ), $title ) : __( 'Newsletter copy', 'newsly' ),
		'post_content' => clear_issue_tracking( $source->post_content ),
		'post_excerpt' => clear_issue_tracking( $source->post_excerpt ),
		'post_category' => wp_get_post_categories( $post_id ),
		'tags_input'   => wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) ),
		'meta_input'   => array( FLAG => true ),
	);
	$thumbnail = get_post_thumbnail_id( $source );
	if ( $thumbnail ) {
		$copy['_thumbnail_id'] = $thumbnail;
	}
	$new_id = wp_insert_post( wp_slash( $copy ), true );
	if ( is_wp_error( $new_id ) || ! $new_id ) {
		wp_die( esc_html__( 'WordPress could not duplicate the newsletter.', 'newsly' ) );
	}

	wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
	exit;
}

function change_newsletter_state() {
	$post_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$post    = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || ! is_newsletter( $post_id ) || ! current_user_can( 'delete_post', $post_id ) ) {
		wp_die( esc_html__( 'You cannot update this newsletter.', 'newsly' ), '', array( 'response' => 403 ) );
	}

	$operation = isset( $_GET['operation'] ) && is_string( $_GET['operation'] ) ? sanitize_key( $_GET['operation'] ) : '';
	check_admin_referer( 'nlw_' . $operation . '_' . $post_id );

	if ( 'restore' === $operation && 'trash' === $post->post_status ) {
		// Restore as a draft, as WordPress does by default.
		$result = wp_untrash_post( $post_id );
	} elseif ( 'trash' === $operation && 'trash' !== $post->post_status && EMPTY_TRASH_DAYS ) {
		$result = wp_trash_post( $post_id );
	} elseif ( 'delete' === $operation && ( 'trash' === $post->post_status || ! EMPTY_TRASH_DAYS ) ) {
		$result = wp_delete_post( $post_id, true );
	}

	if ( empty( $result ) || is_wp_error( $result ) ) {
		wp_die( esc_html__( 'WordPress could not update this newsletter.', 'newsly' ) );
	}

	wp_safe_redirect( workspace_url( 'delete' === $operation ? array( 'status' => 'trash' ) : array() ) );
	exit;
}

function render_newsletters( $analytics = false ) {
	$menu = $analytics ? ANALYTICS_MENU : MENU;
	$metrics = can_view_analytics() ? newsletter_metric_columns() : array();
	$statuses = get_post_stati( array( 'show_in_admin_all_list' => true ) );
	$status = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
	$status = 'trash' === $status || in_array( $status, $statuses, true ) ? $status : '';
	$search = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$args = array(
		'post_type'           => 'post',
		'post_status'         => $analytics ? 'publish' : ( $status ?: array_values( $statuses ) ),
		'perm'                => 'editable',
		'ignore_sticky_posts' => true,
		'posts_per_page'      => ISSUE_PAGE_SIZE,
		'paged'               => $page,
		's'                   => $search,
		'meta_query'          => array( newsletter_only_clause() ),
	);
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		$args['author'] = get_current_user_id();
	}
	$newsletters = new \WP_Query( $args );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php echo $analytics ? esc_html__( 'Newsletter Analytics', 'newsly' ) : esc_html__( 'Jetpack Newsletters', 'newsly' ); ?></h1>
		<?php if ( ! $analytics ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( draft_url() ); ?>"><?php esc_html_e( 'Add Newsletter', 'newsly' ); ?></a>
		<?php elseif ( jetpack_stats_active() ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( newsletter_report_url() ); ?>"><?php esc_html_e( 'Open Jetpack Stats', 'newsly' ); ?></a>
		<?php endif; ?>
		<hr class="wp-header-end">
		<?php if ( ! $analytics ) : ?>
			<p><?php esc_html_e( 'Use Jetpack’s Newsletter sidebar to send a test email or email subscribers when you publish. These posts stay out of public listings and the regular Posts screen.', 'newsly' ); ?></p>
		<?php endif; ?>
		<?php if ( $metrics ) : ?>
			<p><?php esc_html_e( 'Views are Jetpack page views for the issue over the last 30 days. Email metrics are lifetime totals from Jetpack. Rates use unique opens or clicks divided by emails sent.', 'newsly' ); ?></p>
			<p id="newsly-stats-status" role="status"></p>
		<?php endif; ?>
		<form action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( $menu ); ?>">
			<?php if ( ! $analytics ) : ?>
			<label for="nlw-status"><?php esc_html_e( 'Status', 'newsly' ); ?></label>
			<select id="nlw-status" name="status">
				<option value=""><?php esc_html_e( 'All active', 'newsly' ); ?></option>
				<?php foreach ( array_merge( array_values( $statuses ), array( 'trash' ) ) as $value ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $value, $status ); ?>><?php echo esc_html( get_post_status_object( $value )->label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php endif; ?>
			<label for="nlw-search" class="screen-reader-text"><?php esc_html_e( 'Search newsletters', 'newsly' ); ?></label>
			<input type="search" id="nlw-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search newsletters', 'newsly' ); ?>">
			<?php submit_button( __( 'Filter', 'newsly' ), 'secondary', 'submit', false ); ?>
		</form>
		<div style="overflow-x: auto; margin-top: 12px">
		<table class="widefat striped"<?php echo $metrics ? ' id="newsly-analytics-table"' : ''; ?>>
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Newsletter', 'newsly' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'newsly' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Date', 'newsly' ); ?></th>
				<?php foreach ( $metrics as $label ) : ?>
					<th scope="col" class="num"><?php echo esc_html( $label ); ?></th>
				<?php endforeach; ?>
			</tr></thead>
			<tbody>
			<?php if ( ! $newsletters->have_posts() ) : ?>
				<tr><td colspan="<?php echo esc_attr( 3 + count( $metrics ) ); ?>"><?php esc_html_e( 'No newsletters found.', 'newsly' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $newsletters->posts as $issue ) : ?>
				<?php
				$trashed = 'trash' === $issue->post_status;
				$title   = $issue->post_title ?: __( '(no title)' );
				$link    = $trashed ? '' : get_edit_post_link( $issue->ID, 'raw' );
				$has_stats = $metrics && 'publish' === $issue->post_status && $link;
				?>
				<tr<?php if ( $has_stats ) : ?> data-newsly-issue="<?php echo esc_attr( $issue->ID ); ?>"<?php endif; ?>>
					<td>
						<?php if ( $link ) : ?>
							<strong><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a></strong>
						<?php else : ?>
							<strong><?php echo esc_html( $title ); ?></strong>
						<?php endif; ?>
						<?php
						$row_actions = array();
						if ( $has_stats && jetpack_stats_active() ) {
							$row_actions[] = sprintf(
								'<a href="%s">%s</a>',
								esc_url( newsletter_report_url( $issue->ID ) ),
								esc_html__( 'Jetpack report', 'newsly' )
							);
						}
						if ( $link && ! $analytics ) {
							$row_actions[] = sprintf(
								'<form action="%s" method="post" style="display:inline"><input type="hidden" name="action" value="nlw_duplicate"><input type="hidden" name="id" value="%s">%s<button type="submit" class="button-link">%s</button></form>',
								esc_url( admin_url( 'admin-post.php' ) ),
								esc_attr( $issue->ID ),
								wp_nonce_field( 'nlw_duplicate_' . $issue->ID, '_wpnonce', false, false ),
								esc_html__( 'Duplicate as draft', 'newsly' )
							);
						}
						if ( ! $analytics && current_user_can( 'delete_post', $issue->ID ) ) {
							$actions = $trashed
								? array( 'restore' => __( 'Restore' ), 'delete' => __( 'Delete Permanently' ) )
								: ( EMPTY_TRASH_DAYS ? array( 'trash' => __( 'Trash' ) ) : array( 'delete' => __( 'Delete Permanently' ) ) );
							foreach ( $actions as $operation => $label ) {
								$url = wp_nonce_url(
									add_query_arg( array( 'action' => 'nlw_change_state', 'operation' => $operation, 'id' => $issue->ID ), admin_url( 'admin-post.php' ) ),
									'nlw_' . $operation . '_' . $issue->ID
								);
								$row_actions[] = sprintf( '<span class="%s"><a href="%s"%s>%s</a></span>', esc_attr( $operation ), esc_url( $url ), 'delete' === $operation ? ' onclick="return window.confirm(this.textContent + \'?\');"' : '', esc_html( $label ) );
							}
						}
						if ( $row_actions ) {
							echo '<div class="row-actions">' . implode( ' <span aria-hidden="true">|</span> ', $row_actions ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each action is escaped above.
						}
						?>
					</td>
					<td><?php echo esc_html( get_post_status_object( $issue->post_status )->label ); ?></td>
					<td><?php echo esc_html( get_the_date( '', $issue ) ); ?></td>
					<?php foreach ( $metrics as $key => $label ) : ?>
						<td class="num">
							<?php if ( $has_stats ) : ?>
								<span data-newsly-metric="<?php echo esc_attr( $key ); ?>">—</span>
							<?php else : ?>
								<span aria-hidden="true">—</span><span class="screen-reader-text"><?php esc_html_e( 'Available after publishing', 'newsly' ); ?></span>
							<?php endif; ?>
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
		echo wp_kses_post(
			paginate_links(
				array(
					'base'    => workspace_url( array( 'status' => $status, 's' => $search, 'paged' => '%#%' ), $menu ),
					'format'  => '',
					'current' => $page,
					'total'   => $newsletters->max_num_pages,
					'type'    => 'list',
				)
			) ?? ''
		);
		?>
	</div>
	<?php
}

function set_up_post_counts() {
	$screen = get_current_screen();
	if ( $screen && 'edit-post' === $screen->id ) {
		add_filter( 'wp_count_posts', __NAMESPACE__ . '\\exclude_newsletter_counts', 10, 3 );
		add_filter( 'views_edit-post', __NAMESPACE__ . '\\correct_mine_and_sticky_counts' );
	}
}

function exclude_newsletter_counts( $counts, $post_type, $perm ) {
	if ( 'post' !== $post_type || 'readable' !== $perm ) {
		return $counts;
	}

	global $wpdb;
	$can_read_private = current_user_can( 'read_private_posts' );
	$hidden = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.post_status, COUNT(*) AS total FROM {$wpdb->posts} p
			WHERE p.post_type = 'post' AND (%d = 1 OR p.post_status <> 'private' OR p.post_author = %d)
			AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = '1')
			GROUP BY p.post_status",
			(int) $can_read_private,
			get_current_user_id(),
			FLAG
		)
	);
	$counts = clone $counts;
	foreach ( $hidden as $row ) {
		$counts->{$row->post_status} = max( 0, (int) ( $counts->{$row->post_status} ?? 0 ) - (int) $row->total );
	}
	return $counts;
}

function correct_mine_and_sticky_counts( $views ) {
	$queries = array(
		'mine' => array(
			'author'      => get_current_user_id(),
			'post_status' => array_values( get_post_stati( array( 'show_in_admin_all_list' => true ) ) ),
		),
		'sticky' => array(
			'post__in'   => array_map( 'absint', (array) get_option( 'sticky_posts' ) ),
			'post_status' => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) ),
		),
	);

	foreach ( $queries as $name => $args ) {
		if ( ! isset( $views[ $name ] ) ) {
			continue;
		}
		$query = new \WP_Query(
			exclude_newsletter_args(
				$args + array( 'post_type' => 'post', 'ignore_sticky_posts' => true, 'posts_per_page' => 1, 'fields' => 'ids' )
			)
		);
		if ( $query->found_posts ) {
			$views[ $name ] = preg_replace_callback(
				'~(<span class="count">).*?(</span>)~',
				static function ( $matches ) use ( $query ) {
					return $matches[1] . '(' . esc_html( number_format_i18n( $query->found_posts ) ) . ')' . $matches[2];
				},
				$views[ $name ],
				1
			);
		} else {
			unset( $views[ $name ] );
		}
	}
	return $views;
}
