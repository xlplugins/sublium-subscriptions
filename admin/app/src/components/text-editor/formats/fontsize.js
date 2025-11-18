export const defaultFontSizes = [...Array(191)].map((_, i) => `${i + 10}px`);

export const registerFontSize = (Quill, whitelist = defaultFontSizes) => {
	const Size = Quill.import('attributors/style/size');

	// Set whitelist for allowed font sizes
	if (Array.isArray(whitelist) && whitelist.length) {
		Size.whitelist = whitelist;
	}

	// Register the size format
	Quill.register(Size, true);

};
export default registerFontSize;

/**
 * UI Control (React) co-located with format
 */
import SelectControl from '../../select';

export const FontSizeControl = ({
	value = '16px',
	onChange = () => {},
	sizes = defaultFontSizes,
}) => {
	const options = sizes?.map((sz) => ({ key: sz, label: sz })) || [];
	return (
		<SelectControl
			options={options}
			selected={value}
			onChange={onChange}
			isSearchable={false}
		/>
	);
};
