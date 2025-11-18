/**
 * WordPress dependencies
 */
import { sprintf } from '@wordpress/i18n';
import { createElement } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { decodeEntities } from '.';

/**
 * FkCurrencyFactory is a factory function that creates and manages currency configuration
 * and formatting based on the provided settings.
 *
 * @param {Object} currencySetting - The settings for the currency configuration.
 * @param {string} [currencySetting.code='USD'] - The currency code (e.g., 'USD', 'EUR', 'GBP').
 * @param {string} [currencySetting.symbol='$'] - The currency symbol (e.g., '$', '€', '£').
 * @param {string} [currencySetting.symbolPosition='left'] - Position of symbol ('left', 'right', 'left_space', 'right_space').
 * @param {string} [currencySetting.thousandSeparator=','] - Character used for thousand separator.
 * @param {string} [currencySetting.decimalSeparator='.'] - Character used for decimal separator.
 * @param {number} [currencySetting.precision=2] - Number of decimal places to display.
 * @param {string} [currencySetting.priceFormat] - Custom price format string (overrides symbolPosition).
 * 
 * @return {Object} Currency factory object with formatting methods.
 * @return {function(): Object} return.getCurrencyConfig - Returns current currency configuration.
 * @return {function(string, Object, Object): Object} return.getDataForCountry - Gets currency data for a country.
 * @return {function(Object): void} return.setCurrency - Updates currency configuration.
 * @return {function(number|string, boolean): string} return.formatAmount - Formats number as currency string.
 * @return {function(Object): string} return.getPriceFormat - Gets price format string from config.
 * @return {function(number|string): number} return.formatDecimal - Rounds number to currency precision.
 * @return {function(number|string): string} return.formatDecimalString - Converts number to string with precision.
 * @return {function(number|string): (Node|string)} return.render - Renders formatted currency for React components.
 */
const FkCurrencyFactory = function (currencySetting) {
	let currency;
	setCurrency(currencySetting);

	/**
	 * Sets the currency configuration by merging the provided settings
	 * with the default currency configuration.
	 *
	 * @param {Object} setting - Currency settings object.
	 * @param {string} [setting.code] - The currency code.
	 * @param {string} [setting.symbol] - The currency symbol.
	 * @param {string} [setting.symbolPosition] - Position of symbol.
	 * @param {string} [setting.thousandSeparator] - Thousand separator character.
	 * @param {string} [setting.decimalSeparator] - Decimal separator character.
	 * @param {number} [setting.precision] - Number of decimal places.
	 * @param {string} [setting.priceFormat] - Custom price format string.
	 */
	function setCurrency(setting) {
		const defaultCurrency = {
			code: 'USD',
			symbol: '$',
			symbolPosition: 'left',
			thousandSeparator: ',',
			decimalSeparator: '.',
			precision: 2,
		};
		const config = { ...defaultCurrency, ...setting };
		currency = {
			code: config.code.toString(),
			symbol: config.symbol.toString(),
			symbolPosition: config.symbolPosition.toString(),
			decimalSeparator: config.decimalSeparator.toString(),
			priceFormat: getPriceFormat(config),
			thousandSeparator: config.thousandSeparator.toString(),
			precision: parseInt(config.precision, 10),
		};
	}

	/**
	 * Removes HTML tags from a string.
	 *
	 * @param {string} str The string to sanitize.
	 * @return {string} The sanitized string without any HTML tags.
	 */
	function stripTags(str) {
		const tmp = document.createElement('DIV');
		tmp.innerHTML = str;
		return tmp.textContent || tmp.innerText || '';
	}

	/**
	 * Formats a number with optional decimal places and thousand separators.
	 *
	 * @param {number} number           The number to format.
	 * @param {number} [decimals=0]     Optional number of decimal places.
	 * @param {string} [decPoint='.']   Optional character to use for the decimal point.
	 * @param {string} [thousandsSep=,] Optional character to use for the thousands separator.
	 *
	 * @return {string} The formatted number.
	 */
	function number_format(number, decimals, decPoint, thousandsSep) {
		number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
		const n = !isFinite(+number) ? 0 : +number;
		const prec = !isFinite(+decimals) ? 0 : Math.abs(decimals);
		const sep = typeof thousandsSep === 'undefined' ? ',' : thousandsSep;
		const dec = typeof decPoint === 'undefined' ? '.' : decPoint;
		let s = '';

		const toFixedFix = function (n, prec) {
			if (('' + n).indexOf('e') === -1) {
				return +(Math.round(n + 'e+' + prec) + 'e-' + prec);
			}
			const arr = ('' + n).split('e');
			let sig = '';
			if (+arr[1] + prec > 0) {
				sig = '+';
			}
			return (+(
				Math.round(+arr[0] + 'e' + sig + (+arr[1] + prec)) +
				'e-' +
				prec
			)).toFixed(prec);
		};

		// @todo: for IE parseFloat(0.55).toFixed(0) = 0;
		s = (prec ? toFixedFix(n, prec).toString() : '' + Math.round(n)).split(
			'.'
		);
		if (s[0].length > 3) {
			s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
		}
		if ((s[1] || '').length < prec) {
			s[1] = s[1] || '';
			s[1] += new Array(prec - s[1].length + 1).join('0');
		}

		return s.join(dec);
	}

	/**
	 * Formats a number with optional decimal places and thousand separators.
	 *
	 * This function is a wrapper around {@link number_format}, which is used internally.
	 *
	 * @param {Object} options - Options object for number formatting.
	 * @param {number|null} [options.precision=null] - Number of decimal places (null for auto-detect).
	 * @param {string} [options.decimalSeparator='.'] - Character to use for the decimal point.
	 * @param {string} [options.thousandSeparator=','] - Character to use for the thousands separator.
	 * @param {number|string} number - The number to format.
	 *
	 * @return {string} The formatted number as a string.
	 */
	function numberFormat(
		{ precision = null, decimalSeparator = '.', thousandSeparator = ',' },
		number
	) {
		if (number === undefined) {
			return '';
		}
		if (typeof number !== 'number') {
			number = parseFloat(number);
		}
		if (isNaN(number)) {
			return '';
		}
		let parsedPrecision = precision === null ? NaN : Number(precision);
		if (isNaN(parsedPrecision)) {
			const [, decimals] = number.toString().split('.');
			parsedPrecision = decimals ? decimals.length : 0;
		}
		return number_format(
			number,
			parsedPrecision,
			decimalSeparator,
			thousandSeparator
		);
	}

	/**
	 * Formats a number into a currency amount.
	 *
	 * @param {number|string} number - The number to format as currency.
	 * @param {boolean} [useCode=false] - Set to `true` to use the currency code instead of the symbol.
	 * @return {string} A formatted string representing the currency (empty string if invalid number).
	 */
	function formatAmount(number, useCode = false) {
		const formattedNumber = numberFormat(currency, number);

		if (formattedNumber === '') {
			return formattedNumber;
		}

		const { priceFormat, symbol, code } = currency;

		const formattedAmount = sprintf(
			priceFormat,
			useCode ? code : symbol,
			formattedNumber
		);

		return formattedAmount;
	}

	/**
	 * Get the default price format from a currency configuration.
	 *
	 * @param {Object} config - Currency configuration object.
	 * @param {string} [config.priceFormat] - Custom price format string.
	 * @param {string} config.symbolPosition - Symbol position ('left', 'right', 'left_space', 'right_space').
	 * @return {string} The price format string for sprintf formatting.
	 */
	function getPriceFormat(config) {
		if (config.priceFormat) {
			return stripTags(config.priceFormat.toString());
		}
		switch (config.symbolPosition) {
			case 'right':
				return '%2$s%1$s';
			case 'left_space':
				return '%1$s %2$s';
			case 'right_space':
				return '%2$s %1$s';
			case 'left':
			default:
				return '%1$s%2$s';
		}
	}

	/**
	 * Retrieves formatted currency data for a specific country.
	 *
	 * @param {string} countryCode - The country code (e.g., 'US', 'GB', 'DE').
	 * @param {Object} [localeInfo={}] - Locale information object, keyed by country code.
	 * @param {Object} [currencySymbols={}] - Currency symbols object, keyed by currency code.
	 * @return {Object} An object containing the formatted currency data for the country.
	 * @return {string} return.code - Currency code.
	 * @return {string} return.symbol - Decoded currency symbol.
	 * @return {string} return.symbolPosition - Symbol position.
	 * @return {string} return.thousandSeparator - Thousand separator character.
	 * @return {string} return.decimalSeparator - Decimal separator character.
	 * @return {number} return.precision - Number of decimal places.
	 */
	function getDataForCountry(
		countryCode,
		localeInfo = {},
		currencySymbols = {}
	) {
		const countryInfo = localeInfo[countryCode] || {};
		const symbol = currencySymbols[countryInfo.currency_code];
		if (!symbol) {
			return {};
		}
		return {
			code: countryInfo.currency_code,
			symbol: decodeEntities(symbol),
			symbolPosition: countryInfo.currency_pos,
			thousandSeparator: countryInfo.thousand_sep,
			decimalSeparator: countryInfo.decimal_sep,
			precision: countryInfo.num_decimals,
		};
	}

	return {
		/**
		 * Retrieves the current currency configuration.
		 *
		 * @return {Object} The current currency configuration.
		 * @return {string} return.code - Currency code.
		 * @return {string} return.symbol - Currency symbol.
		 * @return {string} return.symbolPosition - Symbol position.
		 * @return {string} return.decimalSeparator - Decimal separator character.
		 * @return {string} return.priceFormat - Price format string.
		 * @return {string} return.thousandSeparator - Thousand separator character.
		 * @return {number} return.precision - Number of decimal places.
		 */
		getCurrencyConfig: () => {
			return { ...currency };
		},
		getDataForCountry,
		setCurrency,
		formatAmount,
		getPriceFormat,

		/**
		 * Rounds a number to the precision used for the current currency.
		 *
		 * @param {number|string} number - A floating point number (or integer), or string that converts to a number.
		 * @return {number} The number rounded to the appropriate decimal places (returns 0 if invalid).
		 */
		formatDecimal(number) {
			if (typeof number !== 'number') {
				number = parseFloat(number);
			}
			if (Number.isNaN(number)) {
				return 0;
			}
			const { precision } = currency;
			return (
				Math.round(number * Math.pow(10, precision)) /
				Math.pow(10, precision)
			);
		},

		/**
		 * Converts a number to a string representation with the current currency precision.
		 *
		 * @param {number|string} number - A floating point number (or integer), or string that converts to a number.
		 * @return {string} The number as a string with the appropriate decimal places (empty string if invalid).
		 */
		formatDecimalString(number) {
			if (typeof number !== 'number') {
				number = parseFloat(number);
			}
			if (Number.isNaN(number)) {
				return '';
			}
			const { precision } = currency;
			return number.toFixed(precision);
		},

		/**
		 * Renders a formatted currency amount for display in a component.
		 *
		 * @param {number|string} number - A floating point number (or integer), or string that converts to a number.
		 * @return {Node|string} The formatted number as currency (React element for negative numbers, string for positive).
		 */
		render(number) {
			if (typeof number !== 'number') {
				number = parseFloat(number);
			}
			if (number < 0) {
				return createElement(
					'span',
					{ className: 'is-negative' },
					formatAmount(number)
				);
			}
			return formatAmount(number);
		},
	};
};

export default FkCurrencyFactory;
