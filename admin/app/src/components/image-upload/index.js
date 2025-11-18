/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */

import { useState, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import './style.scss';

const ImageUpload = ({ className, image, onChange }) => {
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
			onChange(attachment);
		});

		newFrame.open();
		setFrame(newFrame);
	}, [frame, onChange]);

	const removeImage = useCallback(() => {
		onChange(null);
	}, [onChange]);

	return (
		<>
			{image && (
				<div
					className={classNames(
						'fkcrm-image-upload',
						'has-image',
						className
					)}
				>
					<div className="fkcrm-image-upload__image-preview">
						<img src={image.url} alt="" />
					</div>
					<div className="fkcrm-image-upload__image-action">
						<span onClick={openModal}>
							<SVGIcon icon="edit" size={22} />
						</span>
						<span onClick={removeImage}>
							<SVGIcon icon="trash" />
						</span>
					</div>
				</div>
			)}
			{!image && (
				<div
					className={classNames(
						'fkcrm-image-upload',
						'no-image',
						className
					)}
					onClick={openModal}
				>
					<SVGIcon icon="add-image" size={48} />
					<span>{__('Add Image', 'sublium-subscriptions-for-woocommerce')}</span>
				</div>
			)}
		</>
	);
};

export default ImageUpload;
