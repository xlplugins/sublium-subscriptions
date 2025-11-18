/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * internal dependencies
 */
import { Button, Modal, Notice, SelectControl } from 'SUBLIUM/components';
import { currencyFactory } from 'SUBLIUM/utils';

const ConfigureShippingModal = ({
	onRequestClose,
	onConfirm,
	data,
	isLoading,
}) => {
	const [selected, setSelected] = useState(data?.chosen_methods?.[0]);
	const submitForm = (e) => {
		e.preventDefault();
		onConfirm(selected);
	};

	const options = Object.keys(data?.methods || {}).map((key) => {
		return {
			label: data.methods[key].method_title,
			key,
		};
	});

	const onClose = () => {
		onRequestClose();
	};

	return (
		<Modal
			size="480"
			title={__('Configure Shipping', 'sublium-subscriptions-for-woocommerce')}
			className="fk-subscription-edit__add-shipping"
			onRequestClose={onClose}
			footer={
				<>
					<Button
						className={'fk-cancel-btn'}
						onClick={onClose}
						label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
						type="tertiary"
					/>
					<Button
						disabled={isLoading || isEmpty(options)}
						isLoading={isLoading}
						type="primary"
						onClick={submitForm}
					>
						{__('Add', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</>
			}
		>
			<SelectControl
				selected={selected}
				options={options}
				onChange={(val) => setSelected(val)}
				disabled={isEmpty(options)}
			/>
			{isEmpty(options) ? (
				<Notice
					status="error"
					text={__(
						'No Shipping Method Available',
						'sublium-subscriptions-for-woocommerce'
					)}
					isdismissable={false}
					className="fk-mt-12"
				/>
			) : (
				<div className="fk-mt-12">
					<span className="fk-bold">
						{__('Amount: ', 'sublium-subscriptions-for-woocommerce')}
					</span>
					{currencyFactory.formatAmount(
						get(data, `methods.${selected}.total`)
					)}
				</div>
			)}
		</Modal>
	);
};

export default ConfigureShippingModal;
