import { UpgradeProModal } from 'SUBLIUM/components';
import {
	upgradeProDispatchers,
	upgradeProSelectors,
} from 'SUBLIUM/store/features/upgradepro';

const useUpgradeProModal = () => {
	const { upgradeProData } = upgradeProSelectors();
	const { setUpgradeProData } = upgradeProDispatchers();

	const renderUpgradeProModal = () => {
		return (
			<UpgradeProModal
				upgradeProData={upgradeProData}
				onRequestClose={() => setUpgradeProData({})}
			/>
		);
	};

	return { renderUpgradeProModal };
};

export default useUpgradeProModal;
