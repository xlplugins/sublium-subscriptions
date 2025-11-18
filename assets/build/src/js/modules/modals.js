/**
 * Modal Management Module
 */
(function($) {
    'use strict';

    const ModalsModule = {
        /**
         * Initialize modals functionality
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind modal events
         */
        bindEvents: function() {
            // Open modal
            $(document).on('click', '.sublium-openModalBtn', this.handleOpenModal.bind(this));

            // Close modal
            $(document).on('click', '.sublium-closeModalBtn', this.handleCloseModal.bind(this));

            // Close on overlay click
            $(document).on('click', '.sublium-modal-overlay', this.handleOverlayClick.bind(this));

            // Close on cancel/close buttons
            $(document).on('click', '.sublium-btn-cancel, .sublium-close-btn', this.handleCloseModal.bind(this));
        },

        /**
         * Handle opening modal
         */
        handleOpenModal: function(e) {
            e.preventDefault();

            const $trigger = $(e.currentTarget);

            // Check if this is the update address button that needs AJAX loading
            if ($trigger.hasClass('sublium-load-update-address')) {
                this.loadUpdateAddressModal($trigger);
                return;
            }

            let $modal = $trigger.closest('.sublium-modal-trigger-wrap, li').find('.sublium-modal-overlay').first();

            if ($trigger.hasClass('sublium-skip-order-link')) {
                // Find the modal within the same subscription container for better performance
                $modal = $trigger.closest('.sublium-product-section-wrapper').find('.sublium-skip-order-subscription');
            }

            this.openModal($modal);

            // Handle update address modal specifically
            if ($modal.hasClass('sublium-update-address-modal')) {
                this.handleUpdateAddressModal($modal);
            }
        },

        /**
         * Load update address modal via AJAX
         */
        loadUpdateAddressModal: function($trigger) {
            const subscriptionId = $trigger.data('subscription-id');

            if (!subscriptionId) {
                console.error('Subscription ID not found');
                return;
            }

            // Show loading state
            $trigger.addClass('sublium-loading');

            // Make AJAX request
            $.ajax({
                url: sublium_myaccount_params.update_address_ajax_url || sublium_myaccount_params.ajax_url.replace('sublium_subscription_action', 'sublium_get_update_address_html'),
                type: 'POST',
                data: {
                    subscription_id: subscriptionId,
                    nonce: sublium_myaccount_params.nonce
                },
                success: (response) => {
                    $trigger.removeClass('sublium-loading');

                    if (response.success && response.data && response.data.html) {
                        // Append modal HTML to body or closest container
                        const $container = $trigger.closest('li, .sublium-modal-trigger-wrap').length
                            ? $trigger.closest('li, .sublium-modal-trigger-wrap')
                            : $('body');

                        const $modal = $(response.data.html);
                        $container.append($modal);

                        // Open the modal
                        this.openModal($modal);
                        this.handleUpdateAddressModal($modal);
                    } else {
                        console.error('Failed to load update address modal:', response.data?.message || 'Unknown error');
                    }
                },
                error: (xhr, status, error) => {
                    $trigger.removeClass('sublium-loading');
                    console.error('AJAX error loading update address modal:', error);
                }
            });
        },

        /**
         * Handle closing modal
         */
        handleCloseModal: function(e) {
            e.preventDefault();
            const $modal = $(e.currentTarget).closest('.sublium-modal-overlay');
            this.closeModal($modal);
        },

        /**
         * Handle overlay click
         */
        handleOverlayClick: function(e) {
            if (e.target === e.currentTarget) {
                this.closeModal($(e.currentTarget));
            }
        },

        /**
         * Open modal
         */
        openModal: function($modal) {
            $modal.fadeIn();
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.MODAL_OPENED, { modal: $modal });
        },

        /**
         * Close modal
         */
        closeModal: function($modal) {
            $modal.fadeOut();
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.MODAL_CLOSED, { modal: $modal });
        },

        /**
         * Handle update address modal specifics
         */
        handleUpdateAddressModal: function($modal) {
            const $billingSection = $modal.find('.sublium-billing-address');
            // Both address sections are always visible
            $billingSection.removeClass('hidden');

            // Force show billing section and add some debugging
            setTimeout(() => {
                if (!$billingSection.is(':visible')) {
                    $billingSection.css('display', 'block').show();
                }
            }, 100);
        },

        /**
         * Show success modal with custom content
         * @param {string} title - Modal title
         * @param {string} description - Modal description
         * @param {function} onClose - Optional callback function when modal is closed
         */
        showSuccessModal: function(title, description, onClose) {
            const modalHtml = `
                <div class="sublium-modal-overlay sublium-success-modal" style="display: block;">
                    <div class="sublium-modal" style="display: block;">
                        <svg width="120" height="120" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M40 0C62.0914 0 80 17.9086 80 40C80 62.0914 62.0914 80 40 80C17.9086 80 0 62.0914 0 40C0 17.9086 17.9086 0 40 0ZM63.1436 23.6074C62.2231 22.5625 59.6766 21.0996 56.8574 23.6074L33.334 47.0742L23.1436 36.9082C21.4079 35.1767 18.5931 35.1767 16.8574 36.9082C15.122 38.6397 15.1219 41.4473 16.8574 43.1787L30.1914 56.4795C31.9271 58.2108 34.7409 58.2108 36.4766 56.4795L63.1436 29.877C64.8788 28.1456 64.8788 25.3388 63.1436 23.6074Z" fill="#0073aa" />
                        </svg>
                        <div class="sublium-modal-header">
                            <div class="sublium-modal-title">${title}</div>
                        </div>
                        <div class="sublium-modal-description">${description}</div>
                        <a class="sublium-btn sublium-btn-primary sublium-close-modal">
                            <span class="sublium-btn-primary-text">${SubliumUtils.getLocalizeData('close')}</span>
                            <span class="sublium-loading-ring sublium-m-loader sublium-m-loader-small"></span>
                        </a>
                    </div>
                </div>
            `;

            // Remove any existing common modals
            $('.sublium-success-modal, .sublium-failed-modal').remove();

            // Append modal to body
            $('body').append(modalHtml);

            // Bind close event
            const $modal = $('.sublium-success-modal');

            const closeModal = () => {
                $modal.fadeOut(300, () => {
                    if (typeof onClose === 'function') {
                        onClose();
                    }
                });
            };

            $modal.find('.sublium-close-modal').on('click', (e) => {
                e.preventDefault();
                SubliumUtils.setButtonLoading($(e.currentTarget));
                closeModal();
            });

            // Prevent clicks on the modal content from closing the modal
            $modal.find('.sublium-modal').on('click', (e) => {
                e.stopPropagation();
            });

            // Bind overlay click event - close when clicking the overlay background
            $modal.on('click', (e) => {
                e.preventDefault();
                closeModal();
            });

            // Show modal
            $modal.fadeIn();
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.MODAL_OPENED, { modal: $modal });
        },

        /**
         * Show failed modal with custom content
         * @param {string} title - Modal title
         * @param {string} description - Modal description
         * @param {function} onClose - Optional callback function when modal is closed
         */
        showFailedModal: function(title, description, onClose) {
            const modalHtml = `
                <div class="sublium-modal-overlay sublium-failed-modal" style="display: block;">
                    <div class="sublium-modal" style="display: block;">
                        <svg width="120" height="120" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M40.0065 0.917969C61.8711 0.917969 79.5959 18.6428 79.5959 40.5074C79.5959 62.3721 61.8711 80.0969 40.0065 80.0969C18.1418 80.0969 0.416992 62.3721 0.416992 40.5074C0.416992 18.6428 18.1418 0.917969 40.0065 0.917969ZM40.0065 6.85547C21.421 6.85547 6.35449 21.922 6.35449 40.5074C6.35449 59.0929 21.421 74.1594 40.0065 74.1594C58.5919 74.1594 73.6584 59.0929 73.6584 40.5074C73.6584 21.922 58.5919 6.85547 40.0065 6.85547ZM39.992 34.5661C41.495 34.5651 42.7378 35.6812 42.9354 37.1301L42.9627 37.5329L42.977 59.3101C42.9781 60.9497 41.6498 62.2797 40.0102 62.2808C38.5072 62.2817 37.2644 61.1657 37.0669 59.7168L37.0395 59.3139L37.0252 37.5368C37.0242 35.8972 38.3525 34.5672 39.992 34.5661ZM40.0082 20.7208C42.1914 20.7208 43.9613 22.4906 43.9613 24.6738C43.9613 26.857 42.1914 28.6269 40.0082 28.6269C37.825 28.6269 36.0552 26.857 36.0552 24.6738C36.0552 22.4906 37.825 20.7208 40.0082 20.7208Z" fill="#E15334" />
                        </svg>
                        <div class="sublium-modal-header">
                            <div class="sublium-modal-title">${title}</div>
                        </div>
                        <div class="sublium-modal-description">${description}</div>
                        <a class="sublium-btn sublium-btn-primary sublium-close-modal">
                            <span class="sublium-btn-primary-text">${SubliumUtils.getLocalizeData('close')}</span>
                            <span class="sublium-loading-ring sublium-m-loader sublium-m-loader-small"></span>
                        </a>
                    </div>
                </div>
            `;

            // Remove any existing common modals
            $('.sublium-success-modal, .sublium-failed-modal').remove();

            // Append modal to body
            $('body').append(modalHtml);

            // Bind close event
            const $modal = $('.sublium-failed-modal');

            const closeModal = () => {
                $modal.fadeOut(300, () => {
                    if (typeof onClose === 'function') {
                        onClose();
                    }
                });
            };

            $modal.find('.sublium-close-modal').on('click', (e) => {
                e.preventDefault();
                SubliumUtils.setButtonLoading($(e.currentTarget));
                closeModal();
            });

            // Prevent clicks on the modal content from closing the modal
            $modal.find('.sublium-modal').on('click', (e) => {
                e.stopPropagation();
            });

            // Bind overlay click event - close when clicking the overlay background
            $modal.on('click', (e) => {
                e.preventDefault();
                closeModal();
            });

            // Show modal
            $modal.fadeIn();
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.MODAL_OPENED, { modal: $modal });
        }
    };

    // Export to global scope
    window.SubliumModals = ModalsModule;

})(jQuery);
