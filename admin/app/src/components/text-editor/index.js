/* eslint-disable jsx-a11y/label-has-associated-control */
/**
 * External dependencies
 */
import ReactQuill, { Quill } from 'react-quill-new';
import 'react-quill-new/dist/quill.snow.css';
import classNames from 'classnames';
// removed debounce to avoid controlled value lag

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import {
	useMemo,
	useRef,
	useState,
	useCallback,
	useEffect,
} from '@wordpress/element';

/**
 * Internal dependencies
 */
import './style.scss';
import SVGIcon from '../svg-icon';
import FkLoader from '../loader';
import registerFontSize, { defaultFontSizes } from './formats/fontsize';
import registerTextColor from './formats/color';
import registerTextAlign from './formats/align';
import Toolbar from './toolbar';
import { isEmpty } from 'lodash';

const TextEditor = ({
	value = '',
	onChange = () => {},
	label = '',
	hideLabelFromVision = false,
	inline = false,
	type = 1,
	action,
	className = '',
	isLoading = false,
	isEdit = false,
	error = '',
	handleBlur = () => {},
	placeholder = __('Add your notes here', 'sublium-subscriptions-for-woocommerce'),
	formats = ['bold', 'italic', 'underline', 'ul', 'ol'],
	fontSizes = defaultFontSizes,
	instanceId, // Add unique instance ID - MUST be stable!
}) => {
	// Use a global registry to prevent duplicate registrations but allow per-instance isolation
	const globalRegistryKey = `quill-formats-registered`;
	if (!window[globalRegistryKey]) {
		window[globalRegistryKey] = {
			size: false,
			color: false,
			align: false,
		};
	}
	const normalizedFormats = useMemo(() => {
		return Array.isArray(formats) && formats.length
			? formats
			: ['bold', 'italic', 'underline', 'ul', 'ol'];
	}, [formats]);
	const enableFontSize = normalizedFormats?.includes('fontSize');
	const enableTextColor = normalizedFormats?.includes('color');
	const enableAlign =
		normalizedFormats?.includes('align') ||
		normalizedFormats?.includes('textAlign');
	// Register formats globally only once (prevents multiple registration)
	if (enableFontSize && !window[globalRegistryKey].size) {
		registerFontSize(Quill, fontSizes);
		window[globalRegistryKey].size = true;
	}
	if (enableTextColor && !window[globalRegistryKey].color) {
		registerTextColor(Quill);
		window[globalRegistryKey].color = true;
	}
	if (enableAlign && !window[globalRegistryKey].align) {
		registerTextAlign(Quill);
		window[globalRegistryKey].align = true;
	}

	const quillRef = useRef(null);
	const [selectedSize, setSelectedSize] = useState('16px');
	const [selectedColor, setSelectedColor] = useState('');
	const [editorValue, setEditorValue] = useState(value);
	const lastTypingAtRef = useRef(0);

	// Generate unique, stable IDs for this instance - use useRef for stability
	const stableInstanceId = useRef(
		instanceId ||
			`editor-${Date.now()}-${Math.random().toString(36).substr(2, 5)}`
	);

	const toolbarId = useMemo(
		() => `fk-quill-toolbar-${stableInstanceId.current}`,
		[] // Empty deps - never changes after initial render
	);
	const editorKey = useMemo(
		() => `fk-editor-${stableInstanceId.current}`,
		[] // Empty deps - never changes after initial render
	);

	// options are created inside co-located controls

	// Keep local editor value in sync with external value prop
	useEffect(() => {
		if (typeof value === 'string' && value !== editorValue) {
			setEditorValue(value);
		}
	}, [value, editorValue]);

	const applySize = useCallback((sizeValue) => {
		const editor = quillRef?.current?.getEditor?.();
		if (editor) {
			editor.format('size', sizeValue);
		}
		setSelectedSize(sizeValue);
	}, []);

	const handleSizeChange = useCallback(
		(val) => {
			const nextSize =
				typeof val === 'string' ? val : val?.key || val?.value;
			if (nextSize) {
				applySize(nextSize);
			}
		},
		[applySize]
	);

	// Font family functionality removed

	const applyColor = useCallback((colorValue) => {
		const editor = quillRef?.current?.getEditor?.();
		if (editor) {
			editor.format('color', colorValue);
		}
		setSelectedColor(colorValue);
	}, []);

	const handleColorChange = useCallback(
		(newColor) => {
			const colorVal = typeof newColor === 'string' ? newColor : newColor;
			if (colorVal) {
				applyColor(colorVal);
			}
		},
		[applyColor]
	);

	// Stabilize blur handler reference
	const stableHandleBlur = useRef(handleBlur);
	stableHandleBlur.current = handleBlur;

	const memoizedHandleBlur = useCallback(() => {
		stableHandleBlur.current();
	}, []);

	// Isolate selection change handler with useCallback to prevent stale closures
	const handleSelectionChange = useCallback(
		(range) => {
			// Safely handle selection changes with proper null checks
			try {
				const editor = quillRef?.current?.getEditor?.();

				// Only proceed if both editor and range exist
				if (!editor || !range) return;

				// Ensure range has valid index and length properties
				if (typeof range.index !== 'number') return;

				// Skip selection-driven state updates while the user is actively typing
				const now =
					typeof performance !== 'undefined' && performance.now
						? performance.now()
						: Date.now();
				if (now - lastTypingAtRef.current < 120) return;

				// Safely get formats with error handling
				let selectionFormats;
				try {
					selectionFormats = editor.getFormat(range);
				} catch (err) {
					// Silently handle format detection errors
					return;
				}

				// Only update state if formats were successfully retrieved
				if (selectionFormats) {
					if (
						enableFontSize &&
						selectionFormats?.size &&
						selectionFormats.size !== selectedSize
					) {
						setSelectedSize(selectionFormats.size);
					}
					if (
						enableTextColor &&
						selectionFormats?.color &&
						selectionFormats.color !== selectedColor
					) {
						setSelectedColor(selectionFormats.color);
					}
				}
			} catch (err) {
				// Silently handle any unexpected errors
			}
		},
		[enableFontSize, enableTextColor, selectedSize, selectedColor]
	); // Include all dependencies

	const modules = useMemo(() => {
		return {
			toolbar: {
				container: `#${toolbarId}`,
			},
			clipboard: {
				matchVisual: false, // Improves Enter key behavior
			},
			// Use Quill's default keyboard behavior for Enter to preserve formats
		};
	}, [toolbarId]); // toolbarId is stable but include to satisfy linter

	const quillFormats = useMemo(() => {
		// Always include these core formats for proper Enter key behavior
		const list = ['block', 'break', 'indent'];

		if (normalizedFormats.includes('bold')) list.push('bold');
		if (normalizedFormats.includes('italic')) list.push('italic');
		if (normalizedFormats.includes('underline')) list.push('underline');
		// Always allow 'list' so Enter behavior in lists works reliably
		list.push('list');
		if (normalizedFormats.includes('link')) list.push('link');
		if (normalizedFormats.includes('image')) list.push('image');
		if (enableAlign) list.push('align');
		if (enableFontSize) list.push('size');
		if (enableTextColor) list.push('color');
		return list;
	}, [normalizedFormats, enableFontSize, enableTextColor, enableAlign]);

	// Direct onChange to parent to keep editor controlled without cursor jumps
	const handleInputChange = useCallback(
		(val) => {
			lastTypingAtRef.current =
				typeof performance !== 'undefined' && performance.now
					? performance.now()
					: Date.now();

			// Check if only style attributes were reordered without content change
			const isOnlyStyleReordered = (oldVal, newVal) => {
				// Strip all whitespace between style attributes to normalize comparison
				const normalizeStyles = (html) => {
					return html.replace(/style="([^"]*)"/g, (match) => {
						// Sort style properties and remove extra spaces
						const styleContent = match.slice(7, -1);
						const styles = styleContent
							.split(';')
							.filter((s) => s.trim())
							.map((s) => s.trim())
							.sort();
						return `style="${styles.join(';')}"`;
					});
				};

				const normalizedOld = normalizeStyles(oldVal);
				const normalizedNew = normalizeStyles(newVal);

				return normalizedOld === normalizedNew;
			};

			// Check if HTML contains actual text content
			const hasTextContent = (html) => {
				if (!html || typeof html !== 'string') return false;
				// Create a temporary element to extract text content
				const tempDiv = document.createElement('div');
				tempDiv.innerHTML = html;
				const textContent = tempDiv.textContent || tempDiv.innerText || '';
				return textContent.trim().length > 0;
			};

			// Only update if there's an actual content change, not just style reordering
			if (!isOnlyStyleReordered(value, val)) {
				setEditorValue(val);
				// Only call onChange if there's actual text content
				if (hasTextContent(val)) {
					onChange(val);
				}else {
					onChange('');
				}
			}
		},
		[onChange, value]
	);

	return (
		<div
			className={classNames('fk-text-editor-wrap', className, {
				'fk-inline-wrap': inline,
				'fk-text-editor-gray': type === 2,
				'fk-inline-input-error': error,
			})}
		>
			{label && hideLabelFromVision !== true ? (
				<label>{label}</label>
			) : (
				''
			)}
			<div className="fk_w_full">
				<div
					className="fk-text-editor"
					style={{
						'--text-editor-size': type === 1 ? '240px' : '150px',
						border: type === 1 ? '1px solid #DEDFEA' : 'unset',
					}}
				>
					<Toolbar
						id={toolbarId}
						formats={normalizedFormats}
						enableFontSize={enableFontSize}
						enableTextColor={enableTextColor}
						fontSizes={fontSizes}
						selectedSize={selectedSize}
						selectedColor={selectedColor}
						onSizeChange={handleSizeChange}
						onColorChange={handleColorChange}
					/>
					<ReactQuill
						key={editorKey}
						theme="snow"
						value={editorValue}
						onChange={handleInputChange}
						ref={quillRef}
						onChangeSelection={handleSelectionChange}
						modules={modules}
						formats={quillFormats}
						placeholder={placeholder}
						onBlur={memoizedHandleBlur}
					/>
				</div>
				{error && <p className="fk-input-error">{error}</p>}
				{isEdit && (
					<div className="fk-cancel-btn" onClick={() => action()}>
						<SVGIcon icon={'cross'} color="black" size="16" />
					</div>
				)}
				{action && (
					<div className={classNames("fk-action-btn", { "is-disabled": isEmpty(editorValue.trim()) })} onClick={() => action()}>
						{isLoading ? (
							<FkLoader color="white" size="sm" />
						) : (
							<SVGIcon
								icon={isEdit ? 'tick' : 'send'}
								color="white"
								size="14"
							/>
						)}
					</div>
				)}
			</div>
		</div>
	);
};

export default TextEditor;
