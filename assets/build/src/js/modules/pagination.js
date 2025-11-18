/**
 * Transaction Pagination Module
 * Handles pagination for transaction history
 */
(function($) {
    'use strict';

    const PaginationModule = {

        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            const $body = $('body');

            // Handle pagination button clicks
            $body.on('click', '.sublium-pagination-button', this.handlePaginationClick.bind(this));

            // Handle per-page select change
            $body.on('change', '.sublium-per-page', this.handlePerPageChange.bind(this));

        },

        handlePaginationClick: function(e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            if ($button.hasClass('disabled')) {
                return;
            }

            const $parent = $button.parents('.sublium-pagination-container');
            const subscriptionId = $parent.data('subscription-id');
            const currentPage = $button.data('page');
            const perPage = $parent.find('.sublium-per-page').val();

            this.handlePaginationRequest($parent, subscriptionId, currentPage, perPage);
        },

        handlePerPageChange: function(e) {
            const $select = $(e.currentTarget);
            const $parent = $select.parents('.sublium-pagination-container');
            const subscriptionId = $parent.data('subscription-id');
            const perPage = $select.val();

            this.handlePaginationRequest($parent, subscriptionId, 1, perPage);
        },

        handlePaginationRequest: async function(parent, subscriptionId, currentPage, perPage) {
            try {
                const response = await $.ajax({
                    url: sublium_myaccount_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'handle_subscription_action',
                        subscription_id: parent.data('subscription-id'), // Match original - use parent data
                        total_orders: parent.data('total-order'), // Match original - include total orders
                        total_pages: parent.data('total-pages'), // Match original - include total pages
                        current_page: currentPage, // Match original - use current_page key
                        per_page: perPage,
                        subscription_action: 'get_subscriptions_transactions',
                        nonce: sublium_myaccount_params.nonce
                    }
                });

                // Match original response structure exactly
                if (response.data?.order_html) {
                    const $tbody = $(`.sublium-transaction-order-body[data-subscription-id="${subscriptionId}"]`);
                    const $accordionContent = $tbody.closest('.sublium-accordion-content');

                    // Update content - match original exactly
                    $tbody.html(response.data.order_html);
                    parent.replaceWith(response.data.paginations); // Match original - use replaceWith and paginations key

                    // Recalculate accordion height only if accordion is expanded - match original
                    if ($accordionContent.length && $accordionContent.hasClass('sublium-expanding')) {
                        // Use requestAnimationFrame for better performance - match original
                        requestAnimationFrame(() => {
                            if (window.SubliumUtils && window.SubliumUtils.recalculateAccordionHeight) {
                                window.SubliumUtils.recalculateAccordionHeight($accordionContent);
                            }
                        });
                    }
                }
            } catch (error) {
                console.log('Pagination request failed:', error);
            }
        },

    };

    // Make module available globally
    window.SubliumPagination = PaginationModule;

})(jQuery);
