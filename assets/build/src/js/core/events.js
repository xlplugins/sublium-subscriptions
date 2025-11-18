/**
 * Event Constants and Custom Event Management
 */
(function($) {
    'use strict';

    // Custom Events
    window.SUBLIUM_WCS_EVENTS = {
        TAB_CHANGED: 'sublium_tab_changed',
        ACCORDION_TOGGLED: 'sublium_accordion_toggled',
        MODAL_OPENED: 'sublium_modal_opened',
        MODAL_CLOSED: 'sublium_modal_closed',
        UPGRADE_MODAL_OPENED: 'sublium_upgrade_modal_opened'
    };

    // Event Emitter Helper
    window.SubliumEventEmitter = {
        emit: function(eventName, data) {
            $(document).trigger(eventName, data);
        },

        on: function(eventName, callback) {
            $(document).on(eventName, callback);
        },

        off: function(eventName, callback) {
            $(document).off(eventName, callback);
        }
    };

})(jQuery);
