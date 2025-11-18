/**
 * Internal dependencies
 */
import { FontSizeControl } from './formats/fontsize';
import { TextColorControl } from './formats/color';
import { Fragment } from '@wordpress/element';

const Toolbar = (props) => {
	const {
		id,
		formats = ['bold', 'italic', 'underline', 'ul', 'ol'],
		enableFontSize = false,
		enableTextColor = false,
		fontSizes = [],
		selectedSize = '16px',
		selectedColor = '',
		onSizeChange = () => {},
		onColorChange = () => {},
	} = props;

	// Render formats in the exact order they're passed
	const renderFormatButton = (format, index, groupIndex) => {
		const key = `${groupIndex}-group-${index}`;
		switch (format) {
			case 'bold':
				return <button className="ql-bold" key={key}></button>;
			case 'italic':
				return <button className="ql-italic" key={key}></button>;
			case 'underline':
				return <button className="ql-underline" key={key}></button>;
			case 'ol':
				return (
					<button
						className="ql-list"
						value="ordered"
						key={key}
					></button>
				);
			case 'ul':
				return (
					<button
						className="ql-list"
						value="bullet"
						key={key}
					></button>
				);
			case 'link':
				return <button className="ql-link" key={key}></button>;
			case 'image':
				return <button className="ql-image" key={key}></button>;
			case 'align':
			case 'textAlign':
				return (
					<Fragment key={key}>
						<button className="ql-align" value=""></button>
						<button className="ql-align" value="center"></button>
						<button className="ql-align" value="right"></button>
					</Fragment>
				);
			case 'fontSize':
				return enableFontSize ? (
					<FontSizeControl
						value={selectedSize}
						sizes={fontSizes}
						onChange={onSizeChange}
						key={key}
					/>
				) : null;
			case 'fontFamily':
				// Font family functionality removed
				return null;
			case 'color':
				return enableTextColor ? (
					<TextColorControl
						value={selectedColor}
						onChange={(val) => onColorChange(val)}
						key={key}
					/>
				) : null;
			default:
				return null;
		}
	};

	// Group formats by type for proper styling
	const groupedFormats = [];
	let currentGroup = [];
	let lastType = '';

	formats.forEach((format) => {
		// Determine format type for grouping
		let type;
		if (['bold', 'italic', 'underline'].includes(format)) {
			type = 'text-style';
		} else if (['ol', 'ul'].includes(format)) {
			type = 'list';
		} else if (['link', 'image'].includes(format)) {
			type = 'insert';
		} else if (['align', 'textAlign'].includes(format)) {
			type = 'align';
		} else if (['fontSize', 'color'].includes(format)) {
			type = format; // Each custom control gets its own group
		} else {
			type = 'other';
		}

		// Start a new group if type changes
		if (lastType && type !== lastType) {
			if (currentGroup.length > 0) {
				groupedFormats.push({
					type: lastType,
					formats: [...currentGroup],
				});
				currentGroup = [];
			}
		}

		currentGroup.push(format);
		lastType = type;
	});

	// Add the last group
	if (currentGroup.length > 0) {
		groupedFormats.push({ type: lastType, formats: currentGroup });
	}

	return (
		<div id={id} className="ql-toolbar ql-snow">
			{groupedFormats.map((group, groupIndex) => {
				const buttons = group.formats
					.map((format, index) =>
						renderFormatButton(format, index, groupIndex)
					)
					.filter(Boolean);

				if (buttons.length === 0) {
					return null;
				}

				return (
					<span key={`group-${groupIndex}`} className="ql-formats">
						{buttons}
					</span>
				);
			})}
		</div>
	);
};

export default Toolbar;
