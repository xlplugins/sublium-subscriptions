/**
 * Wordpress dependencies
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Button, Modal, Notice } from 'SUBLIUM/components';
import DateTime from 'SUBLIUM/components/calendar/date-time/date-time';
import useActions from './actions';
import moment from 'moment';
import { DATE_TIME_FORMAT } from '../../components/analytics/utils';

const Reschedule = ({ onRequestClose, data, fetchData }) => {
	const [dateTime, setDateTime] = useState(data.next_payment);
	const [error, setError] = useState(false);
	const { updateStatus, isUpdating } = useActions({ id: data.id, fetchData });

	const isInvalidDate = (date) => {
		return moment(date).isBefore(moment(), 'day');
	};

	const validateDateTime = (date) => {
		if (moment(date).isBefore(moment())) {
			setError(__('Please select a future date or time.', 'sublium-subscriptions-for-woocommerce'));
			return false;
		}
		setError(false);
		return true;
	};

	const onConfirm = async () => {
		if (!validateDateTime(dateTime)) {
			return;
		}

		try {
			await updateStatus(
				{
					action: 'reschedule',
					date: moment(dateTime).format(DATE_TIME_FORMAT),
				},
				true
			);
			onRequestClose();
		} catch (error) {}
	};
	return (
		<>
			<Modal
				title={__('Reschedule Order', 'sublium-subscriptions-for-woocommerce')}
				onRequestClose={onRequestClose}
				className="fk-scubscriptions-reschedule-modal"
				footer={
					<>
						<Button
							type="tertiary"
							onClick={onRequestClose}
							label={__('Cancel', 'sublium-subscriptions-for-woocommerce')}
							size="sm"
						/>
						<Button
							type="primary"
							onClick={onConfirm}
							label={__('Confirm', 'sublium-subscriptions-for-woocommerce')}
							disabled={isUpdating}
							isLoading={isUpdating}
							size="sm"
						/>
					</>
				}
			>
				<div className="fk-input-helptext fk-mb-24">
					{ __(
						'You can reschedule upcoming order to a new date. Order will be processed on specific date.',
						'sublium-subscriptions-for-woocommerce'
					)}
				</div>
				{error && (
					<Notice
						status="error"
						text={error}
						isdismissable={false}
						className="fk-mb-16"
					/>
				)}
				<DateTime
					currentDate={dateTime}
					is12Hour={true}
					isInvalidDate={isInvalidDate}
					onClose={() => {}}
					onChange={(val) => {
						setDateTime(val);
						validateDateTime(val);
					}}
					// containerRef={containerRef}
					isBottom={true}
					showActions={false}
					// events={events}
					isPopover={false}
					// type={'picker'}
					// isBottom={isBottom}
				/>
			</Modal>
		</>
	);
};

export default Reschedule;
