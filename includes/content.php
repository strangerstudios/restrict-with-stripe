<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Swap out page/post content with a prompt to purchase access
 * if the page/post is restricted and the user does not already have access.
 *
 * @since 1.0
 * @since 1.1.3 Also restricts content loaded over AJAX, except for users who can edit the post.
 *
 * @param string $content The content to potentially replace.
 *
 * @return string $content The new content to show.
 */
function rwstripe_the_content( $content ) {
	global $post, $current_user;

	// Make sure that we have a post ID.
	if ( empty( $post->ID ) ) {
		return $content;
	}

	// Don't restrict content in the dashboard. is_admin() is also true for AJAX requests, which themes and plugins
	// use to load posts on the frontend, so only users who can edit the post get its full content there.
	if ( is_admin() && ( ! wp_doing_ajax() || current_user_can( 'edit_post', $post->ID ) ) ) {
		return $content;
	}

	// Build list of products restricing this content.
	$restricted_product_ids = rwstripe_get_restricted_products_for_post( $post->ID );

	// Make sure that we have at least one product restriction.
	if ( empty( $restricted_product_ids ) ) {
		// The page/post is not restricted, so we can return the content.
		return $content;
	}

	// Check if the current user has access to this restricted page/post.
	$RWStripe_Stripe = RWStripe_Stripe::get_instance();
	if ( empty( $current_user->ID ) || true !== $RWStripe_Stripe->customer_has_product( rwstripe_get_customer_id_for_user(), $restricted_product_ids ) ) {
		// User doesn't have access.
		// Check if we should still show an excerpt.
		if ( get_option( 'rwstripe_show_excerpts', true ) ) {
			// Show excerpt.
			global $post;
			if( $post->post_excerpt ) {
				// Defined exerpt.
				$content = wpautop( $post->post_excerpt );
			} elseif(strpos($content, "<span id=\"more-" . $post->ID . "\"></span>") !== false) {
				// More tag.
				$pos = strpos($content, "<span id=\"more-" . $post->ID . "\"></span>");
				$content = substr($content, 0, $pos);
			} elseif(strpos($content, 'class="more-link">') !== false) {
				// More link.
				$content = preg_replace("/\<a.*class\=\"more\-link\".*\>.*\<\/a\>/", "", $content);
			} elseif(strpos($content, "<!-- wp:more -->") !== false) {
				// More block.
				$pos = strpos($content, "<!-- wp:more -->");
				$content = substr($content, 0, $pos);
			} elseif(strpos($content, "<!--more-->") !== false) {
				// More tag.
				$pos = strpos($content, "<!--more-->");
				$content = substr($content, 0, $pos);
			} else {
				//auto generated excerpt. pulled from wp_trim_excerpt
				$content = strip_shortcodes( $content );
				$content = str_replace(']]>', ']]&gt;', $content);
				$content = wp_strip_all_tags( $content );
				$excerpt_length = apply_filters('excerpt_length', 55);
				$words = preg_split("/[\n\r\t ]+/", $content, $excerpt_length + 1, PREG_SPLIT_NO_EMPTY);
				if ( count($words) > $excerpt_length ) {
					array_pop($words);
					$content = implode(' ', $words);
					$content = $content . "... ";
				} else {
					$content = implode(' ', $words) . "... ";
				}

				$content = wpautop($content);
			}
		} else {
			// Not showing an excerpt. Wipe the content.
			$content = '';
		}
		ob_start();
		rwstripe_restricted_content_message( $restricted_product_ids );
		$content .= ob_get_clean();
	}
	return $content;
}
add_filter( 'the_content', 'rwstripe_the_content', 15 );
add_filter( 'the_content_rss', 'rwstripe_the_content', 15 );
add_filter( 'comment_text_rss', 'rwstripe_the_content', 15 );

/**
 * Do not restrict the excerpt.
 *
 * @since 1.0
 *
 * @param string $content The content to potentially replace.
 * @return string $content The new content to show.
 */
function rwstripe_get_the_excerpt_start( $content ) {	
	remove_filter('the_content', 'rwstripe_the_content', 15);		
	return $content;
}
add_filter('get_the_excerpt', 'rwstripe_get_the_excerpt_start', 1);

/**
 * Continue restricting after the excerpt is generated.
 *
 * If excerpts are turned off, also hide the excerpt from users without access. Feeds, embeds,
 * the REST API, and the Post Excerpt block show the excerpt without running the_content filters.
 *
 * @since 1.0
 * @since 1.1.3 Hides the excerpt of restricted posts when excerpts are turned off. The second parameter is now the post.
 *
 * @param string       $content The excerpt to potentially replace.
 * @param WP_Post|null $post    The post the excerpt is for.
 * @return string $content The new excerpt to show.
 */
function rwstripe_get_the_excerpt_end( $content, $post = null ) {
	add_filter('the_content', 'rwstripe_the_content', 15);		

	$post = get_post( $post );
	if ( get_option( 'rwstripe_show_excerpts', true ) || empty( $post->ID ) ) {
		return $content;
	}

	// Users who can edit the post still see its excerpt in the editor and the dashboard.
	if ( ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) && current_user_can( 'edit_post', $post->ID ) ) {
		return $content;
	}

	if ( ! rwstripe_current_user_has_access_to_post( $post->ID ) ) {
		return '';
	}

	return $content;
}
add_filter( 'get_the_excerpt', 'rwstripe_get_the_excerpt_end', 100, 2 );

/**
 * Restrict comments if the user does not have access to the page/post.
 *
 * @since 1.0
 *
 * @param array|bool $comments The comments to potentially filter or boolean if filtering comments_open
 * @param array $post_id|null The post ID to check for access or null if filtering comments_open
 * @return array|bool $comments The filtered comments or boolean if filtering comments_open
 */
function rwstripe_comments_filter($comments, $post_id = NULL) {
	if ( empty( $comments ) ) {
		return $comments;	// If comments are empty or closed, then we don't need to check.
	}

	// Check if the current user has access to this post.
	if ( ! rwstripe_current_user_has_access_to_post( $post_id ) ) {
		// The user does not have access to this restricted post, so we need to restrict comments.
		if ( is_array( $comments ) ) {
			return array(); // In comments_array filter.
		} else {
			return false; // In comments_open filter.
		}
	}

	// The user has access to this restricted post, so we don't need to restrict comments.
	return $comments;
}
add_filter("comments_array", "rwstripe_comments_filter", 10, 2);
add_filter("comments_open", "rwstripe_comments_filter", 10, 2);
add_filter( 'pings_open', 'rwstripe_comments_filter', 10, 2 );

/**
 * Hide the Comments block if the user does not have access to the page/post.
 *
 * Block themes render comments with the Comments block, which queries comments itself
 * instead of using comments_template(), so the comments_array filter above does not apply.
 *
 * @since 1.1.2
 *
 * @param string   $block_content The block content.
 * @param array    $parsed_block  The parsed block.
 * @param WP_Block $block         The block instance (WP 5.9+).
 * @return string The block content, or an empty string if the user does not have access.
 */
function rwstripe_render_block_core_comments( $block_content, $parsed_block, $block = null ) {
	global $current_user;

	// Get the post that the comments are for.
	$post_id = $block instanceof WP_Block && ! empty( $block->context['postId'] ) ? $block->context['postId'] : get_the_ID();
	if ( empty( $post_id ) ) {
		return $block_content;
	}

	// Check if this post is restricted.
	$restricted_product_ids = rwstripe_get_restricted_products_for_post( $post_id );
	if ( empty( $restricted_product_ids ) ) {
		return $block_content;
	}

	// Check if the current user has access to this restricted post.
	$RWStripe_Stripe = RWStripe_Stripe::get_instance();
	if ( empty( $current_user->ID ) || true !== $RWStripe_Stripe->customer_has_product( rwstripe_get_customer_id_for_user(), $restricted_product_ids ) ) {
		// The user does not have access, so hide the comments.
		return '';
	}

	return $block_content;
}
add_filter( 'render_block_core/comments', 'rwstripe_render_block_core_comments', 10, 3 );

/**
 * Check whether the current user can read the comments on a post.
 *
 * Users who can edit the post can always read its comments so that the editor keeps working.
 *
 * @since 1.1.3
 *
 * @param int $post_id The post ID.
 * @return bool
 */
function rwstripe_can_read_post_comments( $post_id ) {
	return current_user_can( 'edit_post', $post_id ) || rwstripe_current_user_has_access_to_post( $post_id );
}

/**
 * Remove comments on posts that the current user doesn't have access to.
 *
 * Users who can moderate comments, or edit the comment's post, keep every comment so that
 * comment moderation and the editor keep working.
 *
 * Only comments, pingbacks and trackbacks are removed, since plugins store their own data as
 * other comment types.
 *
 * @since 1.1.3
 *
 * @param WP_Comment[] $comments The comments to check.
 * @return WP_Comment[] The comments the current user can read.
 */
function rwstripe_remove_restricted_comments( $comments ) {
	if ( empty( $comments ) || ! is_array( $comments ) || current_user_can( 'moderate_comments' ) ) {
		return $comments;
	}

	$post_access = array();
	foreach ( $comments as $key => $comment ) {
		$post_id = (int) $comment->comment_post_ID;
		if ( empty( $post_id ) || ! in_array( $comment->comment_type, array( '', 'comment', 'pingback', 'trackback' ), true ) ) {
			continue;
		}

		if ( ! isset( $post_access[ $post_id ] ) ) {
			$post_access[ $post_id ] = rwstripe_can_read_post_comments( $post_id );
		}

		if ( ! $post_access[ $post_id ] ) {
			unset( $comments[ $key ] );
		}
	}

	return array_values( $comments );
}

/**
 * Don't return comments on restricted posts from comment queries.
 *
 * The filters above hide these comments on the post itself, but the REST API, the Latest Comments
 * block and other code use WP_Comment_Query directly.
 *
 * @since 1.1.3
 *
 * @param WP_Comment[] $comments The comments returned by the query.
 * @return WP_Comment[]
 */
function rwstripe_comments_query_filter( $comments ) {
	return rwstripe_remove_restricted_comments( $comments );
}
add_filter( 'the_comments', 'rwstripe_comments_query_filter' );

/**
 * Exclude restricted posts from REST API comment queries.
 *
 * Removing the comments after the query isn't enough for the REST API: its total count and
 * search parameters would still show whether a restricted post has comments matching a search.
 *
 * @since 1.1.3
 *
 * @param array $prepared_args Arguments for WP_Comment_Query.
 * @return array
 */
function rwstripe_rest_comment_query( $prepared_args ) {
	global $wpdb;

	$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
	if ( empty( $meta_key ) || current_user_can( 'moderate_comments' ) ) {
		return $prepared_args;
	}

	$hidden_post_ids = array();
	if ( ! empty( $prepared_args['post__in'] ) ) {
		// Only comments on the requested posts can match, so check each of those posts.
		foreach ( array_unique( array_filter( array_map( 'intval', (array) $prepared_args['post__in'] ) ) ) as $post_id ) {
			if ( ! rwstripe_can_read_post_comments( $post_id ) ) {
				$hidden_post_ids[] = $post_id;
			}
		}
	} else {
		// Get the restrictions for every post with comments that is restricted directly or by a category or tag.
		// These aren't combined with a UNION, since that fails if the two meta tables use different collations.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No WordPress API finds posts by both post meta and term meta.
		$post_restrictions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.post_id AS post_id, pm.meta_value AS product_ids
				FROM {$wpdb->postmeta} pm
				WHERE pm.meta_key = %s AND pm.meta_value NOT IN ( '', 'a:0:{}' )
				AND EXISTS( SELECT 1 FROM {$wpdb->comments} c WHERE c.comment_post_ID = pm.post_id )",
				$meta_key
			)
		);
		$term_restrictions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tr.object_id AS post_id, tm.meta_value AS product_ids
				FROM {$wpdb->termmeta} tm
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id AND tt.taxonomy IN ( 'category', 'post_tag' )
				INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
				WHERE tm.meta_key = %s AND tm.meta_value NOT IN ( '', 'a:0:{}' )
				AND EXISTS( SELECT 1 FROM {$wpdb->comments} c WHERE c.comment_post_ID = tr.object_id )",
				$meta_key
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Many posts can share the same products, so only check each set of products once.
		$has_products        = array();
		$restricted_post_ids = array();
		$unlocked_post_ids   = array();
		foreach ( array_merge( $post_restrictions, $term_restrictions ) as $restriction ) {
			$product_ids = array_filter( array_map( 'trim', (array) maybe_unserialize( $restriction->product_ids ) ) );
			if ( empty( $product_ids ) ) {
				continue;
			}

			if ( ! isset( $has_products[ $restriction->product_ids ] ) ) {
				$has_products[ $restriction->product_ids ] = rwstripe_current_user_has_product( $product_ids );
			}

			$restricted_post_ids[ (int) $restriction->post_id ] = true;
			if ( $has_products[ $restriction->product_ids ] ) {
				$unlocked_post_ids[ (int) $restriction->post_id ] = true;
			}
		}
		$hidden_post_ids = array_keys( array_diff_key( $restricted_post_ids, $unlocked_post_ids ) );

		// Users who can edit a post can read its comments.
		if ( ! empty( $hidden_post_ids ) && current_user_can( 'edit_posts' ) ) {
			_prime_post_caches( $hidden_post_ids, false, false );
			foreach ( $hidden_post_ids as $key => $post_id ) {
				if ( current_user_can( 'edit_post', $post_id ) ) {
					unset( $hidden_post_ids[ $key ] );
				}
			}
		}
	}

	if ( ! empty( $hidden_post_ids ) ) {
		$prepared_args['post__not_in'] = array_merge( empty( $prepared_args['post__not_in'] ) ? array() : (array) $prepared_args['post__not_in'], $hidden_post_ids );
	}

	return $prepared_args;
}
add_filter( 'rest_comment_query', 'rwstripe_rest_comment_query' );

/**
 * Don't include comments on restricted posts in comment feeds.
 *
 * Comment feeds query comments directly instead of using WP_Comment_Query.
 *
 * @since 1.1.3
 *
 * @param WP_Post[] $posts The posts returned by the query.
 * @param WP_Query  $query The query.
 * @return WP_Post[]
 */
function rwstripe_comment_feed_filter( $posts, $query ) {
	if ( $query->is_comment_feed() && ! empty( $query->comments ) ) {
		$query->comments      = rwstripe_remove_restricted_comments( $query->comments );
		$query->comment_count = count( $query->comments );
	}

	return $posts;
}
add_filter( 'the_posts', 'rwstripe_comment_feed_filter', 10, 2 );

/**
 * Don't return a single comment on a restricted post from the REST API.
 *
 * The comments endpoint loads a single comment directly instead of using WP_Comment_Query.
 *
 * @since 1.1.3
 *
 * @param WP_REST_Response|WP_HTTP_Response|WP_Error|mixed $response Result to send to the client.
 * @param array                                            $handler  Route handler used for the request.
 * @param WP_REST_Request                                  $request  Request used to generate the response.
 * @return mixed
 */
function rwstripe_rest_comment_filter( $response, $handler, $request ) {
	if ( ! empty( $response ) ) {
		return $response;
	}

	// Only check requests for a single comment.
	if ( empty( $handler['callback'] ) || ! is_array( $handler['callback'] ) || ! $handler['callback'][0] instanceof WP_REST_Comments_Controller || 'get_item' !== $handler['callback'][1] ) {
		return $response;
	}

	// Use the same comment ID the comments controller uses.
	$comment = get_comment( (int) $request['id'] );
	if ( empty( $comment ) || ! empty( rwstripe_remove_restricted_comments( array( $comment ) ) ) ) {
		return $response;
	}

	return new WP_Error( 'rest_cannot_read', __( 'Sorry, you are not allowed to read this comment.', 'restrict-with-stripe' ), array( 'status' => rest_authorization_required_code() ) );
}
add_filter( 'rest_request_before_callbacks', 'rwstripe_rest_comment_filter', 10, 3 );

/**
 * Add purchase option to restricted categories and tags.
 *
 * @since 1.0
 */
function rwstripe_add_term_purchase_option() {
	global $current_user;

	// Make sure we only add the purchase option once.
	static $tried_to_add_purchase_option = false;
	if ( $tried_to_add_purchase_option ) {
		return;
	}

	// Make sure we are on the archive page for a category or a tag.
	if ( ! is_category() && ! is_tag() ) {
		return;
	}

	// We are going to try to add the purchase option. We only want to do this once.
	$tried_to_add_purchase_option = true;

	// Get the meta key for restricted products.
	$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
	if ( empty( $meta_key ) ) {
		// Not connected to a Stripe account.
		return;
	}


	// Get the term ID.
	$term_id = get_queried_object_id();

	// Get restricted products for this term.
	$restricted_products = get_term_meta( $term_id, $meta_key, true );
	if ( ! is_array( $restricted_products ) || empty( $restricted_products ) ) {
		// No restrictions. No need to add the purchase option.
		return;
	}

	// Check if the current user has any of the restricted products.
	$RWStripe_Stripe = RWStripe_Stripe::get_instance();
	if ( empty( $current_user->ID ) || true !== $RWStripe_Stripe->customer_has_product( rwstripe_get_customer_id_for_user(), $restricted_products ) ) {
		// The user does not have access to any of the restricted products. Show the restriction message. ?>
		<div class="rwstripe-term-restricted">
			<?php rwstripe_restricted_content_message( $restricted_products ); ?>
		</div>
		<?php
	}
}
add_action( 'loop_start', 'rwstripe_add_term_purchase_option' );

/**
 * Check whether the current user has access to a post.
 *
 * @since 1.1.3
 *
 * @param int $post_id The post ID to check for access.
 * @return bool True if the post is not restricted or the user has one of its products.
 */
function rwstripe_current_user_has_access_to_post( $post_id ) {
	$restricted_product_ids = rwstripe_get_restricted_products_for_post( $post_id );
	return empty( $restricted_product_ids ) || rwstripe_current_user_has_product( $restricted_product_ids );
}

/**
 * Check whether the current user has any of the given products.
 *
 * A user who isn't linked to a Stripe customer yet can't have bought anything, so this doesn't create a customer.
 *
 * @since 1.1.3
 *
 * @param string[] $product_ids The product IDs to check for.
 * @return bool
 */
function rwstripe_current_user_has_product( $product_ids ) {
	$meta_key = rwstripe_get_meta_key( 'customer_id' );
	if ( empty( $meta_key ) ) {
		// Not connected to a Stripe account.
		return false;
	}

	$customer_id = get_user_meta( get_current_user_id(), $meta_key, true );
	return true === RWStripe_Stripe::get_instance()->customer_has_product( $customer_id, $product_ids );
}

/**
 * Get the restricted products for a given post ID.
 *
 * @since 1.0
 *
 * @param int $post_id The post ID to check for access.
 * @return array $restricted_product_ids The list of restricted product IDs.
 */
function rwstripe_get_restricted_products_for_post( $post_id ) {
	// Build list of products restricing this content.
	$restricted_product_ids = array();

	// Get the Stripe account-specific meta key for restricted product ids.
	$meta_key = rwstripe_get_meta_key( 'restricted_product_ids' );
	if ( empty( $meta_key ) ) {
		// We aren't connected to Stripe.
		return $restricted_product_ids;
	}

	// Consider post restrictions.
	$post_restrictions = get_post_meta( $post_id, $meta_key, true );
	if ( is_array( $post_restrictions ) ) {
		$restricted_product_ids = array_merge( $restricted_product_ids, $post_restrictions );
	}

	// Consider category restrictions.
	$post_categories = wp_get_post_categories( $post_id );
	if ( is_array( $post_categories ) ) {
		foreach ( $post_categories as $category_id ) {
			$category_restrictions = get_term_meta( $category_id, $meta_key, true );
			if ( is_array( $category_restrictions ) ) {
				$restricted_product_ids = array_merge( $restricted_product_ids, $category_restrictions );
			}
		}
	}

	// Consider tag restrictions.
	$post_tags = wp_get_post_tags( $post_id );
	if ( is_array( $post_tags ) ) {
		foreach ( $post_tags as $tag ) {
			$tag_restrictions = get_term_meta( $tag->term_id, $meta_key, true );
			if ( is_array( $tag_restrictions ) ) {
				$restricted_product_ids = array_merge( $restricted_product_ids, $tag_restrictions );
			}
		}
	}

	// Clean up product IDs and remove duplicates.
	$restricted_product_ids = array_map( 'trim', $restricted_product_ids );
	$restricted_product_ids = array_filter( $restricted_product_ids );
	$restricted_product_ids = array_unique( $restricted_product_ids );

	return $restricted_product_ids;
}

/**
 * Leave restricted posts out of the Latest Posts block when it shows full posts.
 *
 * When set to show full posts, the Latest Posts block prints each post's content without running
 * the_content filters, so rwstripe_the_content() never sees it. Wrap the block's render callback so
 * that the block's own query doesn't return posts the current user can't access.
 *
 * Wrapping the render callback covers every way the block is rendered, including the block renderer REST endpoint.
 *
 * @since TBD
 *
 * @param array  $args       Block type arguments.
 * @param string $block_type Block type name.
 * @return array
 */
function rwstripe_latest_posts_block_type_args( $args, $block_type ) {
	if ( 'core/latest-posts' !== $block_type || empty( $args['render_callback'] ) || ! is_callable( $args['render_callback'] ) ) {
		return $args;
	}

	$render_callback         = $args['render_callback'];
	$args['render_callback'] = function ( $attributes, $content = '', $block = null ) use ( $render_callback ) {
		// The editor limits the excerpt length to 100 words. Don't let a request ask for more, since the
		// excerpt length is also used for the excerpts of restricted posts.
		if ( isset( $attributes['excerptLength'] ) ) {
			$attributes['excerptLength'] = min( 100, (int) $attributes['excerptLength'] );
		}

		// Only full content needs to be restricted. Excerpts already go through get_the_excerpt().
		if ( empty( $attributes['displayPostContent'] ) || empty( $attributes['displayPostContentRadio'] ) || 'full_post' !== $attributes['displayPostContentRadio'] ) {
			return call_user_func( $render_callback, $attributes, $content, $block );
		}

		// The block's query is the first one it runs. The filter removes itself after that query.
		add_filter( 'the_posts', 'rwstripe_latest_posts_remove_restricted_posts', 10, 2 );
		try {
			return call_user_func( $render_callback, $attributes, $content, $block );
		} finally {
			remove_filter( 'the_posts', 'rwstripe_latest_posts_remove_restricted_posts', 10 );
		}
	};

	return $args;
}
add_filter( 'register_block_type_args', 'rwstripe_latest_posts_block_type_args', 10, 2 );

/**
 * Remove the posts that the current user can't access from the Latest Posts block's query.
 *
 * @since TBD
 *
 * @param WP_Post[] $posts The posts returned by the query.
 * @param WP_Query  $query The query.
 * @return WP_Post[]
 */
function rwstripe_latest_posts_remove_restricted_posts( $posts, $query ) {
	// Only filter the block's own query, not queries run while its posts are rendered.
	remove_filter( 'the_posts', 'rwstripe_latest_posts_remove_restricted_posts', 10 );

	if ( empty( $posts ) || ! is_array( $posts ) ) {
		return $posts;
	}

	foreach ( $posts as $key => $post ) {
		if ( empty( $post->ID ) ) {
			continue;
		}

		// Users who can edit the post see its content in the editor.
		if ( ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) && current_user_can( 'edit_post', $post->ID ) ) {
			continue;
		}

		if ( ! rwstripe_current_user_has_access_to_post( $post->ID ) ) {
			unset( $posts[ $key ] );
		}
	}

	return array_values( $posts );
}

/**
 * Hide the footnotes of restricted posts from users who can't access them.
 *
 * WordPress saves footnotes in the footnotes post meta. The REST API returns it and the Footnotes
 * block prints it without running the_content filters.
 *
 * @since TBD
 *
 * @param mixed  $value     The value to return. Null to get the saved value.
 * @param int    $object_id The post ID.
 * @param string $meta_key  The meta key.
 * @param bool   $single    Whether to return a single value.
 * @return mixed
 */
function rwstripe_hide_restricted_footnotes( $value, $object_id, $meta_key, $single ) {
	if ( 'footnotes' !== $meta_key ) {
		return $value;
	}

	// Users who can edit the post need its footnotes in the editor.
	if ( current_user_can( 'edit_post', $object_id ) || rwstripe_current_user_has_access_to_post( $object_id ) ) {
		return $value;
	}

	return $single ? '' : array();
}
add_filter( 'get_post_metadata', 'rwstripe_hide_restricted_footnotes', 10, 4 );
