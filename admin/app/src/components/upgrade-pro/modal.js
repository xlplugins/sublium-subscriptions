/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Internal dependencies
 */
import Modal from '../modal';
import './style.scss';
import UpgradeProModalContent from './modal-content';

const UpgradeProModal = ({ upgradeProData, onRequestClose }) => {
	if (isEmpty(upgradeProData)) {
		return null;
	}
	return (
		<Modal onRequestClose={onRequestClose} className="fk-upgrade-pro-modal">
			<UpgradeProModalContent
				feature={upgradeProData.feature}
				proLink={upgradeProData.proLink}
				onRequestClose={onRequestClose}
			/>
		</Modal>
	);
};

export default UpgradeProModal;
