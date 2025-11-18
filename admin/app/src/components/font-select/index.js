import SelectControls from '../select';
import { __ } from '@wordpress/i18n';
import { customFonts, googleFonts } from '../../utils';
import { isEmpty } from 'lodash';
const FkFontSelect = ( props ) => {
	const { onlyDefault = false, value = '', onChange = () => {} } = props;

	const fontsarray = !! googleFonts?.length
		? googleFonts.map( ( name ) => {
				return { label: name, value: name };
		  } )
		: [];

	const FontFamilyList = [
		{
			type: 'group',
			options: [
				{
					label: 'Andale Mono',
					value: 'andale mono,times',
				},
				{
					label: 'Arial',
					value: 'arial,helvetica,sans-serif',
				},
				{
					label: 'Arial Black',
					value: 'arial black,avant garde,arial',
				},
				{
					label: 'Book Antiqua',
					value: 'book antiqua,palatino',
				},
				{
					label: 'Comic Sans MS',
					value: 'comic sans ms,sans-serif',
				},
				{
					label: 'Courier New',
					value: 'courier new,courier',
				},
				{
					label: 'Georgia',
					value: 'georgia,palatino',
				},
				{
					label: 'Helvetica',
					value: 'helvetica,sans-serif',
				},
				{
					label: 'Impact',
					value: 'impact,chicago',
				},
				{
					label: 'Symbol',
					value: 'symbol',
				},
				{
					label: 'Tahoma',
					value: 'tahoma,arial,helvetica,sans-serif',
				},
				{
					label: 'Terminal',
					value: 'terminal,monaco',
				},
				{
					label: 'Times New Roman',
					value: 'times new roman,times',
				},
				{
					label: 'Courier, monospace',
					value: 'Courier, monospace',
				},
				{
					label: 'Trebuchet MS',
					value: 'trebuchet ms,geneva',
				},
				{
					label: 'Verdana',
					value: 'verdana,geneva',
				},
			],
		},
		{
			type: 'group',
			options: fontsarray,
		},
		{
			type: 'group',
			options: customFonts?.map( ( { name } ) => ( {
				label: name,
				value: name,
			} ) ),
		},
	];

	const getFontOptions = () => {
		const list = [];
		FontFamilyList[ 0 ].options.map( ( item, indx ) => {
			list.push( {
				label: item.label,
				value: item.value,
				key: item.value,
				nameKey:
					indx === 0
						? __('Email Safe Fonts', 'sublium-subscriptions-for-woocommerce')
						: null,
			} );
		} );

		if ( ! onlyDefault ) {
			FontFamilyList[ 1 ].options.map( ( item, index ) => {
				list.push( {
					label: item.label,
					value: item.value,
					key: item.value,
					nameKey:
						index === 0
							? __('Web Fonts', 'sublium-subscriptions-for-woocommerce')
							: null,
				} );
			} );
		}

		if ( ! isEmpty( customFonts ) ) {
			FontFamilyList[ 2 ].options.map( ( item, index ) => {
				list.push( {
					label: item.label,
					value: item.value,
					key: item.value,
					nameKey:
						index === 0
							? __('Custom Fonts', 'sublium-subscriptions-for-woocommerce')
							: null,
				} );
			} );
		}
		return list;
	};

	return (
		<SelectControls
			selected={ value }
			onChange={ onChange }
			options={ getFontOptions() }
			className={ 'fk-w-100p' }
		/>
	);
};

export default FkFontSelect;
