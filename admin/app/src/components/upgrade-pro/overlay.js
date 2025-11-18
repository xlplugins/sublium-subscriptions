import UpgradeProModalContent from './modal-content';

const UpgradeProOverlay = ({ feature, proLink, onRequestClose }) => {
	return (
		<div className="fk-upgrade-pro-overlay">
			<UpgradeProModalContent
				feature={feature}
				proLink={proLink}
				onRequestClose={onRequestClose}
			/>
		</div>
	);
};

export default UpgradeProOverlay;
