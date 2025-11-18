/**
 * External dependencies
 */
import { isEmpty, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import Form from 'SUBLIUM/components/form';
import Button from 'SUBLIUM/components/button';
import Modal from 'SUBLIUM/components/modal';
import { apiService } from 'SUBLIUM/api/apiServices';
import useSnackbar from 'SUBLIUM/components/snackbar';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import { planTypes } from 'SUBLIUM/utils';
import PlanType from './plan-type';

const Create = ({ onRequestClose = () => {} }) => {
	const [isLoading, setIsLoading] = useState(false);
	const [values, setValues] = useState({
		title: '',
		type: '',
	});
	const { showSnackbar } = useSnackbar();
	const formRef = useRef(null);

	const formFields = [
		{
			type: 'text',
			key: 'title',
			label: __('Name', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			type: 'checklist',
			key: 'type',
			label: __('Plan Type', 'sublium-subscriptions-for-woocommerce'),
			style: 'circle',
			allowMultiple: false,
			options: planTypes.map((plan) => ({
				key: plan.type,
				label: <PlanType plan={plan} />,
				// disabled: true,
			})),
		},
	];

	const createPlan = async (value) => {
		setIsLoading(true);
		try {
			const data = await apiService('/v1/plans-group', 'POST', {
				...value,
			});
			setIsLoading(false);
			if (!isEmpty(data) && data.hasOwnProperty('id') && data.id > 0) {
				showSnackbar(
					__(
						'Plan Group created',
						'sublium-subscriptions-for-woocommerce'
					)
				);
				updateQueryString({}, `/plans/${data.id}`, {});
			} else {
				showSnackbar(
					__(
						'Something went wrong',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		} catch (e) {
			setIsLoading(false);
			showSnackbar(e.msg || e.message);
			onRequestClose();
		}
	};

	const validationRules = {
		title: (value) => {
			if (!value?.trim()) {
				return __(
					'Please enter plan name',
					'sublium-subscriptions-for-woocommerce'
				);
			}
			return null;
		},
		type: (value) => {
			if (!value) {
				return __(
					'Please select a plan type',
					'sublium-subscriptions-for-woocommerce'
				);
			}
			return null;
		},
	};

	return (
		<Modal
			title={
				<span>
					{__('Create Plan', 'sublium-subscriptions-for-woocommerce')}
				</span>
			}
			onRequestClose={onRequestClose}
			size="640"
			className="fk-plans-create-modal"
			footer={
				<>
					<Button
						type="tertiary"
						onClick={onRequestClose}
						label={__(
							'Cancel',
							'sublium-subscriptions-for-woocommerce'
						)}
					/>
					<Button
						type="primary"
						onClick={() => formRef?.current?.click()}
						label={__(
							'Create',
							'sublium-subscriptions-for-woocommerce'
						)}
						isLoading={isLoading}
					/>
				</>
			}
		>
			<Form
				initialValues={values}
				onChange={(val) => setValues(val)}
				onSubmit={(value) => createPlan(value)}
				fields={formFields}
				validationRules={validationRules}
				isLoading={isLoading}
				ref={formRef}
				fieldStyle="vertical"
			></Form>
		</Modal>
	);
};

export default Create;
