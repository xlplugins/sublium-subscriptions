<?php

namespace Sublium_WCS\Includes\Controller;

use Sublium_WCS\Includes\Abstracts\Mail;
use Sublium_WCS\Includes\Controller\Editor\Block;
use Sublium_WCS\Includes\Controller\Subscriptions\Subscription;
use Sublium_WCS\Includes\Helpers\Data;
use Sublium_WCS\Includes\Traits\Instance;
use Sublium_WCS\Includes\Helpers\Subscription as SubscriptionHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Email {
	use Instance;

	/**
	 * Email class directory
	 *
	 * @var string
	 */
	private static $email_dir = SUBLIUM_WCS_WC_DIR . '/includes/emails/';

	/**
	 * Available mails
	 *
	 * @var array
	 */
	private static $available_mails = array();

	/**
	 * Get all email classes from dir and load all mails and register to available mails
	 *
	 * @param bool $setData
	 *
	 * @return void
	 */
	public static function load_all_available_mails( $setData = false ) {
		$files = glob( self::$email_dir . '*.php' );

		foreach ( $files as $file ) {
			$filename   = basename( $file );
			$filename   = str_replace( '.php', '', $filename );
			$class_name = 'Sublium_WCS\Includes\Emails\\' . ucfirst( $filename );
			if ( ! class_exists( $class_name ) ) {
				require_once $file;
			}

			if ( class_exists( $class_name ) ) {
				$template_data = get_option( "sublium_wcs_email_template_$filename", array() );

				if ( isset( $template_data['template'] ) ) {
					unset( $template_data['template'] );
				}
				$extra_props = array();
				if ( empty( $template_data ) && $setData ) {
					$extra_props['status'] = 'enabled';
				}
				$mail = new $class_name( array_merge( $template_data, $extra_props ) );

				if ( $mail instanceof Mail ) {
					$data                                   = $mail->get_api_data();
					self::$available_mails[ $data['slug'] ] = $data;
					if ( empty( $template_data ) && $setData ) {
						// Save default template if not exists.
						$template_data = $mail->get_mail_plain_data();
						$mail->set_mail_data( $template_data );
						$mail->update_status( 'enabled' );
					}
				}
			}
		}
	}

	/**
	 * Load mail by slug
	 *
	 * @param $slug string
	 *
	 * @return bool|Mail
	 */
	protected static function load_mail_by_slug( $slug = '' ) {
		if ( empty( $slug ) ) {
			return false;
		}

		$class_name = 'Sublium_WCS\Includes\Emails\\' . ucfirst( $slug );

		if ( ! class_exists( $class_name ) ) {
			return false;
		}

		$template_data = get_option( "sublium_wcs_email_template_$slug", array() );

		$mail = new $class_name( $template_data );

		if ( ! $mail instanceof Mail ) {
			return false;
		}

		if ( empty( $template_data ) ) {
			$template_data           = $mail->get_mail_plain_data();
			$template_data['status'] = 'enabled';
			$result                  = update_option( "sublium_wcs_email_template_$slug", $template_data );
			if ( $result ) {
				$mail->set_mail_data( $template_data );
			}
		}

		return $mail;
	}

	/**
	 * Get all available mails
	 *
	 * @return array
	 */
	public static function get_available_mails() {
		return self::$available_mails;
	}

	/**
	 * Get mail by slug
	 *
	 * @param $slug string
	 *
	 * @return bool|Mail
	 */
	public function get_mail_by_slug( $slug = '' ) {
		if ( empty( $slug ) ) {
			return false;
		}

		$mail = self::load_mail_by_slug( $slug );

		return ( $mail instanceof Mail ) ? $mail : false;
	}

	/**
	 * Send email
	 *
	 * @param $slug string
	 * @param $template_data
	 *
	 * @return bool
	 */

	/** send email */
	public function send_email( $args, $template_data = array() ) {
		if ( empty( $args ) || ( empty( $args['body'] ) && empty( $args['template'] ) ) ) {
			return false;
		}
		$type          = $args['type'] ?? '1';
		$is_preview    = ! empty( $args['merge_tag_data'] ) && isset( $args['merge_tag_data']['is_preview'] ) ? true : false;
		$template_info = array();
		if ( ! empty( $template_data ) ) {
			if ( isset( $template_data['slug'] ) ) {
				$template_info['slug'] = $template_data['slug'];
			}
			if ( isset( $template_data['name'] ) ) {
				$template_info['name'] = $template_data['name'];
			}
		}

		$res                   = false;
		$emails                = explode( ',', $args['email'] );
		$global_email_settings = Data::get_settings();
		foreach ( $emails as $email ) {
			if ( ! is_email( $email ) ) {
				continue;
			}

			/** Email Data */
			$mail_data = $this->get_mail_body( $args, $type, $args['merge_tag_data'] ?? array() );

			if ( empty( $mail_data ) ) {
				continue;
			}

			$subject = $mail_data['subject'] ?? '';
			$body    = $mail_data['body'] ?? '';
			/** Email Headers */
			$from_name      = $global_email_settings['bwfan_email_from_name'] ?? '';
			$from_email     = $global_email_settings['bwfan_email_from'] ?? '';
			$reply_to_email = $global_email_settings['bwfan_email_reply_to'] ?? '';

			$from_name      = isset( $args['data']['from_name'] ) && ! empty( $args['data']['from_name'] ) ? $args['data']['from_name'] : $from_name;
			$from_email     = isset( $args['data']['from_email'] ) && ! empty( $args['data']['from_email'] ) ? $args['data']['from_email'] : $from_email;
			$reply_to_email = isset( $args['data']['reply_to_email'] ) && ! empty( $args['data']['reply_to_email'] ) ? $args['data']['reply_to_email'] : $reply_to_email;

			$override_data = array(
				'from_name'      => $from_name,
				'from_email'     => $from_email,
				'reply_to_email' => $reply_to_email,
			);
			do_action( 'sublium_wcs_before_send_email', $override_data, $body );

			/** Setup Headers */
			$header   = array();
			$header[] = 'MIME-Version: 1.0';
			if ( ! empty( $from_email ) && ! empty( $from_name ) ) {
				$header[] = 'From: ' . $from_name . ' <' . $from_email . '>';
			}
			if ( ! empty( $reply_to_email ) ) {
				$header[] = 'Reply-To: ' . $reply_to_email;
			}
			$header[] = 'Content-type:text/html;charset=UTF-8';

			/** Removed wp mail filters */
			self::remove_mail_hooks_before_send();

			$res = wp_mail( $email, $subject, $body, $header ); //phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.wp_mail_wp_mail
		}

		$formatted_data = $this->format_merge_tag_data( $args['merge_tag_data'] ?? array() );

		if ( ! $is_preview && ! empty( $formatted_data['subscription_id'] ) ) {
			SubscriptionHelper::create_activity(
				$formatted_data['subscription_id'],
				array(
					'action'      => SubscriptionHelper::ACTIVITY_ACTION['COMPLETED'],
					'status'      => $res ? 1 : 2,
					'data'        => array_merge(
						array(
							'email'   => $emails,
							'subject' => $subject,
						),
						$template_info
					),
					'object_type' => SubscriptionHelper::ACTIVITY_OBJECT_TYPE['EMAIL_SENT'],
					'user_type'   => SubscriptionHelper::ACTIVITY_USER_TYPES['SYSTEM'],
				),
				$res ? __( 'Email sent successfully', 'sublium-subscriptions-for-woocommerce' ) : __( 'Email failed to send', 'sublium-subscriptions-for-woocommerce' )
			);
		}

		return $res;
	}

	/**
	 * Get mail body
	 *
	 * @param $args
	 * @param $type
	 * @param array $merge_tag_data
	 *
	 * @return array|bool
	 */
	public function get_mail_body( $args, $type, $merge_tag_data = array() ) {
		// to before mail send hooks to apply
		self::before_send_mail( $type );

		MergeTags::load_merge_tags();
		// Set merge tag data
		MergeTags::set_merge_tag_data( $merge_tag_data );

		$subject = MergeTags::decode_merge_tags( $args['subject'] ?? '' );

		$body = ! empty( $args['template'] ) ? $args['template'] : '';

		if ( empty( $body ) && ! empty( $args['body'] ) ) {
			$body = $args['body'];
		}

		if ( empty( $body ) ) {
			return false;
		}

		/** Email Body */
		$body = self::correct_shortcode_string( $body, $type );
		$body = MergeTags::decode_merge_tags( $body );
		$body = self::correct_protocol_url( $body );

		/** Getting the template type in id */
		switch ( (int) ( $type ) ) {
			case 2:
				$body = $this->get_block_content( $body );
				break;
			default:
				$body = $this->get_rich_text_content( $body );
				break;
		}

		/** Add Utm parameters */
		$body = self::add_test_utm_params( $body, $args );

		/** Email Pre-header */
		$pre_header = isset( $args['data'] ) && ! empty( $args['data']['preheader'] ) ? $args['data']['preheader'] : '';
		$body       = ! empty( $pre_header ) ? self::append_preheader_to_email_body( $body, $pre_header, '' ) : $body;

		return array(
			'subject' => $subject,
			'body'    => $body,
		);
	}

	/**
	 * Get rich text content
	 *
	 * @param $content
	 *
	 * @return mixed
	 */
	public function get_rich_text_content( $content ) {
		return self::emogrifier_parsed_output( '', $content, true );
	}

	/**
	 * Get block content
	 *
	 * @param $content
	 *
	 * @return mixed
	 */
	public function get_block_content( $content ) {
		Block::load_blocks();
		$content    = MergeTags::decode_merge_tags( $content );
		$email_body = do_shortcode( $content );
		$global_val = Block::get_global_css_variables();
		if ( ! empty( $global_val ) ) {
			$global_val_k = array_keys( $global_val );
			$global_val_v = array_values( $global_val );
			$email_body   = str_replace( $global_val_k, $global_val_v, $email_body );
		}

		return $this->emogrifier_parsed_output( '', $email_body );
	}


	/**
	 * Correct protocol URL
	 *
	 * @param $body
	 *
	 * @return string
	 */
	public static function correct_protocol_url( $string ) {
		$string = trim( $string );
		$string = str_replace( 'http://https://', 'https://', $string );
		$string = str_replace( 'https://http://', 'http://', $string );
		$string = str_replace( 'https://https://', 'https://', $string );
		$string = str_replace( 'http://http://', 'http://', $string );

		return $string;
	}

	/**
	 * Correct shortcode string for block editor
	 *
	 * @param $body
	 * @param $type
	 *
	 * @return array|mixed|string|string[]
	 */
	public static function correct_shortcode_string( $body, $type ) {
		if ( ( $type !== 'block' && $type !== 2 ) || strpos( $body, 'bwfan_email_block_visibility' ) === false ) {
			return $body;
		}
		$body = str_replace( array( '<bwfan_email_block_visibility', 'data-bwf-visibility="true">' ), array( '[sublium_email_block_visibility', ']' ), $body );

		Block::add_block_visibility_shortcode();

		return str_replace( '</bwfan_email_block_visibility>', '[/sublium_email_block_visibility]', $body );
	}

	/**
	 * Add UTM parameters in test email
	 *
	 * @param $body
	 * @param $args
	 *
	 * @return array|mixed|string|string[]|null
	 */
	public static function add_test_utm_params( $body, $args, $mode = 'email' ) {

		/** Add flag to append UTM Params */
		$enabled = isset( $args['utmEnabled'] ) ? $args['utmEnabled'] : 0;

		/** Check for UTM parameters */
		if ( ! isset( $enabled ) || 1 !== absint( $enabled ) ) {
			return $body;
		}

		$utm_data = array();

		/** Normalise Data */
		if ( isset( $args['utmDetails']['content'] ) ) {
			$utm_data['utm_content'] = self::get_prepared_utm( $args['utmDetails']['content'] );
		}

		if ( isset( $args['utmDetails']['medium'] ) ) {
			$utm_data['utm_medium'] = self::get_prepared_utm( $args['utmDetails']['medium'] );
		}

		if ( isset( $args['utmDetails']['name'] ) ) {
			$utm_data['utm_name'] = self::get_prepared_utm( $args['utmDetails']['name'] );
		}

		if ( isset( $args['utmDetails']['source'] ) ) {
			$utm_data['utm_source'] = self::get_prepared_utm( $args['utmDetails']['source'] );
		}

		if ( isset( $args['utmDetails']['term'] ) ) {
			$utm_data['utm_term'] = self::get_prepared_utm( $args['utmDetails']['term'] );
		}

		if ( empty( $utm_data ) ) {
			return $body;
		}

		$utm_parameters = apply_filters( 'sublium_wcs_utm_parameters', $utm_data, $args );
		$regex_pattern  = self::get_regex_pattern( 'email' !== $mode ? 3 : 1 );

		$data = preg_replace_callback(
			$regex_pattern,
			function ( $matches ) use ( $mode, $utm_parameters ) {
				/** According to Href (1) regex, URL is at 1 index. And for Link (3) Regex, 0 index. */
				$url = 'email' !== $mode ? $matches[0] : $matches[1];
				/** Check url needs to exclude from click track */
				if ( self::is_exclude_url( $url ) || empty( $url ) ) {
					return $matches[0];
				}
				$url = self::append_tracking_click_utm_parameters( $url, $utm_parameters );

				/** In case of Href regex, replace old URL with new one in 'HREF' string, otherwise return */
				return 'email' !== $mode ? $url : str_replace( $matches[1], $url, $matches[0] );
			},
			$body
		);

		return $data;
	}

	/**
	 * Remove space and replace with '+' from string
	 *
	 * @param $utm
	 *
	 * @return array|string|string[]
	 */
	public static function get_prepared_utm( $utm ) {
		return str_replace( ' ', '+', trim( $utm ) );
	}

	/**
	 * Return regex pattern
	 *
	 * @param int $type
	 *
	 * @return string
	 */
	public static function get_regex_pattern( $type = 1 ) {
		$type = (int) $type;

		switch ( $type ) {
			case 1:
				/**
				 * [0] => href='https://google.com/?abcd=ss&utm_content=source'
				 * [1] => https://google.com/?abcd=ss&utm_content=source
				 */ return '/href=["\']?([^"\'>]+)["\']?/';
			case 2:
				/**
				 * [0] => <a href='https://...' class='any'>
				 */ return '/<a[^>]+href=[^>]+>/i';
			case 3:
				/**
				 * [0] => https://...
				 */ return '#\bhttps?://[^,\s()<>]+(?:\([\w\d]+\)|([^,[:punct:]\s]|/))#';
			default:
				return '';
		}
	}

	/**
	 * If url exists in excluded urls
	 *
	 * @param $url
	 *
	 * @return bool
	 */
	public static function is_exclude_url( $url ) {
		if ( empty( $url ) ) {
			return false;
		}

		$excluded_urls = array(
			'fonts.googleapis.com',
			'mailto:',
			'tel:',
			'whatsapp:',
			'wa.me:',
			'//wa.me',
			't.me',
			'm.me',
			'x.com',
			'twitter.com',
			'linkedin.com',
			'instagram.com',
			'pinterest.com',
			'youtube.com',
			'snapchat.com',
			'reddit.com',
			'tripadvisor.com',
			'meetup.com',
			'producthunt.com',
			'tinder.com',
			'tumblr.com',
			'music.apple.com',
			'open.spotify.com',
			'soundcloud.com',
			'yelp.com',
			'medium.com',
			'skype.com',
			'flickr.com',
			'github.com',
			'discord.gg',
			'tiktok.com',
		);
		$excluded_urls = apply_filters( 'sublium_wcs_exclude_click_track_urls', $excluded_urls );

		foreach ( $excluded_urls as $excluded_url ) {
			if ( $url === $excluded_url || false !== strpos( $url, $excluded_url ) ) {
				return true;
			}
		}

		return false;
	}

	public static function append_tracking_click_utm_parameters( $string, $utm_parameters = array() ) {
		if ( empty( $string ) ) {
			return '';
		}

		/** Check url needs to exclude */
		if ( self::is_exclude_url( $string ) ) {
			return $string;
		}

		return add_query_arg( $utm_parameters, $string );
	}

	public static function remove_mail_hooks_before_send() {
		remove_all_filters( 'wp_mail_from_name' );
		remove_all_filters( 'wp_mail_content_type' );
		remove_all_filters( 'wp_mail_charset' );
	}

	public static function before_send_mail( $type ) {
		if ( (int) ( $type ) === 2 ) {
			Block::load_blocks();
		}
	}

	/**
	 * Append pre header in email body
	 *
	 * @param $body
	 * @param $pre_header
	 *
	 * @return string|string[]|null
	 */
	public static function append_preheader_to_email_body( $body, $pre_header ) {

		if ( empty( $pre_header ) ) {
			return $body;
		}
		$pre_header = MergeTags::decode_merge_tags( $pre_header );
		$pre_header = str_replace( '$', '\$', $pre_header );
		$pre_header = '<div class="preheader" style="display:none;font-size:1px;color:#ffffff;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">' . $pre_header . '</div>';

		/** it will add the space after the pre-header to not show the email body content */
		if ( ! empty( $pre_header ) ) {
			$pre_header .= '<div style="display: none; max-height: 0; overflow: hidden;">' . str_repeat( '&#847;&zwnj;&nbsp;', apply_filters( 'sublium_wcs_email_pre_header_space', 70 ) ) . '</div>'; // Adding 70 instances to create enough hidden space
		}

		$appended_body = $pre_header . ' ' . $body;
		if ( strpos( $body, '</body>' ) ) {
			$pattern       = '/<body(.*?)>(.*?)<\/body>/is';
			$replacement   = '<body$1>' . $pre_header . '$2</body>';
			$appended_body = preg_replace( $pattern, $replacement, $body );
		}

		return $appended_body;
	}

	public static function emogrifier_parsed_output( $css = '', $email_body = '', $return_dom = false ) {
		if ( empty( $email_body ) || empty( $css ) ) {
			return $email_body;
		}

		$emogrifier_class = '\\Sublium_Pelago\\Emogrifier';
		if ( ! class_exists( $emogrifier_class ) ) {
			include_once SUBLIUM_WCS_WC_DIR . '/libraries/class-emogrifier.php';
		}
		try {
			/** @var \Sublium_Pelago\Emogrifier $emogrifier */
			$emogrifier = new $emogrifier_class( $email_body, $css );
			if ( $return_dom ) {
				$email_body = $emogrifier->emogrify();
			} else {
				$email_body = $emogrifier->emogrifyBodyContent();
			}
		} catch ( \Exception $e ) {
		}

		return $email_body;
	}

	/**
	 * Process send mail notification
	 *
	 * @param $slug
	 * @param $data
	 *
	 * @return void
	 */
	public function process_send_notification( $slugs = array(), $data = array() ) {
		if ( empty( $slugs ) || empty( $data ) ) {
			return;
		}

		$mergetag_data = $this->format_merge_tag_data( $data );

		foreach ( $slugs as $slug ) {
			$mail = $this->get_mail_by_slug( $slug );
			if ( ! $mail instanceof Mail || ! $mail->is_enabled() ) {
				continue;
			}

			$api_data      = $mail->get_api_data();
			$template_data = $api_data['template_data'] ?? array();
			if ( empty( $template_data ) ) {
				continue;
			}

			$recipients = $mail->get_recipients( $mergetag_data );

			if ( empty( $recipients ) ) {
				continue;
			}

			$this->send_email(
				array_merge(
					$template_data,
					array(
						'merge_tag_data' => $mergetag_data,
						'email'          => $recipients,
					)
				),
				$api_data
			);
		}
	}

	/**
	 * Format merge tag data
	 *
	 * @param array $data
	 *
	 * @return array
	 */
	public function format_merge_tag_data( $data = array() ) {
		if ( empty( $data ) ) {
			return array();
		}
		$merge_tag_data = array();

		if ( ! empty( $data['subscription'] ) ) {
			$subscription_id = 0;
			if ( $data['subscription'] instanceof Subscription ) {
				$merge_tag_data['subscription'] = $data['subscription'];
				$subscription_id                = $data['subscription']->get_id();
			} elseif ( (int) ( $data['subscription'] ) ) {
				$merge_tag_data['subscription'] = sublium_get_subscription( $data['subscription'] );
				$subscription_id                = (int) ( $data['subscription'] );
			}
			$merge_tag_data['subscription_id'] = $subscription_id;
		}
		if ( ! empty( $data['order'] ) ) {
			$order_id = 0;
			if ( $data['order'] instanceof \WC_Order ) {
				$merge_tag_data['order'] = $data['order'];
				$order_id                = $data['order']->get_id();
			} elseif ( (int) ( $data['order'] ) ) {
				$merge_tag_data['order'] = wc_get_order( $data['order'] );
				$order_id                = (int) ( $data['order'] );
			}
			$merge_tag_data['order_id'] = $order_id;

		}

		return array_merge( $data, $merge_tag_data );
	}
}
