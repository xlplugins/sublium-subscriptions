/**
 * External dependencies
 */
import { isEmpty } from 'lodash';
import classNames from 'classnames';

/**
 * Wordpress dependencies
 */
import { useEffect, useRef, useState } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { useOnClickOutside } from 'SUBLIUM/utils';
import './style.scss';
import Placeholder from 'SUBLIUM/components/placeholder';

const EditableTitle = ({
	updateTitle,
	title,
	className = '',
	isLoading = true,
	enableEditing = true,
	resize = true,
}) => {
	const [editableTitle, setEditableTitle] = useState(false);
	const [tempTitle, setTempTitle] = useState('');
	const titleRef = useRef();

	useEffect(() => {
		setTempTitle(title);
	}, [title]);

	useOnClickOutside(titleRef, () => {
		update(tempTitle);
		setEditableTitle(false);
	});

	const update = (val) => {
		const updatedVal = val?.replace(/\s/g, '');
		setEditableTitle(false);
		if (isEmpty(updatedVal)) {
			setTempTitle(title);
		} else {
			setTempTitle(val?.trim());
			if (title !== val?.trim()) {
				updateTitle(val);
			}
		}
	};

	useEffect(() => {
		if (editableTitle && titleRef.current) {
			titleRef.current.addEventListener('input', resizeInput); // bind the "resizeInput" callback on "input" event
			resizeInput.call(titleRef.current); // immediately call the function
			titleRef.current.style.height =
				titleRef.current.scrollHeight + 'px';
			function resizeInput() {
				if (this.clientHeight === this.scrollHeight) {
					this.style.height = '36px';
				} else {
					this.style.height =
						titleRef.current.getBoundingClientRect() + 'px';
				}
				this.style.width = this.value.length + 18 + 'ch';
			}
		}
	}, [editableTitle, tempTitle]);

	useEffect(() => {
		if (editableTitle) {
			titleRef?.current?.focus();
		}
	}, [editableTitle]);

	if (!isLoading) {
		return <Placeholder w={160} h={28} />;
	}

	return editableTitle ? (
		<textarea
			className={classNames('fkcrm-editable-title', className, {
				'fkcrm-editing-title': editableTitle,
				'disable-resize': !resize,
			})}
			id="fkcrm-edit-textarea"
			value={tempTitle}
			onChange={(e) => {
				const newVal = e.target.value?.replace(/(\r\n|\n|\r)/gm, '');
				setTempTitle(newVal);
			}}
			ref={titleRef}
			onBlur={(e) => update(e.target.value)}
			onFocus={() => {
				if (titleRef.current) {
					titleRef.current.setSelectionRange(
						tempTitle.length,
						tempTitle.length
					);
				}
			}}
			autoComplete="off"
			onKeyUp={(e) => {
				if (e.key === 'Enter') {
					e.preventDefault();
					update(tempTitle);
				}
			}}
		/>
	) : (
		<span
			onClick={() => {
				if (isLoading && !editableTitle && enableEditing) {
					setEditableTitle(true);
				}
			}}
			title={'Click to edit'}
			className={classNames(`${className}`, {
				'fkcrm-editable-title': enableEditing,
				'is-disabled': !isLoading,
			})}
		>
			<span dangerouslySetInnerHTML={{ __html: tempTitle }} />
		</span>
	);
};

export default EditableTitle;
