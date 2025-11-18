import { Placeholder } from 'SUBLIUM/components';

const SubscriptionEditPlaceholder = () => {
	const renderPlaceholders = (
		count,
		keyPrefix,
		placeholderProps,
		className
	) =>
		[...Array(count)].map((_, index) => (
			<div key={`${keyPrefix}-${index}`} className={className}>
				{placeholderProps.map((props, i) => (
					<Placeholder key={i} {...props} />
				))}
			</div>
		));

	const renderSection = (className, keyPrefix, placeholderProps) => (
		<div className={`${className} fk-mt-36`}>
			<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full">
				<Placeholder h={24} w={200} />
			</div>
			{renderPlaceholders(9, keyPrefix, placeholderProps)}
		</div>
	);

	return (
		<>
			<div className="fk-p-24">
				<div className="fk-subscription-edit__schedule">
					<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full">
						<Placeholder h={24} w={200} />
					</div>
					{renderPlaceholders(3, 'schedule', [
						{ h: 16, w: 100, mb: 8 },
						{ h: 36, w: '100%', br: 8 },
					])}
				</div>
				<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
					<Placeholder h={24} w={200} />
				</div>
				{renderPlaceholders(
					6,
					'details-4',
					[
						{ h: 20, w: 120, mb: 16 },
						{ h: 20, w: 60 },
						{ h: 20, w: 60 },
					],
					'fk-flex fk-space-between fk-g8'
				)}
				<div className="fk-border-bottom-1 fk-pb-8 fk-mb-16 fk-heading-3 fk-mt-36">
					<Placeholder h={24} w={200} />
				</div>
				{renderPlaceholders(1, 'full', [
					{ h: 16, w: 100, mb: 8 },
					{ h: 36, w: '100%', br: 8 },
				])}
			</div>
			<div className="fk-subscription-edit__right is-placeholder fk-p-24">
				<div className="fk-subscription-edit__subscriber-details">
					<div className="fk-flex fk-g8 fk-pb-8 fk-border-bottom-1 fk-w-full">
						<Placeholder h={24} w={200} />
					</div>
					{renderPlaceholders(3, 'subscriber', [
						{ h: 16, w: 100, mb: 8 },
						{ h: 36, w: '100%', br: 8 },
					])}
				</div>
				{renderSection(
					'fk-subscription-edit__shipping-details',
					'shipping-1',
					[
						{ h: 16, w: 100, mb: 8 },
						{ h: 36, w: '100%', br: 8 },
					]
				)}
				{renderSection(
					'fk-subscription-edit__shipping-details',
					'shipping-2',
					[
						{ h: 16, w: 100, mb: 8 },
						{ h: 36, w: '100%', br: 8 },
					]
				)}
			</div>
		</>
	);
};
export default SubscriptionEditPlaceholder;
