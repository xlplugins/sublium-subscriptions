/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable jsx-a11y/click-events-have-key-events */
/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';

const Tag = ({
	type = 'default',
	content,
	className,
	border,
	size = '',
	remove,
	id = '',
	isHtml = false,
	...passprops
}) => {
	return (
		<span
			className={classNames('fk--tag', className, {
				'is-primary': type === 'primary',
				'is-primary-filled': type === 'primary-filled',
				'is-secondary': type === 'secondary',
				'is-tertiary': type === 'tertiary',
				'is-success': type === 'success',
				'is-success-filled': type === 'success-filled',
				'is-warning': type === 'warning',
				'is-warning-filled': type === 'warning-filled',
				'is-danger': type === 'danger',
				'is-brown': type === 'brown',
				'is-black': type === 'black',
				'is-white': type === 'white',
				'has-border': border,
				'is-md': size === 'md',
				'is-lg': size === 'lg',
				'is-sm': size === 'sm',
				'has-remove': remove,
			})}
			{...passprops}
		>
			{isHtml ? (
				<span
					dangerouslySetInnerHTML={{
						__html: content,
					}}
				/>
			) : (
				content
			)}
			{remove && (
				<span
					className="fk-cursor-pointer"
					onClick={(e) => {
						e.stopPropagation();
						remove(id);
					}}
				>
					<SVGIcon icon="dismiss" size={20} />
				</span>
			)}
		</span>
	);
};

export const ProTag = ({ className }) => (
	<Tag
		content={<SVGIcon icon="king" size="16" color="#ffffff" />}
		className={classNames('pro-tag', className)}
	/>
);

export default Tag;
