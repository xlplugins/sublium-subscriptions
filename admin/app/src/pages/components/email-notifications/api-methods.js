import apiFetch from '@wordpress/api-fetch';
import { EmailNotifsDispatchers } from 'SUBLIUM/store/features/email-notifications';
import { getApiPath } from 'SUBLIUM/utils';
import { isEmpty } from 'lodash';
const apiMethods = (
	templateId,
	templateData,
	isTransactional = false,
	lang = ''
) => {
	const { setTemplateData } = EmailNotifsDispatchers();
	return {
		sendTestEmail: async (
			emailId,
			finalSubject,
			finalContent,
			finalEmailType,
			mailData,
			finalPreheader,
			utmEnabled = false,
			utmDetails = {},
			overRideSenderInfo = false,
			overRideInfo = {}
		) => {
			try {
				const apiData = {
					email: emailId,
					content: JSON.stringify( {
						subject: finalSubject,
						body: finalContent,
						type: finalEmailType,
						mail_data: mailData,
						preheader: finalPreheader,
						utmEnabled,
						utmDetails,
						overRideSenderInfo,
						overRideInfo,
					} ),
				};
				await apiFetch( {
					method: 'POST',
					path: getApiPath( `/v1/mails/send-test-email` ),
					data: apiData,
				} );
				return 2;
			} catch ( e ) {
				return 3;
			}
		},
		saveEditorContent: async ( customEmailContent ) => {
			const storeData = templateData;
			const data = ! isEmpty( customEmailContent )
				? customEmailContent[ 0 ]
				: {};

			let mode = '';
			if ( ! storeData.data ) {
				storeData.data = {};
			}
			if ( data.type == '2' ) {
				if ( data.hasOwnProperty( 'block' ) ) {
					const { template = '', ...blockData } = data.block;
					if ( template !== '' ) {
						storeData.template = data.block.template;
					}
					storeData.data.block = blockData;
				}
				mode = 5;
			} else {
				storeData.template = data.body;
			}

			const apiContent = {
				template: storeData.template,
				data: storeData.data,
				mode,
				type: data.type,
			};

			if ( data.hasOwnProperty( 'subject' ) ) {
				apiContent.subject = data.subject;
			}

			if ( data.hasOwnProperty( 'preheader' ) ) {
				apiContent.data.preheader = data.preheader;
			}

			const apiData = {
				content: JSON.stringify( apiContent ),
			};

			if ( lang ) {
				apiData.lang = lang;
			}

			try {
				await apiFetch( {
					method: 'POST',
					path: getApiPath(
						`/v1/mails/${ templateId }/save-email-content`
					),
					data: apiData,
				} ).then( ( response ) => {
					if ( response.code == 200 ) {
						// setTemplateData(response.result);
					}
				} );
				return 2;
			} catch ( e ) {
				return 3;
			}
		},
		uploadImage: async ( imageFile ) => {
			const formData = new FormData();
			formData.append( 'image', imageFile );

			try {
				const result = await apiFetch( {
					method: 'POST',
					path: getApiPath( `/upload-image` ),
					body: formData,
				} );
				return !! result && !! result.result ? result.result : '';
			} catch ( e ) {
				return '';
			}
		},
		fetchCurrentMailEditorContent: async () => {
			return '';
		},
	};
};

export default apiMethods;
