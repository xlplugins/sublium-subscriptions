/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import { getNameInitials } from '../utils';
import './style.scss';

const NameInitials = (props) => {
	const { first_name: firstName = '', last_name: lastName = '' } = props;
	let fullname = '';
	if (isEmpty(firstName) && isEmpty(lastName)) {
		fullname = '-';
	} else {
		fullname = getNameInitials(firstName, lastName);
	}
	return (
		<div className="fk-c-name-initials">
			<span>{fullname}</span>
		</div>
	);
};

export default NameInitials;
