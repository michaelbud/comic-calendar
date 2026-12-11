<?php
/**
 * Reader appreciation report and confirmed resets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		if ( cc_library_options()['favorites'] || cc_appreciation_ready() ) {
			add_submenu_page(
				'edit.php?post_type=cc_comic',
				__( 'Reader Appreciation', 'comic-calendar' ),
				__( 'Reader Appreciation', 'comic-calendar' ),
				'manage_options',
				'cc-appreciation',
				'cc_render_appreciation_report'
			);
		}
	}
);

function cc_appreciation_admin_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=cc_comic&page=cc-appreciation' ) );
}

function cc_render_appreciation_report() {
	$page      = max( 1, min( 100000, absint( cc_library_param( 'report_page' ) ) ) );
	$list      = cc_library_query(
		array(
			'posts_per_page'        => 25,
			'paged'                 => $page,
			'no_found_rows'         => false,
			'cc_order_by_reactions' => true,
			'cache_results'         => false,
		)
	);
	$confirm   = absint( cc_library_param( 'reset_comic' ) );
	$reactions = cc_appreciation_reactions();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reader Appreciation', 'comic-calendar' ); ?></h1>
		<?php if ( '1' === cc_library_param( 'reset' ) ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Appreciation was reset.', 'comic-calendar' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $confirm && 'cc_comic' === get_post_type( $confirm ) && current_user_can( 'edit_post', $confirm ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p>
				<?php
				/* translators: %s: the comic title. */
				echo esc_html( sprintf( __( 'Reset all appreciations for “%s”? Readers will be able to appreciate this comic again.', 'comic-calendar' ), get_the_title( $confirm ) ) );
				?>
				</p>
				<input type="hidden" name="action" value="cc_reset_appreciation">
				<input type="hidden" name="comic_id" value="<?php echo esc_attr( $confirm ); ?>">
				<?php wp_nonce_field( 'cc_reset_appreciation_' . $confirm ); ?>
				<?php submit_button( __( 'Confirm reset', 'comic-calendar' ), 'secondary', 'submit', false ); ?>
				<a href="<?php echo esc_url( cc_appreciation_admin_url() ); ?>"><?php esc_html_e( 'Cancel', 'comic-calendar' ); ?></a>
			</form>
		<?php endif; ?>
		<?php if ( $list->posts ) : ?>
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Comic', 'comic-calendar' ); ?></th>
					<?php foreach ( $reactions as list( $emoji, $label ) ) : ?>
						<th scope="col"><span aria-hidden="true"><?php echo esc_html( $emoji ); ?></span> <?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
					<th scope="col"><?php esc_html_e( 'Actions', 'comic-calendar' ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( $list->posts as $comic ) : ?>
						<?php $counts = cc_appreciation_breakdown( $comic->ID ); ?>
						<tr>
							<th scope="row"><a href="<?php echo esc_url( get_edit_post_link( $comic ) ); ?>"><?php echo esc_html( get_the_title( $comic ) ); ?></a></th>
							<?php foreach ( array_keys( $reactions ) as $reaction ) : ?>
								<td><?php echo esc_html( number_format_i18n( $counts[ $reaction ]->total ?? 0 ) ); ?></td>
							<?php endforeach; ?>
							<td><a href="<?php echo esc_url( cc_appreciation_admin_url( array( 'reset_comic' => $comic->ID ) ) ); ?>"><?php esc_html_e( 'Reset…', 'comic-calendar' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="tablenav">
				<?php if ( $page > 1 ) : ?>
					<a class="button" href="<?php echo esc_url( cc_appreciation_admin_url( array( 'report_page' => $page - 1 ) ) ); ?>"><?php esc_html_e( 'Previous page', 'comic-calendar' ); ?></a>
				<?php endif; ?>
				<?php if ( $page < $list->max_num_pages ) : ?>
					<a class="button" href="<?php echo esc_url( cc_appreciation_admin_url( array( 'report_page' => $page + 1 ) ) ); ?>"><?php esc_html_e( 'Next page', 'comic-calendar' ); ?></a>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'No appreciations to report.', 'comic-calendar' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

add_action(
	'admin_post_cc_reset_appreciation',
	function () {
		$id = isset( $_POST['comic_id'] ) && is_scalar( $_POST['comic_id'] ) ? absint( $_POST['comic_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The validated ID scopes the nonce checked below.
		if ( ! $id || 'cc_comic' !== get_post_type( $id ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You cannot reset appreciation for this comic.', 'comic-calendar' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cc_reset_appreciation_' . $id );
		if ( cc_appreciation_ready() ) {
			global $wpdb;
			list( $votes ) = cc_appreciation_tables();
			$wpdb->delete( $votes, array( 'comic_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit reset of the plugin table.
			cc_purge_public_comic_pages( $id );
		}
		wp_safe_redirect( cc_appreciation_admin_url( array( 'reset' => '1' ) ) );
		exit;
	}
);
