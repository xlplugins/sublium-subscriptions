import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { BACKSPACE, DELETE, F10, isKeyboardEvent } from '@wordpress/keycodes';
import {cloneDeep, debounce, isEmpty} from 'lodash';
import './style.scss';

function isTmceEmpty(editor) {
	// When tinyMce is empty the content seems to be:
	// <p><br data-mce-bogus="1"></p>
	// avoid expensive checks for large documents
	const body = editor.getBody();
	if (body.childNodes.length > 1) {
		return false;
	} else if (body.childNodes.length === 0) {
		return true;
	}
	if (body.childNodes[0].childNodes.length > 1) {
		return false;
	}
	return /^\n?$/.test(body.innerText || body.textContent);
}

const MCE = ({
	content = '',
	setContent,
	keyid,
	openMergeTagModal,
	height = 350,
}) => {
	const didMount = useRef(false);
	const contentRef = useRef(content);
	const [innerContent, setInnerContent] = useState(content);

	useEffect(() => {
		if (!didMount.current) {
			return;
		}

		const editor = window.tinymce.get(`editor-bwfcrm` + keyid);
		const currentContent = editor?.getContent();

		if (currentContent !== content) {
			editor.setContent(content || '');
			contentRef.current = content || '';
		}
	}, [content]);

	useEffect(() => {
		setContent(innerContent);
	}, [innerContent]);

	useEffect(() => {
		// const {baseURL, suffix} = window.wpEditorL10n.tinymce;

		didMount.current = true;

		function initialize() {
			const { settings } = window.wpEditorL10n.tinymce;

			const settingNew = cloneDeep(settings);

			if (
				settingNew.hasOwnProperty('plugins') && settingNew.plugins.includes('wpview')
			) {
				settingNew.plugins = settingNew.plugins.replace('wpview', '');
			}
			if( settingNew.hasOwnProperty('toolbar1') &&settingNew.toolbar1.includes('code_snippets') ) {
				settingNew.toolbar1 = settingNew.toolbar1.replace('code_snippets', '');
			}

			const updatedSettings = {
				...settingNew,
				inline: false,
				content_css: false,
				setup: onSetup,
				height,
				toolbar2: settings.toolbar2 + ',mergetagmodal',
				content_style:
					'body { font-family: Arial; font-size: 14px; } img.wp-smiley, img.emoji { display: inline !important; border: none !important; box-shadow: none !important; height: 1em !important; width: 1em !important; margin: 0 0.07em !important; vertical-align: -0.1em !important; background: none !important; padding: 0 !important; }',
				fontsize_formats:
					'8px 10px 12px 13px 14px 16px 18px 20px 24px 28px 30px 32px 36px 40px',
			};

			wp.oldEditor.initialize(`editor-bwfcrm` + keyid, {
				tinymce: updatedSettings,
			});
		}

		function onSetup(editor) {
			let bookmark;

			if (content) {
				// editor.on('loadContent', () => editor.setContent(content));
			}

			const debouncedOnChange = debounce(() => {
				const value = editor.getContent();

				if (value !== editor._lastChange) {
					editor._lastChange = value;
					setInnerContent(value);
				}
			}, 250);
			editor.on('Paste Change input Undo Redo', debouncedOnChange);

			// We need to cancel the debounce call because when we remove
			// the editor (onUnmount) this callback is executed in
			// another tick. This results in setting the content to empty.
			editor.on('remove', debouncedOnChange.cancel);

			editor.on('keydown', (event) => {
				if (isKeyboardEvent.primary(event, 'z')) {
					// Prevent the gutenberg undo kicking in so TinyMCE undo stack works as expected
					event.stopPropagation();
				}

				if (
					(event.keyCode === BACKSPACE || event.keyCode === DELETE) &&
					isTmceEmpty(editor)
				) {
					event.preventDefault();
					event.stopImmediatePropagation();
				}

				const { altKey } = event;
				/*
				 * Prevent Mousetrap from kicking in: TinyMCE already uses its own
				 * `alt+f10` shortcut to focus its toolbar.
				 */
				if (altKey && event.keyCode === F10) {
					event.stopPropagation();
				}
			});
			if (openMergeTagModal) {
				editor.addButton('mergetagmodal', {
					icon: 'merge-tag',
					tooltip: __('Merge Tags', 'sublium-subscriptions-for-woocommerce'),
					onclick: function () {
						openMergeTagModal(true);
					},
				});
			}

			editor.on('init', () => {
				editor.setContent(contentRef.current);
				setInnerContent(contentRef.current);
				// const rootNode = editor.getBody();
				//
				// // Create the toolbar by refocussing the editor.
				// if (rootNode.ownerDocument.activeElement === rootNode) {
				//     rootNode.blur();
				//     editor.focus();
				// }
			});
		}

		function onReadyStateChange() {
			if (document.readyState === 'complete') {
				initialize();
			}
		}

		if (document.readyState === 'complete') {
			initialize();
		} else {
			document.addEventListener('readystatechange', onReadyStateChange);
		}

		return () => {
			document.removeEventListener(
				'readystatechange',
				onReadyStateChange
			);
			wp.oldEditor.remove(`editor-bwfcrm` + keyid);
		};
	}, []);

	// function focus() {
	// 	const editor = window.tinymce.get(`editor-bwfcrm` + keyid);
	//     if (editor) {
	//         editor.focus();
	//     }
	// }

	// function onToolbarKeyDown(event) {
	//     // Prevent WritingFlow from kicking in and allow arrows navigation on the toolbar.
	//     event.stopPropagation();
	//     // Prevent Mousetrap from moving focus to the top toolbar when pressing `alt+f10` on this block toolbar.
	//     event.nativeEvent.stopImmediatePropagation();
	// }

	return (
		<>
			<div className="fk-tinymce-container">
				<div
					key="editor"
					id={`editor-bwfcrm` + keyid}
					className="wp-block-freeform block-library-rich-text__tinymce"
				/>
			</div>
		</>
	);
};

export default MCE;
