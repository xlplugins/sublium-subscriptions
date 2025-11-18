/**
 * Tab Management Module
 */
(function($) {
    'use strict';

    const TabsModule = {
        /**
         * Initialize tabs functionality
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind tab events
         */
        bindEvents: function() {
            const $tabLinks = $('.sublium-tabs button');
            const $mySubscription = $('.sublium-my-subscription');
            const $transactionHistory = $('.sublium-transaction-history');

            $tabLinks.on('click', this.handleTabClick.bind(this));
        },

        /**
         * Handle tab click
         */
        handleTabClick: function(e) {
            e.preventDefault();

            const $this = $(e.currentTarget);
            const $tabLinks = $('.sublium-tabs button');
            const $mySubscription = $('.sublium-my-subscription');
            const $transactionHistory = $('.sublium-transaction-history');
            const isSubscriptionTab = $this.text().includes('My Subscriptions');

            // Update active tab
            $tabLinks.removeClass('sublium-selected');
            $this.addClass('sublium-selected');

            // Show/hide content
            if (isSubscriptionTab) {
                $mySubscription.addClass('sublium-active');
                $transactionHistory.removeClass('sublium-active');
            } else {
                $transactionHistory.addClass('sublium-active');
                $mySubscription.removeClass('sublium-active');
            }

            // Trigger custom event
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.TAB_CHANGED, {
                tabId: isSubscriptionTab ? 'subscriptions' : 'transactions',
                tabText: $this.text().trim()
            });
        }
    };

    // Export to global scope
    window.SubliumTabs = TabsModule;

})(jQuery);
