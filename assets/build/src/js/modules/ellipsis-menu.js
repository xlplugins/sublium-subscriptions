/**
 * Ellipsis Menu Module
 */
(function($) {
    'use strict';

    const EllipsisMenuModule = {
        /**
         * Initialize ellipsis menu functionality
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind ellipsis menu events
         */
        bindEvents: function() {
            const $document = $(document);

            // Open ellipsis menu
            $('.sublium-btn-ellipsis').on('click', this.handleEllipsisClick.bind(this));

            // Close menu when clicking outside
            $document.on('click', this.handleDocumentClick.bind(this));
        },

        /**
         * Handle ellipsis button click
         */
        handleEllipsisClick: function(e) {
            e.preventDefault();
            e.stopPropagation();

            const $button = $(e.currentTarget);
            const $menuEllipsis = $button.closest('.sublium-elipssis').find('.sublium-menu-ellipsis');
            
            // Hide other menus
            $('.sublium-menu-ellipsis').not($menuEllipsis).hide();
            
            // Toggle current menu
            $menuEllipsis.toggle();
        },

        /**
         * Handle document click to close menus
         */
        handleDocumentClick: function(e) {
            if (!$(e.target).closest('.sublium-elipssis').length) {
                $('.sublium-menu-ellipsis').hide();
            }
        }
    };

    // Export to global scope
    window.SubliumEllipsisMenu = EllipsisMenuModule;

})(jQuery);
