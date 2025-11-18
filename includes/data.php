<?php

namespace Sublium_WCS\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

abstract class Data {
	protected static $sublium_subscriptions = array();

	static function sublium_get_subscription( $subscription_id ) {

		if ( ! isset( self::$sublium_subscriptions ) ) {
			self::$sublium_subscriptions = array();
		}
		if ( isset( self::$sublium_subscriptions[ $subscription_id ] ) ) {
			return self::$sublium_subscriptions[ $subscription_id ];
		}

		self::$sublium_subscriptions[ $subscription_id ] = new \Sublium_WCS\Includes\Controller\Subscriptions\Subscription( $subscription_id );

		return self::$sublium_subscriptions[ $subscription_id ];
	}

	static function update_sublium_subscription( $subscription_id, $instance ) {
		if ( isset( self::$sublium_subscriptions[ $subscription_id ] ) ) {
			self::$sublium_subscriptions[ $subscription_id ] = $instance;
		}
	}
}
