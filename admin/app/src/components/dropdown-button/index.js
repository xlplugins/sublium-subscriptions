/**
 * External dependencies
 */
import classnames from 'classnames';

/**
 * Import Styles
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import { decodeEntities } from '../utils';
import Button from '../button';

const DropdownButton = ( props ) => {
	const { labels, isOpen, showIcon, hasValue, ...otherProps } = props;
	const buttonClasses = classnames( 'fk-dropdown-button', {
		'is-open': isOpen,
		'is-multi-line': labels.length > 1,
		'has-value': hasValue,
	} );
	return (
		<Button
			className={ buttonClasses }
			type="tertiary"
			aria-expanded={ isOpen }
			{ ...otherProps }
			label={
				<div className="fk-dropdown-button-labels">
					{ labels.map( ( label, i ) => (
						<span key={ i }>{ decodeEntities( label ) }</span>
					) ) }
					{ showIcon && <SVGIcon icon={ 'calender' } /> }
				</div>
			}
		/>
	);
};

export default DropdownButton;
