/**
 * Address Update Module
 * Handles billing and shipping address updates
 */
(function($) {
    'use strict';

    const AddressUpdateModule = {

        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            const $body = $('body');

            // Handle address update form submission - match original selector exactly
            $body.on('click', '.sublium-update-address-modal .sublium-btn-primary', this.handleAddressUpdate.bind(this));

            // Real-time validation on field change/blur
            $body.on('change blur', '.sublium-update-address-form .sublium-form-row.validate-required input, .sublium-update-address-form .sublium-form-row.validate-required select, .sublium-update-address-form .sublium-form-row.validate-required textarea', this.validateField.bind(this));

            // Clear validation on focus
            $body.on('focus', '.sublium-update-address-form .sublium-form-row.validate-required input, .sublium-update-address-form .sublium-form-row.validate-required select, .sublium-update-address-form .sublium-form-row.validate-required textarea', this.clearFieldValidation.bind(this));
        },

        /**
         * Validate a single field
         */
        validateField: function(e) {
            const $field = $(e.currentTarget);
            const $row = $field.closest('.sublium-form-row');
            const value = $field.val();

            // Check if field is required and empty
            if ($row.hasClass('validate-required') && !value.trim()) {
                this.markFieldInvalid($row);
                return false;
            } else {
                this.markFieldValid($row);
                return true;
            }
        },

        /**
         * Clear validation styling on focus
         */
        clearFieldValidation: function(e) {
            const $field = $(e.currentTarget);
            const $row = $field.closest('.sublium-form-row');

            $row.removeClass('sublium-invalid');
        },

        /**
         * Mark field as invalid
         */
        markFieldInvalid: function($row) {
            $row.addClass('sublium-invalid');
        },

        /**
         * Mark field as valid
         */
        markFieldValid: function($row) {
            $row.removeClass('sublium-invalid');
        },

        /**
         * Validate all required fields in the form
         */
        validateForm: function($form) {
            let isValid = true;
            const $requiredRows = $form.find('.sublium-form-row.validate-required');

            $requiredRows.each((index, row) => {
                const $row = $(row);
                const $field = $row.find('input, select, textarea').first();
                const value = $field.val();

                if (!value || !value.trim()) {
                    this.markFieldInvalid($row);
                    isValid = false;
                } else {
                    this.markFieldValid($row);
                }
            });

            return isValid;
        },

        handleAddressUpdate: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const $modal = $button.closest('.sublium-update-address-modal');
            const $form = $modal.find('.sublium-update-address-form');
            const subscriptionId = $button.data('subscription-id');

            // Validate form before submission
            if (!this.validateForm($form)) {
                // Show validation error message
                $modal.find('.sublium-modal-error')
                    .html('<div class="sublium-error-message">Please fill in all required fields.</div>')
                    .show();
                $modal.find('.sublium-modal-success').hide();

                const $firstInvalid = $form.find('.sublium-error-message').first();
                if ($firstInvalid.length) {
                    $firstInvalid[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            // Clear any previous error messages
            $modal.find('.sublium-modal-error').hide();

            // Add processing class - match original
            $button.addClass('sublium-update-address-processing');

            // Set loading state
            SubliumUtils.setButtonLoading($button);

            // Collect form data and serialize address data
            const addressData = {};

            // Manually collect all form fields (input, select, textarea)
            $form.find('input, select, textarea').each(function() {
                const $field = $(this);
                const fieldName = $field.attr('name');
                const fieldType = $field.attr('type') || $field.prop('tagName').toLowerCase();

                if (fieldName && (fieldName.startsWith('billing_') || fieldName.startsWith('shipping_'))) {
                    let fieldValue = '';

                    if (fieldType === 'checkbox' || fieldType === 'radio') {
                        fieldValue = $field.is(':checked') ? $field.val() : '';
                    } else {
                        fieldValue = $field.val() || '';
                    }

                    addressData[fieldName] = fieldValue;
                }
            });

            // Serialize address data
            const serializedAddressData = JSON.stringify(addressData);

            // Create new FormData with serialized address data
            const submitData = new FormData();
            submitData.append('subscription_action', 'update_subscription_address');
            submitData.append('subscription_id', subscriptionId);
            submitData.append('address_data', serializedAddressData);
            submitData.append('nonce', sublium_myaccount_params.nonce);

            // Submit form via AJAX - match original URL and handling
            $.ajax({
                url: sublium_myaccount_params.ajax_url, // Use correct URL
                type: 'POST',
                data: submitData,
                processData: false,
                contentType: false,
                success: (response) => {
                    SubliumUtils.resetButtonLoading($button);

                    if (response.success) {
                        // Show success message - match original structure
                        $modal.find('.sublium-modal-success')
                            .html('<div class="sublium-success-message">' + response.data.message + '</div>')
                            .show();

                        const $firstSuccess = $form.find('.sublium-success-message').first();

                        if ($firstSuccess.length) {
                            $firstSuccess[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }

                        // Hide error message if exists
                        $modal.find('.sublium-modal-error').hide();

                        // Close modal after delay - match original timing
                        setTimeout(() => {
                            $modal.fadeOut();
                            // Reload page to show updated address
                            window.location.reload();
                        }, 2000);
                    } else {
                        // Show error message - match original structure
                        $modal.find('.sublium-modal-error')
                            .html('<div class="sublium-error-message">' + response.data.message + '</div>')
                            .show();

                        // Hide success message if exists
                        $modal.find('.sublium-modal-success').hide();
                    }
                },
                error: (xhr, status, error) => {
                    SubliumUtils.resetButtonLoading($button);

                    // Show error message - match original structure
                    $modal.find('.sublium-modal-error')
                        .html('<div class="sublium-error-message">An error occurred while updating the address. Please try again.</div>')
                        .show();

                    // Hide success message if exists
                    $modal.find('.sublium-modal-success').hide();
                }
            });
        }
    };

    // Make module available globally
    window.SubliumAddressUpdate = AddressUpdateModule;

})(jQuery);
