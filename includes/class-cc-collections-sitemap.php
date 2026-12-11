<?php
/**
 * CC Collections Sitemap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CC_Collections_Sitemap extends WP_Sitemaps_Provider {
	public function __construct() {
		$this->name        = 'comiccollections';
		$this->object_type = 'comic-collection';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		$size  = wp_sitemaps_get_max_urls( $this->object_type );
		$terms = cc_public_terms(
			'cc_collection',
			array(
				'number'  => $size,
				'offset'  => max( 0, ( $page_num - 1 ) * $size ),
				'orderby' => 'term_id',
			)
		);
		return array_map(
			function ( $term ) {
				return array( 'loc' => cc_collection_url( $term ) );
			},
			$terms
		);
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		$count = (int) cc_public_terms( 'cc_collection', array( 'fields' => 'count' ) );
		return (int) ceil( $count / wp_sitemaps_get_max_urls( $this->object_type ) );
	}
}
