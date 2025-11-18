/**
 * Accordion Management Module
 */
(function($) {
    'use strict';

    const AccordionModule = {
        /**
         * Initialize accordion functionality
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind accordion events
         */
        bindEvents: function() {
            $(document).on('click', '.sublium-accordion-header', this.handleAccordionClick.bind(this));
        },

        /**
         * Handle accordion click
         */
        handleAccordionClick: function(e) {
            const $header = $(e.currentTarget);
            const $content = $header.next('.sublium-accordion-content');
            const $accordion = $header.closest('.sublium-accordion');
            const $icon = $header.find('.dashicons');
            const isExpanding = !$content.hasClass('sublium-expanding');

            // Close other accordions if this one is being opened
            if (isExpanding) {
                this.closeOtherAccordions($content);
            }

            // Toggle current accordion
            this.toggleAccordion($header, $content, $accordion, $icon, isExpanding);

            // Trigger custom event
            SubliumEventEmitter.emit(window.SUBLIUM_WCS_EVENTS.ACCORDION_TOGGLED, {
                subscriptionId: $header.find('span').text().match(/#(\d+)/)?.[1],
                isExpanded: isExpanding
            });
        },

        /**
         * Close other accordions
         */
        closeOtherAccordions: function($currentContent) {
            $('.sublium-accordion-content').not($currentContent).each(function() {
                const $otherContent = $(this);
                const $otherHeader = $otherContent.prev('.sublium-accordion-header');
                const $otherAccordion = $otherContent.closest('.sublium-accordion');

                if ($otherContent.hasClass('sublium-expanding')) {
                    // Remove expanding class from content, header, and parent accordion
                    $otherContent.removeClass('sublium-expanding').css('max-height', '');
                    $otherHeader.removeClass('sublium-expanding');
                    $otherAccordion.removeClass('sublium-expanding');
                    $otherHeader.find('.dashicons').removeClass('rotate-180');
                }
            });
        },

        /**
         * Toggle accordion state
         */
        toggleAccordion: function($header, $content, $accordion, $icon, isExpanding) {
            if ($content.hasClass('sublium-expanding')) {
                // Close accordion - remove expanding class from all elements
                $content.removeClass('sublium-expanding').css('max-height', '');
                $header.removeClass('sublium-expanding');
                $accordion.removeClass('sublium-expanding');
                $icon.removeClass('rotate-180');
                console.log('Accordion closed');
            } else {
                // Open accordion - add expanding class to all elements
                $content.addClass('sublium-expanding').css('max-height', '');
                $header.addClass('sublium-expanding');
                $accordion.addClass('sublium-expanding');
                $icon.addClass('rotate-180');
                console.log('Accordion opened');
            }
        },

        /**
         * Recalculate accordion height for dynamic content
         */
        recalculateHeight: function($content) {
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

    // Export to global scope
    window.SubliumAccordion = AccordionModule;

})(jQuery);
