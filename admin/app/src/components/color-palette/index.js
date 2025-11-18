/**
 * External dependencies
 */
import classNames from 'classnames';

/**
 * Internal dependencies
 */
import './style.scss';

const ColorPalette = ({ colors, onChange, title, value }) => {
	return (
		<div className="fk-color-palette">
			{title && <div className="palette-title">{title}</div>}
			<div className="fk-color-grid">
				{colors.map((color, i) => (
					<button
						type="button"
						key={`color-${color.name}-${i}`}
						className={classNames('fk-color-swatch', {
							'is-selected': value === color.color,
						})}
						style={{ backgroundColor: color.color }}
						onClick={() => onChange(color.color)}
						title={color.name}
					/>
				))}
			</div>
		</div>
	);
};

export default ColorPalette;
