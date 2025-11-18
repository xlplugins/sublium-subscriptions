/**
 * External dependencies
 */
import classNames from 'classnames';
import { cloneDeep, isEmpty, capitalize } from 'lodash';

/**
 * Wordpress dependencies
 */
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState, useRef } from '@wordpress/element';

/**
 * Internal dependencies
 */
import { getApiPath, getTestEmails, setTestEmails } from 'SUBLIUM/utils';
import {
	Button,
	FkLoader,
	Modal,
	useSnackbar,
	SVGIcon,
} from 'SUBLIUM/components';
import FkEmailAudit from './audit';

// Email format regex
const mailFormat = /\S+@\S+\.\S+/;

const FkAddMailInput = ( props ) => {
	const {
		value = '',
		onUpdate = () => {},
		label = '',
		placeholder = '',
	} = props;
	const [ inpVal, setInpVal ] = useState( '' );
	const inpRef = useRef( null );
	const valArr = value !== '' ? value.split( ',' ) : [];
	const getTagsFromVal = () => {
		if ( value === '' ) {
			return;
		}

		return (
			<>
				{ valArr.map(
					( mailString, index ) =>
						mailString.trim() !== '' && (
							<span
								key={ index }
								className="fk-search__selected-tag"
								onClick={ ( e ) => e.stopPropagation() }
							>
								{ mailString }
								<span
									onClick={ ( e ) => {
										e.stopPropagation();
										const temp = [ ...valArr ].filter(
											( data ) => data !== mailString
										);
										onUpdate( temp.join( ',' ) );
									} }
								>
									<SVGIcon size={ 16 } icon="dismiss-circle" />
								</span>
							</span>
						)
				) }
			</>
		);
	};

	const isValidateEmail = ( inputText ) => {
		return !! ( inputText.match( mailFormat ) && ! valArr.includes( inputText ) );
	};

	return (
		<>
			{ label !== '' && (
				<div className={ 'fk-add-mail-input-label' }>{ label }</div>
			) }
			<div
				className={ 'fk-add-mail-input-wrap' }
				onClick={ () => inpRef.current.focus() }
			>
				{ getTagsFromVal() }
				{ valArr.length < 10 && (
					<input
						type={ 'text' }
						ref={ inpRef }
						value={ inpVal }
						onChange={ ( e ) => setInpVal( e.target.value ) }
						onKeyDown={ ( e ) => {
							if ( [ 'Enter', ' ' ].includes( e.key ) ) {
								e.preventDefault();
								if ( isValidateEmail( inpVal ) ) {
									const temp = cloneDeep( valArr );
									temp.push( inpVal );
									onUpdate( temp.join( ',' ) );
									setInpVal( '' );
								}
							}
						} }
						onBlur={ ( e ) => {
							e.preventDefault();
							if ( isValidateEmail( inpVal ) ) {
								const temp = cloneDeep( valArr );
								temp.push( inpVal );
								onUpdate( temp.join( ',' ) );
								setInpVal( '' );
							}
						} }
						autoComplete={ 'off' }
						placeholder={ placeholder }
					/>
				) }
			</div>
		</>
	);
};

const TransactionalPreview = ( props ) => {
	const { showSnackbar } = useSnackbar();
	const { mailType = '', onClose = () => {}, language = '' } = props;
	const [ emailBody, setBody ] = useState( '' );
	const [ , setMailData ] = useState( {} );
	const [ isLoading, setLoading ] = useState( true );
	const [ emailAddress, setEmailAddress ] = useState( getTestEmails() );
	const [ sentEmailError, setSentEmailError ] = useState( '' );
	const [ currentScreen, setScreen ] = useState( 'desktop' );
	const [ sendingMail, setSendingMail ] = useState( false );
	const valid = true;

	const getMailData = async () => {
		try {
			await apiFetch( {
				path: getApiPath(
					`/v1/mails/${ mailType }/preview?lang=${ language }`
				),
				method: 'GET',
			} ).then( ( response ) => {
				if ( response.code === 200 ) {
					if (
						Object.prototype.hasOwnProperty.call( response, 'data' ) &&
						Object.prototype.hasOwnProperty.call( response.data, 'body' )
					) {
						setBody( response.data.body.replace( /\\/g, '' ) );
					} else {
						setBody(
							`<div style="display: flex;align-items: center;justify-content: center;font-size: 24px;font-weight: 500;padding: 24px;}" >${ __('No Preview Found', 'sublium-subscriptions-for-woocommerce') }</div>`
						);
					}
					if (
						Object.prototype.hasOwnProperty.call( response, 'data' ) &&
						Object.prototype.hasOwnProperty.call( response.data, 'data' )
					) {
						setMailData( response.data.data );
					}
				}
				setLoading( false );
			} );
		} catch ( e ) {}
	};

	useEffect( () => {
		getMailData();
	}, [ getMailData ] );

	const canSendMail = () => {
		let status = false;

		if ( isEmpty( emailAddress ) ) {
			status = true;
		}

		return status;
	};

	const sendTestMail = async () => {
		setSendingMail( true );
		if ( ! canSendMail() ) {
			setSentEmailError( '' );
			try {
				const apiData = {
					email: emailAddress,
				};
				await apiFetch( {
					method: 'POST',
					path: getApiPath( `/v1/mails/${ mailType }/send-test-email` ),
					data: apiData,
				} )
					.then( () => {
						setSendingMail( false );
						showSnackbar(
							__(
								'Test email sent',
								'sublium-subscriptions-for-woocommerce'
							)
						);
					} )
					.catch( ( e ) => {
						throw Error( e );
					} );
			} catch ( e ) {
				setSendingMail( false );
				showSnackbar(
					__(
						'Failed to send test email, please try again',
						'sublium-subscriptions-for-woocommerce'
					)
				);
			}
		} else {
			let err = '';
			if ( isEmpty( emailAddress ) ) {
				err = __('Email is required field.', 'sublium-subscriptions-for-woocommerce');
			}
			if ( isEmpty( err ) && ! valid.content ) {
				err = __(
					'Mail content is required field.',
					'sublium-subscriptions-for-woocommerce'
				);
			}

			setSentEmailError( err );
			setSendingMail( false );
		}
	};

	const getMailPreview = () => {
		return <iframe title="Email Preview" srcDoc={ emailBody } />;
	};

	return (
		<Modal
			className={
				'fk-admin-modal fk-admin-modal-no-header fk-admin-modal-fullscreen fk-fullsc-modal fk-transactional-preview-model'
			}
			shouldCloseOnEsc={false}
			shouldCloseOnClickOutside={false}
		>
			<div className={'fk-stretch-header-single'}>
				<div className={'fk-left-section'}>
					<div className={'fk-editable-title fk-heading-1'}>
						{__('Preview & Test', 'sublium-subscriptions-for-woocommerce')}
					</div>
				</div>
				<div className="fk-responsive-toggle">
					{['desktop', 'mobile'].map((device) => (
						<Button
							key={device}
							className={classNames('fk-responsive-toggle-icon', {
								'active-screen': currentScreen === device,
							})}
							type=""
							onClick={() => {
								if ('undefined' !== typeof setScreen) {
									setScreen(device);
								}
							}}
							size={20}
							title={capitalize(device)}
							label={
								<SVGIcon
									icon={device}
									size={20}
									color={
										currentScreen === device
											? '#353030'
											: '#82838e'
									}
								/>
							}
						></Button>
					))}
				</div>
				<div className={'fk-right-section'}>
					<div
						className={
							'fk-back-button fk-display-flex fk-cursor-pointer'
						}
						onClick={onClose}
					>
						<SVGIcon icon={'cross'} />
					</div>
				</div>
			</div>
			<div className={'fk-transactional-preview-model-content'}>
				<div className={'fk-preview-model-c-sidebar'}>
					<div
						className={classNames('fk-send-test-email', {
							'fk-has-error': !!sentEmailError,
						})}
					>
						<div className={'fk-send-test-email-header'}>
							{__('Send to Test Email', 'sublium-subscriptions-for-woocommerce')}
						</div>
						<FkAddMailInput
							value={emailAddress}
							onUpdate={(val) => {
								setTestEmails(val);
								setEmailAddress(val);
							}}
							label={__(
								'Send email upto 10 email addresses',
								'sublium-subscriptions-for-woocommerce'
							)}
							placeholder={__('Type here…', 'sublium-subscriptions-for-woocommerce')}
						/>
						{sentEmailError !== '' && (
							<div className={'fk-send-email-err'}>
								{sentEmailError}
							</div>
						)}
						<div className={'fk-send-test-email-hint'}>
							{__(
								'You can add new email addresses by pressing enter or spacebar on your keyboard',
								'sublium-subscriptions-for-woocommerce'
							)}
						</div>
						<Button
							variant="primary"
							className={'fk-test-email-btn fk-no-ripple'}
							isLoading={sendingMail}
							disabled={sendingMail}
							onClick={sendTestMail}
						>
							{__('Send Email', 'sublium-subscriptions-for-woocommerce')}
						</Button>
					</div>

					{!isLoading && (
						<FkEmailAudit
							previewData={emailBody}
							content={emailBody}
							isTransactional={true}
							startOnMount={true}
						/>
					)}
				</div>
				<div
					className={classNames('fk-preview-model-c-preview', {
						'is-loading': isLoading,
					})}
				>
					<div
						className={
							'fk-iframe' + ' fk-preview-screen-' + currentScreen
						}
					>
						{isLoading ? <FkLoader size="xl" /> : getMailPreview()}
					</div>
				</div>
			</div>
		</Modal>
	);
};

export default TransactionalPreview;
