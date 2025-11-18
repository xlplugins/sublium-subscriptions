/**
 * Utility Functions
 */
(function($) {
    'use strict';

    window.SubliumUtils = {
        /**
         * Set button loading state
         */
        setButtonLoading: function($button, color) {
            if (!$button || !$button.length) return;
            
            $button.find('span').css({visibility: 'hidden'});
            $button.prop('disabled', true);
            $button.append(`<div class="sublium-loading-ring sublium-m-loader" ${color ? `style="border-color: ${color}"` : ''} ></div>`);
        },

        /**
         * Reset button loading state
         */
        resetButtonLoading: function($button) {
            if (!$button || !$button.length) return;
            
            $button.find('span').css({visibility: 'visible'});
            $button.find('.sublium-loading-ring').remove();
            $button.prop('disabled', false);
        },

        /**
         * Get localized data
         */
        getLocalizeData: function(key) {
            return sublium_myaccount_params.localize_data?.[key] || '';
        },

        /**
         * Cookie helper functions
         */
        setCookie: function(name, value, days) {
            let expires = "";
            if (days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + (value || "") + expires + "; path=/";
        },

        getCookie: function(name) {
            const nameEQ = name + "=";
            const ca = document.cookie.split(';');
            for (let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0) === ' ') c = c.substring(1, c.length);
                if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
            }
            return null;
        },

        /**
         * Debounce function
         */
        debounce: function(func, wait, immediate) {
            let timeout;
            return function executedFunction() {
                const context = this;
                const args = arguments;
                const later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                const callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func.apply(context, args);
            };
        },

        /**
         * Throttle function
         */
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        },

        /**
         * Recalculate accordion height - from original implementation
         */
        recalculateAccordionHeight: function($content) {
            // Only recalculate if content is expanded and if it's likely to exceed our CSS max-height
            if ($content.hasClass('sublium-expanding')) {
                const scrollHeight = $content[0].scrollHeight;
                // Only adjust if content is likely to be cut off (exceeds our CSS fallback of 2000px)
                if (scrollHeight > 1900) {
                    $content.css('max-height', (scrollHeight + 100) + 'px');
                }
            }
        }
    };

})(jQuery);
