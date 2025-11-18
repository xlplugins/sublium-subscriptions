/**
 * Quantity Controls Module
 */
(function($) {
    'use strict';

    const QuantityControlsModule = {
        /**
         * Initialize quantity controls
         */
        init: function() {
            this.bindEvents();
            this.setupGlobalFunctions();
        },

        /**
         * Bind quantity control events
         */
        bindEvents: function() {
            // Manual input changes
            $(document).on('input change', 'input.sublium-qty-switcher-input', this.handleInputChange);
            $(document).on('change', '.sublium-quantity', this.handleQuantityChange);
            // Plus/minus buttons
            $(document).on('click', 'button.sublium-plus, button.sublium-minus', this.handleQuantityButtons.bind(this));
        },

        /**
         * Setup global functions for backward compatibility
         */
        setupGlobalFunctions: function() {
            // Global functions that are called from HTML onclick attributes
            window.decreaseQty = this.decreaseQty;
            window.increaseQty = this.increaseQty;
        },

        /**
         * Decrease quantity function
         */
        decreaseQty: function(e) {
            const $input = $(e.target).siblings('input.sublium-qty-switcher-input');
            const value = $input.val().trim();
            const qty = parseInt(value, 10);
            if (value === '' || isNaN(qty)) {
                $input.val(1);
            } else if (qty > 1) {
                $input.val(qty - 1);
            }
        },

        /**
         * Increase quantity function
         */
        increaseQty: function(e) {
            const $input = $(e.target).siblings('input.sublium-qty-switcher-input');
            const value = $input.val().trim();
            const qty = parseInt(value, 10);
            if (value === '' || isNaN(qty)) {
                $input.val(2);
            } else {
                $input.val(qty + 1);
            }
        },

        /**
         * Handle input changes
         */
        handleInputChange: function() {
            const value = $(this).val().trim();
            const qty = parseInt(value, 10);
            if (value === '' || isNaN(qty) || qty < 1) {
                $(this).val(1);
            }
        },

        /**
         * Handle quantity changes
         */
        handleQuantityChange: function() {
            const value = $(this).val().trim();
            const min = parseInt($(this).attr('min')) || 1;
            const qty = parseInt(value, 10);
            if (value === '' || isNaN(qty) || qty < min) {
                $(this).val(min);
            }
        },

        /**
         * Handle quantity buttons (plus/minus)
         */
        handleQuantityButtons: function(e) {
            const $button = $(e.currentTarget);
            const $input = $button.siblings('input.sublium-quantity');
            let value = parseInt($input.val()) || 1;
            const min = parseInt($input.attr('min')) || 1;
            const max = parseInt($input.attr('max')) || 999;

            if ($button.hasClass('sublium-plus')) {
                value = Math.min(value + 1, max);
            } else {
                value = Math.max(value - 1, min);
            }

            $input.val(value).trigger('change');
        }
    };

    // Export to global scope
    window.SubliumQuantityControls = QuantityControlsModule;

})(jQuery);
