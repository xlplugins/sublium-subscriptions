/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import Modal from '../modal';
import FkCircularProgressBar from '../circular-progress-bar';
import Button from '../button';
import { getSupportLink } from 'SUBLIUM/utils';

const DuplicateModal = ({
	title,
	onRequestClose,
	isLoading,
	error,
	message,
}) => {
	const renderMsg = () => {
		if (error) {
			return (
				<>
					{__(
						'It seems there was an issue during the duplicate. Please contact',
						'sublium-subscriptions-for-woocommerce'
					)}
					<a
						href={getSupportLink(['Duplicate', 'Modal'])}
						target="_blank"
						rel="noreferrer"
						className="fk-link fk-underline"
					>
						{__(' support ', 'sublium-subscriptions-for-woocommerce')}
					</a>
					{__(' for further assistance.')}
				</>
			);
		}
		if (isLoading) {
			return message;
		}
		return __('Successfully Duplicated', 'sublium-subscriptions-for-woocommerce');
	};

	const showCloseButton = !isLoading || error;

	return (
		<Modal
			className="fk-admin-modal fk-admin-modal-480 fk-duplicate-modal"
			onRequestClose={onRequestClose}
			title={title}
		>
			<div className="fk-flex fk-column fk-g12 fk-mt-24">
				<FkCircularProgressBar
					value="100"
					content={icon}
					isLoading={isLoading}
					error={error}
					progressColor="#0073aa"
				/>
				<span
					className={classNames('fk-text-center', {
						'fk-mb-24': !showCloseButton,
					})}
				>
					{renderMsg()}
				</span>
				{showCloseButton && (
					<Button
						type="primary"
						className="fk-mb-24 fk-mt-12"
						onClick={onRequestClose}
					>
						{__('Close', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				)}
			</div>
		</Modal>
	);
};

export default DuplicateModal;

const icon = (
	<svg
		xmlns="http://www.w3.org/2000/svg"
		width="56"
		height="56"
		viewBox="0 0 56 56"
		fill="none"
	>
		<g id="Document Arrow Up">
			<path
				id="Shape"
				d="M16.8008 5.6001C13.708 5.6001 11.2008 8.1073 11.2008 11.2001V25.7798C12.1032 25.5246 13.0392 25.3495 14.0008 25.2629V11.2001C14.0008 9.6537 15.2544 8.4001 16.8008 8.4001H28.0008V18.2001C28.0008 20.5197 29.8812 22.4001 32.2008 22.4001H42.0008V44.8001C42.0008 46.3465 40.7472 47.6001 39.2008 47.6001H29.1216C28.6095 48.6019 27.9909 49.5402 27.2807 50.4001H39.2008C42.2936 50.4001 44.8008 47.8929 44.8008 44.8001V20.7599C44.8008 19.646 44.3583 18.5777 43.5706 17.79L32.6108 6.83025C31.8232 6.0426 30.7549 5.6001 29.641 5.6001H16.8008ZM41.4209 19.6001H32.2008C31.4276 19.6001 30.8008 18.9733 30.8008 18.2001V8.98L41.4209 19.6001ZM15.4008 53.2001C22.3596 53.2001 28.0008 47.5589 28.0008 40.6001C28.0008 33.6413 22.3596 28.0001 15.4008 28.0001C8.44199 28.0001 2.80078 33.6413 2.80078 40.6001C2.80078 47.5589 8.44199 53.2001 15.4008 53.2001ZM21.9907 39.6103C22.5374 40.157 22.5374 41.0435 21.9907 41.5902C21.4439 42.1369 20.5575 42.1369 20.0108 41.5902L16.8007 38.3801L16.8007 46.2002C16.8007 46.9734 16.1739 47.6002 15.4007 47.6002C14.6275 47.6002 14.0007 46.9734 14.0007 46.2002L14.0007 38.3801L10.7907 41.5902C10.2439 42.1369 9.35749 42.1369 8.81076 41.5902C8.26402 41.0435 8.26402 40.157 8.81076 39.6103L14.4108 34.0103C14.545 33.8761 14.6997 33.7748 14.8648 33.7065C15.0274 33.639 15.2055 33.6014 15.3923 33.6003L15.4007 33.6002L15.4091 33.6003C15.5959 33.6014 15.774 33.639 15.9366 33.7065C16.0993 33.7738 16.2519 33.8731 16.3847 34.0044L16.3918 34.0114L21.9907 39.6103Z"
				fill="#212121"
			/>
		</g>
	</svg>
);
