/**
 * External dependencies
 */
import { get, isEmpty, noop } from 'lodash';

/**
 * Wordpress dependencies
 */
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';
import { apiService } from 'SUBLIUM/api/apiServices';
import {
	EllipsisMenu,
	MenuItem,
	Placeholder,
	SVGIcon,
	TextEditor,
	Timeline,
	useSnackbar,
} from 'SUBLIUM/components';
import { currentUserId, getCurrentUserName } from 'SUBLIUM/utils';
import { getFormattedDateTime } from 'SUBLIUM/components/utils';
import {
	ConfirmationDispatchers,
	ConfirmationSelectors,
} from 'SUBLIUM/store/features/confirmation';
import classNames from 'classnames';

const FkTimeline = ({ className, timeline, createActivity, creating }) => {
	const [comment, setComment] = useState('');
	const { data, loading, error } = timeline;
	const { setConfirmationData } = ConfirmationDispatchers();

	const getCurrentUserActivity = (item) => {
		let message = get(item, 'activity_text', '-');
		const userName = get(item, 'contact.name', '');
		const userType = get(item, 'user_type', '');
		if (message && parseInt(userType) === 2 && userName) {
			message = `${message} ${__('by', 'sublium-subscriptions-for-woocommerce')} <a href="/wp-admin/user-edit.php?user_id=${item.user_id}" target="_blank" rel="noopener noreferrer">${userName}</a>`;
		}
		return {
			icon: 'dot',
			body: (
				<div className="fk-flex fk-space-between fk-align-start fk-w-full">
					<div>
						<div
							className="fk-text-2 fk-text-normal"
							dangerouslySetInnerHTML={{
								__html: message,
							}}
						></div>
						<div>
							{getCurrentUserName()} at{' '}
							{getFormattedDateTime(get(item, 'created_at'))}
						</div>
					</div>
					<EllipsisMenu
						popoverProps={{ align: 'end' }}
						renderContent={({ onToggle }) => (
							<>
								<MenuItem
									isClickable
									onInvoke={() => {
										onToggle();
										setConfirmationData({
											ID: [item.id],
											title: {
												name: __(
													'Delete Activity',
													'sublium-subscriptions-for-woocommerce'
												),
											},
											description: __(
												'You are about to delete this activity. Once deleted, it will no longer be available.',
												'sublium-subscriptions-for-woocommerce'
											),
											key: 'delete_activity',
										});
									}}
								>
									{__('Delete', 'sublium-subscriptions-for-woocommerce')}
								</MenuItem>
							</>
						)}
					/>
				</div>
			),
		};
	};

	const getTimelineData = (items) => {
		return items.map((item) =>
			item.user_id == currentUserId && item.action == 7
				? getCurrentUserActivity(item)
				: {
						title: (
							<div
								dangerouslySetInnerHTML={{
									__html: get(item, 'activity_text'),
								}}
							></div>
						),
						icon: 'dot',
						body: (
							<div>
								{getFormattedDateTime(get(item, 'created_at'))}
							</div>
						),
					}
		);
	};

	if (loading) {
		return (
			<>
				<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
					<Placeholder h={24} w={200} />
				</div>
				<Placeholder h={200} w={'100%'} br={8} />
				<div className="fk-flex fk-column fk-g24 fk-align-start fk-mt-16">
					{[...Array(4)].map((_, index) => (
						<div key={`details-5-${index}`}>
							<Placeholder h={24} w={200} mb={8} />
							<Placeholder h={24} w={'80%'} />
						</div>
					))}
				</div>
			</>
		);
	}

	return (
		<div className={classNames('fk-timeline-wrap', className)}>
			<div className="fk-border-bottom-1 fk-flex fk-g8 fk-pb-8 fk-heading-3 fk-mb-16 fk-mt-36 fk-lh-24">
				<span className="fk-flex fk-center fk-p-4 fk-w-28 fk-h-28 fk-br-round fk-bg-grey">
					<SVGIcon icon="recent-activity" size="20" />
				</span>
				{__('Timeline', 'sublium-subscriptions-for-woocommerce')}
			</div>
			<TextEditor
				value={comment}
				type={2}
				onChange={(val) => setComment(val)}
				placeholder={__('Leave a comment', 'sublium-subscriptions-for-woocommerce')}
				action={() => {
					createActivity(comment);
					setComment('');
				}}
				className=""
				isEdit={false}
				isLoading={creating}
			/>
			<Timeline steps={getTimelineData(data)} />
		</div>
	);
};

export default FkTimeline;

export const useTimeline = ({
	id,
	isLoaded,
	slug = `/v1/subscription-activity/${id}`,
	showSampleData = false,
	getSampleData = noop,
}) => {
	const [timeline, setTimeline] = useState({
		data: [],
		loading: false,
		error: null,
	});
	const [creating, setCreating] = useState(false);
	const { showSnackbar } = useSnackbar();
	const { confirmationData } = ConfirmationSelectors();
	const { setConfirmationData } = ConfirmationDispatchers();

	const updateTimeline = (data) => {
		setTimeline((prev) => ({ ...prev, ...data }));
	};

	const fetchTimeline = async () => {
		// Always show sample data in lite mode
		updateTimeline({ loading: false, data: getSampleData() });
		return;

	};

	useEffect(() => {
		if (isLoaded) {
			fetchTimeline();
		}
	}, [isLoaded]);

	const createActivity = async (msg) => {
		// Cannot create activity in lite mode (sample data only)
		return;
		try {
			setCreating(true);
			const data = await apiService(`${slug}`, 'POST', {
				message: msg,
			});
			updateTimeline({
				data: [data.item, ...timeline.data],
			});
			setCreating(false);
		} catch (error) {
			console.log(error);
			showSnackbar(error.message);
			setCreating(false);
		}
	};

	const deleteActivity = async (itemId) => {
		// Cannot delete activity in lite mode (sample data only)
		return;
		try {
			setConfirmationData({ ...confirmationData, isLoading: true });
			await apiService(`${slug}/delete/${itemId}`, 'DELETE');
			updateTimeline({
				data: timeline.data.filter((item) => item.id != itemId),
			});
			setConfirmationData({});
		} catch (error) {
			console.log(error);
			showSnackbar(error.message);
			setConfirmationData({});
		}
	};

	return {
		timeline,
		createActivity,
		deleteActivity,
		creating,
		fetchTimeline,
	};
};
