/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { fkSetSiteTitle, logo } from 'SUBLIUM/utils';
import { Button, Modal, SVGIcon } from 'SUBLIUM/components';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import {
	CreateSubscription,
	SelectGateways,
	FillOptin,
	Congratulations,
} from './steps';
import {
	WizardDispatchers,
	WizardSelectors,
} from 'SUBLIUM/store/features/wizard';
import { WizardSkipStepFooter } from './components/skip-step';

const title = __('Setup', 'sublium-subscriptions-for-woocommerce');
const SubliumWizard = () => {
	const formRef = useRef();
	const { dismiss, nextStep } = WizardDispatchers();
	const { step, getState } = WizardSelectors();
	const [isLoading, setLoading] = useState(false);

	useEffect(() => {
		fkSetSiteTitle(title);
	}, []);

	const renderHeader = () => {
		return (
			<div className="fk-components-modal__header fk-wizard-modal__header fk-flex fk-align-start fk-justify-between">
				<img src={logo} alt="Sublium" width={'128'} />
				<div className="fk-wizard-modal__header-right fk-flex fk-g20">
					{`${step}/4 Completed`}
					<div
						className="fk-wizard-modal__close fk-flex fk-cursor-pointer"
						onClick={dismiss}
					>
						<SVGIcon icon="exit" size="16" />
					</div>
				</div>
			</div>
		);
	};

	const renderFooter = () => {
		let content = null;
		if (step === 1) {
			content = (
				<>
					<div></div>
					<div className="fk-flex fk-g8">
						<WizardSkipStepFooter />
						{getState('subscription')?.product_selling && (
							<Button
								type="primary"
								onClick={() => formRef.current?.click()}
								isLoading={isLoading}
								disabled={isLoading}
							>
								{__('Create Plan', 'sublium-subscriptions-for-woocommerce')}
							</Button>
						)}
					</div>
				</>
			);
		}
		if (step === 2) {
			content = (
				<>
					{__(
						'Payment Gateway plugins installs from WordPress.org',
						'sublium-subscriptions-for-woocommerce'
					)}
					<WizardSkipStepFooter />
				</>
			);
		}
		return content;
	};

	const renderStep = () => {
		switch (step) {
			case 1:
				return (
					<CreateSubscription
						formRef={formRef}
						isLoading={isLoading}
						setLoading={setLoading}
					/>
				);
			case 2:
				return <SelectGateways />;
			case 3:
				return <FillOptin />;
			case 4:
				return <Congratulations />;
		}
	};

	return (
		<Modal
			onRequestClose={() => {
				updateQueryString({}, '/plans');
			}}
			className={classNames(
				'fk-admin-modal fk-admin-modal-fullscreen fk-wizard-modal'
			)}
			hideHeader
			header={renderHeader()}
			footer={renderFooter()}
		>
			{renderStep()}
		</Modal>
	);
};

export default SubliumWizard;
