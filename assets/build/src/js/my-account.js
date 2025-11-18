/**
 * Main initialization file
 * Initializes all modules when document is ready
 */

// Import all modules
import './core/events.js';
import './core/utils.js';
import './modules/tabs.js';
import './modules/ellipsis-menu.js';
import './modules/modals.js';
import './modules/accordion.js';
import './modules/quantity-controls.js';
import './modules/subscription-actions.js';
import './modules/product-management.js';
import './modules/upgrade-management.js';
import './modules/address-update.js';
import './modules/pagination.js';
import './modules/banner-tracking.js';

(function($) {
    'use strict';

    // Global variables for backward compatibility
    var categories = [];
    var selectedProductIds = [];

    // Initialize all modules
    $(document).ready(function() {
        setTimeout(() => {
            console.log('Initializing Sublium My Account modules...');

            // Initialize core modules
            if (window.SubliumTabs) {
                SubliumTabs.init();
            }

            if (window.SubliumEllipsisMenu) {
                SubliumEllipsisMenu.init();
            }

            if (window.SubliumModals) {
                SubliumModals.init();
            }

            if (window.SubliumAccordion) {
                SubliumAccordion.init();
            }

            if (window.SubliumQuantityControls) {
                SubliumQuantityControls.init();
            }

            if (window.SubliumSubscriptionActions) {
                SubliumSubscriptionActions.init();
            }

            if (window.Sublium_WCS_ProductManagement) {
                Sublium_WCS_ProductManagement.init();
            }

            if (window.SubliumUpgradeManagement) {
                SubliumUpgradeManagement.init();
            }

            if (window.SubliumAddressUpdate) {
                SubliumAddressUpdate.init();
            }

            if (window.SubliumPagination) {
                SubliumPagination.init();
            }

            if (window.SubliumBannerTracking) {
                SubliumBannerTracking.init();
            }

            console.log('All Sublium My Account modules initialized successfully');
        }, 1000);
    });

    // Global functions for backward compatibility
    window.handleProductSelection = function(event, id) {
        if (event.target.checked) {
            if (!selectedProductIds.includes(id)) {
                selectedProductIds.push(id);
            }
        } else {
            const index = selectedProductIds.indexOf(id);
            if (index > -1) {
                selectedProductIds.splice(index, 1);
            }
        }

        if (selectedProductIds.length > 0) {
            $('.sublium-product-modal .sublium-fks-selected-product-count').show();
            $('.sublium-product-modal .sublium-fks-selected-product-count span').text(selectedProductIds.length);
            $('.sublium-product-modal .sublium-modal-actions .sublium-btn-primary').removeClass('is-disabled');
        } else {
            $('.sublium-product-modal .sublium-fks-selected-product-count').hide();
            $('.sublium-product-modal .sublium-modal-actions .sublium-btn-primary').addClass('is-disabled');
        }
    };

    // Dropdown functions for backward compatibility
    window.toggleDropdown = function(event) {
        event.preventDefault();
        const $dropdown = $(event.currentTarget);
        $('.sublium-custom-dropdown').not($dropdown).removeClass('sublium-open');
        $dropdown.toggleClass('sublium-open');
    };

    window.selectDropdownValue = function(event) {
        event.preventDefault();
        if ($(event.currentTarget).hasClass('sublium-dropdown-header')) {
            return;
        }

        const $listItem = $(event.currentTarget);
        const $dropdown = $listItem.parents('.sublium-custom-dropdown');
        const planId = $listItem.data('plan-id') || $listItem.data('value');
        const selectedText = $listItem.find('.sublium-select-li-title').text() || $listItem.text();

        // Update selection
        $dropdown.find('.sublium-selected-text').text(selectedText);
        $dropdown.find('.select-option, input[type="hidden"]').val(planId);

        // Close dropdown
        setTimeout(() => {
            $dropdown.removeClass('sublium-open');
        }, 100);
    };

    // Close dropdowns when clicking outside
    $(document).on('click', function(event) {
        const $target = $(event.target);
        if (!$target.closest('.sublium-custom-dropdown').length) {
            $('.sublium-custom-dropdown').removeClass('sublium-open');
        }
    });

})(jQuery);
