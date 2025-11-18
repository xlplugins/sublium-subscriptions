import { renderToString } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { getFormattedDate, getSiteDateFormat } from '../utils';
import interpolateComponents from 'interpolate-components';
import { isArray, isEmpty } from 'lodash';
import moment from 'moment';

export const getReadableText = (rule, filter) => {
	return (
		<>
			{rule.title}:{' '}
			{interpolateComponents({
				mixedString: rule.operators
					? rule.readable_text
					: '{{value /}}',
				components: {
					key: <>{rule.title}</>,
					rule: <>{getReadableRuleOperator(rule, filter)}</>,
					value: (
						<strong
							title={renderToString(
								getReadableRuleValue(rule, filter)
							)}
							className="fk-t-overflow-ellipsis"
						>
							{getReadableRuleValue(rule, filter)}
						</strong>
					),
				},
			})}
		</>
	);
};

const getReadableRuleOperator = (rule, filter) => {
	if (rule.operators) {
		if (rule.type === 'number') {
			return rule.operators[filter.rule];
		}
		if (rule.type === 'search') {
			return rule.operators[filter.rule]?.replace('Is', '');
		}
		return rule.operators && rule.operators[filter.rule];
	}
};

const getReadableRuleValue = (rule, filter) => {
	if (rule.type === 'date-range') {
		if (filter.data.period) {
			return dateRangeOperators[filter.data.period];
		}
		if (
			moment(filter.data.after).format(getSiteDateFormat()) ===
			moment(filter.data.before).format(getSiteDateFormat())
		) {
			return `${moment(filter.data.after).format(getSiteDateFormat())}`;
		}
		return (
			<>
				{`${moment(filter.data.after).format(
					getSiteDateFormat()
				)} - ${moment(filter.data.before).format(getSiteDateFormat())}`}
			</>
		);
	}
	if (rule.type === 'select') {
		const renderOptions = rule.rule_dependent
			? rule.options?.[filter.rule]
			: rule.options;
		return renderOptions[filter.data];
	}
	if (rule.type === 'number' || rule.type === 'text') {
		return filter.data;
	}
	if (rule.type === 'search') {
		if (isArray(filter.data) && !isEmpty(filter.data)) {
			return filter.data.map((fl) => fl.label).join(', ');
		}
	}
	if (rule.type === 'search-select') {
		return filter.data.label;
	}
	if (rule.type === 'checklist') {
		if (isArray(filter.data)) {
			if (
				!isEmpty(filter.data) &&
				filter.data.length === Object.keys(rule.options).length
			) {
				return 'All';
			}
			return filter.data.map((fl) => rule.options[fl]).join(', ');
		} else if (filter.data) {
			return rule.options[filter.data];
		}
	}
	if (rule.type === 'product') {
		return (
			isArray(filter.data) &&
			filter.data.map((fl) => fl.label || fl.title).join(', ')
		);
	}
	return null;
	//return filter.data;
};

export const dateRangeOperators = {
	today: __('Today', 'sublium-subscriptions-for-woocommerce'),
	yesterday: __('Yesterday', 'sublium-subscriptions-for-woocommerce'),
	week: __('This Week', 'sublium-subscriptions-for-woocommerce'),
	last_week: __('Last Week', 'sublium-subscriptions-for-woocommerce'),
	month: __('This Month', 'sublium-subscriptions-for-woocommerce'),
	last_month: __('Last Month', 'sublium-subscriptions-for-woocommerce'),
	quarter: __('Quarter to Date', 'sublium-subscriptions-for-woocommerce'),
	last_quarter: __('Last Quarter', 'sublium-subscriptions-for-woocommerce'),
	year: __('Year to Date', 'sublium-subscriptions-for-woocommerce'),
	last_year: __('Last Year', 'sublium-subscriptions-for-woocommerce'),
	specificDate: __('On Specific Date', 'sublium-subscriptions-for-woocommerce'),
	custom: __('Custom Date Range', 'sublium-subscriptions-for-woocommerce'),
};

export const futureDateRangeOperator = {
	today: __('Today', 'sublium-subscriptions-for-woocommerce'),
	tomorrow: __('Tomorrow', 'sublium-subscriptions-for-woocommerce'),
	next_week: __('Next Week', 'sublium-subscriptions-for-woocommerce'),
	next_month: __('Next Month', 'sublium-subscriptions-for-woocommerce'),
	next_quarter: __('Next Quarter', 'sublium-subscriptions-for-woocommerce'),
	next_year: __('Next Year', 'sublium-subscriptions-for-woocommerce'),
	specificDate: __('On Specific Date', 'sublium-subscriptions-for-woocommerce'),
	custom: __('Custom Date Range', 'sublium-subscriptions-for-woocommerce'),
};

export const checkmarkCircleFilled = (color) => (
	<svg
		width={16}
		height={16}
		viewBox="0 0 28 28"
		fill="none"
		xmlns="http://www.w3.org/2000/svg"
	>
		<circle cx="14" cy="14" r="14" fill={color ? color : 'none'} />
		<path
			d="M20.5176 9.09545C20.313 8.88357 19.9753 8.8777 19.7635 9.08232C19.759 9.0866 19.7547 9.09098 19.7503 9.09545L11.0608 17.785L8.23783 14.9621C8.02595 14.7575 7.68833 14.7634 7.4837 14.9752C7.28408 15.1819 7.28408 15.5096 7.4837 15.7163L10.6837 18.9163C10.892 19.1245 11.2296 19.1245 11.4378 18.9163L20.5045 9.8496C20.7163 9.64495 20.7222 9.30732 20.5176 9.09545Z"
			fill="white"
		/>
	</svg>
);

export const addCircle = (
	<svg
		width={16}
		height={16}
		viewBox="0 0 16 16"
		fill="none"
		xmlns="http://www.w3.org/2000/svg"
	>
		<g clipPath="url(#clip0_7965_26484)">
			<path
				d="M8.00004 1.33398C4.32382 1.33398 1.33337 4.32443 1.33337 8.00065C1.33337 11.6769 4.32382 14.6673 8.00004 14.6673C11.6763 14.6673 14.6667 11.6764 14.6667 8.00065C14.6667 4.32495 11.6763 1.33398 8.00004 1.33398ZM8.00004 13.6345C4.89392 13.6345 2.36616 11.1073 2.36616 8.00065C2.36616 4.89401 4.89392 2.36677 8.00004 2.36677C11.1062 2.36677 13.6339 4.89401 13.6339 8.00065C13.6339 11.1073 11.1067 13.6345 8.00004 13.6345Z"
				fill="black"
			/>
			<path
				d="M10.582 7.43745H8.5164V5.37187C8.5164 5.08682 8.28557 4.85547 8 4.85547C7.71442 4.85547 7.48359 5.08682 7.48359 5.37187V7.43745H5.41802C5.13244 7.43745 4.90161 7.6688 4.90161 7.95385C4.90161 8.23891 5.13244 8.47026 5.41802 8.47026H7.48359V10.5358C7.48359 10.8209 7.71442 11.0522 8 11.0522C8.28557 11.0522 8.5164 10.8209 8.5164 10.5358V8.47026H10.582C10.8675 8.47026 11.0984 8.23891 11.0984 7.95385C11.0984 7.6688 10.8675 7.43745 10.582 7.43745Z"
				fill="black"
			/>
		</g>
		<defs>
			<clipPath id="clip0_7965_26484">
				<rect width="16" height="16" fill="white" />
			</clipPath>
		</defs>
	</svg>
);
