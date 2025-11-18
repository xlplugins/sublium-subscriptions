<?php

namespace Sublium_WCS\Includes\API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Sublium_WCS\Includes\Abstracts\API;
use Sublium_WCS\Includes\Controller\MergeTags;
use WP_REST_Server;

class MergeTag extends API {
	/**
	 * MergeTags constructor.
	 */
	public function __construct() {
		$this->base = 'merge-tags';
		parent::register_routes( array( 'list' ) );
	}

	/**
	 * Get merge tags endpoint
	 *
	 * @param $request
	 *
	 * @return mixed
	 */
	public function get_items( $request ) {
		MergeTags::load_merge_tags(); // Load all merge tags first

		$merge_tags = MergeTags::get_instance()->get_localize_tags_with_group();

		if ( empty( $merge_tags ) ) {
			return $this->success_response( $merge_tags, __( 'No merge tags found', 'sublium-subscriptions-for-woocommerce' ) );
		}

		// Sort tags within each group
		foreach ( $merge_tags as &$tags ) {
			usort(
				$tags,
				function ( $a, $b ) {
					return $a['priority'] <=> $b['priority'];
				}
			);
		}

		return $this->success_response( $merge_tags, __( 'Merge Tags Fetched Successfully', 'sublium-subscriptions-for-woocommerce' ) );
	}
}
