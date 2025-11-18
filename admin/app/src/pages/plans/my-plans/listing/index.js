/**
 * External dependencies
 */
import { get, noop, isEmpty } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

/**
 * Internal dependencies
 */

import {
	EllipsisMenu,
	MenuItem,
	Pagination,
	Placeholder,
	SVGIcon,
	Tag,
	ToggleControl,
} from 'SUBLIUM/components';
import { Link } from 'SUBLIUM/packages/navigation';
import { getLinkHref, getMoment, getPlanPath } from 'SUBLIUM/utils';
import ListingPlaceholder from './placeholder';
import PublishingModal from '../publishingModal';
import './style.scss';
import { PlansDispatchers } from 'SUBLIUM/store/features/plans';

const PlanListing = ({
	items,
	onAction = noop,
	query = {},
	rowsPerPage,
	onQueryChange = noop,
	onPageChange,
	totalRows,
	actions,
	isLoading,
	search,
	isFirstLoading,
}) => {
	const { setPgDetails } = PlansDispatchers();

	const getSortedPlans = (subItems, planOrder = []) => {
		return subItems.sort((a, b) => {
			if (planOrder.length === 0) return 0;
			const indexA = planOrder.indexOf(a.id);
			const indexB = planOrder.indexOf(b.id);
			return indexA - indexB;
		});
	};

	const renderNoResults = () => (
		<div className="fk-flex fk-center fk-plans-listing-no-results">
			<SVGIcon icon="no-search-result" width="206" height="190" />
		</div>
	);

	const renderTags = (item, className = '', tagClassName) => (
		<div className={classNames('fk-flex fk-g8', className)}>
			{item.tags.map((tag, index) => (
				<Tag
					content={tag.content}
					type={tag.type}
					key={index}
					className={tagClassName}
				/>
			))}
		</div>
	);

	const renderItemMenu = (item) => (
		<EllipsisMenu
			popoverProps={{ align: 'start' }}
			renderContent={({ onToggle }) => (
				<>
					{!item.isSticky && (
						<MenuItem
							isClickable
							onInvoke={() => {
								onToggle();
								setPgDetails({
									title: item.title,
									type: item.type,
									type_label: item.type_label,
								});
								onAction('edit', { id: item.id });
							}}
						>
							{__(
								'Edit',
								'sublium-subscriptions-for-woocommerce'
							)}
						</MenuItem>
					)}
					<MenuItem
						isClickable
						onInvoke={() => {
							onAction('duplicate', {
								id: item.id,
								title: item.title,
							});
							onToggle();
						}}
					>
						{__(
							'Duplicate',
							'sublium-subscriptions-for-woocommerce'
						)}
					</MenuItem>
					<MenuItem
						isClickable
						onInvoke={() => {
							onToggle();
							onAction('delete', { id: item.id });
						}}
						className="is-delete"
					>
						{__('Delete', 'sublium-subscriptions-for-woocommerce')}
					</MenuItem>
				</>
			)}
		/>
	);

	const renderItemDetails = (item) => (
		<div className="fk-flex fk-g8 fk-text-light fk-ml-36 fk-lh-16">
			{__('Created ', 'sublium-subscriptions-for-woocommerce')}
			{getMoment(item.created_on).fromNow()}
			<svg
				width="4"
				height="4"
				viewBox="0 0 4 4"
				fill="none"
				xmlns="http://www.w3.org/2000/svg"
			>
				<circle cx="2" cy="2" r="2" fill="#82838E" />
			</svg>
			{__('Last Edited ', 'sublium-subscriptions-for-woocommerce')}
			{getMoment(item.updated_on).fromNow()}
		</div>
	);

	const renderSubItemControls = (item, subItem, isFirst, isLast) => (
		<div className="fk-flex fk-column fk-g4">
			<span
				onClick={() =>
					!isFirst &&
					onAction('subitem_up', {
						id: item.id,
						subId: subItem.id,
						order: get(item, 'plan_order', []),
					})
				}
				style={{ height: 12 }}
				className={classNames('fk-cursor-pointer', {
					'fk-disabled': isFirst,
				})}
			>
				<svg
					width="12"
					height="7"
					viewBox="0 0 12 7"
					fill="none"
					xmlns="http://www.w3.org/2000/svg"
				>
					<path
						d="M0.131802 6.6182C0.307538 6.79393 0.592462 6.79393 0.768198 6.6182L6 1.3864L11.2318 6.6182C11.4075 6.79393 11.6925 6.79393 11.8682 6.6182C12.0439 6.44246 12.0439 6.15754 11.8682 5.9818L6.3182 0.431803C6.14246 0.256067 5.85754 0.256067 5.6818 0.431803L0.131802 5.9818C-0.043934 6.15754 -0.043934 6.44246 0.131802 6.6182Z"
						fill="#353030"
					/>
				</svg>
			</span>
			<span
				onClick={() =>
					!isLast &&
					onAction('subitem_down', {
						id: item.id,
						subId: subItem.id,
						order: get(item, 'plan_order', []),
					})
				}
				style={{ height: 12 }}
				className={classNames('fk-cursor-pointer', {
					'fk-disabled': isLast,
				})}
			>
				<svg
					width="12"
					height="7"
					viewBox="0 0 12 7"
					fill="none"
					xmlns="http://www.w3.org/2000/svg"
				>
					<path
						d="M0.131802 0.381802C0.307538 0.206066 0.592462 0.206066 0.768198 0.381802L6 5.6136L11.2318 0.381802C11.4075 0.206066 11.6925 0.206066 11.8682 0.381802C12.0439 0.557538 12.0439 0.842462 11.8682 1.0182L6.3182 6.5682C6.14246 6.74393 5.85754 6.74393 5.6818 6.5682L0.131802 1.0182C-0.043934 0.842462 -0.043934 0.557538 0.131802 0.381802Z"
						fill="#353030"
					/>
				</svg>
			</span>
		</div>
	);

	const renderSubItems = (item) => {
		const sortedSubItems = getSortedPlans(
			get(item, 'subItems', []),
			get(item, 'plan_order', [])
		);

		return sortedSubItems.map((subItem, index) => {
			const isFirst = index === 0;
			const isLast = index === sortedSubItems.length - 1;

			return (
				<div
					key={`plan-listing-sub-${item.id}-${subItem.id}`}
					className="fk-plans-listing__sub-item fk-flex fk-space-between fk-g24"
				>
					<div className="fk-flex fk-space-between fk-g24">
						<div>
							<span className="fk-text-2">{subItem.title}</span>
							<div className="fk-text-light">{subItem.desc}</div>
							{subItem.tags &&
								renderTags(subItem.tags, 'fk-mt-10', 'br-4')}
						</div>
					</div>
					<div>
						{renderSubItemControls(item, subItem, isFirst, isLast)}
					</div>
				</div>
			);
		});
	};

	const renderItem = (item) => (
		<div
			key={`plan-listing-${item.id}`}
			className={classNames('fk-plans-listing__item fk-w-full', {
				'is-sticky': item.isSticky,
			})}
		>
			<div className="fk-flex fk-space-between fk-g24">
				<div className="fk-plans-listing__item-left">
					<div className="fk-flex fk-g12">
						{renderItemMenu(item)}
						<Link
							href={getPlanPath(item.id)}
							className="fk-plans-listing__item-title fk-text-3 fk-bold"
							onClick={() =>
								setPgDetails({
									title: item.title,
									type: item.type,
									type_label: item.type_label,
								})
							}
						>
							{item.title}
						</Link>
						{item.tags && renderTags(item)}
					</div>
					{renderItemDetails(item)}
				</div>
			</div>
			{renderSubItems(item)}
		</div>
	);

	const renderListing = () => {
		if (isEmpty(items)) return renderNoResults();
		return (
			<div className="fk-plans-listing fk-flex fk-column fk-g24 fk-align-start">
				{items.map(renderItem)}
			</div>
		);
	};

	return (
		<div className="fk-plans-listing-wrap">
			{!(isEmpty(search) && !isLoading && isEmpty(items)) && (
				<div className="fk-plans-listing-actions fk-flex fk-g8">
					{isFirstLoading ? (
						<Placeholder w={240} h={36} br={12} />
					) : (
						actions
					)}
				</div>
			)}
			{isLoading ? <ListingPlaceholder /> : renderListing()}
			<Pagination
				key={parseInt(query.paged, 10) || 1}
				page={parseInt(query.paged, 10) || 1}
				perPage={rowsPerPage}
				total={totalRows}
				onPageChange={onPageChange}
				onPerPageChange={onQueryChange('per_page')}
				className="fk-mt-16"
			/>
		</div>
	);
};

export default PlanListing;
