/**
 * External dependencies
 */
import { find, isEmpty } from 'lodash';
import classNames from 'classnames';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import EmailAuditReport from './report';
import { generateEmailReport } from './utils';
import { Button, SVGIcon, FkLoader } from 'SUBLIUM/components';

const getCheckList = (isTransactional = false) => {
	const list = [
		{
			key: 'missingLinks',
			label: __('Missing URLs', 'sublium-subscriptions-for-woocommerce'),
		},
		{
			key: 'brokenLinks',
			label: __('Broken URLs', 'sublium-subscriptions-for-woocommerce'),
		},
	];

	if (!isTransactional) {
		list.push({
			key: 'unsubscribe',
			label: __('Unsubscribe Merge Tag', 'sublium-subscriptions-for-woocommerce'),
		});
	}

	list.push({
		key: 'emailSize',
		label: __('Email Size', 'sublium-subscriptions-for-woocommerce'),
	});

	return list;
};

const initialState = (
	<svg
		xmlns="http://www.w3.org/2000/svg"
		width="20"
		height="20"
		viewBox="0 0 22 22"
		fill="none"
	>
		<g id="Current States">
			<g id="Group 1706">
				<circle
					id="Ellipse 27"
					cx="11"
					cy="11"
					r="10"
					stroke="#82838E"
					strokeWidth="2"
					strokeLinecap="round"
					strokeDasharray="4 4"
				/>
			</g>
		</g>
	</svg>
);

const FkEmailAudit = ({
	previewData = '',
	content = '',
	isTransactional = false,
	startOnMount = true,
}) => {
	const [showReport, setShowReport] = useState(false);
	const [isLoading, setIsLoading] = useState(false);
	const [report, setReport] = useState({ data: [], status: false });

	const startAudit = async () => {
		setIsLoading(true);
		// Show loading for at least 1 second
		const startTime = Date.now();
		const reportData = await generateEmailReport(
			previewData,
			content,
			isTransactional
		);
		const elapsedTime = Date.now() - startTime;
		if (elapsedTime < 1000) {
			await new Promise((resolve) =>
				setTimeout(resolve, 1000 - elapsedTime)
			);
		}
		setReport({ data: reportData, status: true });
		setIsLoading(false);
	};

	useEffect(() => {
		if (startOnMount && previewData) {
			startAudit();
		}
	}, [previewData]);

	const renderStatus = (item) => {
		if (!report.status) {
			return null;
		}
		const reportData = find(report.data, { key: item.key });
		const size = reportData?.size;
		const listCount =
			item.key === 'brokenLinks'
				? reportData?.list?.length
				: reportData?.list?.reduce((a, c) => {
						return a + c.data.length;
					}, 0);

		switch (item.key) {
			case 'missingLinks':
				return listCount ? ` (${listCount})` : null;
			case 'brokenLinks':
				return listCount ? ` (${listCount})` : null;
			case 'emailSize':
				return (
					size > 100 && (
						<span className="fk-audit-report-remarks">
							&nbsp;- {size} KB
							{__(' (Optimal size: Less than 100 KB)', 'sublium-subscriptions-for-woocommerce')}
						</span>
					)
				);
		}
		return null;
	};

	const checkList = getCheckList(isTransactional);

	const getPrefix = (key) => {
		if (isLoading || !report.status) {
			return '';
		}
		const reportData = find(report.data, {
			key,
		});
		if (reportData) {
			return '';
		}
		switch (key) {
			case 'missingLinks':
			case 'brokenLinks':
				return __('No ', 'sublium-subscriptions-for-woocommerce');
			default:
				return '';
		}
	};

	return (
		<>
			<div
				className={classNames('fk-email-audit', {
					'is-active': isLoading || report.status,
				})}
			>
				<span className="fk-email-audit__heading">
					{__('Audit Email', 'sublium-subscriptions-for-woocommerce')}
				</span>
				<span className="fk-email-audit__subheading">
					{__(
						'Check broken links, email size, and ensure compliance',
						'sublium-subscriptions-for-woocommerce'
					)}
				</span>
				<div className="fk-email-audit__checklist">
					{checkList.map((item, i) => {
						return (
							<div
								className="fk-email-audit__checklist-item"
								key={`check-${item.key}-${i}`}
							>
								{isLoading ? (
									<FkLoader size="s" />
								) : (
									<>
										{report.status
											? getStatus(
													find(report.data, {
														key: item.key,
													})
														? 'danger'
														: 'success'
												)
											: initialState}
									</>
								)}
								<span>
									{getPrefix(item.key)}
									{item.label}
									{renderStatus(item)}
								</span>
							</div>
						);
					})}
				</div>
				{(!isEmpty(report.data) || !startOnMount) && (
					<Button
						type="secondary"
						disabled={isLoading || !previewData}
						onClick={() => setShowReport(true)}
					>
						{__('View Details', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				)}
			</div>
			{showReport && (
				<EmailAuditReport
					report={report.data}
					onRequestClose={() => setShowReport(false)}
				/>
			)}
		</>
	);
};

export const getStatus = (status) => {
	switch (status) {
		case 'success':
			return (
				<span className="fk-email-audit-status is-success">
					<SVGIcon icon="tick" size="12" color="#ffffff" />
				</span>
			);
		case 'danger':
			return (
				<span className="fk-email-audit-status is-danger">
					<SVGIcon icon="cross" size="12" color="#ffffff" />
				</span>
			);
		case 'warning':
			return (
				<span className="fk-email-audit-status is-warning">
					<SVGIcon icon="alert" size="12" color="#353030" />
				</span>
			);
	}
};

export default FkEmailAudit;
