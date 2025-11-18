/**
 * External dependencies
 */
import { isEmpty, noop } from 'lodash';

/**
 * WordPress dependencies
 */
import { TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { getApiPath } from 'SUBLIUM/utils';
import { useSnackbar, Modal } from 'SUBLIUM/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import './style.scss';
import SVGIcon from 'SUBLIUM/components/svg-icon';

const MergeTagModal = (props) => {
	const {
		isOpen,
		setOpenTags,
		onMergeTagsLoaded = noop,
		onMergeTagSelected = noop,
	} = props;
	const [search, setSearch] = useState('');
	const [selectedTab, setTab] = useState('all');
	const [mergeTags, setMergeTags] = useState([]);
	const [isLoading, setLoading] = useState(true);
	const { showSnackbar } = useSnackbar();
	const abortControllerRef = useRef(new AbortController());

	useEffect(() => {
		if (!isOpen) {
			setSearch('');
			if (!isEmpty(mergeTags)) {
				setTab(Object.keys(mergeTags)[0]);
			}
		}
	}, [isOpen]);

	const fetchMergeTags = async () => {
		await apiFetch({
			path: getApiPath(`/v1/merge-tags`),
			method: 'GET',
			signal: abortControllerRef.current.signal,
		})
			.then((response) => {
				if (response.code === 200) {
					setMergeTags(response.data);
					onMergeTagsLoaded(response.data);
					setLoading(false);
				}
			})
			.catch((e) => {
				console.log(e);
			});
	};

	useEffect(() => {
		return () => {
			abortControllerRef.current.abort();
		};
	}, []);

	useEffect(() => {
		if (isOpen && isEmpty(mergeTags)) {
			fetchMergeTags();
		}
	}, [isOpen]);

	const copyTagToClipBoard = (tag) => {
		const el = document.createElement('textarea');
		el.value = tag;
		document.body.appendChild(el);
		el.select();
		document.execCommand('copy');
		document.body.removeChild(el);

		showSnackbar(__('Merge tag copied.', 'sublium-subscriptions-for-woocommerce'));
		try {
			onMergeTagSelected(tag);
		} catch (e) {}
		setOpenTags(false);
	};

	useEffect(() => {
		setSearch('');
		setTab('all');
	}, [isOpen]);

	const tabs = Object.keys(mergeTags);

	const getTabTags = () => {
		let tagsAvailable = [];
		if (!isEmpty(selectedTab) && selectedTab !== 'all') {
			tagsAvailable = mergeTags[selectedTab];
		} else {
			Object.entries(mergeTags).map(([key, tags]) => {
				tagsAvailable = { ...tagsAvailable, ...tags };
			});
		}
		if (search !== '') {
			let searchFilterData = [];
			Object.keys(tagsAvailable).map((key) => {
				if (
					tagsAvailable[key].tag_name
						.toLowerCase()
						.indexOf(search.toLowerCase()) != -1 ||
					tagsAvailable[key].tag_description
						.toLowerCase()
						.indexOf(search.toLowerCase()) != -1
				) {
					const tag = {};
					tag[key] = tagsAvailable[key];
					searchFilterData = { ...searchFilterData, ...tag };
				}
			});
			tagsAvailable = searchFilterData;
		}

		return (
			<div className="sublium-merge-tag-list">
				<table>
					<tbody>
						{isEmpty(tagsAvailable) ? (
							<tr>
								<td className={'sublium-no-merge-tag'}>
									{__('No merge tags available', 'sublium-subscriptions-for-woocommerce')}
								</td>
							</tr>
						) : (
							Object.values(tagsAvailable)
								.sort((a, b) => a.priority - b.priority)
								.map((data, indx) => {
									return (
										<tr key={indx}>
											<td>
												<span className="sublium-tag-label">
													{data.tag_description}
												</span>
											</td>
											<td>
												<span
													className="sublium-tag-slug"
													onClick={() =>
														onMergeTagSelected(
															'{{' +
																data.tag_name +
																'}}'
														)
													}
												>
													{'{{' +
														data.tag_name +
														'}}'}
												</span>
											</td>
											<td>
												<div
													className={
														'fk-cursor-pointer'
													}
													onClick={() =>
														copyTagToClipBoard(
															'{{' +
																data.tag_name +
																'}}'
														)
													}
													title={__(
														'Copy',
														'sublium-subscriptions-for-woocommerce'
													)}
												>
													<SVGIcon
														color={'#353030'}
														icon={'copy'}
													/>
												</div>
											</td>
										</tr>
									);
								})
						)}
					</tbody>
				</table>
			</div>
		);
	};

	const getLoadingRow = () => {
		return (
			<div className="sublium-merge-tag-list fk-placeholder">
				<table>
					<tbody>
						{[1, 2, 3, 4, 5].map((indx) => (
							<tr key={indx}>
								<td>
									<span className="sublium-tag-label">
										<div
											className={
												'fk-placeholder-temp sublium-h-15 sublium-w-60'
											}
										/>
									</span>
								</td>
								<td>
									<div
										className={
											'fk-placeholder-temp sublium-h-15 sublium-w-120'
										}
									/>
								</td>
								<td>
									<div
										className={
											'fk-placeholder-temp sublium-h-15 sublium-w-30'
										}
									/>
								</td>
							</tr>
						))}
					</tbody>
				</table>
			</div>
		);
	};

	const getMergeTagContent = () => {
		return (
			<div className={'sublium-merge-tab'}>
				<div className="sublium-merge-header">
					<div
						className={
							'sublium-header-option ' +
							(selectedTab == 'all' ? 'active' : '')
						}
						onClick={() => setTab('all')}
					>
						{__('All', 'sublium-subscriptions-for-woocommerce')}
					</div>
					{tabs &&
						tabs.map((tab, indx) => (
							<div
								key={indx}
								className={
									'sublium-header-option ' +
									(tab == selectedTab ? 'active' : '')
								}
								onClick={() => setTab(tab)}
							>
								{tab}
							</div>
						))}
				</div>
				{isLoading ? <>{getLoadingRow()}</> : getTabTags()}
			</div>
		);
	};

	return isOpen ? (
		<Modal
			title={__('Merge Tags', 'sublium-subscriptions-for-woocommerce')}
			shouldCloseOnClickOutside={true}
			shouldCloseOnEsc={true}
			onRequestClose={() => setOpenTags(false)}
			hideHeader={true}
			className={'sublium-crm-merge-tag-model sublium-admin-modal'}
		>
			<div className="sublium-merge-tag-header">
				<div className="sublium-modal-title">
					{__('Merge Tags', 'sublium-subscriptions-for-woocommerce')}
				</div>
				<div className="sublium-modal-search-wrap">
					<div className={'sublium-component-search-control'}>
						<SVGIcon icon={'search'} size={15} />
						<TextControl
							className="sublium-merge-tag-search"
							value={search}
							onChange={(val) => setSearch(val)}
							autoComplete={'off'}
							placeholder={__('Search by name', 'sublium-subscriptions-for-woocommerce')}
						/>
					</div>
				</div>
				<div
					className={'sublium-flex fk-cursor-pointer'}
					onClick={() => setOpenTags(false)}
				>
					<SVGIcon icon={'cross'} size={20} />
				</div>
			</div>
			<div className={'sublium-merge-tag-body'}>
				{getMergeTagContent()}
			</div>
		</Modal>
	) : (
		''
	);
};

export default MergeTagModal;
