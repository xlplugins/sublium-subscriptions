/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useRef } from '@wordpress/element';

/**
 * INternal dependencies
 */
import ToggleControl from '../toggle';

const MenuItem = ( {
	isClickable = false,
	onInvoke,
	checked,
	children,
	isCheckbox = false,
	className,
	title,
} ) => {
	const container = useRef( null );

	const onClick = ( event ) => {
		if ( isClickable ) {
			event.preventDefault();
			event.stopPropagation();
			onInvoke();
		}
	};

	const onFocusFormToggle = () => {
		container.current.focus();
	};

	return isCheckbox ? (
		<div
			aria-checked={ checked }
			ref={ container }
			role="menuitemcheckbox"
			tabIndex="0"
			onClick={ onClick }
			className="fk-ellipsis-menu__item"
		>
			<div className="components-toggle-control">
				<ToggleControl
					aria-hidden="true"
					checked={ checked }
					onChange={ onInvoke }
					onFocus={ onFocusFormToggle }
					onClick={ ( e ) => e.stopPropagation() }
					tabIndex="-1"
				/>
				{ children }
			</div>
		</div>
	) : (
		<div
			role="menuitem"
			tabIndex="0"
			onClick={ onClick }
			className={ classNames( 'fk-ellipsis-menu__item', className ) }
			title={ title }
		>
			{ children }
		</div>
	);
};

export default MenuItem;
