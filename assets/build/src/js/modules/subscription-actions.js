/**
 * Subscription Actions Module
 */
(function($) {
    'use strict';

    const SubscriptionActionsModule = {
        /**
         * Initialize subscription actions
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind subscription action events
         */
        bindEvents: function() {
            const $body = $('body');

            // Order Now Button
            $body.on('click', '.sublium-subscription-info .sublium-right-sec .sublium-order-now', this.handleOrderNow.bind(this));

            // Skip Payment Button
            $body.on('click', 'a.sublium-skip-order', this.handleSkipOrder.bind(this));

            // Cancel Button
            $body.on('click', '.sublium-cancel', this.handleCancel.bind(this));

            // Resume Button
            $body.on('click', '.sublium-resume-subscription-modal .sublium-resume', this.handleResume.bind(this));

            // Pause Button
            $body.on('click', '.sublium-pause-subscription-modal .sublium-pause-subscription', this.handlePause.bind(this));

            // Payoff Installments
            $body.on('click', '.sublium-payoff-installments', this.handlePayoffInstallments.bind(this));

			// Resubscribe Button
			$body.on('click', '.sublium-resubscribe-subscription-modal .sublium-resubscribe', this.handleResubscribe.bind(this));
        },

		/**
		 * Handle Resubscribe action
		 */
		handleResubscribe: function(e) {
			e.preventDefault();
			const $button = $(e.currentTarget);
			const subscriptionId = $button.data('subscription-id');
			SubliumUtils.setButtonLoading($button);

			this.handleSubscriptionAction(subscriptionId, 'restart', (resp) => {
				this.handleResubscribeResponse(resp, subscriptionId);
			});
		},

	/**
	 * Handle Resubscribe response
	 */
	handleResubscribeResponse: function(resp, subscriptionId) {
		// Find modal within the subscription container for better performance
		const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
			.closest('.sublium-product-section-wrapper')
			.find('.sublium-resubscribe-subscription-modal');

		if (resp && resp.data && resp.data.status === true) {
			// Close the resubscribe modal first
			if ($modal.length > 0) {
				$modal.fadeOut();
			}

			// Show success modal using common modal
			const successTitle = SubliumUtils.getLocalizeData('resubscribe-subscription-success');
			const successDescription = SubliumUtils.getLocalizeData('resubscribe-subscription-success-desc');

			SubliumModals.showSuccessModal(successTitle, successDescription, () => {
				window.location.reload();
			});
		} else if (resp.data && resp.data.response_data && resp.data.response_data.redirect_url) {
			$modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('redirecting-to-checkout'));
			$modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('redirecting-to-checkout-description'));
			$modal.find('.sublium-modal-footer').hide();
			window.location.href = resp.data.response_data.redirect_url;
		} else {
			// Close the resubscribe modal first
			if ($modal.length > 0) {
				$modal.fadeOut();
			}

		// Show failed modal using common modal
		const failedTitle = SubliumUtils.getLocalizeData('resubscribe-subscription-failed');
		const failedDescription = resp.data && resp.data.message
			? resp.data.message
			: SubliumUtils.getLocalizeData('resubscribe-subscription-failed-desc');

			SubliumModals.showFailedModal(failedTitle, failedDescription, () => {
				window.location.reload();
			});
		}
	},

        /**
         * Generic subscription action handler
         */
        handleSubscriptionAction: async function(subscriptionId, action, callback) {
            try {
                const response = await $.ajax({
                    url: sublium_myaccount_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'handle_subscription_action',
                        subscription_id: subscriptionId,
                        subscription_action: action,
                        nonce: sublium_myaccount_params.nonce,
                    },
                });

                if (typeof callback === 'function') {
                    callback(response);
                }
            } catch (error) {
                console.log('Error:', error);
                window.location.reload();
            }
        },

        /**
         * Handle Order Now action
         */
        handleOrderNow: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const subscriptionId = $button.data('subscription-id');
            const actionType = $button.data('action-type') || 'order-now';
            SubliumUtils.setButtonLoading($button);

            this.handleSubscriptionAction(subscriptionId, 'order_now', (resp) => {
                this.handleOrderNowResponse(resp, subscriptionId, actionType);
            });
        },

        /**
         * Handle Order Now response
         */
        handleOrderNowResponse: function(resp, subscriptionId, actionType) {
            // Find modal within the subscription container for better performance
            const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-order-pay-modal');

            // Determine if this is an early renewal or order now based on action type
            const isEarlyRenewal = actionType === 'early-renew';

            if (resp.data.result === true) {
                // Close the order now modal first
                if ($modal.length > 0) {
                    $modal.fadeOut();
                }

                // Show success modal using common modal with appropriate messages
                const successTitle = isEarlyRenewal
                    ? SubliumUtils.getLocalizeData('early-renew-success')
                    : SubliumUtils.getLocalizeData('order-now-success');
                const successDescription = isEarlyRenewal
                    ? SubliumUtils.getLocalizeData('early-renew-success-description')
                    : SubliumUtils.getLocalizeData('order-now-success-description');

                SubliumModals.showSuccessModal(successTitle, successDescription, () => {
                    window.location.reload();
                });
            } else if (resp.data && resp.data.response_data && resp.data.response_data.redirect_url) {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('redirecting-to-checkout'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('redirecting-to-checkout-description'));
                $modal.find('.sublium-modal-footer').hide();
                window.location.href = resp.data.response_data.redirect_url;
            } else {
                // Close the order now modal first
                if ($modal.length > 0) {
                    $modal.fadeOut();
                }

                // Show failed modal using common modal with appropriate messages
                const failedTitle = isEarlyRenewal
                    ? SubliumUtils.getLocalizeData('early-renew-failed')
                    : SubliumUtils.getLocalizeData('order-now-failed');
                const failedDescription = resp.data.message || (isEarlyRenewal
                    ? SubliumUtils.getLocalizeData('early-renew-failed-description')
                    : SubliumUtils.getLocalizeData('order-now-failed-description'));

                SubliumModals.showFailedModal(failedTitle, failedDescription, () => {
                    window.location.reload();
                });
            }
        },

        /**
         * Handle Skip Order action
         */
        handleSkipOrder: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            SubliumUtils.setButtonLoading($button);

            const subscriptionId = $button.data('subscription-id');

            this.handleSubscriptionAction(subscriptionId, 'skip_payment', (resp) => {
                this.handleSkipOrderResponse(resp, subscriptionId);
            });
        },

        /**
         * Handle Skip Order response
         */
        handleSkipOrderResponse: function(resp, subscriptionId) {
            // Find modal within the subscription container for better performance
            const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-skip-order-subscription');

            if (resp.success === true) {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('skip-order-success'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('skip-order-success-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-skip-order').hide();
            } else {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('skip-order-failed'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('skip-order-failed-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-skip-order').hide();
            }
        },

        /**
         * Handle Cancel action
         */
        handleCancel: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const subscriptionId = $button.data('subscription-id');
            SubliumUtils.setButtonLoading($button);

            this.handleSubscriptionAction(subscriptionId, 'cancel', (resp) => {
                this.handleCancelResponse(resp, subscriptionId);
            });
        },

        /**
         * Handle Cancel response
         */
        handleCancelResponse: function(resp, subscriptionId) {
            // Find modal within the subscription container for better performance
            const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-cancel-subscription-modal');

            if (resp.success === true) {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('cancel-subscription-success'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('cancel-subscription-success-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-cancel').hide();
            } else {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('cancel-subscription-failed'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('cancel-subscription-failed-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-cancel').hide();
            }
        },

        /**
         * Handle Resume action
         */
        handleResume: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const subscriptionId = $button.data('subscription-id');
            SubliumUtils.setButtonLoading($button);

            this.handleSubscriptionAction(subscriptionId, 'resume', (resp) => {
                this.handleResumeResponse(resp, subscriptionId);
            });
        },

        /**
         * Handle Resume response
         */
        handleResumeResponse: function(resp, subscriptionId) {
            // Find modal within the subscription container for better performance
            const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-resume-subscription-modal');

            if (resp && resp.data && resp.data.status === true) {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('resume-subscription-success'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('resume-subscription-success-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-resume').hide();
            } else {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('resume-subscription-failed'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('resume-subscription-failed-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-resume').hide();
            }
        },

        /**
         * Handle Pause action
         */
        handlePause: async function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const subscriptionId = $button.data('subscription-id');
            SubliumUtils.setButtonLoading($button);

            const response = await $.ajax({
                url: sublium_myaccount_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'handle_subscription_action',
                    subscription_id: subscriptionId,
                    subscription_action: 'pause',
                    nonce: sublium_myaccount_params.nonce,
                },
            });

            this.handlePauseResponse(response, subscriptionId);
        },

        /**
         * Handle Pause response
         */
        handlePauseResponse: function(resp, subscriptionId) {
            // Find modal within the subscription container for better performance
            const $modal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-pause-subscription-modal');

            if (resp && resp.data && resp.data.status === true) {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('pause-subscription-success'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('pause-subscription-success-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-pause-subscription').hide();
            } else {
                $modal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('pause-subscription-failed'));
                $modal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('pause-subscription-failed-description'));
                this.setupSuccessButton($modal);
                $modal.find('.sublium-pause-subscription').hide();
            }
        },

        /**
         * Handle Payoff Installments action
         */
        handlePayoffInstallments: async function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            if ($button.hasClass('sublium-payoff-installments-running')) {
                return;
            }

            $button.addClass('sublium-payoff-installments-running');
            SubliumUtils.setButtonLoading($button);

            const subscriptionId = $button.data('subscription-id');

            const response = await $.ajax({
                url: sublium_myaccount_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'handle_subscription_action',
                    subscription_id: subscriptionId,
                    subscription_action: 'payoff_installments',
                    nonce: sublium_myaccount_params.nonce,
                },
            });

            $button.removeClass('sublium-payoff-installments-running');
            this.handlePayoffInstallmentsResponse(response, subscriptionId);
        },

        /**
         * Handle Payoff Installments response
         */
        handlePayoffInstallmentsResponse: function(response, subscriptionId) {
            const data = response.data;
            // Find modal within the subscription container for better performance
            const $payoffModal = $(`[data-subscription-id="${subscriptionId}"]`)
                .closest('.sublium-product-section-wrapper')
                .find('.sublium-pay-off-installments-modal');
            if (data.status === true) {

                // Close the payoff modal first
                if ($payoffModal.length > 0) {
                    $payoffModal.fadeOut();
                }

                // Show success modal using common modal
                const successTitle = SubliumUtils.getLocalizeData('pay-off-installments-success');
                const successDescription = SubliumUtils.getLocalizeData('pay-off-installments-success-description');

                SubliumModals.showSuccessModal(successTitle, successDescription, () => {
                    window.location.reload();
                });

            } else if (data && data.response_data && data.response_data.redirect_url) {
                $payoffModal.find('.sublium-modal-title').text(SubliumUtils.getLocalizeData('redirecting-to-checkout'));
                $payoffModal.find('.sublium-modal-desc').text(SubliumUtils.getLocalizeData('redirecting-to-checkout-description'));
                $payoffModal.find('.sublium-modal-footer').hide();
                window.location.href = data.response_data.redirect_url;
                return;
            } else {
                // Close the payoff modal first
                if ($payoffModal.length > 0) {
                    $payoffModal.fadeOut();
                }

                // Show failed modal using common modal
                const failedTitle = SubliumUtils.getLocalizeData('pay-off-installments-failed');
                const failedDescription = SubliumUtils.getLocalizeData('pay-off-installments-failed-description');

                SubliumModals.showFailedModal(failedTitle, failedDescription, () => {
                    window.location.reload();
                });
            }
        },

        /**
         * Setup success button for modals
         */
        setupSuccessButton: function($modal) {
            $modal.find('.sublium-btn-cancel')
                .html(`<span>${SubliumUtils.getLocalizeData('close')}</span>`)
                .addClass('sublium-btn-primary')
                .removeClass('sublium-btn-danger', 'sublium-btn-cancel',)
                .off('click')
                .on('click', function(e) {
                    SubliumUtils.setButtonLoading($(this));
                    window.location.reload();
                });
        }
    };

    // Export to global scope
    window.SubliumSubscriptionActions = SubscriptionActionsModule;

})(jQuery);
