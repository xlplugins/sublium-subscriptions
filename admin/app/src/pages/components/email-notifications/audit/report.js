import { __ } from '@wordpress/i18n';
import { getStatus } from '.';
import { Modal } from 'SUBLIUM/components';

function wrapTextInSpan(inputString, className = '') {
	const regex = /\((.*?)\)/;
	const resultString = inputString.replace(regex, function (match, p1) {
		return ` - <${
			className === 'link' ? `a href=${p1} target="_blank"` : 'span'
		} class="${className}"}>${p1}</${className === 'link' ? 'a' : 'span'}> `;
	});
	return resultString;
}

const data = {
	missingLinks: {
		label: __('Missing URLs', 'sublium-subscriptions-for-woocommerce'),
		status: 'danger',
	},
	brokenLinks: {
		label: __('Broken URLs', 'sublium-subscriptions-for-woocommerce'),
		status: 'danger',
	},
	unsubscribe: {
		label: __('Unsubscribe Merge Tag Missing', 'sublium-subscriptions-for-woocommerce'),
		status: 'danger',
	},
	emailSize: {
		label: __('Current Email Size is ', 'sublium-subscriptions-for-woocommerce'),
		desc: __(
			'For better deliverability and to avoid email clipping please keep email size under 100 KB.',
			'sublium-subscriptions-for-woocommerce'
		),
		status: 'warning',
	},
};

const EmailAuditReport = ({ onRequestClose, report }) => {
	const getReport = () => {
		return report.map((item) => ({
			...data[item.key],
			...item,
			label:
				data[item.key].label +
				(item.key === 'emailSize' ? item.size + ' KB' : ''),
		}));
	};

	return (
		<Modal
			className="fk-admin-modal fk-email-audit-report-modal fk-admin-modal-480"
			title={__('Email Audit Details', 'sublium-subscriptions-for-woocommerce')}
			onRequestClose={onRequestClose}
		>
			<div>{__('Following items need to be fixed', 'sublium-subscriptions-for-woocommerce')}</div>
			<div className="fk-email-audit-report__list">
				{getReport().map((item) => (
					<div
						className="fk-email-audit-report__list-item"
						key={`report-${item.key}`}
					>
						{getStatus(item.status)}
						<div>
							<span className="fk-audit-heading">
								{item.label}
							</span>
							{item.desc ? (
								<span className="fk-audit-desc">
									{' '}
									{item.desc}{' '}
								</span>
							) : (
								item.list && (
									<ul
										style={{
											paddingLeft: 16,
											margin: 0,
											...(item.key === 'brokenLinks' && {
												listStyle: 'auto',
												paddingLeft: 28,
											}),
										}}
									>
										{item.list.map((data, i) => {
											if (item.key === 'missingLinks') {
												const listCount =
													item.list.reduce(
														(a, c) =>
															a +
															(c.data.length
																? 1
																: 0),
														0
													);
												return (
													data.data.length > 0 && (
														<li
															key={`list-item-${i}`}
															style={{
																...(listCount <=
																	1 && {
																	marginLeft:
																		data
																			.data
																			.length ===
																		1
																			? -36
																			: -24,
																	listStyle:
																		'none',
																}),
															}}
														>
															{listCount > 1 && (
																<span className="fk-audit-list-label">
																	{data.label}
																</span>
															)}
															<ol
																style={{
																	listStyle:
																		'auto',
																	paddingLeft: 36,
																	margin: 0,
																}}
															>
																{data.data.map(
																	(
																		subItem,
																		subIndex
																	) => (
																		<li
																			key={`sub-list-${subIndex}`}
																			dangerouslySetInnerHTML={{
																				__html: wrapTextInSpan(
																					subItem,
																					'link'
																				),
																			}}
																			style={
																				data
																					.data
																					.length ===
																				1
																					? {
																							listStyle:
																								'none',
																							marginLeft:
																								-16,
																						}
																					: {}
																			}
																		></li>
																	)
																)}
															</ol>
														</li>
													)
												);
											} else {
												return (
													<li
														key={`list-${i}`}
														dangerouslySetInnerHTML={{
															__html: wrapTextInSpan(
																data,
																'link'
															),
														}}
														style={
															item.list.length ===
															1
																? {
																		listStyle:
																			'none',
																		marginLeft:
																			-28,
																	}
																: {}
														}
													></li>
												);
											}
										})}
									</ul>
								)
							)}
						</div>
					</div>
				))}
			</div>
		</Modal>
	);
};

export default EmailAuditReport;
