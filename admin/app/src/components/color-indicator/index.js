/**
 * External dependencies
 */
import classnames from 'classnames';

/**
 * WordPress dependencies
 */
import { forwardRef } from '@wordpress/element';
import './style.scss';

/**
 * Internal dependencies
 */

function UnforwardedColorIndicator(props, forwardedRef) {
	const { className, colorValue, ...additionalProps } = props;

	return (
		<span
			className={classnames('fk-color-indicator', className)}
			style={{ background: colorValue }}
			ref={forwardedRef}
			{...additionalProps}
		/>
	);
}

/**
 * ColorIndicator is a React component that renders a specific color in a
 * circle. It's often used to summarize a collection of used colors in a child
 * component.
 *
 * ```jsx
 *
 * const MyColorIndicator = () => <ColorIndicator colorValue="#0073aa" />;
 * ```
 */
export const ColorIndicator = forwardRef(UnforwardedColorIndicator);

export default ColorIndicator;
