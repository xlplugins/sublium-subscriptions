/**
 * External dependencies
 */

/**
 * Wordpress dependencies
 */
import { useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Modal, Button, SVGIcon } from 'SUBLIUM/components';
import Form from 'SUBLIUM/components/form';
import formFields from './edit-skin-fields';
import Switcher from 'SUBLIUM/components/switcher';

const EditSkin = ({ onRequestClose }) => {
	const title = 'Customise Style - Dropdown';
	const [isSaving, setSaving] = useState(false);
	const [selectedTab, setSelectedTab] = useState('content');

	const formRef = useRef(null);

	const [values, setValues] = useState({});

	const onSubmit = (val) => {
		setSaving(true);

		setTimeout(() => {
			setSaving(false);
			onRequestClose();
		}, 1000);
	};

	const onSave = () => {
		setSaving(true);

		setTimeout(() => setSaving(false), 1000);
	};
	const renderHeader = () => {
		return (
			<div className="fk-components-modal__header fk-flex fk-space-between">
				<div className="fk-flex fk-g16">
					{' '}
					<Button type="white" onClick={onRequestClose}>
						<SVGIcon icon="arrow-left" />
					</Button>
					<span className="fk-text-6">{title}</span>
				</div>
				<Button
					type="primary"
					onClick={onSave}
					isLoading={isSaving}
					disabled={isSaving}
				>
					{__('Save', 'sublium-subscriptions-for-woocommerce')}
				</Button>
			</div>
		);
	};
	return (
		<Modal
			className="fk-admin-modal-fullscreen fk-edit-skin-modal"
			header={renderHeader()}
			hideHeader
		>
			<div className="fk-edit-skin-tabs-wrap">
				<Switcher
					items={[
						{
							key: 'content',
							label: __('Content', 'sublium-subscriptions-for-woocommerce'),
						},
						{ key: 'style', label: __('Style', 'sublium-subscriptions-for-woocommerce') },
					]}
					selected={selectedTab}
					onChange={(val) => setSelectedTab(val)}
				/>
			</div>
			<div
				className="fk-edit-skin-editor fk-mt-16"
				data-tab={selectedTab}
			>
				<Form
					initialValues={values}
					onChange={(val) => setValues(val)}
					onSubmit={onSubmit}
					fields={formFields[selectedTab]}
					validationRules={() => {}}
					isSaving={isSaving}
					ref={formRef}
				></Form>
				<div className="fk-edit-skin-preview-wrap fk-p-24">
					<div className="fk-edit-skin-preview-inner">
						<span className="fk-heading-3">
							{__('Preview', 'sublium-subscriptions-for-woocommerce')}
						</span>
						<div className="fk-flex fk-center fk-mt-32">
							<img
								src="https://i.ibb.co/bW2Wn74/image.png"
								alt="preview"
							/>
						</div>
					</div>
				</div>
			</div>
		</Modal>
	);
};

export default EditSkin;
