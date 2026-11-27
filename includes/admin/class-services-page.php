<?php
/**
 * Services screen: list + add/edit form + delete.
 *
 * @package BookwhipLite
 */

namespace BookwhipLite\Admin;

use BookwhipLite\Repo\Services;
use BookwhipLite\Util;

defined( 'ABSPATH' ) || exit;

/**
 * Services page.
 */
class Services_Page {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_post_bwlite_save_service', [ $this, 'save' ] );
		add_action( 'admin_post_bwlite_delete_service', [ $this, 'delete' ] );
	}

	/**
	 * Page URL.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( $args = [] ) {
		return add_query_arg( array_merge( [ 'page' => 'bwlite-services' ], $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Save handler.
	 */
	public function save() {
		Admin::guard();
		check_admin_referer( 'bwlite_save_service' );
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$in  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned in Services::clean().
		$res = Services::save( (array) $in, $id );
		if ( is_wp_error( $res ) ) {
			Admin::error( $res->get_error_message() );
			wp_safe_redirect( self::url( [ 'action' => $id ? 'edit' : 'new', 'id' => $id, 'msg' => 'error' ] ) );
			exit;
		}
		wp_safe_redirect( self::url( [ 'msg' => $id ? 'updated' : 'created' ] ) );
		exit;
	}

	/**
	 * Delete handler.
	 */
	public function delete() {
		Admin::guard();
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'bwlite_delete_service_' . $id );
		Services::delete( $id );
		wp_safe_redirect( self::url( [ 'msg' => 'deleted' ] ) );
		exit;
	}

	/**
	 * Render.
	 */
	public static function render() {
		if ( ! current_user_can( Admin::CAP ) ) {
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap bwlite-wrap">';
		Admin::notice(
			[
				'created' => __( 'Service created.', 'bookwhip-booking' ),
				'updated' => __( 'Service updated.', 'bookwhip-booking' ),
				'deleted' => __( 'Service deleted.', 'bookwhip-booking' ),
			]
		);
		if ( 'edit' === $action || 'new' === $action ) {
			self::form( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} else {
			self::table();
		}
		echo '</div>';
	}

	/**
	 * List.
	 */
	private static function table() {
		$items = Services::all();
		$modes = [
			'instant' => __( 'Instant', 'bookwhip-booking' ),
			'request' => __( 'On approval', 'bookwhip-booking' ),
		];
		?>
		<div class="bwlite-head">
			<div><h1 class="bwlite-title"><?php esc_html_e( 'Services', 'bookwhip-booking' ); ?></h1><p class="bwlite-sub"><?php esc_html_e( 'What customers can book.', 'bookwhip-booking' ); ?></p></div>
			<a class="bwlite-btn" href="<?php echo esc_url( self::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add service', 'bookwhip-booking' ); ?></a>
		</div>
		<?php if ( ! $items ) : ?>
			<div class="bwlite-empty">
				<h2><?php esc_html_e( 'No services yet', 'bookwhip-booking' ); ?></h2>
				<p><?php esc_html_e( 'Add your first service, for example “Consultation, 30 minutes”.', 'bookwhip-booking' ); ?></p>
				<a class="bwlite-btn" href="<?php echo esc_url( self::url( [ 'action' => 'new' ] ) ); ?>"><?php esc_html_e( 'Add service', 'bookwhip-booking' ); ?></a>
			</div>
			<?php
			return;
		endif;
		?>
		<div class="bwlite-card bwlite-table-card">
			<table class="bwlite-table">
				<thead><tr><th><?php esc_html_e( 'Service', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Duration', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Price', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Booking', 'bookwhip-booking' ); ?></th><th><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $items as $s ) : ?>
					<tr>
						<td><span class="bwlite-dot" style="background:<?php echo esc_attr( $s->color ? $s->color : '#4f46e5' ); ?>"></span><a class="bwlite-name" href="<?php echo esc_url( self::url( [ 'action' => 'edit', 'id' => $s->id ] ) ); ?>"><?php echo esc_html( $s->name ); ?></a><?php if ( $s->category ) : ?><span class="bwlite-muted"><?php echo esc_html( $s->category ); ?></span><?php endif; ?></td>
						<td>
						<?php
						/* translators: %d: minutes */
						echo esc_html( sprintf( _n( '%d min', '%d min', (int) $s->duration, 'bookwhip-booking' ), (int) $s->duration ) );
						?>
						</td>
						<td><?php echo esc_html( Util::price( $s->price ) ); ?></td>
						<td><span class="bwlite-pill is-<?php echo esc_attr( $s->mode ); ?>"><?php echo esc_html( $modes[ $s->mode ] ?? $s->mode ); ?></span></td>
						<td><span class="bwlite-status is-<?php echo esc_attr( $s->status ); ?>"><?php echo esc_html( 'active' === $s->status ? __( 'Active', 'bookwhip-booking' ) : __( 'Inactive', 'bookwhip-booking' ) ); ?></span></td>
						<td class="bwlite-actions">
							<a href="<?php echo esc_url( self::url( [ 'action' => 'edit', 'id' => $s->id ] ) ); ?>"><?php esc_html_e( 'Edit', 'bookwhip-booking' ); ?></a>
							<a class="is-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bwlite_delete_service&id=' . (int) $s->id ), 'bwlite_delete_service_' . (int) $s->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this service? Existing bookings are kept.', 'bookwhip-booking' ) ); ?>');"><?php esc_html_e( 'Delete', 'bookwhip-booking' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Add / edit form.
	 *
	 * @param int $id Id.
	 */
	private static function form( $id ) {
		$s = $id ? Services::get( $id ) : null;
		$d = $s ? (array) $s : [
			'duration'      => 60,
			'price'         => '',
			'mode'          => 'instant',
			'buffer_before' => 0,
			'buffer_after'  => 0,
			'status'        => 'active',
			'color'         => '#4f46e5',
		];
		$v = function ( $k, $def = '' ) use ( $d ) {
			return $d[ $k ] ?? $def;
		};
		$set = Util::settings();
		?>
		<div class="bwlite-head">
			<div><a class="bwlite-back" href="<?php echo esc_url( self::url() ); ?>">&larr; <?php esc_html_e( 'Services', 'bookwhip-booking' ); ?></a><h1 class="bwlite-title"><?php echo $s ? esc_html__( 'Edit service', 'bookwhip-booking' ) : esc_html__( 'New service', 'bookwhip-booking' ); ?></h1></div>
		</div>
		<form class="bwlite-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'bwlite_save_service' ); ?>
			<input type="hidden" name="action" value="bwlite_save_service">
			<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
			<div class="bwlite-grid">
				<div class="bwlite-card">
					<h2><?php esc_html_e( 'Details', 'bookwhip-booking' ); ?></h2>
					<label class="bwlite-field"><span><?php esc_html_e( 'Name', 'bookwhip-booking' ); ?> *</span><input type="text" name="name" required maxlength="190" value="<?php echo esc_attr( $v( 'name' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Haircut', 'bookwhip-booking' ); ?>"></label>
					<label class="bwlite-field"><span><?php esc_html_e( 'Description', 'bookwhip-booking' ); ?></span><textarea name="description" rows="4"><?php echo esc_textarea( $v( 'description' ) ); ?></textarea></label>
					<div class="bwlite-row">
						<label class="bwlite-field"><span><?php esc_html_e( 'Category', 'bookwhip-booking' ); ?></span>
							<select name="category_id"><option value="0"><?php esc_html_e( '— None —', 'bookwhip-booking' ); ?></option>
							<?php foreach ( Services::categories() as $c ) : ?>
								<option value="<?php echo (int) $c->id; ?>" <?php selected( (int) $v( 'category_id', 0 ), (int) $c->id ); ?>><?php echo esc_html( $c->name ); ?></option>
							<?php endforeach; ?>
							</select></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Or new category', 'bookwhip-booking' ); ?></span><input type="text" name="new_category" maxlength="190" value=""></label>
					</div>
					<div class="bwlite-row">
						<label class="bwlite-field"><span><?php esc_html_e( 'Duration (minutes)', 'bookwhip-booking' ); ?> *</span><input type="number" name="duration" min="5" max="1440" step="5" required value="<?php echo esc_attr( $v( 'duration' ) ); ?>"></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Price', 'bookwhip-booking' ); ?> (<?php echo esc_html( $set['currency'] ); ?>)</span><input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr( $v( 'price' ) ); ?>" placeholder="0.00"></label>
					</div>
					<div class="bwlite-row">
						<label class="bwlite-field"><span><?php esc_html_e( 'Buffer before (min)', 'bookwhip-booking' ); ?></span><input type="number" name="buffer_before" min="0" max="600" value="<?php echo esc_attr( $v( 'buffer_before' ) ); ?>"></label>
						<label class="bwlite-field"><span><?php esc_html_e( 'Buffer after (min)', 'bookwhip-booking' ); ?></span><input type="number" name="buffer_after" min="0" max="600" value="<?php echo esc_attr( $v( 'buffer_after' ) ); ?>"></label>
					</div>
					<p class="bwlite-help"><?php esc_html_e( 'The price is shown to customers only. Buffers keep free time before or after each appointment.', 'bookwhip-booking' ); ?></p>
				</div>
				<div class="bwlite-side">
					<div class="bwlite-card">
						<h2><?php esc_html_e( 'How customers book', 'bookwhip-booking' ); ?></h2>
						<?php
						$modes = [
							'instant' => [ __( 'Instant booking', 'bookwhip-booking' ), __( 'Confirmed right away.', 'bookwhip-booking' ) ],
							'request' => [ __( 'On approval', 'bookwhip-booking' ), __( 'You confirm each booking.', 'bookwhip-booking' ) ],
						];
						foreach ( $modes as $k => $m ) :
							?>
							<label class="bwlite-choice"><input type="radio" name="mode" value="<?php echo esc_attr( $k ); ?>" <?php checked( $v( 'mode' ), $k ); ?>><span><b><?php echo esc_html( $m[0] ); ?></b><small><?php echo esc_html( $m[1] ); ?></small></span></label>
						<?php endforeach; ?>
					</div>
					<div class="bwlite-card">
						<div class="bwlite-row">
							<label class="bwlite-field"><span><?php esc_html_e( 'Color', 'bookwhip-booking' ); ?></span><input type="color" name="color" value="<?php echo esc_attr( $v( 'color' ) ? $v( 'color' ) : '#4f46e5' ); ?>"></label>
							<label class="bwlite-field"><span><?php esc_html_e( 'Status', 'bookwhip-booking' ); ?></span><select name="status">
								<option value="active" <?php selected( $v( 'status' ), 'active' ); ?>><?php esc_html_e( 'Active', 'bookwhip-booking' ); ?></option>
								<option value="inactive" <?php selected( $v( 'status' ), 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'bookwhip-booking' ); ?></option>
							</select></label>
						</div>
					</div>
					<button type="submit" class="bwlite-btn is-block"><?php echo $s ? esc_html__( 'Save changes', 'bookwhip-booking' ) : esc_html__( 'Create service', 'bookwhip-booking' ); ?></button>
				</div>
			</div>
		</form>
		<?php
	}
}
