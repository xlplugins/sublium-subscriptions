<?php

namespace Sublium_WCS\Includes\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Dates {
	/**
	 * Convert system date to UTC date.
	 *
	 * @param string $system_date The system date to convert.
	 * @param string $format The format of the input and output date. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string | \DateTime .
	 */
	public static function system_to_utc( $system_date, $format = 'Y-m-d H:i:s', $return = '' ) {
		$system_timezone = wp_timezone();
		$utc_timezone    = new \DateTimeZone( 'UTC' );

		$date = \DateTime::createFromFormat( $format, $system_date, $system_timezone );
		if ( ! $date ) {
			return false; // Invalid date format
		}

		$date->setTimezone( $utc_timezone );

		if ( $return === 'object' ) {
			return $date;
		}

		return $date->format( $format );
	}

	/**
	 * Convert UTC date to system date.
	 *
	 * @param string $utc_date The UTC date to convert.
	 * @param string $format The format of the input and output date. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string The converted system date.
	 */
	public static function utc_to_system( $utc_date, $format = 'Y-m-d H:i:s' ) {
		$utc_timezone    = new \DateTimeZone( 'UTC' );
		$system_timezone = wp_timezone();

		$date = \DateTime::createFromFormat( $format, $utc_date, $utc_timezone );
		if ( ! $date ) {
			return false; // Invalid date format
		}

		$date->setTimezone( $system_timezone );

		return $date->format( $format );
	}

	/**
	 * Calculate the next payment date for a subscription in UTC.
	 *
	 * @param int    $billing_frequency The frequency of billing.
	 * @param string $billing_interval The billing period (day, week, month, year).
	 * @param int    $trial_days The number of trial days (0 if no trial).
	 * @param string $from_date The starting date in UTC. If empty, uses the current UTC date.
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string The next payment date in UTC in the specified format.
	 */
	public static function get_next_payment_date_utc( $billing_frequency, $billing_interval, $trial_days = 0, $from_date = '', $format = 'Y-m-d H:i:s' ) {
		return self::get_next_payment_date( $billing_frequency, $billing_interval, $trial_days, $from_date, $format, true );
	}

	/**
	 * Calculate the next payment date for a subscription.
	 *
	 * @param int    $billing_frequency The frequency of billing.
	 * @param string $billing_interval The billing period (day, week, month, year).
	 * @param int    $trial_days The number of trial days (0 if no trial).
	 * @param string $from_date The starting date. If empty, uses the current date.
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 * @param bool   $is_utc Whether to use UTC for calculations. Default is false.
	 *
	 * @return string The next payment date in the specified format.
	 */
	public static function get_next_payment_date( $billing_frequency, $billing_interval, $trial_days = 0, $from_date = '', $format = 'Y-m-d H:i:s', $is_utc = false ) {
		if ( empty( $from_date ) ) {
			$from_date = $is_utc ? self::get_current_utc_date( $format ) : self::get_current_system_date( $format );
		}

		if ( $trial_days > 0 ) {
			return self::modify_date( "+{$trial_days} days", $from_date, $format, $is_utc );
		}

		$duration = self::calculate_duration( $billing_frequency, $billing_interval );

		return self::modify_date( $duration, $from_date, $format, $is_utc );
	}

	/**
	 * Get the current UTC date and time.
	 *
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string The formatted current UTC date and time.
	 */
	public static function get_current_utc_date( $format = 'Y-m-d H:i:s' ) {
		$current_datetime = new \DateTime( 'now', new \DateTimeZone( 'UTC' ) );

		return $current_datetime->format( $format );
	}

	/**
	 * Get the  UTC date and time as a DateTime object.
	 *
	 * @return string formatted UTC date and time.
	 */
	public static function get_utc_date( $date, $format = 'Y-m-d H:i:s' ) {
		$current_datetime = new \DateTime( $date, new \DateTimeZone( 'UTC' ) );

		return $current_datetime->format( $format );
	}


	/**
	 * Get the current system (WordPress) date and time.
	 *
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string The formatted current system date and time.
	 */
	public static function get_current_system_date( $format = 'Y-m-d H:i:s' ) {
		return current_time( $format );
	}

	public static function get_current_system_obj() {
		return new \DateTime( 'now', wp_timezone() );
	}

	public static function get_utc_date_from_store( $date, $format = 'Y-m-d H:i:s' ) {
		// Convert to UTC format
		$date = new \DateTime( $date, wp_timezone() );
		$date->setTimezone( new \DateTimeZone( 'UTC' ) );

		return $date->format( $format );
	}

	/**
	 * Convert Date to Object.
	 *
	 * @param $date
	 *
	 * @return \DateTime
	 * @throws \DateMalformedStringException
	 */
	public static function convert_to_date_obj( $date ) {
		return new \DateTime( $date );
	}


	/**
	 * Add or subtract a duration from a given date or the current date.
	 *
	 * @param string      $duration The duration to add or subtract (e.g., '+1 day', '-2 weeks', '+1 month').
	 * @param string|null $date The starting date. If null, uses the current date.
	 * @param string      $format The format of the input and output date. Default is 'Y-m-d H:i:s'.
	 * @param bool        $is_utc Whether the input/output date should be in UTC. Default is false.
	 *
	 * @return string The resulting date after adding or subtracting the duration.
	 * @throws \RuntimeException If the modification fails due to an unexpected issue.
	 *
	 * @throws \InvalidArgumentException If the duration is invalid or the date format is incorrect.
	 */
	public static function modify_date( $duration, $date = null, $format = 'Y-m-d H:i:s', $is_utc = false ) {

		// Validate the duration
		if ( empty( $duration ) || ! is_string( $duration ) ) {
			throw new \InvalidArgumentException( 'Invalid duration provided: ' . ( is_string( $duration ) ? $duration : gettype( $duration ) ) );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$timezone = $is_utc ? new \DateTimeZone( 'UTC' ) : wp_timezone();
		try {
			if ( $date === null ) {
				// Use current date if no date is provided
				$datetime = new \DateTime( 'now', $timezone );
			} else {
				$datetime = \DateTime::createFromFormat( $format, $date, $timezone );
				if ( ! $datetime ) {
					throw new \InvalidArgumentException( "Invalid date format or value: '{$date}' for format '{$format}'" );
				}
			}
			// Attempt to modify the date
			$datetime->modify( $duration );

			// Return the formatted date
			return $datetime->format( $format );
		} catch ( \Exception $e ) {
			// Re-throw any caught exceptions as a RuntimeException
			throw new \RuntimeException( 'Error in modify_date: ' . $e->getMessage(), 0, $e );// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}


	/**
	 * Calculate the duration string for date modification.
	 *
	 * @param int    $value The numeric value of the duration.
	 * @param string $period The period (day, week, month, year).
	 * @param int    $length A multiplier for the duration.
	 *
	 * @return string The formatted duration string.
	 */
	private static function calculate_duration( $value, $period, $length = 1 ) {
		// Ensure $value and $length are integers.
		$value  = (int) $value;
		$length = (int) $length;

		// Remove trailing 's' from the period if present.
		$period = rtrim( $period, 's' );

		// Ensure the period is a valid string (optional, can throw an error or return a default).
		$valid_periods = array( 'day', 'week', 'month', 'year' );
		if ( ! in_array( $period, $valid_periods, true ) ) {
			// Handle invalid period (optional, can throw an error or return a default).
			return '';
		}

		// Calculate the total duration.
		$duration = $value * $length;

		// Return the formatted duration string with optional pluralization.
		return '+' . $duration . ' ' . $period . ( $value > 1 ? 's' : '' );
	}


	/**
	 * Calculate the end date for a subscription in UTC.
	 *
	 * @param int    $billing_length The total number of billing cycles.
	 * @param int    $billing_frequency The frequency of billing.
	 * @param string $billing_interval The billing period (day, week, month, year).
	 * @param int    $trial_days The number of trial days (0 if no trial).
	 * @param string $from_date The starting date in UTC. If empty, uses the current UTC date.
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 *
	 * @return string The end date in UTC in the specified format, or an empty string for ongoing subscriptions.
	 */
	public static function get_end_date_utc( $billing_length, $billing_frequency, $billing_interval, $trial_days = 0, $from_date = '', $format = 'Y-m-d H:i:s' ) {
		return self::get_end_date( $billing_length, $billing_frequency, $billing_interval, $trial_days, $from_date, $format, true );
	}

	/**
	 * Calculate the end date for a subscription.
	 *
	 * @param int    $billing_length The total number of billing cycles.
	 * @param int    $billing_frequency The frequency of billing.
	 * @param string $billing_interval The billing interval (day, week, month, year).
	 * @param int    $trial_days The number of trial days (0 if no trial).
	 * @param string $from_date The starting date. If empty, uses the current date.
	 * @param string $format The desired date format. Default is 'Y-m-d H:i:s'.
	 * @param bool   $is_utc Whether to use UTC for calculations. Default is false.
	 *
	 * @return string The end date in the specified format, or an empty string for ongoing subscriptions.
	 */
	public static function get_end_date( $billing_length, $billing_frequency, $billing_interval, $trial_days = 0, $from_date = '', $format = 'Y-m-d H:i:s', $is_utc = false ) {
		if ( empty( $billing_length ) ) {
			return ''; // Ongoing subscription
		}
		if ( empty( $from_date ) ) {
			$from_date = $is_utc ? self::get_current_utc_date( $format ) : self::get_current_system_date( $format );
		}

		$duration = self::calculate_duration( $billing_frequency, $billing_interval, $billing_length );
		$end_date = self::modify_date( $duration, $from_date, $format, $is_utc );

		if ( $trial_days > 0 ) {
			$end_date = self::modify_date( "+{$trial_days} days", $end_date, $format, $is_utc );
		}

		return $end_date;
	}

	/**
	 * Get a human-readable, localized date from a timestamp.
	 *
	 * @param int|string $timestamp The timestamp to convert. If empty, uses the current time.
	 *
	 * @return string The formatted date string, or an empty string if the timestamp is null.
	 */
	public static function get_human_date( $timestamp = '' ) {
		if ( is_null( $timestamp ) ) {
			return '';
		}

		if ( empty( $timestamp ) ) {
			$timestamp = time();
		}

		return date_i18n( self::get_date_format(), $timestamp );
	}

	/**
	 * Get the date format used for human-readable dates.
	 *
	 * @return string The date format string.
	 */
	public static function get_date_format() {
		// You can customize this format or pull it from WordPress settings
		return get_option( 'date_format', 'F j, Y' );
	}

	public static function get_date_to_display_only( $date_string ) {
		return date_i18n( wc_date_format(), self::date_to_time( $date_string ) );
	}

	public static function get_date_to_display( $date_string, $gmt = false, $date_only = false ) {
		$timestamp_gmt = self::date_to_time( $date_string );

		if ( $timestamp_gmt > 0 ) {
			if ( $date_only ) {
				return date_i18n( wc_date_format(), $timestamp_gmt );
			}

			$current_gmt = current_time( 'timestamp', $gmt );
			$time_diff   = $timestamp_gmt - $current_gmt;

			if ( $time_diff > 0 && $time_diff < WEEK_IN_SECONDS ) {
				// Future date within a week
				// translators: %s is the human time diff.
				$date_to_display = sprintf( __( 'In %s', 'sublium-subscriptions-for-woocommerce' ), human_time_diff( $current_gmt, $timestamp_gmt ) );
			} elseif ( $time_diff < 0 && absint( $time_diff ) < WEEK_IN_SECONDS ) {
				// Past date within a week
				// translators: %s is the human time diff.
				$date_to_display = sprintf( __( '%s ago', 'sublium-subscriptions-for-woocommerce' ), human_time_diff( $current_gmt, $timestamp_gmt ) );
			} else {
				// Date more than a week in the past or future
				$date_to_display = date_i18n( wc_date_format() . ' ' . wc_time_format(), $timestamp_gmt );
			}

			return $date_to_display;
		}

		return $date_string;
	}

	/**
	 * Convert a date string to a timestamp.
	 *
	 * @param string $date_string The date string to convert.
	 *
	 * @return int The timestamp representation of the date string.
	 */
	public static function date_to_time( $date_string ) {
		// Implement the logic of bwf_date_to_time() here
		// For now, we'll use strtotime() as a placeholder
		return strtotime( $date_string );
	}

	public static function get_billing_interval_string( $interval ) {

		$periods = array( 'day', 'week', 'month', 'year' );

		return $periods[ $interval - 1 ] ?? 'day';
	}

	public static function convertDaysToDateIntervalFormat( $days ) {
		// Convert days to hours (multiply by 24)
		$totalHours = $days * 24;

		// Get the whole hours
		$hours = floor( $totalHours );

		// Get the remaining minutes (decimal part of hours * 60)
		$minutes = floor( ( $totalHours - $hours ) * 60 );

		return sprintf( 'PT%dH%dM', $hours, $minutes );
	}

	public static function get_date_object() {
		new \DateTime();
	}

	/**
	 * Check if a date is in the future
	 *
	 * @param string  $date The date to check.
	 * @param boolean $is_utc Whether to use UTC for calculations. Default is false.
	 * @return boolean
	 */
	public static function is_future_date( $date, $is_utc = false ) {
		$timezone     = $is_utc ? new \DateTimeZone( 'UTC' ) : wp_timezone();
		$date         = new \DateTime( $date, $timezone );
		$current_date = new \DateTime( current_time( 'mysql', true ), $timezone );

		return $date > $current_date;
	}
}
