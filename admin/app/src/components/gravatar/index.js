/**
 * External dependencies
 */
import classnames from 'classnames';
import { isString } from 'lodash';
import md5 from 'md5';

/**
 * Internal dependencies
 */
import './styles.scss';
import NameInitials from '../name-initials';

const Gravatar = ({
	alt,
	title,
	size = 60,
	user,
	className,
	count = 0,
	firstName,
	lastName,
}) => {
	const classes = classnames('fk-gravatar', className, {
		'is-placeholder': !user,
	});

	const getResizedImageURL = (imageURL) => {
		const [baseURL, queryString] = imageURL.split('?');
		const params = new URLSearchParams(queryString);
		params.set('s', size);
		params.set('d', 'blank');
		return `${baseURL}?${params.toString()}`;
	};

	const getAvatarURLFromEmail = (email) => {
		return 'https://www.gravatar.com/avatar/' + md5(email);
	};

	const altText = alt || (user && (user.display_name || user.name)) || '';

	let avatarURL = 'https://www.gravatar.com/avatar/0?s=' + size + '&d=blank';
	if (user) {
		avatarURL = getResizedImageURL(
			isString(user) ? getAvatarURLFromEmail(user) : ''
		);
	}

	return (
		<div className={'fk-c-s-avatar'}>
			<div
				className={`fk-gravatar-wrapper ${count > 1 ? 'fk-mr-8' : ''}`}
			>
				<img
					alt={altText}
					title={title}
					className={classes}
					src={avatarURL}
					width={size}
					height={size}
				/>
				{count > 1 ? (
					<div
						className="fk-gravatar-count"
						style={{ '--gravatar-size': `${size}px` }}
					>
						{count - 1}+
					</div>
				) : null}
				<div
					style={{
						'--name-size': `${size}px`,
						'--font-size': `${size <= 20 ? 11 : 12}px`,
					}}
				>
					<NameInitials first_name={firstName} last_name={lastName} />
				</div>
			</div>
		</div>
	);
};

export default Gravatar;
