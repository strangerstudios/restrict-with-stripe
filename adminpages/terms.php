<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Show checkboxes to restrict content when creating a new term.
 *
 * @since 1.0
 */
function rwstripe_term_add_form_fields() {
	// Render form field div.
	?>
	<div class="form-field">
		<label><?php esc_html_e( 'Restrict With Stripe', 'restrict-with-stripe' ); ?></label>
		<?php

		// Get all products from Stripe.
		$RWStripe_Stripe = RWStripe_Stripe::get_instance();
		$products = $RWStripe_Stripe->get_all_products();
		$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
		if ( empty( $meta_key ) ) {
			// Not connected to Stripe.
			echo '<p>' . esc_html__( 'You must connect to Stripe to restrict content.', 'restrict-content-pro' ) . '</p>';
		} elseif ( is_string( $products ) ) {
			echo '<p>' . esc_html__( 'Error getting products.', 'restrict-with-stripe' ) . ' ' . esc_html( $products ) . '</p>';
		} else {
			// If we don't have any products, show a message.
			if ( empty( $products ) ) {
				echo '<p>' . esc_html__( 'No products found. Please create a product in Stripe.', 'restrict-with-stripe' ) . '</p>';
			}

			// Let rwstripe_term_saved() know that this form was submitted, even if no boxes are checked.
			?>
			<input type="hidden" name="rwstripe_term_restrictions_submitted" value="1" />
			<?php

			// If we have lots of products, put checkboxes in a scrollable div.
			if ( count( $products ) > 10 ) {
				?>
				<div class="rwstripe-scrollable-div">
				<?php
			}

			// Render checkboxes for each product.
			foreach ( $products as $product ) {
				?>
				<div class="rwstripe-clickable">
					<label for="<?php echo esc_attr( $product->id ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $product->id ); ?>" name="<?php echo esc_attr( $meta_key ); ?>[]" value="<?php echo esc_attr( $product->id ); ?>" >
						<?php 
							echo esc_html( $product->name );
							if ( empty( $product->default_price ) ) {
								echo ' (' . esc_html__( 'no default price set', 'restrict-with-stripe' ) . ')';
							}
						?>
					</label>
				</div>
				<?php
			}

			// Close scrollable div.
			if ( count( $products ) > 10 ) {
				?>
				</div>
				<?php
			}
			?>
			<p><a href="<?php echo esc_url( rwstripe_get_dashboard_link() . 'products/?active=true' ); ?>" target="_blank"><?php esc_html_e( 'Manage Products in Stripe', 'restrict-with-stripe' ); ?></a></p><?php
		}

		// Close form field div.
		?>
	</div>
	<?php
}
add_action( 'category_add_form_fields', 'rwstripe_term_add_form_fields' );
add_action( 'post_tag_add_form_fields', 'rwstripe_term_add_form_fields' );

/**
 * Show checkboxes to restrict content when editing a term.
 *
 * @since 1.0
 *
 * @param WP_Term $term The term object.
 */
function rwstripe_term_edit_form_fields( $term ) {
	// Render table row.
	?>
	<tr class="form-field">
		<th scope="row"><label><?php esc_html_e( 'Restrict With Stripe', 'restrict-with-stripe' ); ?></label></th>
		<td>
		<?php

		// Get all products from Stripe.
		$RWStripe_Stripe = RWStripe_Stripe::get_instance();
		$products = $RWStripe_Stripe->get_all_products();
		$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
		if ( empty( $meta_key ) ) {
			// Not connected to Stripe.
			echo '<p>' . esc_html__( 'You must connect to Stripe to restrict content.', 'restrict-content-pro' ) . '</p>';
		} elseif ( is_string( $products ) ) {
			echo '<p>' . esc_html__( 'Error getting products.', 'restrict-with-stripe' ) . ' ' . esc_html( $products ) . '</p>';
		} else {
			// Get products that are already restricted.
			$restiction_meta = get_term_meta( $term->term_id, $meta_key, true );
			if ( ! is_array( $restiction_meta ) ) {
				$restiction_meta = array();
			}

			// If we don't have any products, show a message.
			if ( empty( $products ) ) {
				echo '<p>' . esc_html__( 'No products found. Please create a product in Stripe.', 'restrict-with-stripe' ) . '</p>';
			}

			// Let rwstripe_term_saved() know that this form was submitted, even if no boxes are checked.
			?>
			<input type="hidden" name="rwstripe_term_restrictions_submitted" value="1" />
			<?php

			// If we have lots of products, put checkboxes in a scrollable div.
			if ( count( $products ) > 10 ) {
				?>
				<div class="rwstripe-scrollable-div">
				<?php
			}

			// Render checkboxes for each product.
			foreach ( $products as $product ) {
				?>
					<div class="rwstripe-clickable">
						<label for="<?php echo esc_attr( $product->id ); ?>">
							<input type="checkbox" id="<?php echo esc_attr( $product->id ); ?>" name="<?php echo esc_attr( $meta_key ); ?>[]" value="<?php echo esc_attr( $product->id ); ?>" <?php checked( in_array( $product->id, $restiction_meta ) ); ?> />
							<?php
								echo esc_html( $product->name );
								if ( empty( $product->default_price ) ) {
									echo ' (' . esc_html__( 'no default price set', 'restrict-with-stripe' ) . ')';
								}
							?>
						</label>
					</div>
				<?php
			}

			// Close scrollable div.
			if ( count( $products ) > 10 ) {
				?>
				</div>
				<?php
			}
			?><p><a href="<?php echo esc_url( rwstripe_get_dashboard_link() . 'products/?active=true' ); ?>" target="_blank"><?php esc_html_e( 'Manage Products in Stripe', 'restrict-with-stripe' ); ?></a></p><?php
		}
		?>
		</td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'rwstripe_term_edit_form_fields', 10, 2 );
add_action( 'post_tag_edit_form_fields', 'rwstripe_term_edit_form_fields', 10, 2 );

/**
 * Save checkboxes to restrict categories and tags when saving a term.
 *
 * @since 1.0
 *
 * @param int $term_id The ID of the term being saved.
 */
function rwstripe_term_saved( $term_id ) {
	// Get the meta key for restricted products.
	$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
	if ( empty( $meta_key ) ) {
		// Not connected to Stripe.
		return;
	}

	// Only save if our term form was submitted. Quick Edit, WP-CLI, and other wp_update_term() calls don't submit it,
	// and saving then would remove the term's restrictions. Saving a post can also create new terms while the
	// post meta box's checkboxes (same field name) are in $_POST, so check for the term form's own field.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only checking whether the field is present.
	if ( empty( $_POST['rwstripe_term_restrictions_submitted'] ) ) {
		return;
	}

	// Get products that are checked.
	// On core's term screens, the nonce and edit_terms/edit_term capability are verified before saved_{$taxonomy} fires (edit-tags.php, wp_ajax_add_tag, wp_ajax_inline_save_tax).
	// update_term_meta() expects slashed data and unslashes it.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- See above.
	$product_ids = isset( $_POST[ $meta_key ] ) ? array_map( 'sanitize_text_field', (array) $_POST[ $meta_key ] ) : array();
	$product_ids = array_map( 'trim', $product_ids );
	$product_ids = array_filter( $product_ids );
	$product_ids = array_unique( $product_ids );

	// Save products to term meta.
	update_term_meta( $term_id, $meta_key , $product_ids );
}
 add_action( 'saved_category', 'rwstripe_term_saved' );
 add_action( 'saved_post_tag', 'rwstripe_term_saved' );
 