import { __ } from '@wordpress/i18n';
import Modal from '../modal';

const FKOnboardingVideoPreview = ({ videoUrl, setup, onRequestClose }) => {
	return (
		<Modal
			className="fk-onboarding-video-preview-modal"
			size={'xxxl'}
			title={__('Quick Overview', 'sublium-subscriptions-for-woocommerce')}
			onRequestClose={onRequestClose}
		>
			<iframe
				title="thumbnail"
				width="660"
				height="372"
				src={videoUrl}
				frameBorder="0"
				allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
				allowFullScreen
				className="fk-br-12"
			></iframe>
			{setup}
		</Modal>
	);
};

export default FKOnboardingVideoPreview;
