import { useCallback, useState } from '@wordpress/element';
import './style.scss';
import { __ } from '@wordpress/i18n';
import { get, noop } from 'lodash';
import FkColorPicker from '../color-picker';
import SVGIcon from '../svg-icon';
import classNames from 'classnames';
import Button from '../button';

const typeOptions = [
	{
		key: 'color',
		label: __('Color', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'image',
		label: __('Image', 'sublium-subscriptions-for-woocommerce'),
	},
];

const FkBackgroundControl = ({
	label = __('Background', 'sublium-subscriptions-for-woocommerce'),
	value = {},
	onChange = noop,
}) => {
	const [type, setType] = useState(
		get(value, 'image.url') ? 'image' : 'color'
	);
	const [frame, setFrame] = useState(null);

	const openModal = useCallback(() => {
		if (frame) {
			frame.open();
			return;
		}

		const newFrame = wp.media({
			title: __('Select or upload image', 'sublium-subscriptions-for-woocommerce'),
			button: {
				text: __('Select', 'sublium-subscriptions-for-woocommerce'),
			},
			library: {
				type: 'image',
			},
			multiple: false,
		});

		newFrame.on('select', () => {
			const attachment = newFrame
				.state()
				.get('selection')
				.first()
				.toJSON();
			onChange({ ...value, image: { url: attachment.url } });
		});

		newFrame.open();
		setFrame(newFrame);
	}, [frame, onChange]);

	const renderLabel = () => {
		return (
			<div className="fk-flex fk-g16 fk-space-between fk-mb-4">
				<div className="fk-background-control__label">{label}</div>
				<div className="fk-backgorund-contorl__type-switcher fk-flex fk-border-1 fk-br-8 fk-overflow-hidden">
					{typeOptions.map((option) => (
						<div
							key={option.key}
							className={classNames(
								'fk-background-control__type-switcher__option fk-flex fk-cursor-pointer',
								{
									'is-active': type === option.key,
								}
							)}
							onClick={() => setType(option.key)}
						>
							{option.label}
						</div>
					))}
				</div>
			</div>
		);
	};

	return (
		<div className="fk-background-control">
			{renderLabel()}
			<div className="fk-background-control__content">
				{type === 'color' && (
					<FkColorPicker
						value={value.color || ''}
						onChange={(color) => onChange({ ...value, color })}
						className="fk-h-36"
					/>
				)}
				{type === 'image' &&
					(get(value, 'image.url') ? (
						<div className="fk-relative">
							<img
								src={get(value, 'image.url')}
								alt={get(value, 'image.alt')}
								className="fk-background-control__image-picker__image fk-br-12 fk-border-1"
							/>
							<div className="fk-background-control__image-picker__action fk-flex fk-g8">
								<Button
									type="light"
									size="sm"
									onClick={openModal}
									className="fk-background-control__image-picker__edit-button"
								>
									<SVGIcon icon="edit" size="16" />
								</Button>
								<Button
									type="light"
									size="sm"
									onClick={() =>
										onChange({ ...value, image: null })
									}
									className="fk-background-control__image-picker__delete-button"
								>
									<SVGIcon icon="trash" size="16" />
								</Button>
							</div>
						</div>
					) : (
						<div
							className="fk-background-control__image-picker fk-h-36 fk-flex fk-g8 fk-center fk-p-8 fk-border-1 fk-br-8 fk-cursor-pointer"
							onClick={openModal}
						>
							<SVGIcon icon="upload" size="16" />
							{__('Upload Image', 'sublium-subscriptions-for-woocommerce')}
						</div>
					))}
			</div>
		</div>
	);
};

export default FkBackgroundControl;
