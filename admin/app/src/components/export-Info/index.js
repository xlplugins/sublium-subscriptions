/* eslint-disable jsx-a11y/click-events-have-key-events */
/* eslint-disable jsx-a11y/no-static-element-interactions */
/* eslint-disable @wordpress/i18n-translator-comments */
/**
 * External dependencies
 */
import { get, isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __, sprintf } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import {
	errorResponse,
	getApiPath,
	getSiteURL,
	getCurrentUserLoggedIn,
	subliumNonce,
} from '../../utils';
import { exportIcon } from './utils/svg';
import { buttonLabel, messageLabel, typeLabel } from './utils/constants';
import Modal from '../modal';
import useSnackbar from '../snackbar';
import FkConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import { EXPORT_STATUS } from 'SUBLIUM/utils/constants';

const useInterval = (callback, time) => {
	const savedCallback = useRef();

	// Remember the latest callback
	useEffect(() => {
		savedCallback.current = callback;
	}, [callback]);

	// Set up the interval
	useEffect(() => {
		if (time !== null) {
			// Only set interval if time is not null
			const tick = () => {
				savedCallback.current();
			};

			const intervalId = setInterval(tick, time);
			return () => clearInterval(intervalId); // Cleanup on unmount or time change
		}
	}, [time]);
};

const ExportInfo = ({
	type = '',
	localData = {},
	exportData = {},
	setExportData,
}) => {
	const { showSnackbar } = useSnackbar();
	const [confirmationData, setConfirmationData] = useState({});

	const {
		url = '',
		msg = [],
		offset,
		count,
		status: exportStatus = EXPORT_STATUS.ONGOING,
	} = exportData || {};

	const [showDetailModal, setShowDetailModal] = useState(false);

	/** Check export status */
	const checkExportStatus = async () => {
		try {
			await apiFetch({
				path: getApiPath(`/v1/export/status?type=${type}`),
				method: 'GET',
			}).then((response) => {
				if (isEmpty(confirmationData)) {
					if (
						response.code === 200 &&
						response.hasOwnProperty('data')
					) {
						setExportData(response.data);
					} else {
						throw Error(errorResponse(response?.message));
					}
				}
			});
		} catch (e) {
			showSnackbar(
				e.hasOwnProperty('message') && e.message !== ''
					? e.message
					: __('Unable to export.', 'sublium-subscriptions-for-woocommerce')
			);
		}
	};

	useEffect(() => {
		if (!isEmpty(localData)) {
			setExportData(localData);
			checkExportStatus();
		}
	}, []);

	const onCancel = async (force = false) => {
		const previousExportData = exportData;
		if (force) {
			setExportData({});
		}
		try {
			await apiFetch({
				path: getApiPath(
					`/v1/export/action?type=${type}&action=cancel`
				),
				method: 'POST',
			}).then((response) => {
				if (response.code === 200 && response.hasOwnProperty('data')) {
					const { status = EXPORT_STATUS.ONGOING } = response.data;
					if (status !== EXPORT_STATUS.ERROR) {
						if (get(sublium_app_data, `export_info.${type}`)) {
							delete sublium_app_data.export_info[type];
						}
					}
					if (!force) {
						showSnackbar(__('Export cancelled', 'sublium-subscriptions-for-woocommerce'));
					}
					setExportData({});
				} else {
					throw Error(errorResponse(response?.message));
				}
			});
		} catch (e) {
			setExportData(previousExportData);
			showSnackbar(
				e.hasOwnProperty('message') && e.message !== ''
					? e.message
					: __('Unable to perform action.', 'sublium-subscriptions-for-woocommerce')
			);
		}
	};

	const downloadFile = async () => {
		window.open(
			getSiteURL() +
				'/wp-json/' +
				getApiPath(
					`/v1/export/download?type=${type}&sublium-nonce=${subliumNonce()}&user_id=${getCurrentUserLoggedIn()}`
				),
			'_blank'
		);
	};

	/** Button Action by status */
	const onButtonAction = () => {
		switch (parseInt(exportStatus)) {
			case EXPORT_STATUS.ONGOING:
				showCancelConfirmation();
				break;
			case EXPORT_STATUS.SUCCESS:
				downloadFile();
				break;
			case EXPORT_STATUS.ERROR:
				setShowDetailModal(true);
				break;
		}
	};

	useInterval(() => {
		if (
			!isEmpty(exportData) &&
			exportStatus == EXPORT_STATUS.ONGOING &&
			type !== '' &&
			isEmpty(confirmationData)
		) {
			checkExportStatus();
		}
	}, 5000);

	if (type === '' || isEmpty(exportData)) {
		return <></>;
	}

	const exportPercentage = Math.round((Number(offset) / Number(count)) * 100);

	const handleConfimration = async () => {
		setConfirmationData({ ...confirmationData, isLoading: true });
		await onCancel();
		setConfirmationData({});
	};

	const showCancelConfirmation = () => {
		if (parseInt(exportStatus) !== EXPORT_STATUS.ONGOING) {
			onCancel(true);
			return;
		}
		setConfirmationData({
			ID: ['1'],
			title: {
				name: __('Cancel Export', 'sublium-subscriptions-for-woocommerce'),
			},
			description: sprintf(
				__(
					'You are about to cancel the export. Once canceled, the %s will no longer be available for download.',
					'sublium-subscriptions-for-woocommerce'
				),
				type
			),
			key: 'cancel_export',
		});
	};

	return (
		<>
			<div className={`fk-export-info-wrap fk-status-${exportStatus}`}>
				<div className={'fk-export-info-left'}>
					<div className={'fk-export-status-icon'}>{exportIcon}</div>
					<div className={'fk-export-status-message'}>
						{messageLabel[exportStatus]}
					</div>
					{parseInt(exportStatus) === EXPORT_STATUS.ONGOING ? (
						<span className="fk-status-title">
							{isNaN(exportPercentage) ? 0 : exportPercentage}%
						</span>
					) : null}
				</div>
				<div className={'fk-export-info-right'}>
					<div
						className={'fk-export-status-button'}
						onClick={onButtonAction}
					>
						{buttonLabel[parseInt(exportStatus)]}
					</div>
					{parseInt(exportStatus) !== EXPORT_STATUS.ONGOING && (
						<div
							className={'fk-export-status-dismiss'}
							onClick={showCancelConfirmation}
						>
							<SVGIcon icon={'cross'} size={11} color={'#FFF'} />
						</div>
					)}
				</div>
				{showDetailModal && (
					<Modal
						onRequestClose={() => setShowDetailModal(false)}
						title={sprintf(
							__('Error! Export %ss', 'sublium-subscriptions-for-woocommerce'),
							typeLabel.hasOwnProperty(type)
								? typeLabel[type]
								: type
						)}
						className="fk-admin-modal fk-admin-modal-480 fk-export-info-modal"
					>
						<div className={'fk-export-info-content'}>
							<div className={'fk-export-info-content-bold'}>
								{__(
									'Following reasons while creating file for export',
									'sublium-subscriptions-for-woocommerce'
								)}
							</div>
							<div
								className={'fk-export-info-content-error-list'}
							>
								{!isEmpty(msg) ? (
									msg.map((msgLabel, index) => (
										<li key={index}>{msgLabel}</li>
									))
								) : (
									<li>
										{__(
											'Unable to create export',
											'sublium-subscriptions-for-woocommerce'
										)}
									</li>
								)}
							</div>
						</div>
					</Modal>
				)}
			</div>
			<FkConfirmationModal
				confirmationData={confirmationData}
				setConfirmationData={setConfirmationData}
				onConfirm={handleConfimration}
			/>
		</>
	);
};

export default ExportInfo;
