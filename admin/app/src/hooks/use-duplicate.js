/**
 * WordPress dependencies
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { DuplicateModal } from 'SUBLIUM/components';
import { capitalize } from 'lodash';

const useDuplicate = ({ action, onSuccess, feature }) => {
	const [showModal, setShowModal] = useState(false);
	const [error, setError] = useState(null);
	const [isLoading, setLoading] = useState(false);
	const [loadingMsg, setLoadingMsg] = useState(null);

	const handleDuplicate = async (data) => {
		try {
			setLoadingMsg(
				sprintf(
					__(
						'Please wait! We are duplicating the %1$s %2$s',
						'sublium-subscriptions-for-woocommerce'
					),
					feature,
					data.title
				)
			);
			setError(null);
			setLoading(true);
			setShowModal(true);
			await action(data);
			onSuccess();
		} catch (e) {
			setError(e.message);
		} finally {
			setLoading(false);
		}
	};

	const renderDuplicateModal = () =>
		showModal && (
			<DuplicateModal
				onRequestClose={() => setShowModal(false)}
				isLoading={isLoading}
				error={error}
				message={loadingMsg}
				title={sprintf(
					__('Duplicate %s', 'sublium-subscriptions-for-woocommerce'),
					capitalize(feature)
				)}
			/>
		);

	return {
		renderDuplicateModal,
		startDuplicate: handleDuplicate,
	};
};

export default useDuplicate;
