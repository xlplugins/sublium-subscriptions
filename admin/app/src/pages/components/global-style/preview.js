/**
 * External dependencies
 */
import { isEmpty, get } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { googleFonts, socialIconsPath } from 'SUBLIUM/utils';
import SVGIcon from '../../../components/svg-icon';
import { liteIcons } from './settings';

const GlobalStylePreview = ({ settings }) => {
	const { site = {}, setting = {} } = settings;

	const { logo = '', url = '', logoAuto = {}, logoSize = {} } = site;

	const { desktop: logoAutoDesktop = true } = logoAuto;
	const { desktop: logoSizeDesktop = {} } = logoSize;

	const { value: logoSizeD = 100 } = logoSizeDesktop;

	const {
		align = {
			desktop: '',
		},
		background = {
			desktop: '',
		},
		contentBackground = {},
		linkColor = {},
		linkLineType = {},
		buttonBackground = {},
		buttonColor = {},
		buttonFont = {},
		font = {},
		color = {},
		backupFont = {},
		buttonSize = {},
		buttonAuto = {},
		buttonBorder = {},
		buttonPadding = {},
		social,
		socialType = 'circle',
	} = setting;

	const icons = liteIcons;

	const { desktop: contentBackgroundDesktop = {} } = contentBackground;
	const { desktop: fontDesktop = {} } = font;
	const { family: fontFamily = '', size: fontSize = 16 } = fontDesktop;
	const { desktop: colorMainDesktop = {} } = color;
	const { desktop: backGroundColor = { color: '' } } = background;
	const { desktop: linkColorDesktop = '' } = linkColor;
	const { desktop: linkLineTypeDesktop = '' } = linkLineType;

	const { desktop: backupFontDesktop = {} } = backupFont;
	const { family: backupFontFamily = '' } = backupFontDesktop;
	const { desktop: autoDesktop = false } = buttonAuto;
	const { desktop: backgroundDesktop = {} } = buttonBackground;
	const { desktop: colorDesktop = {} } = buttonColor;
	const { desktop: buttonFontSize = {} } = buttonFont;
	const { desktop: buttonSizeD = {} } = buttonSize;
	const { value: buttonSizeDesktop = 100 } = buttonSizeD;
	const { desktop: buttonBorderDesktop = {} } = buttonBorder;
	const { desktop: buttonPaddingDesktop = {} } = buttonPadding;

	const getWrapperPadding = () => {
		const { desktop: alignDesktop = '' } = align;
		switch (alignDesktop) {
			case 'right':
				return `padding: 24px 4px 24px 48px;`;
			case 'left':
				return `padding: 24px 48px 24px 4px;`;
			default:
				return `padding: 24px;`;
		}
	};

	const getPreviewLiveStyle = () => {
		return `
			.fk-global-editor-preview-wrapper{
				background-color: ${
					backGroundColor.hasOwnProperty('color')
						? backGroundColor.color
						: ''
				};
				${getWrapperPadding()}
			}
            .fk-global-style-preview {
                display: flex;
                flex-direction: column;
                gap: 24px;
                padding: 24px;
                text-align: center;
				font-size: ${fontSize}px !important;
				color: ${colorMainDesktop} !important;
				background-color: ${
					contentBackgroundDesktop.hasOwnProperty('color')
						? contentBackgroundDesktop.color
						: ''
				};
            }
            .fk-global-style-preview *{
            	font-family: ${fontFamily} ${
					googleFonts.includes(fontFamily)
						? `${backupFontFamily !== '' ? ',' + backupFontFamily : ''}`
						: ''
				} !important;
            }
            .fk-global-style-preview .fk-block-setting-no-image{
            	display: flex;
				justify-content: center;
				align-items: center;
				flex-direction: column;
				gap: 8px;
				border: 1px dashed #dedfea;
				padding: 12px 0;
				border-radius: 8px;
				${
					align.hasOwnProperty('desktop') &&
					align.desktop === 'center'
						? 'margin: 0 auto;'
						: ''
				}
				${
					align.hasOwnProperty('desktop') && align.desktop === 'right'
						? 'float: right;'
						: ''
				}
				${
					align.hasOwnProperty('desktop') && align.desktop === 'left'
						? 'float: left;'
						: ''
				}
				width: 240px;
            }
            .fk-global-style-preview .fk-global-style-preview-img-a{
            	text-decoration: none !important;
            }
            .fk-global-style-preview .fk-block-setting-no-image span{
            	text-decoration: none;
            }
            .fk-global-style-preview .fk-global-style-preview-img{
                width: 100%;
                position: relative;
            }
            .fk-global-style-preview .fk-global-style-preview-img img{
				max-width: 100%;
                width: ${logoAutoDesktop ? 'auto' : logoSizeD + '%'};
            }
            .fk-global-style-preview p{
            	font-family: ${fontFamily} ${
					googleFonts.includes(fontFamily)
						? `${backupFontFamily !== '' ? ',' + backupFontFamily : ''}`
						: ''
				} !important;
				font-size: ${fontSize}px !important;
				color: ${colorMainDesktop} !important;
            }
            .fk-global-style-preview a{
            	color: ${linkColorDesktop} !important;
            	text-decoration: ${linkLineTypeDesktop} !important;
            	font-family: ${fontFamily} ${
					googleFonts.includes(fontFamily)
						? `${backupFontFamily !== '' ? ',' + backupFontFamily : ''}`
						: ''
				} !important;
            }
            .fk-global-style-preview button{
				padding: 16px 24px 16px 24px;
				${
					buttonPaddingDesktop
						? `padding: ${buttonPaddingDesktop.top || 0}px ${
								buttonPaddingDesktop.right || 0
							}px ${buttonPaddingDesktop.bottom || 0}px ${
								buttonPaddingDesktop.left || 0
							}px;`
						: `border-radius: 8px;`
				}
				border: 0;
				line-height: 1.5;
				${
					buttonBorderDesktop
						? `border-radius: ${
								buttonBorderDesktop['top-left'] || 0
							}px ${buttonBorderDesktop['top-right'] || 0}px ${
								buttonBorderDesktop['bottom-right'] || 0
							}px ${buttonBorderDesktop['bottom-left'] || 0}px;`
						: `border-radius: 8px;`
				}
            	background-color: ${
					backgroundDesktop.hasOwnProperty('color')
						? backgroundDesktop.color
						: ''
				} !important;
				color: ${colorDesktop} !important;
				font-size: ${
					buttonFontSize.hasOwnProperty('size')
						? buttonFontSize.size
						: ''
				}px !important;
				font-family: ${fontFamily} ${
					googleFonts.includes(fontFamily)
						? `${backupFontFamily !== '' ? ',' + backupFontFamily : ''}`
						: ''
				} !important;
				width: ${
					autoDesktop
						? 'auto;'
						: parseInt(buttonSizeDesktop) > 0
							? buttonSizeDesktop + '%'
							: '100%'
				};
            }
			.fk-global-style-social {
				display:flex;
				align-items:center;
				gap:12px;
				flex-wrap:wrap;
				justify-content:center;
			}
			p[data-heading-level]:not(:first-child){
				margin-top: 24px;
			}
			p[data-heading-level] {
				font-weight:600;
				text-align: left;
				margin:0;
			}
			${[1, 2, 3, 4, 5, 6].reduce((a, c) => {
				return (a += `p[data-heading-level="${c}"]{
					font-size:${get(setting, `fontH${c}.desktop.size`)}px !important;
				}`);
			}, '')}
        `;
	};

	const getGoogleFontLink = () => {
		const fontName = fontFamily.replace(/ /g, '+');
		return `https://fonts.googleapis.com/css2?family=${fontName}&display=swap`;
	};

	const logoPreview = () => {
		return (
			<>
				{logo !== '' ? (
					<img
						src={logo}
						alt={__('Logo Preview', 'sublium-subscriptions-for-woocommerce')}
					/>
				) : (
					<div className={'fk-block-setting-no-image'}>
						<SVGIcon icon={'add-image'} size={48} />
						<span>{__('Add Image', 'sublium-subscriptions-for-woocommerce')}</span>
					</div>
				)}
			</>
		);
	};

	return (
		<>
			<style id="fk-global-block-style-preview-style">
				{getPreviewLiveStyle()}
			</style>
			{googleFonts.includes(fontFamily) && (
				<link rel="stylesheet" href={getGoogleFontLink()} />
			)}
			<div className="fk-global-style-preview">
				<div className={'fk-global-style-preview-img'}>
					{url !== '' ? (
						<a
							href={url}
							target={'_blank'}
							rel="noreferrer"
							className={'fk-global-style-preview-img-a'}
						>
							{logoPreview()}
						</a>
					) : (
						logoPreview()
					)}
				</div>
				<div>
					<p data-heading-level="1">
						{__('This is Heading 1', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p data-heading-level="2">
						{__('This is Heading 2', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p data-heading-level="3">
						{__('This is Heading 3', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p data-heading-level="4">
						{__('This is Heading 4', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p data-heading-level="5">
						{__('This is Heading 5', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p data-heading-level="6">
						{__('This is Heading 6', 'sublium-subscriptions-for-woocommerce')}
					</p>
					<p>
						{__(
							"Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since the 1500s,",
							'sublium-subscriptions-for-woocommerce'
						)}
					</p>
				</div>
				<div className={''}>
					<a href={'#'}>
						{__(
							'Here is the style of link Color',
							'sublium-subscriptions-for-woocommerce'
						)}
					</a>
				</div>
				<div className={''}>
					<button>{__('Button Text', 'sublium-subscriptions-for-woocommerce')}</button>
				</div>
				<div className="fk-global-style-social">
					{!isEmpty(icons) &&
						icons.map(({ iconName }, index) => {
							const iconHtml = iconName ? (
								<img
									src={`${socialIconsPath}${socialType}/${iconName}.png`}
									height="28"
									width="28"
									alt=""
									key={index}
								/>
							) : null;
							return iconHtml;
						})}
				</div>
			</div>
		</>
	);
};
export default GlobalStylePreview;
