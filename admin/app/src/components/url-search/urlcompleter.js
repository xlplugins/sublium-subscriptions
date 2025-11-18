/**
 * External dependencies
 */
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import interpolateComponents from 'interpolate-components';

import isEmpty from 'lodash/isEmpty';

/**
 * Internal dependencies
 */
import { computeSuggestionMatch } from '../../utils';
import { addQueryArgs } from '@wordpress/url';

export default {
	name: 'url',
	className: 'fk-search-fk-tags-result',
	options: (name) =>
		(async (name) => {
			let finalData = [];
			const data = { search: name.search, limit: 10, offset: 0 };
			const result = await apiFetch({
				path: addQueryArgs('/wp/v2/search', data),
				method: 'GET',
			}).then((response) => {
				finalData = response;
				if (!isEmpty(finalData)) {
					finalData = finalData.map((obj) => ({
						key: String(obj.id),
						label: obj.url,
						title: obj.title,
						type: obj.subtype,
					}));
				}
			});

			return finalData;
		})(name),
	isDebounced: true,
	getOptionIdentifier(tag) {
		return tag.key;
	},
	getOptionKeywords(tag) {
		return [tag.label];
	},
	getFreeTextOptions(query, options) {
		/** Don't show tag if exists */
		for (const option of options) {
			if (option.value.label.toLowerCase() === query.toLowerCase()) {
				return [];
			}
		}

		/** Show if not exists */
		const label = (
			<span key="name" className="fk-search-result-name fk-custom">
				{interpolateComponents({
					mixedString: __(
						'Set custom URL : {{query /}}',
						'sublium-subscriptions-for-woocommerce'
					),
					components: {
						query: <>{query}</>,
					},
				})}
			</span>
		);
		const nameOption = {
			key: 'name',
			label,
			value: {
				key: '0',
				label: query,
			},
		};

		return [nameOption];
	},
	getOptionLabel(tag, query) {
		const match = computeSuggestionMatch(tag.label, query) || {};
		return (
			<span
				key="name"
				className="fk-search-result-name fk-url-component"
				aria-label={tag.label}
			>
				{Object.keys(match).length > 0 ? (
					<>
						<div className={'fk-url-data-wrap'}>
							<div className={'fk-url-title'}>
								{tag.hasOwnProperty('title') &&
								!isEmpty(tag.title)
									? tag.title
									: '-'}
							</div>
							<div className={'fk-url-data'}>
								{match.suggestionBeforeMatch}
								<>{match.suggestionMatch}</>
								{match.suggestionAfterMatch}
							</div>
						</div>
						<div className={'fk-type-wrap'}>
							{tag.hasOwnProperty('type') &&
								!isEmpty(tag.type) && (
									<span className={'fk-type-tag'}>
										{tag.type}
									</span>
								)}
						</div>
					</>
				) : (
					tag.label
				)}
			</span>
		);
	},
	getOptionCompletion(tag) {
		return tag;
	},
};
