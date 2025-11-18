/**
 * External dependencies
 */
import { isEmpty } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useState, useEffect, useRef, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import {
	Button,
	SVGIcon,
	FkLoader,
	useSnackbar,
	Notice,
} from 'SUBLIUM/components';
import { logsSelectors, logsDispatchers } from 'SUBLIUM/store/features/logs';
import { useParams } from 'react-router-dom';
import { apiService } from 'SUBLIUM/api/apiServices';
import { goBack, updateQueryString } from 'SUBLIUM/packages/navigation';
import ConfirmationModal from 'SUBLIUM/pages/components/confirmation-modal';
import useActions from '../actions';

const LogDetails = () => {
	const { filename } = useParams();
	const [content, setContent] = useState('');
	const [offset, setOffset] = useState(0);
	const [end, setEnd] = useState(false);
	const [loadingMore, setLoadingMore] = useState(false);
	const contentRef = useRef(null);
	const { showSnackbar } = useSnackbar();

	const { fetchCurrentLog, resetCurrentLog } = logsDispatchers();
	const { currentLog, currentLogLoading, currentLogError } = logsSelectors();

	// Use shared actions hook with redirect on delete
	const { handleExport, handleDelete, onConfirm } = useActions({
		onDeleteSuccess: () => {
			updateQueryString({}, '/settings/logs', {});
		},
		mode: 'details',
	});

	useEffect(() => {
		if (filename) {
			fetchCurrentLog(filename);
		}

		return () => {
			resetCurrentLog();
			setContent('');
			setOffset(0);
			setEnd(false);
		};
	}, [filename]);

	useEffect(() => {
		if (currentLog && currentLog.content) {
			setContent(currentLog.content);
			setEnd(currentLog.end || false);
			setOffset(currentLog.offset || 0);
		}
	}, [currentLog]);

	const loadMore = useCallback(() => {
		if (loadingMore || end || !filename) return;

		setLoadingMore(true);
		apiService(`/v1/logger/file/${filename}?offset=${offset}`)
			.then((res) => {
				setContent((prev) => prev + res.content);
				setEnd(res.end);
				setOffset(res.offset || offset);
				setLoadingMore(false);
			})
			.catch((e) => {
				console.log(e);
				setLoadingMore(false);
				showSnackbar(e.msg || e.message);
			});
	}, [loadingMore, end, filename, offset]);

	const handleScroll = useCallback(() => {
		if (!contentRef.current) return;

		const { scrollTop, scrollHeight, clientHeight } = contentRef.current;
		const scrollThreshold = 100;

		if (scrollHeight - scrollTop - clientHeight < scrollThreshold) {
			loadMore();
		}
	}, [loadMore]);

	// Get log name for display
	const logName = filename ? filename.replace('.log', '') : '';

	const renderHeader = () => {
		const displayName = logName || __('Log Details', 'sublium-subscriptions-for-woocommerce');
		return (
			<div className="fk-page-header-wrapper">
				<div className="fk-flex fk-g12 fk-heading-2">
					<Button
						type="no-style"
						onClick={() => goBack('/settings/logs')}
					>
						<SVGIcon icon="arrow-left" size="24" />
					</Button>
					{displayName}
				</div>
				<div className="fk-flex fk-g12">
					<Button
						type="light"
						size="sm"
						onClick={() => handleExport(filename, logName)}
					>
						<SVGIcon icon="export" size="16" />
						{__('Export', 'sublium-subscriptions-for-woocommerce')}
					</Button>
					<Button
						type="light"
						size="sm"
						onClick={() => handleDelete(filename, logName)}
					>
						<SVGIcon icon="trash" size="16" />
						{__('Delete File', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				</div>
			</div>
		);
	};

	return (
		<div className="fk-logs-details">
			{renderHeader()}
			{currentLogError && (
				<Notice
					status="error"
					text={currentLogError}
					className="fk-mt-8"
					isdismissable={false}
				/>
			)}
			{currentLogLoading ? (
				<div className="fk-logs-details__content fk-flex fk-center fk-mt-8 fk-border-1 fk-br-8 fk-bg-grey-4 fk-p-24">
					<FkLoader size="lg" />
				</div>
			) : content ? (
				<div
					className="fk-logs-details__content fk-mt-8 fk-border-1 fk-br-8 fk-bg-grey-4 fk-p-24"
					ref={contentRef}
					onScroll={handleScroll}
				>
					{content}
					{loadingMore && !end && (
						<div className="fk-flex fk-center fk-mt-16">
							<FkLoader size="lg" />
						</div>
					)}
				</div>
			) : (
				<div className="fk-logs-details__empty fk-mt-16 fk-border-1 fk-br-8 fk-bg-grey-4 fk-flex fk-column">
					<SVGIcon icon="no-search" height="80" width="110" />
					<div className="fk-mt-8 fk-text-7 fk-text-light fk-bold">
						{__(
							'No content available in this log file.',
							'sublium-subscriptions-for-woocommerce'
						)}
					</div>
				</div>
			)}
			<ConfirmationModal onConfirm={onConfirm} />
		</div>
	);
};

export default LogDetails;
