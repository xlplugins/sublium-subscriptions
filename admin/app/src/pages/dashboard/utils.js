import { __ } from '@wordpress/i18n';
import { currencyFactory } from 'SUBLIUM/utils';

export const getChartData = (data) => {
	return data.map((item) => ({
		date: item.start_date,
		conversions: {
			label: __('New Subscriptions', 'sublium-subscriptions-for-woocommerce'),
			value: parseFloat(item.subtotals.subscriptions) || 0,
			display_value: (
				<span className="fk-flex fk-align-center fk-g4">
					{parseFloat(item.subtotals.subscriptions) || 0}
					<span className="fk-text-light">
						(
						{currencyFactory.formatAmount(
							item.subtotals.subs_revenue
						)}
						)
					</span>
				</span>
			),
		},
		revenue: {
			label: __('Renewals', 'sublium-subscriptions-for-woocommerce'),
			value: parseFloat(item.subtotals.renewals) || 0,
			display_value: (
				<span className="fk-flex fk-align-center fk-g4">
					{parseFloat(item.subtotals.renewals) || 0}
					<span className="fk-text-light">
						(
						{currencyFactory.formatAmount(
							item.subtotals.renewal_revenue
						)}
						)
					</span>
				</span>
			),
		},
		cancellations: {
			label: __('Cancellations', 'sublium-subscriptions-for-woocommerce'),
			value: parseFloat(item.subtotals.cancellations) || 0,
			display_value: (
				<span className="fk-flex fk-align-center fk-g4">
					{parseFloat(item.subtotals.cancellations) || 0}
					<span className="fk-text-light">
						(
						{currencyFactory.formatAmount(
							item.subtotals.cancellation_revenue
						)}
						)
					</span>
				</span>
			),
		},
	}));
};
