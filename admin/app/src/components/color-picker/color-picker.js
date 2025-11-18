/**
 * External dependencies
 */
import { HexColorInput, HexColorPicker } from 'react-colorful';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import SVGIcon from '../svg-icon';
import Button from '../button';

const ColorPicker = ({ color, onChangeComplete, onSave, onDelete }) => {
	return (
		<div className="color-picker-container">
			<div className="color-picker">
				<HexColorPicker color={color} onChange={onChangeComplete} />
			</div>

			<div className="color-input-container fk-flex fk-space-between">
				<div className="fk-flex fk-g8">
					<div className="fk-text-control-wrap">
						<HexColorInput
							color={color}
							onChange={onChangeComplete}
							prefixed
							alpha
							type="text"
							className="color-input"
						/>
					</div>
					{onDelete && (
						<span onClick={() => onDelete()}>
							<SVGIcon icon="trash" size="16" />
						</span>
					)}
					<span
						className="fk-flex fk-g8 fk-cursor-pointer"
						onClick={() => onChangeComplete('')}
					>
						<SVGIcon icon="refresh" size="14" />
					</span>
				</div>
				{onSave && (
					<Button
						size="sm"
						type="primary"
						onClick={onSave}
						style={{ background: '#353030' }}
					>
						{__('Save', 'sublium-subscriptions-for-woocommerce')}
					</Button>
				)}
			</div>
		</div>
	);
};
export default ColorPicker;
