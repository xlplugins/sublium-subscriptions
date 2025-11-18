import Placeholder from 'SUBLIUM/components/placeholder';
import './style.scss';
import { __ } from '@wordpress/i18n';
import Button from 'SUBLIUM/components/button';
import { ScrollTo, SVGIcon } from 'SUBLIUM/components';
import { goBack } from 'SUBLIUM/packages/navigation';

const PageHeader = ({
	title = '',
	description = '',
	isLoading = false,
	countLoading = false,
	count = 0,
	buttonLabel = '',
	handleBtnClick = () => {},
	buttonLoading,
	actionButtons = null,
	className = '',
	placeHolderWidth = 76,
	showBackButton = false,
	backPath,
}) => {
	return (
		<>
			<ScrollTo />
			{isLoading ? (
				<Placeholder h={30} w={placeHolderWidth} mb={24} />
			) : (
				<div className={`fk-page-header-wrapper ${className}`}>
					<div className={`fk-left-section`}>
						{showBackButton && (
							<Button
								type="no-style"
								onClick={() => goBack(backPath)}
							>
								<SVGIcon icon="arrow-left" size="24" />
							</Button>
						)}
						{description ? (
							<div>
								<div className="fk-flex fk-g8">{title}</div>
								<div
									className="fk-text-2 fk-mt-2 fk-font-normal fk-page-header__description"
									dangerouslySetInnerHTML={{
										__html: description,
									}}
								></div>
							</div>
						) : (
							<div className="fk-flex fk-g8">{title}</div>
						)}
						{count ? (
							<>
								{countLoading ? (
									<Placeholder h={16} w={80} />
								) : (
									<span className="fk-list-count">
										({count}{' '}
										{count < 2
											? __(
													'Result',
													'sublium-subscriptions-for-woocommerce'
												)
											: __(
													'Results',
													'sublium-subscriptions-for-woocommerce'
												)}
										)
									</span>
								)}
							</>
						) : null}
					</div>
					<div className="fk-right-section">
						{buttonLabel ? (
							<>
								{actionButtons}
								<Button
									type="primary"
									label={buttonLabel}
									onClick={handleBtnClick}
									isLoading={buttonLoading}
									disabled={buttonLoading}
								/>
							</>
						) : null}
					</div>
				</div>
			)}
		</>
	);
};

export default PageHeader;
