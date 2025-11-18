import Search from '../search';
import { __ } from '@wordpress/i18n';
import { isUndefined, isEmpty, isArray, has } from 'lodash';

import urlCompleter from './urlcompleter';
import validator from 'validator';
import SVGIcon from '../svg-icon';
import useSnackbar from 'SUBLIUM/components/snackbar';
import './style.scss';
import SelectControl from '../select';

const URLSearch = (props) => {
	const {
		title = '',
		setValue,
		url = '',
		showOverview = false,
		minimalOverview = false,
		placeholder = '',
	} = props;
	const searchTerm = title;

	const { showSnackBar } = useSnackbar();

	const searchedLabels = !isEmpty(searchTerm)
		? [
				{
					key: 0,
					label: searchTerm,
					fkLabelSource: 'fkcrm_url',
					isSearchTerm: true,
				},
			]
		: [];

	const onSearchChange = async (data) => {
		if (!isArray(data) || isEmpty(data)) {
			setValue('');
			return;
		}
		if (!isEmpty(data)) {
			const temp = data[data.length - 1];
			data = [];
			data[0] = temp;
		}
		/** Get Search from Search Tag */
		const searchList = data.find((list) => has(list, 'key'));

		/** If search term is same as old */
		const newSearchTerm = !isUndefined(searchList)
			? searchList.label.trim()
			: '';

		if (validator.isURL(newSearchTerm)) {
			if (
				searchList.hasOwnProperty('key') &&
				parseInt(searchList.key) === 0 &&
				isEmpty(searchList.title)
			) {
				searchList.title = 'Custom URL';
			}
			setValue(searchList);
		} else {
			showSnackBar(__('Not a valid Url', 'sublium-subscriptions-for-woocommerce'));
		}
	};

	const filledState = () => {
		if (minimalOverview) {
			return (
				<div className={'fk-url-overview-2'}>
					<div className={'url-value'}>
						{!isEmpty(url) ? (
							<a
								className="fk-a-no-underline"
								target={'_blank'}
								href={
									title === 'Custom URL' &&
									!url.includes('http')
										? '//' + url
										: url
								}
								rel="noreferrer"
							>
								{url + ' '}
							</a>
						) : (
							'-'
						)}
					</div>
					<div
						className={'url-close-icon'}
						onClick={() => {
							setValue('');
						}}
					>
						<SVGIcon icon={'cross'} color={'#353030'} size={'20'} />
					</div>
				</div>
			);
		}

		return (
			<div className={'fk-url-overview'}>
				<div className={'url-title'}>{title}</div>
				<div className={'url-value'}>
					{!isEmpty(url) ? (
						<a
							className="fk-a-no-underline"
							target={'_blank'}
							href={
								title === 'Custom URL' && !url.includes('http')
									? '//' + url
									: url
							}
							rel="noreferrer"
						>
							{url + ' '}
							<span style={{ height: '15px' }}>
								<SVGIcon icon={'link'} size={15} />
							</span>
						</a>
					) : (
						'-'
					)}
				</div>
				<div
					className={'url-close-icon'}
					onClick={() => {
						setValue('');
					}}
				>
					<SVGIcon icon={'cross'} color={'#353030'} size={'20'} />
				</div>
			</div>
		);
	};

	return (
		<>
			{url === '' || !showOverview ? (
				<SelectControl
					className={'fk-url-component'}
					autocompleter={urlCompleter}
					multiple={true}
					isSearchable
					allowFreeTextSearch={true}
					inlineTags
					selected={searchedLabels}
					onChange={onSearchChange}
					onRemoveTag={() => {
						setValue('');
					}}
					placeholder={
						placeholder === ''
							? __('Search URL', 'sublium-subscriptions-for-woocommerce')
							: placeholder
					}
					disabled={false}
				/>
			) : (
				filledState()
			)}
		</>
	);
};

export default URLSearch;
