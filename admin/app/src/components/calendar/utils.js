/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
import moment from 'moment';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Create a Moment object from a date string. With no date supplied, default to a Moment
 * object representing now. If a null value is passed, return a null value.
 *
 * @param {?string} date Date representing the currently selected date or null to signify no selection.
 * @return {?moment.Moment} Moment object for selected date or null.
 */
export const getMomentDate = (date) => {
	if (null === date) {
		return null;
	}
	return date ? moment(date) : moment();
};

export const phrases = {
	calendarLabel: __('Calendar', 'sublium-subscriptions-for-woocommerce'),
	closeDatePicker: __('Close', 'sublium-subscriptions-for-woocommerce'),
	focusStartDate: __(
		'Interact with the calendar and select start and end dates.',
		'sublium-subscriptions-for-woocommerce'
	),
	clearDate: __('Clear Date', 'sublium-subscriptions-for-woocommerce'),
	clearDates: __('Clear Dates', 'sublium-subscriptions-for-woocommerce'),
	jumpToPrevMonth: __(
		'Move backward to switch to the previous month.',
		'sublium-subscriptions-for-woocommerce'
	),
	jumpToNextMonth: __(
		'Move forward to switch to the next month.',
		'sublium-subscriptions-for-woocommerce'
	),
	enterKey: __('Enter key', 'sublium-subscriptions-for-woocommerce'),
	leftArrowRightArrow: __('Right and left arrow keys', 'sublium-subscriptions-for-woocommerce'),
	upArrowDownArrow: __('up and down arrow keys', 'sublium-subscriptions-for-woocommerce'),
	pageUpPageDown: __('page up and page down keys', 'sublium-subscriptions-for-woocommerce'),
	homeEnd: __('Home and end keys', 'sublium-subscriptions-for-woocommerce'),
	escape: __('Escape key', 'sublium-subscriptions-for-woocommerce'),
	questionMark: __('Question mark', 'sublium-subscriptions-for-woocommerce'),
	selectFocusedDate: __('Select the date in focus.', 'sublium-subscriptions-for-woocommerce'),
	moveFocusByOneDay: __(
		'Move backward (left) and forward (right) by one day.',
		'sublium-subscriptions-for-woocommerce'
	),
	moveFocusByOneWeek: __(
		'Move backward (up) and forward (down) by one week.',
		'sublium-subscriptions-for-woocommerce'
	),
	moveFocusByOneMonth: __('Switch months.', 'sublium-subscriptions-for-woocommerce'),
	moveFocustoStartAndEndOfWeek: __(
		'Go to the first or last day of a week.',
		'sublium-subscriptions-for-woocommerce'
	),
	returnFocusToInput: __(
		'Return to the date input field.',
		'sublium-subscriptions-for-woocommerce'
	),
	keyboardNavigationInstructions: __(
		'Press the down arrow key to interact with the calendar and select a date.',
		'sublium-subscriptions-for-woocommerce'
	),
	chooseAvailableStartDate: ({ date }) =>
		sprintf(__('Select %s as a start date.', 'sublium-subscriptions-for-woocommerce'), date),
	chooseAvailableEndDate: ({ date }) =>
		sprintf(__('Select %s as an end date.', 'sublium-subscriptions-for-woocommerce'), date),
	chooseAvailableDate: ({ date }) => date,
	dateIsUnavailable: ({ date }) =>
		sprintf(__('%s is not selectable.', 'sublium-subscriptions-for-woocommerce'), date),
	dateIsSelected: ({ date }) =>
		sprintf(__('Selected. %s', 'sublium-subscriptions-for-woocommerce'), date),
};
