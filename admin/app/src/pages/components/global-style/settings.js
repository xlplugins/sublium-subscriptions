import { __ } from '@wordpress/i18n';
import { cloneDeep, debounce, get, isNull, pullAt, setWith } from 'lodash';
import ImageUpload from 'SUBLIUM/components/image-upload';
import FkColorPicker, { ColorPopover } from 'SUBLIUM/components/color-picker';
import FKAlignmentControl from 'SUBLIUM/components/alignment-control';
import DimensionControl from 'SUBLIUM/components/dimension-control';
import FkFontSelect from 'SUBLIUM/components/font-select';
import SelectControls from 'SUBLIUM/components/select';
import {
	fontSizeOptions,
	socialIconsPath,
	socialList,
	arrayMove,
} from 'SUBLIUM/utils';
import { updateQueryString } from 'SUBLIUM/packages/navigation';
import { useCallback, useState } from '@wordpress/element';
import classNames from 'classnames';
import {
	Button,
	Dropdown,
	SVGIcon,
	TextControl,
	ToggleControl,
	Accordion,
	URLSearch,
} from 'SUBLIUM/components';
import SocialList from './socialList';
import MceEmailEditor from '../mce-editor';

const GlobalStyleSetting = ({ settings, setSettings, updateSettings }) => {
	const { site = {}, setting = {} } = settings;
	const logoSection = () => {
		const { logo = '', url = '', logoAuto = {}, logoSize = {} } = site;

		const { desktop: autoDesktop = true } = logoAuto;
		const { desktop: logoSizeDesktop = {} } = logoSize;

		return (
			<div className={'fk-global-s-s-item-section'}>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Logo', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<ImageUpload
							image={logo !== '' ? { url: logo } : ''}
							onChange={(newImage) => {
								let newUrl = '';
								if (
									!isNull(newImage) &&
									newImage.hasOwnProperty('url')
								) {
									newUrl = newImage.url;
								}
								setSettings({
									...settings,
									site: {
										...site,
										logo: newUrl,
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Link', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<URLSearch
							url={url}
							setValue={(val = {}) => {
								const { label = '' } = val;
								setSettings({
									...settings,
									site: {
										...site,
										url: label,
									},
								});
							}}
							showOverview={true}
							minimalOverview={true}
							placeholder={__('Enter Link', 'sublium-subscriptions-for-woocommerce')}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Auto Width', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<ToggleControl
							checked={autoDesktop}
							className={'fk-tooglecontrol-advance no-direction'}
							onChange={(val) => {
								setSettings({
									...settings,
									site: {
										...site,
										logoAuto: {
											desktop: val,
										},
									},
								});
							}}
						/>
					</div>
				</div>
				{!autoDesktop && (
					<div className={'fk-global-s-s-item'}>
						<div className={'fk-global-s-s-item-label'}>
							{__('Width( % )', 'sublium-subscriptions-for-woocommerce')}
						</div>
						<div className={'fk-global-s-s-item-value'}>
							<TextControl
								className={'fk-h-36'}
								type={'number'}
								max={100}
								min={0}
								value={
									logoSizeDesktop.hasOwnProperty('value')
										? parseInt(logoSizeDesktop.value)
										: 100
								}
								onChange={(val) => {
									setSettings({
										...settings,
										site: {
											...site,
											logoSize: {
												desktop: {
													value: val,
												},
											},
										},
									});
								}}
								placeholder={__('E.g 16', 'sublium-subscriptions-for-woocommerce')}
							/>
						</div>
					</div>
				)}
			</div>
		);
	};

	const setMinMaxWidth = useCallback(
		debounce((newSize) => {
			let toChange = false;
			if (parseInt(newSize) < 360) {
				toChange = 360;
			} else if (parseInt(newSize) > 890) {
				toChange = 890;
			}
			if (toChange) {
				setSettings({
					...settings,
					setting: {
						...setting,
						width: {
							desktop: {
								value: toChange,
								unit: 'px',
							},
						},
					},
				});
			}
		}, 1000),
		[]
	);

	const layoutSection = () => {
		const {
			width = {},
			align = {},
			background = {},
			contentBackground = {},
		} = setting;

		const { desktop = {} } = width;
		const { desktop: alignment = {} } = align;
		const { desktop: backgroundDesktop = {} } = background;
		const { desktop: contentBackgroundDesktop = {} } = contentBackground;
		return (
			<div className={'fk-global-s-s-item-section'}>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Desktop Width (px)', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<TextControl
							className={'fk-h-36'}
							type={'number'}
							value={
								desktop.hasOwnProperty('value')
									? desktop.value
									: ''
							}
							onChange={(val) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										width: {
											desktop: {
												value: val,
												unit: 'px',
											},
										},
									},
								});
								setMinMaxWidth(val);
							}}
							min={360}
							placeholder={__('E.g 640', 'sublium-subscriptions-for-woocommerce')}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Content Position', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FKAlignmentControl
							value={alignment}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										align: {
											desktop: newVal,
										},
									},
								});
							}}
							className="fk-setting-separator"
							controls="horizontal-block"
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Content Background Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={
								contentBackgroundDesktop.hasOwnProperty('color')
									? contentBackgroundDesktop.color
									: ''
							}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										contentBackground: {
											desktop: {
												color: newVal,
											},
										},
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Body Background Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={
								backgroundDesktop.hasOwnProperty('color')
									? backgroundDesktop.color
									: ''
							}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										background: {
											desktop: {
												color: newVal,
											},
										},
									},
								});
							}}
						/>
					</div>
				</div>
			</div>
		);
	};

	const linkColorSection = () => {
		const { linkColor = {}, linkLineType = {} } = setting;

		const { desktop: linkColorDesktop = '' } = linkColor;
		const { desktop: linkLineTypeDesktop = '' } = linkLineType;

		return (
			<div className={'fk-global-s-s-item-section'}>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Link Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={linkColorDesktop}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										linkColor: {
											desktop: newVal,
										},
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Link Style', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<SelectControls
							className={'fk-w-100p'}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										linkLineType: {
											desktop: newVal,
										},
									},
								});
							}}
							options={[
								{
									label: __('None', 'sublium-subscriptions-for-woocommerce'),
									key: 'none ',
								},
								{
									label: __(
										'Underline',
										'sublium-subscriptions-for-woocommerce'
									),
									key: 'underline',
								},
								{
									label: __('Overline', 'sublium-subscriptions-for-woocommerce'),
									key: 'overline',
								},
								{
									label: __(
										'Line Through',
										'sublium-subscriptions-for-woocommerce'
									),
									key: 'line-through',
								},
							]}
							selected={linkLineTypeDesktop}
							key={'select-link-style'}
						/>
					</div>
				</div>
			</div>
		);
	};

	const buttonSection = () => {
		const {
			buttonBackground = {},
			buttonColor = {},
			buttonAuto = {},
			buttonFont = {},
			buttonSize = {},
			buttonBorder = {},
			buttonPadding = {},
		} = setting;

		const { desktop: backgroundDesktop = {} } = buttonBackground;
		const { desktop: colorDesktop = '' } = buttonColor;
		const { desktop: buttonFontSize = {} } = buttonFont;
		const { desktop: autoDesktop = false } = buttonAuto;
		const { desktop: buttonSizeDesktop = {} } = buttonSize;
		const { desktop: buttonBorderesktop = {} } = buttonBorder;
		const { desktop: buttonPaddingDesktop = {} } = buttonPadding;

		return (
			<div className={'fk-global-s-s-item-section'}>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Background Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={
								backgroundDesktop.hasOwnProperty('color')
									? backgroundDesktop.color
									: ''
							}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonBackground: {
											desktop: {
												color: newVal,
											},
										},
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Text Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={colorDesktop}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonColor: {
											desktop: newVal,
										},
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Font Size', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<SelectControls
							className={'fk-w-100p'}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonFont: {
											desktop: {
												size: newVal,
											},
										},
									},
								});
							}}
							options={fontSizeOptions}
							selected={
								buttonFontSize.hasOwnProperty('size')
									? parseInt(buttonFontSize.size)
									: 14
							}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Auto Width', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<ToggleControl
							checked={autoDesktop}
							className={'fk-tooglecontrol-advance no-direction'}
							onChange={(val) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonAuto: {
											desktop: val,
										},
									},
								});
							}}
						/>
					</div>
				</div>
				{!autoDesktop && (
					<div className={'fk-global-s-s-item'}>
						<div className={'fk-global-s-s-item-label'}>
							{__('Width( % )', 'sublium-subscriptions-for-woocommerce')}
						</div>
						<div className={'fk-global-s-s-item-value'}>
							<TextControl
								className={'fk-h-36'}
								type={'number'}
								max={100}
								min={0}
								value={
									buttonSizeDesktop.hasOwnProperty('value')
										? parseInt(buttonSizeDesktop.value)
										: 100
								}
								onChange={(val) => {
									setSettings({
										...settings,
										setting: {
											...setting,
											buttonSize: {
												desktop: {
													value: val,
												},
											},
										},
									});
								}}
								placeholder={__('E.g 16', 'sublium-subscriptions-for-woocommerce')}
							/>
						</div>
					</div>
				)}
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Padding', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<DimensionControl
							className={'fk-w-100p'}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonPadding: {
											desktop: newVal,
										},
									},
								});
							}}
							value={buttonPaddingDesktop}
							controlType="input"
							type="padding"
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Border Radius', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<DimensionControl
							className={'fk-w-100p'}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										buttonBorder: {
											desktop: newVal,
										},
									},
								});
							}}
							value={buttonBorderesktop}
							attrTop="top-left"
							attrRight="top-right"
							attrBottom="bottom-right"
							attrLeft="bottom-left"
							attrUnit="radius_unit"
							controlType="input"
							type="border-radius"
						/>
					</div>
				</div>
			</div>
		);
	};

	const typographySection = () => {
		const { font = {}, backupFont = {}, color = {} } = setting;
		const { desktop: fontDesktop = {} } = font;
		const { family: fontFamily = '', size: fontSize = 16 } = fontDesktop;
		const { desktop: backupFontDesktop = {} } = backupFont;
		const { family: backupFontFamily = '' } = backupFontDesktop;
		const { desktop: colorDesktop = {} } = color;
		return (
			<div className={'fk-global-s-s-item-section'}>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Font Family', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkFontSelect
							onlyDefault={false}
							value={fontFamily}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										font: {
											desktop: {
												...setting.font.desktop,
												family: newVal,
											},
										},
									},
								});
							}}
						/>
					</div>
				</div>
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Backup Font Family', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkFontSelect
							onlyDefault={true}
							value={backupFontFamily}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										backupFont: {
											desktop: {
												family: newVal,
											},
										},
									},
								});
							}}
						/>
					</div>
				</div>
				{fontSizeSettings.map(({ key, label }) => (
					<div
						className={'fk-global-s-s-item'}
						key={`setting-${key}`}
					>
						<div className={'fk-global-s-s-item-label'}>
							{label}
						</div>
						<div className={'fk-global-s-s-item-value'}>
							<SelectControls
								className={'fk-w-100p'}
								onChange={(val) => {
									setSettings({
										...settings,
										setting: {
											...setting,
											[key]: {
												desktop: {
													...setting[key]?.desktop,
													size: val,
												},
											},
										},
									});
								}}
								options={fontSizeOptions}
								selected={parseInt(
									get(
										settings,
										`setting.${key}.desktop.size`,
										0
									)
								)}
							/>
						</div>
					</div>
				))}
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Text Color', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<FkColorPicker
							defaultValue={'#ffffff'}
							reset={false}
							value={colorDesktop}
							onChange={(newVal) => {
								setSettings({
									...settings,
									setting: {
										...setting,
										color: {
											desktop: newVal,
										},
									},
								});
							}}
						/>
					</div>
				</div>
			</div>
		);
	};

	const footerSection = () => {
		return (
			<div className={'fk-global-s-s-item-section'}>
				<MceEmailEditor
					content={get(settings, `site.footer`, '')}
					keyid={'fk-campaign-email-editor'}
					setContent={(val) =>
						setSettings({
							...settings,
							site: {
								...site,
								footer: val,
							},
						})
					}
				/>
			</div>
		);
	};
	const [showPopover, setShowPopover] = useState(false);
	const [popoverAnchor, setPopoverAnchor] = useState(false);
	const [tempColor, setTempColor] = useState('#ffffff');

	const palleteSection = () => {
		const { colorPalette = [] } = setting;

		const getPopover = (child, i) => {
			return (
				<ColorPopover
					position="bottom center"
					value={
						showPopover === 'new'
							? tempColor
							: get(colorPalette, `${showPopover}.color`)
					}
					onClose={() => setShowPopover(false)}
					onChange={(val) => {
						if (showPopover === 'new') {
							setTempColor(val);
						} else {
							let newVal = cloneDeep(colorPalette);
							newVal = setWith(
								newVal,
								`${showPopover}.color`,
								val
							);
							setSettings({
								...settings,
								setting: {
									...setting,
									colorPalette: newVal,
								},
							});
						}
					}}
					popoverAnchor={popoverAnchor}
					onSave={() => {
						let newVal = cloneDeep(colorPalette);
						newVal = setWith(
							newVal,
							`${
								showPopover === 'new'
									? newVal.length
									: showPopover
							}.color`,
							showPopover === 'new'
								? tempColor
								: get(colorPalette, `${showPopover}.color`)
						);
						const newSettings = {
							...settings,
							setting: {
								...setting,
								colorPalette: newVal,
							},
						};
						setSettings(newSettings);
						updateSettings(newSettings, false);
						setShowPopover(false);
					}}
					onReset={() => {
						if (showPopover === 'new') {
							setTempColor(
								get(colorPalette, `${showPopover}.color`)
							);
						} else {
							let newVal = cloneDeep(colorPalette);
							newVal = setWith(
								newVal,
								`${showPopover}.color`,
								'#ffffff'
							);
							setSettings({
								...settings,
								setting: {
									...setting,
									colorPalette: newVal,
								},
							});
						}
					}}
					onDelete={
						showPopover === 'new'
							? false
							: () => {
									const newVal = cloneDeep(colorPalette);
									pullAt(newVal, showPopover);
									const newSettings = {
										...settings,
										setting: {
											...setting,
											colorPalette: newVal,
										},
									};
									setSettings(newSettings);
									updateSettings(newSettings, false);
									setShowPopover(false);
								}
					}
					brandColors={colorPalette}
					key={`color-item-${i}`}
				>
					{(...args) => child(...args)}
				</ColorPopover>
			);
		};

		return (
			<div className="fk-global-s-s-add-colors">
				{colorPalette.map(({ color }, i) =>
					getPopover(
						({ onToggle }) => (
							<div
								className={classNames(
									'fk-global-s-s-add-color-item',
									{
										'is-opened': showPopover === i,
									}
								)}
							>
								<div
									style={{
										backgroundColor: color,
									}}
									className="fk-global-s-s-add-colors-circle"
									onClick={(e) => {
										setPopoverAnchor(e.target);
										setShowPopover(i);
										setTempColor(color);
										onToggle();
									}}
								></div>
								{/* {showPopover === i && getPopover()} */}
								<span>{color}</span>
							</div>
						),
						i
					)
				)}
				{getPopover(({ onToggle }) => (
					<div
						className={classNames('fk-global-s-s-add-color', {
							'is-opened': showPopover === 'new',
						})}
					>
						<div
							onClick={(e) => {
								setPopoverAnchor(e.target);
								setShowPopover('new');
								setTempColor('#ffffff');
								onToggle();
							}}
							className="fk-rotate-45"
						>
							<SVGIcon icon="cross" size="16" color="#353030" />{' '}
						</div>
						{/* {showPopover === 'new' && getPopover()} */}
						<span>{__('Add Color', 'sublium-subscriptions-for-woocommerce')}</span>
					</div>
				))}
			</div>
		);
	};

	const socialSection = () => {
		const { social = [], socialType = 'circle' } = setting;

		const icons = liteIcons;

		const assetsURL = socialIconsPath;
		return (
			<div className="fk-global-s-s-social fk-global-s-s-item-section">
				<div className={'fk-global-s-s-item'}>
					<div className={'fk-global-s-s-item-label'}>
						{__('Style', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div className={'fk-global-s-s-item-value'}>
						<SelectControls
							selected={socialType}
							options={iconTypes}
							onChange={(value) =>
								setSettings({
									...settings,
									setting: {
										...setting,
										socialType: value,
									},
								})
							}
						/>
					</div>
				</div>
				<div className="fk-icon-control fk-global-s-s-item">
					<div className={'fk-global-s-s-item-label'}>
						{__('Icons', 'sublium-subscriptions-for-woocommerce')}
					</div>
					<div>
						<div className="fk-icon-control-list">
							{icons.map(({ iconName }, index) => {
								const iconHtml = iconName ? (
									<img
										src={`${assetsURL}${socialType}/${iconName}.png`}
										height="24"
										width="24"
										alt=""
										key={`icon-${index}`}
									/>
								) : null;
								return iconHtml;
							})}
						</div>

						<Dropdown
							contentClassName={'fk-icon-control-dropdown'}
							position={['bottom', 'right']}
							renderToggle={({ isOpen, onToggle }) => (
								<div>
									<Button
										className="is-secondary"
										onClick={onToggle}
									// ref={ toggleRef }
									disabled={true}
									>
										<SVGIcon
											icon="cross"
											size="12"
											color="#353030"
										/>
									</Button>
								</div>
							)}
							renderContent={() => (
								<div
									className="fk-icon-popover__iconlist"
									// ref={ ref }
								>
									{socialList.map((icon, i) => {
										return (
											<button
												key={i}
												className={classNames(
													`fk-button fk-icon--${icon}`,
													{
														'is-disabled':
															icons.find(
																(i) =>
																	i.iconName ===
																	icon
															),
													}
												)}
												onClick={() => {
													if (
														!icons?.includes(icon)
													) {
														setSettings({
															...settings,
															setting: {
																...setting,
																social: [
																	...icons,
																	{
																		iconName:
																			icon,
																		link: '',
																	},
																],
															},
														});
													}
												}}
											>
												<img
													src={`${assetsURL}${socialType}/${icon}.png`}
													height="30"
													width="30"
													draggable={false}
													alt=""
												/>
											</button>
										);
									})}
								</div>
							)}
						/>
					</div>
				</div>
				<SocialList
					items={icons}
					settings={settings}
					setSettings={setSettings}
					setting={setting}
					assetsURL={assetsURL}
					onSortEnd={({ oldIndex, newIndex }) => {
						setSettings({
							...settings,
							setting: {
								...setting,
								social: arrayMove(icons, oldIndex, newIndex),
							},
						});
					}}
					useDragHandle={true}
					iconType={socialType}
				/>
			</div>
		);
	};

	const accordionItems = () => {
		return [
			{
				key: 'logo',
				label: __('Brand Logo', 'sublium-subscriptions-for-woocommerce'),
				display: logoSection(),
			},
			{
				key: 'colors',
				label: __('Brand Colors', 'sublium-subscriptions-for-woocommerce'),
				display: palleteSection(),
			},
			{
				key: 'typography',
				label: __('Typography', 'sublium-subscriptions-for-woocommerce'),
				display: typographySection(),
			},
			{
				key: 'linkcolor',
				label: __('Link Colors', 'sublium-subscriptions-for-woocommerce'),
				display: linkColorSection(),
			},
			{
				key: 'button',
				label: __('Button', 'sublium-subscriptions-for-woocommerce'),
				display: buttonSection(),
			},
			{
				key: 'footer',
				label: __('Footer', 'sublium-subscriptions-for-woocommerce'),
				display: footerSection(),
			},
			{
				key: 'layout',
				label: __('Layout', 'sublium-subscriptions-for-woocommerce'),
				display: layoutSection(),
			},
			{
				key: 'social',
				label: __('Social', 'sublium-subscriptions-for-woocommerce'),
				display: socialSection(),
			},
		];
	};

	return (
		<div className="fk-global-style-setting-wrap">
			<Accordion items={accordionItems()} />
		</div>
	);
};

const fontSizeSettings = [
	{
		key: 'font',
		label: __('Paragraph', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH1',
		label: __('Heading 1', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH2',
		label: __('Heading 2', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH3',
		label: __('Heading 3', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH4',
		label: __('Heading 4', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH5',
		label: __('Heading 5', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'fontH6',
		label: __('Heading 6', 'sublium-subscriptions-for-woocommerce'),
	},
];

const iconTypes = [
	{ key: 'circle', label: __('Circle', 'sublium-subscriptions-for-woocommerce') },
	{
		key: 'circle-black',
		label: __('Circle black', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'circle-white',
		label: __('Circle white', 'sublium-subscriptions-for-woocommerce'),
	},
	{ key: 'rounded', label: __('Round', 'sublium-subscriptions-for-woocommerce') },
	{
		key: 'rounded-black',
		label: __('Round black', 'sublium-subscriptions-for-woocommerce'),
	},
	{ key: 'squared', label: __('Square', 'sublium-subscriptions-for-woocommerce') },
	{
		key: 'squared-black',
		label: __('Square black', 'sublium-subscriptions-for-woocommerce'),
	},
	{
		key: 'circle-gray',
		label: __('Circle gray', 'sublium-subscriptions-for-woocommerce'),
	},
];

export const liteIcons = [
	{ iconName: 'facebook', link: '' },
	{ iconName: 'instagram', link: '' },
	{ iconName: 'youtube', link: '' },
	{ iconName: 'pinterest', link: '' },
];
export default GlobalStyleSetting;
