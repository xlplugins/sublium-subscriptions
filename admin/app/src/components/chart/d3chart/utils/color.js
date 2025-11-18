/**
 * External dependencies
 */
import { findIndex } from 'lodash';

/**
 * Internal dependencies
 */
import { colorScales, selectionLimit } from '../../constants';

export const getColor = (orderedKeys, colorScheme) => (key) => {
	const len =
		orderedKeys.length > selectionLimit
			? selectionLimit
			: orderedKeys.length;
	const idx = findIndex(orderedKeys, (d) => d.key === key);
	const keyValue = idx <= selectionLimit - 1 ? colorScales[len][idx] : 0;
	return colorScheme(keyValue);
};

export const getBarColor = (index = 0) => {
	if (index === 0) {
		return '#DCF2ED';
	} else if (index === 1) {
		return '#D5D0D7';
	} else if (index === 2) {
		return '#FFE9E9';
	} else if (index === 3) {
		return '#EBF2F6';
	} else if (index === 4) {
		return '#80CBC4';
	} else if (index === 5) {
		return '#B39DDB';
	} else if (index === 6) {
		return '#FFAB91';
	} else if (index === 7) {
		return '#90CAF9';
	}
};
