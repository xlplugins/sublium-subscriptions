(function ($) {
    "use strict";

    function isModelOpen() {
        return fkcart_instance.isModalOpen();
    }

    class Fkcart {
        constructor() {
            this.plans = [];

            // Listen for data ready event
            jQuery('body').on('sublium_fkcart_data_ready', (e, data) => {
                this.setData(data);
            });
        }

        setData(data) {


            this.support_one_time = data.support_one_time;
            this.default_optgroup = data.default_optgroup;
            this.save_text = data.save_text;
            this.one_time_translation = data.one_time_translation;
            this.one_time_price = data.one_time_price;
            this.group_plans = data.group_plans || {};
            this.group_discounts = data.group_discounts || {};
            // Validate and set data with fallbacks
            this.setCurrentPlanID(data.current_plan || 0);
            this.setDefaultPlan(data.default_plan || null);
            this.setPlans(data.plans || []);
            this.setFirstPlan(data.first_plan || null);


            setTimeout(() => {
                this.render();
            }, 200);
        }

        setCurrentPlanID(currentPlanID) {
            this.current_plan = currentPlanID;
        }

        setDefaultPlan(defaultPlan) {
            this.default_plan = defaultPlan;
        }

        setPlans(plans) {
            this.plans = plans;
        }

        setFirstPlan(firstPlan) {
            this.first_plan = firstPlan;
        }

        render() {
            const template = wp.template('single-groupsublium-plan-selector');
            let templateData = {
                support_one_time: this.support_one_time,
                one_time_translation: this.one_time_translation,
                one_time_price: this.one_time_price,
                plans: this.plans,
                current_plan: this.current_plan,
                first_plan: this.first_plan,
                default_plan: this.default_plan,
                group_plans: this.group_plans,
                group_discounts: this.group_discounts,
                default_optgroup: this.default_optgroup,
                save_text: this.save_text
            };
            templateData = JSON.parse(JSON.stringify(templateData));
            try {
                const html = template({
                    ...templateData
                });

                const $container = jQuery('.fkcart-plans-template-container');
                if ($container.length === 0) {
                    return;
                }

                $container.html(html);
            } catch (error) {
                console.info('Template data that caused error:', error);
            }
        }

        hideSelectors() {
            jQuery('.fkcart-variable-plan-selector').hide();
        }

        showSelectors(variation, sublium_plans) {
            this.one_time_price = variation.price_html;
            this.plans = sublium_plans;
            jQuery('.fkcart-variable-plan-selector').show();

            this.render();
        }

        isModalOpen() {
            return jQuery('.fkcart-modal:visible').length > 0;
        }
    }


    const fkcart_instance = new Fkcart();


    let single_button_text = '';
    /**
     * Handle the 'sublium_plan_selected' event to update the UI with the selected plan details.
     *
     * @param {Event} e - The event object.
     * @param {Object} data - The data associated with the selected plan.
     * @param {string} data.plan_id - The ID of the selected plan.
     * @param {Object} data.data_single - The single plan data.
     * @param {string} data.data_single.type - The type of the plan.
     * @param {string} data.data_single.discounted_price_html - The HTML for the discounted price.
     * @param {string} data.data_single.display_summary - The summary text to display.
     * @param {string} data.data_single.get_additional_description - The additional description HTML.
     */

    $(document).ready(function () {

        let is_single_page_btn = $('form.cart .single_add_to_cart_button');
        if (is_single_page_btn.length > 0) {
            single_button_text = is_single_page_btn.text();
        }


        // Tooltip trigger handling using event delegation
        $(document.body).on('click', '.sublium-tooltip-trigger', function () {
            $(this).closest('.sublium-subscription-info').toggleClass('show-tooltip').removeClass('tooltip-closed');
        });

        // Close tooltip handling using event delegation
        $(document.body).on('click', '.sublium-close-tooltip', function () {
            $(this).closest('.sublium-subscription-info').removeClass('show-tooltip').addClass('tooltip-closed');
        });

        // Radio button handling using event delegation
        function updateSelectedState($selectedInput) {
            $('.sublium-front-purchase-group').removeClass('sublium-front-selected');
            $selectedInput.closest('.sublium-front-purchase-group').addClass('sublium-front-selected');
            let plan_options = $('.sublium-option-plan');
            if ('one-time' === $selectedInput.val()) {
                plan_options.val(0);
                $('body').trigger('sublium_one_time_plan_selected');
            } else {
                let plan_options_val = parseInt(plan_options.val());
                let $purchaseGroup = $selectedInput.closest('.sublium-front-purchase-group');
                if (0 == plan_options_val) {
                    // Find first non-header plan in dropdown
                    let $firstPlan = $purchaseGroup.find(`.sublium-dropdown-options li[data-plan-id]`).not('.sublium-dropdown-header').first();
                    if ($firstPlan.length > 0) {
                        plan_options_val = $firstPlan.data('plan-id');
                        $('.sublium-option-plan').val(plan_options_val);
                    }
                }
                // Trigger click on the correct dropdown item within this purchase group
                let $targetLi = $purchaseGroup.find('.sublium-dropdown-options li[data-plan-id="' + plan_options_val + '"]');
                if ($targetLi.length > 0) {
                    $targetLi.trigger('click', {
                        'updateSelectedState': true
                    });
                }
                $('body').trigger('sublium_default_first_plan_selected');
            }
            if ('sublium-plan-type-3' === $selectedInput.val()) {
                $('form.cart .single_add_to_cart_button').text(single_button_text);
            }
        }

        $(document.body).on('change', '.sublium-front-purchase-group .sublium-front-radio-input', function () {
            updateSelectedState($(this));
        });

        // Handle initial state - check if there's a plan selected in hidden input first
        setTimeout(() => {
            let selected_plan = $('.sublium-option-plan');
            if (selected_plan.length > 0) {
                let selected_plan_v = parseInt(selected_plan.val());
                
                // If there's a plan ID, find and check the correct radio button
                if (selected_plan_v > 0) {
                    let li = $(`.sublium-dropdown-options li[data-plan-id='${selected_plan_v}']`);
                    if (li.length > 0) {
                        // Find the plan type from the data-single attribute
                        let planData = li.data('single');
                        if (planData && planData.type) {
                            // Check the correct radio button for this plan type
                            let $correctRadio = $(`.sublium-front-radio-input[value='sublium-plan-type-${planData.type}']`);
                            if ($correctRadio.length > 0 && !$correctRadio.is(':checked')) {
                                $correctRadio.prop('checked', true);
                            }
                        }
                        // Trigger the plan click to update everything
                        li.trigger('click');
                    }
                } else {
                    // No plan selected, handle checked radio buttons normally
                    $('.sublium-front-purchase-group .sublium-front-radio-input:checked').each(function () {
                        updateSelectedState($(this));
                    });
                }
            } else {
                // No hidden input found, handle checked radio buttons normally
                $('.sublium-front-purchase-group .sublium-front-radio-input:checked').each(function () {
                    updateSelectedState($(this));
                });
            }
        }, 100);
        
        $(document.body).on('click', '.sublium-front-radio-label', function () {
            let $radioInput = $(this).parent('.sublium-front-option-left').find('.sublium-front-radio-input');
            $radioInput.prop('checked', true).trigger('change');
        });
    });

    $(document.body).on('sublium_one_time_plan_selected', function () {

        let is_single_page_btn = $('form.cart .single_add_to_cart_button');
        if (is_single_page_btn.length > 0 && single_button_text !== "") {
            is_single_page_btn.text(single_button_text);
        }
        $('.sublium_update_plan').remove();

		$('.sublium-product-price').show();
		$('.sublium-plan-price-wrapper').remove();

    });
    $(document.body).on('sublium_default_first_plan_selected', function (event, value) {
		console.log('sublium_default_first_plan_selected');

        // Update single add to cart button text
        let is_single_page_btn = $('form.cart .single_add_to_cart_button');
        if (is_single_page_btn.length > 0 && window.sublium_add_to_cart_btn_text !== "") {
            is_single_page_btn.text(window.sublium_add_to_cart_btn_text);
        }
    });

	function update_price_html(data){
        $('.sublium-product-price').hide();
        let product_price=$('.sublium-product-price');
        let plan_price= product_price.parent().find('p.sublium-plan-price-wrapper');
        if(plan_price.length > 0){
        	plan_price.html(data.data_single.discounted_price_html);
        }else{
        	$('<p class="price sublium-plan-price-wrapper">'+data.data_single.discounted_price_html+'</p>').insertAfter(product_price);
        }
	};
    /**
     * Single Product selector
     */
    $(document.body).on('sublium_plan_selected', function (e, data) {
        if ($(".sublium-front-widget-container").length === 0 || isModelOpen()) {
            return;
        }
        if (data.plan_id) {

            $('.sublium-front-purchase-group').removeClass('sublium-front-selected');
            const elem = $(data.selector).parents('.sublium-front-purchase-group[data-type=' + data.data_single.type + ']');
            elem.addClass('sublium-front-selected');
            // upsell integration
            let upsell = elem.parents('div.wfocu_subs_plan_selector_wrap');
            if (upsell.length > 0) {
                upsell.find('.sublium-option-plan').val(data.plan_id);
                upsell.find('.sublium-option-plan').addClass('wfocu_convert_sub_hidden');
                upsell.find('.sublium-option-plan').data('sublium-data', data.data_single);
            } else {
                elem.find('.sublium-option-plan').val(data.plan_id);
            }
            if (!data.hasOwnProperty('updateSelectedState')) {
                elem.find('.sublium-front-option-left .sublium-front-radio-input[value=sublium-plan-type-' + data.data_single.type + ']').prop('checked', true).trigger('change');
            }

            elem.find('.sublium-front-option span.price').replaceWith(data.data_single.discounted_price_html);
			update_price_html(data);
            if (data.type !== 3) {
                // Update single add to cart button text
                let is_single_page_btn = $('form.cart .single_add_to_cart_button');
                if (is_single_page_btn.length > 0 && window.sublium_add_to_cart_btn_text !== "") {
                    is_single_page_btn.text(window.sublium_add_to_cart_btn_text);
                }
            }
        }
    });


    $(document).on('click', function (event) {
        var $target = $(event.target);
        // Check if the click is outside both the popup and trigger button
        if (!$target.closest('.sublium-custom-dropdown').length) {
            $('.sublium-custom-dropdown').removeClass('sublium-open');
        }
    });
    $('body').on('click', '.sublium-custom-dropdown .sublium-selected-option', function () {
        const $dropdownList = $(this).parents('.sublium-custom-dropdown');
        $('.sublium-custom-dropdown.sublium-open').not($dropdownList).removeClass('sublium-open');
        if (!$dropdownList.hasClass('sublium-open')) {
            $dropdownList.addClass('sublium-open');
            return;
        }
        $dropdownList.removeClass('sublium-open');
    });
	$('body').on('click', '.sublium-upgrade-button.wc_sublium_native', function (e) {
			e.preventDefault();
			let planId = $(this).data('plan-id');
			let cart_key = $(this).data('cart-key');
			$(this).addClass('sublium-loading');
			if (undefined == planId) {
				planId = 0;
			}
			let data = {
				'cart_key': cart_key, 'plan_id': planId, 'old_plan_id': '', 'data_single': {},'element': $(this),'upgrade_btn_clicked': true
			};

			$(document.body).trigger('sublium_plan_selected', data);
			let _data = JSON.stringify(data);
			$('input.sublium_update_plan').remove();
			$('form.checkout').append(`<input type='hidden' name='sublium_update_plan' class='sublium_update_plan' value='${_data}'>`);
			$('body').trigger('update_checkout');


	});
    $('body').on('click', '.sublium_upgrade_plan_btn', function (e) {
        e.preventDefault();
        let planId = $(this).data('plan-id');
        let cart_key = $(this).data('cart-key');
        $(this).addClass('sublium-loading');

        if (undefined == planId) {
            planId = 0;
        }


        let data = {
            'cart_key': cart_key, 'plan_id': planId, 'old_plan_id': '', 'data_single': {},'element': $(this),'upgrade_btn_clicked': true
        };
        $(document.body).trigger('sublium_plan_selected', data);

        /**
         * Handle WooCommerce cart update for upgrade plan button
         */
        if ($(this).hasClass('sublium_upgrade_plan_btn')) {
            $(this).find('.sublium_option_plan').val(planId);
            $(`button[name='update_cart']`).prop('disabled', false).trigger('click');
        }
    });

    // Global dropdown toggle handler
    $('body').on('click', '.sublium-selected-option', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const $trigger = $(this);
        const $dropdown = $trigger.closest('.sublium-custom-dropdown').find('.sublium-dropdown-options');

        // Close other dropdowns first
        $('.sublium-dropdown-options.active').not($dropdown).each(function() {
            $(this).removeClass('active');
            window.subliumDropdownUtils.removeWatcher($(this));
        });

        if ($dropdown.hasClass('active')) {
            $dropdown.removeClass('active');
            window.subliumDropdownUtils.removeWatcher($dropdown);
        } else {
            $dropdown.addClass('active');

            // Position immediately
            window.subliumDropdownUtils.positionDropdown($dropdown, $trigger);

            // Start watching for position changes
            window.subliumDropdownUtils.watchPosition($dropdown, $trigger);

            // Additional immediate scroll listeners
            const repositionHandler = $dropdown.data('repositionHandler');
            if (repositionHandler) {
                $('body').on('scroll.subliumExtra', repositionHandler);
                $('[style*="overflow"]').on('scroll.subliumExtra', repositionHandler);
                $('.modal, .popup, .overlay, .dialog, [class*="modal"], [class*="popup"]').on('scroll.subliumExtra', repositionHandler);
            }
        }
    });

    // Close dropdowns when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.sublium-custom-dropdown').length) {
            $('.sublium-dropdown-options.active').each(function() {
                $(this).removeClass('active');
                window.subliumDropdownUtils.removeWatcher($(this));
            });
        }
    });

    // Global dropdown positioning utility
    window.subliumDropdownUtils = {
        positionDropdown: function($dropdown, $trigger) {
            if (!$trigger.length) return;

            // Find the closest transformed ancestor that would create a containing block
            const getContainingBlock = (element) => {
                let parent = element.parentElement;
                while (parent && parent !== document.documentElement) {
                    const style = window.getComputedStyle(parent);
                    if (style.transform !== 'none' ||
                        style.perspective !== 'none' ||
                        style.willChange === 'transform' ||
                        style.filter !== 'none' ||
                        style.contain === 'paint' ||
                        style.backdropFilter !== 'none') {
                        return parent;
                    }
                    parent = parent.parentElement;
                }
                return null;
            };

            const containingBlock = getContainingBlock($trigger[0]);
            let offsetX = 0, offsetY = 0;

            if (containingBlock) {
                // Create a test element to measure the actual fixed positioning context
                const testDiv = document.createElement('div');
                testDiv.style.cssText = 'position: fixed; top: 0; left: 0; width: 1px; height: 1px; opacity: 0; pointer-events: none;';
                containingBlock.appendChild(testDiv);
                const testRect = testDiv.getBoundingClientRect();
                containingBlock.removeChild(testDiv);

                offsetX = testRect.left;
                offsetY = testRect.top;
            }

            const triggerRect = $trigger[0].getBoundingClientRect();
            const dropdownHeight = Math.min(360, $dropdown[0].scrollHeight);
            const viewportHeight = window.innerHeight;
            const spaceBelow = viewportHeight - triggerRect.bottom;
            const spaceAbove = triggerRect.top;

            // Determine if dropdown should open upward or downward
            const shouldOpenUpward = spaceBelow < dropdownHeight && spaceAbove > spaceBelow;

            let top, left;

            if (shouldOpenUpward) {
                // Position above the trigger, accounting for containing block offset
                top = triggerRect.top - dropdownHeight - 5 - offsetY;
                // Ensure dropdown doesn't go above viewport (relative to containing block)
                if (top < 10 - offsetY) {
                    top = 10 - offsetY;
                }
            } else {
                // Position below the trigger, accounting for containing block offset
                top = triggerRect.bottom + 5 - offsetY;
                // Ensure dropdown doesn't go below viewport (relative to containing block)
                if (top + dropdownHeight > viewportHeight - 10 - offsetY) {
                    top = viewportHeight - dropdownHeight - 10 - offsetY;
                }
            }

            // Position horizontally, accounting for containing block offset
            left = triggerRect.left - offsetX;
            const dropdownWidth = $trigger.outerWidth();

            // Ensure dropdown doesn't go beyond right edge of viewport (relative to containing block)
            if (left + dropdownWidth > window.innerWidth - 10 - offsetX) {
                left = window.innerWidth - dropdownWidth - 10 - offsetX;
            }

            // Ensure dropdown doesn't go beyond left edge of viewport (relative to containing block)
            if (left < 10 - offsetX) {
                left = 10 - offsetX;
            }

            // Apply positioning with !important to override any CSS conflicts
            $dropdown[0].style.setProperty('position', 'fixed', 'important');
            $dropdown[0].style.setProperty('top', top + 'px', 'important');
            $dropdown[0].style.setProperty('left', left + 'px', 'important');
            $dropdown[0].style.setProperty('min-width', triggerRect.width + 'px', 'important');
            $dropdown[0].style.setProperty('z-index', '10000', 'important');
            $dropdown[0].style.setProperty('max-height', '360px', 'important');
            $dropdown[0].style.setProperty('overflow-y', 'auto', 'important');

            // Add class to indicate positioning direction for styling
            $dropdown.toggleClass('dropdown-upward', shouldOpenUpward);
        },

        watchPosition: function($dropdown, $trigger) {
            // Store reference to this for use in handlers
            const self = this;
            let isActive = true;
            let lastTriggerRect = $trigger[0].getBoundingClientRect();

            const repositionHandler = () => {
                if (isActive && $dropdown.hasClass('active') && $dropdown.is(':visible')) {
                    const currentTriggerRect = $trigger[0].getBoundingClientRect();

                    // Only reposition if trigger actually moved
                    if (Math.abs(currentTriggerRect.top - lastTriggerRect.top) > 1 ||
                        Math.abs(currentTriggerRect.left - lastTriggerRect.left) > 1) {
                        self.positionDropdown($dropdown, $trigger);
                        lastTriggerRect = currentTriggerRect;
                    }
                }
            };

            // Store the handler for the extra listeners
            $dropdown.data('repositionHandler', repositionHandler);

            // Method 1: Smart continuous checking - only check when needed
            let animationFrameId;
            const smartCheck = () => {
                if (isActive && $dropdown.hasClass('active')) {
                    repositionHandler();
                    animationFrameId = requestAnimationFrame(smartCheck);
                }
            };
            animationFrameId = requestAnimationFrame(smartCheck);

            // Method 2: Scroll event listeners (primary method)
            const watcherId = 'dropdown-' + Date.now();

            // Create throttled handler for scroll events
            let scrollTimeout;
            const throttledScrollHandler = () => {
                if (scrollTimeout) clearTimeout(scrollTimeout);
                scrollTimeout = setTimeout(() => {
                    repositionHandler();
                }, 16); // ~60fps
            };

            // Listen to window and document
            $(window).on('scroll.' + watcherId + ' resize.' + watcherId, throttledScrollHandler);
            $(document).on('scroll.' + watcherId, throttledScrollHandler);

            // Listen to all parent elements
            let $parent = $trigger.parent();
            const scrollableParents = [];

            while ($parent.length && !$parent.is('html')) {
                const overflow = $parent.css('overflow');
                const overflowY = $parent.css('overflow-y');

                if (overflow === 'auto' || overflow === 'scroll' ||
                    overflowY === 'auto' || overflowY === 'scroll') {
                    scrollableParents.push($parent);
                    $parent.on('scroll.' + watcherId, throttledScrollHandler);
                }
                $parent = $parent.parent();
            }

            // Store cleanup data
            $dropdown.data('watcherId', watcherId);
            $dropdown.data('animationFrameId', animationFrameId);
            $dropdown.data('scrollableParents', scrollableParents);
            $dropdown.data('stopWatcher', () => {
                isActive = false;
                if (animationFrameId) {
                    cancelAnimationFrame(animationFrameId);
                }
            });
        },

        removeWatcher: function($dropdown) {
            const watcherId = $dropdown.data('watcherId');
            const scrollableParents = $dropdown.data('scrollableParents') || [];
            const animationFrameId = $dropdown.data('animationFrameId');
            const stopWatcher = $dropdown.data('stopWatcher');

            // Stop the continuous checking
            if (stopWatcher) {
                stopWatcher();
            }

            // Cancel animation frame
            if (animationFrameId) {
                cancelAnimationFrame(animationFrameId);
            }

            if (watcherId) {
                // Remove all event listeners
                $(window).off('scroll.' + watcherId + ' resize.' + watcherId);
                $(document).off('scroll.' + watcherId);

                // Remove scrollable parent listeners
                scrollableParents.forEach($parent => {
                    if ($parent && $parent.length) {
                        $parent.off('scroll.' + watcherId);
                    }
                });

                // Remove extra aggressive listeners
                $('body').off('scroll.subliumExtra');
                $('[style*="overflow"]').off('scroll.subliumExtra');
                $('.modal, .popup, .overlay, .dialog, [class*="modal"], [class*="popup"]').off('scroll.subliumExtra');
            }

            // Clean up all data
            $dropdown.removeData('watcherId');
            $dropdown.removeData('scrollableParents');
            $dropdown.removeData('animationFrameId');
            $dropdown.removeData('repositionHandler');
            $dropdown.removeData('stopWatcher');
        }
    };

    $('body').on('click', '.sublium-dropdown-options li', function (e, v) {
        e.preventDefault();

        const $listItem = $(this);
        let text = $listItem.find('span.sublium-select-li-title').text();
        const $dropdownList = $listItem.parents('.sublium-custom-dropdown');

        if ($(this).hasClass('sublium-dropdown-header')) {
            return;
        }
        if (!$dropdownList.hasClass('sublium-open')) {
            $dropdownList.addClass('sublium-open');
        }
        $dropdownList.find('.sublium-selected-text').text(text);

        // Update selected state on list items (works for all dropdowns)
        $dropdownList.find('.sublium-dropdown-options li').removeClass('selected');
        $listItem.addClass('selected');

        // Get cart key and plan ID
        const cartKey = $dropdownList.find('.sublium-dropdown-options').data('cart-key');
        let planId = $listItem.data('plan-id');
        const old_plan_id = $listItem.data('old-plan-id');
        const data_single = $listItem.data('single');

        $('.sublium-custom-dropdown.sublium-open').removeClass('sublium-open');
        if (planId == old_plan_id) {
            //  return;
        }
        if (undefined == planId) {
            planId = 0;
        }
        let data = {
            'cart_key': cartKey, 'plan_id': planId, 'old_plan_id': old_plan_id, 'data_single': data_single
        };

        if ($listItem.parents(`.sublium-cart[data-cart-key='${data.cart_key}']`).length > 0) {
            let sublium_cart = $listItem.parents(`.sublium-cart[data-cart-key='${data.cart_key}']`);
            // Handle Cart Page.
            if (typeof data.data_single == "undefined") {
                if (sublium_cart.find(`.sublium-cart-plan-id`).length > 0) {
                    sublium_cart.find(`.sublium-cart-plan-id`).val(0);
                }
            } else {
                if (sublium_cart.find(`.sublium-cart-plan-id`).length > 0) {
                    sublium_cart.find(`.sublium-cart-plan-id`).val(data.plan_id);
                }
            }
            $(`button[name='update_cart']`).prop('disabled', false).trigger('click');
            return;

        }


        let is_inside_bump = $(this).parents('.wfob_bump[data-product-key]');
        let wfacp_product_row = $(this).parents('.wfacp_product_row[data-item-key]');

        let bump = false;
        let product_switcher = false;

        if (typeof data.cart_key == "undefined" || '' == data.cart_key) {
            if (is_inside_bump.length > 0) {
                data.wfob_product_key = is_inside_bump.data('product-key');
                bump = true;
            }
            if (wfacp_product_row.length > 0) {
                data.wfacp_product_key = wfacp_product_row.data('item-key');
                product_switcher = true;
            }
        }
        let quick_view = false;

        let bump_quick_summary = $('.wfob_qv-summary');
        if (bump_quick_summary.find('.sublium-front-radio-input').length > 0) {
            var bump_modal = $(".wfob_qv-inner-modal");
            data.wfob_product_key = bump_modal.data('item-key');
            data.cart_key = bump_modal.data('cart-key');
            quick_view = true;

        }

        let aero_quick_summary = $(".wfacp_qv-summary");
        if (aero_quick_summary.find('.sublium-front-radio-input').length > 0) {
            var aero_modal = $(".wfacp_qv-inner-modal");
            data.wfacp_product_key = aero_modal.data('item-key');
            data.cart_key = aero_modal.data('cart-key');
            quick_view = true;

        }
        if ($('form.checkout').length > 0) {
            let _data = JSON.stringify(data);
            if ($('input.sublium_update_plan').length > 0) {
                $('input.sublium_update_plan').remove();
            }
            $('form.checkout').append(`<input type='hidden' name='sublium_update_plan' class='sublium_update_plan' value='${_data}'>`);
            $(this).closest('.sublium-custom-dropdown').removeClass('sublium-open');

            if (true === product_switcher && false === quick_view) {
                $(`.wfacp_product_switch[data-item-key='${data.wfacp_product_key}']`).trigger('click');
                return;
            }
            if (true === bump && false === quick_view) {
                let bump_ui = $(`.wfob_bump_product[data-value='${data.wfob_product_key}']`);
                if (bump_ui.length === 0) {
                    bump_ui = $(`.wfob_bump_product[data-key='${data.wfob_product_key}']`);
                }
                if (bump_ui.length === 0) {
                    bump_ui = $(`.wfob_choose_variation[data-key='${data.wfob_product_key}']`);
                }


                bump_ui.trigger('click');
                return;
            }
            if (false === quick_view) {
                $('body').trigger('update_checkout');
            }
        }
        data.selector = $listItem;
        let qv = $listItem.parents('.fkcart-plans-selectors')
        if (qv.length > 0) {

            qv.find('.sublium-front-radio-input').val(`sublium-plan-type-${data.plan_id}`);

        }
        let description = $dropdownList.find('.sublium-front-description');
        if (description.length > 0 && typeof data.data_single !== "undefined") {

            if (data.data_single.display_summary === '') {
                description.hide();
            } else {
                description.show();
                $dropdownList.find('.sublium-front-description span.sublium_summary').text(data.data_single.display_summary);
                if (false !== data.data_single.get_additional_description) {
                    $dropdownList.find('.sublium-subscription-info').show();
                    $dropdownList.find('.sublium-front-description p.sublium_additional_description').text(data.data_single.get_additional_description);
                } else {
                    $dropdownList.find('.sublium-subscription-info').hide();
                }
            }
        } else {
            description.hide();
        }

        // Handle variation dropdowns - update variation input if it exists
        if ($dropdownList.hasClass('sublium-variation-dropdown')) {
            const variationId = $listItem.data('variation-id');
            if (variationId && $dropdownList.find('.sublium_variation_selector').length > 0) {
                $dropdownList.find('.sublium_variation_selector').val(variationId).trigger('change');

                // Ensure the radio button/checkbox for this upgrade item stays checked
                const $parent = $dropdownList.closest('.sublium-upgrade-preview-item');
                if ($parent.length > 0) {
                    $parent.find('.sublium_new_upgrade_item').prop('checked', true);
                }
            }
        } else {
            // Only handle plan selection for non-variation dropdowns
            //single product checking
            if ($dropdownList.parents('.sublium-front-widget-container').length > 0) {
                $dropdownList.parents('.sublium-front-widget-container').find('.sublium-option-plan').val(data.plan_id);
            }

            if ($dropdownList.find('.sublium-option-plan').length === 0) {
                $dropdownList.append('<input type="hidden" name="sublium-option-plan" class="sublium-option-plan" value="' + data.plan_id + '">');
            }
            $dropdownList.find('.sublium-option-plan').val(data.plan_id);
        }

        if ($listItem.parents('.fkcart-modal').length > 0 && $listItem.parents('.fkcart-product-form-field:visible').length === 0) {
            $listItem.parents('.sublium_plan').find('.sublium-selected-option').addClass('sublium-loading sublium-select-loader');
        }
        if (v && v.updateSelectedState) {
            data.updateSelectedState = true;
        }
        $(document.body).trigger('sublium_plan_selected', data);

    });
    $('body').on('wfob_quick_view_open', highlight_default_plan);
    $('body').on('wfacp_quick_view_open', highlight_default_plan);

    function highlight_default_plan() {
        let checked_radio = $('.sublium-front-radio-input:checked');
        if (checked_radio.length > 0) {
            if (checked_radio.parents('.sublium-front-purchase-group').length > 0) {
                checked_radio.parents('.sublium-front-purchase-group').addClass('sublium-front-selected');
            }
            return;
        }
        let radio = $('.sublium-front-radio-input');
        if (radio.length === 1) {
            let optionWrap = radio.parents('.sublium-front-option-wrap');
            if (optionWrap.length > 0) {
                let dropdownOptions = optionWrap.find('.sublium-dropdown-options li');
                if (dropdownOptions.length > 0) {
                    dropdownOptions.eq(0).trigger('click');
                }
            }
            return;
        }
    }

    highlight_default_plan();


    jQuery(document).ready(function ($) {


        class SubliumTemplates {
            static sublium_current_plan = window.sublium_current_plan || 0;
            static sublium_onetime = window.sublium_onetime || 'no';

            constructor(options = {}) {
                this.currentPlan = options.currentPlan || SubliumTemplates.sublium_current_plan;
                this.one_time_available = options.one_time_available || SubliumTemplates.sublium_onetime;
                this.exclude_vars = options.exclude_vars || [];

                // Initialize plans based on product type
                if (options.isVariableProduct) {
                    this.plans = []; // Empty initially for variable products
                } else {
                    this.plans = options.plans || window.sublium_plans || [];
                }

                this.init();
            }

            init() {
                this.oneTimeTemplate = wp.template('sublium-one-time-option');
                this.subscriptionGroupTemplate = wp.template('sublium-subscription-group');
                this.cache();
                this.bindEvents();
            }

            cache() {
                this.$container = $('.sublium-front-widget-container');
                this.$form = $('form.cart');
                this.groupedPlans = this.groupPlansByType();
                this.isVariableProduct = this.$form.hasClass('variations_form');
            }

            bindEvents() {
                $(document).on('change', 'input[name="sublium-purchase-option"]', this.handlePurchaseOptionChange.bind(this));
                $(document).on('click', '.sublium-dropdown-options li', this.handlePlanSelect.bind(this));
                $(document).on('click', '.sublium-selected-option', this.toggleDropdown.bind(this));
            }

            handleHideVariation() {
                this.$container.hide();
                this.$form.find('input.sublium-option-plan').val('');
            }

            handleShowVariation(e, v) {
                if (this.exclude_vars.length > 0 && $.inArray(v.variation_id, this.exclude_vars) > -1) {
                    this.handleHideVariation();
                    return;
                }
                this.$container.show();
            }

            setVariationData(variation) {
                this.variationData = variation;
            }

            updatePlans(newPlans,one_time_purchase_available=false,one_time_purchase_price_html='') {
                this.plans = newPlans || [];

                this.one_time_available = one_time_purchase_available?'yes':'no';
                this.one_time_purchase_price_html = one_time_purchase_price_html;
                this.groupedPlans = this.groupPlansByType();

            }

            groupPlansByType() {
                return _.groupBy(this.plans, 'type');
            }

            render() {
                if (this.isVariableProduct && !this.variationData) {
                    if (this.hasInitiallyLoaded) {
                        this.$container.hide();
                    }
                    return;
                }

                this.$container.empty();
                this.$container.show();

                let one_time_price= this.one_time_purchase_price_html || window.sublium_onetime_price_html;
                if(this.variationData && this.variationData.hasOwnProperty('price_html')){
                    one_time_price= this.variationData.price_html;
                }
                if (this.supportsOneTime()) {
                    this.$container.append(this.oneTimeTemplate({
                        currentPlan: this.currentPlan, isSelected: this.currentPlan == 0, formatted_price: one_time_price, nice_name: window.sublium_onetime_label
                    }));
                }

                _.each(this.groupedPlans, (plans, type) => {
                    if (plans.length) {
                        const maxDiscount = Math.max(...plans.map(p => p.discount));
                        this.$container.append(this.subscriptionGroupTemplate({
                            type: type, plans: plans, nice_name: plans[0].nice_name, max_discount: maxDiscount, currentPlan: this.currentPlan, isSelected: this.isTypeSelected(type), selectedPlan: this.get_selected_plan(plans), selected_plan_title: this.getSelectedPlanTitle(plans), price_html: plans[0].price_html, summary: plans[0].summary, description: plans[0].description, single_data: plans[0].single_data
                        }));
                    }
                });

                this.hasInitiallyLoaded = true;
            }

            handlePurchaseOptionChange(e) {
                const $target = $(e.target);
                const value = $target.val();

                if (value === 'one-time') {
                    this.currentPlan = 0;
                } else {
                    const type = value.replace('sublium-plan-type-', '');
                    const plans = this.groupedPlans[type];
                    if (plans && plans.length) {
                        this.currentPlan = plans[0].id;
                    }
                }

                this.updateHiddenInput();
                this.render();
            }

            handlePlanSelect(e) {
                const $li = $(e.currentTarget);
                const planId = $li.data('plan-id');
                this.currentPlan = planId;
                this.updateHiddenInput();
                this.render();
                this.closeDropdowns();
            }

            toggleDropdown(e) {
                const $dropdown = $(e.target).closest('.sublium-custom-dropdown').find('.sublium-dropdown-options');
                const $trigger = $(e.target).closest('.sublium-selected-option');

                // Close other dropdowns
                $('.sublium-dropdown-options').not($dropdown).removeClass('active');

                if ($dropdown.hasClass('active')) {
                    $dropdown.removeClass('active');
                    this.removePositionWatcher($dropdown);
                } else {
                    $dropdown.addClass('active');
                    this.positionDropdown($dropdown, $trigger);
                    this.watchDropdownPosition($dropdown, $trigger);
                }
            }

            updateHiddenInput() {
                this.$form.find('input.sublium-option-plan').val(this.currentPlan);
            }

            isTypeSelected(type) {
                if (this.currentPlan === 0) return false;
                const plans = this.groupedPlans[type];
                return plans && plans.some(p => p.id === this.currentPlan);
            }

            getSelectedPlanTitle(plans) {
                if (!this.currentPlan) return plans[0].title;
                const plan = plans.find(p => p.id === this.currentPlan);
                return plan ? plan.title : plans[0].title;
            }

            get_selected_plan(plans) {
                if (!this.currentPlan) return plans[0];
                const plan = plans.find(p => p.id === this.currentPlan);
                return plan ? plan : plans[0];
            }

            closeDropdowns() {
                $('.sublium-dropdown-options').removeClass('active');
                // Remove all position watchers
                $('.sublium-dropdown-options').each((index, dropdown) => {
                    this.removePositionWatcher($(dropdown));
                });
            }

            positionDropdown($dropdown, $trigger) {
                window.subliumDropdownUtils.positionDropdown($dropdown, $trigger);
            }

            watchDropdownPosition($dropdown, $trigger) {
                window.subliumDropdownUtils.watchPosition($dropdown, $trigger);
            }

            removePositionWatcher($dropdown) {
                window.subliumDropdownUtils.removeWatcher($dropdown);
            }

            supportsOneTime() {
                return this.one_time_available === 'yes';
            }
        }

        // Initialize instance checking for variable product
        let isVariableProduct = $('form.cart').hasClass('variations_form');


        let SubliumInstance = new SubliumTemplates({
            isVariableProduct: isVariableProduct, currentPlan: SubliumTemplates.sublium_current_plan, one_time_available: window.sublium_onetime, plans: isVariableProduct ? [] : window.sublium_plans
        });


        $(document).on('found_variation', 'form.cart', function (e, variation) {
            if (isModelOpen()) {
                fkcart_instance.showSelectors(variation, variation.sublium_plans);

                return; // Do not reset if the cart modal is open
            }
            if (variation.sublium_plans) {
                SubliumInstance.updatePlans(variation.sublium_plans,variation.one_time_purchase_available,variation.one_time_purchase_price_html);
            } else {
                SubliumInstance.updatePlans([],'','');
            }

            SubliumInstance.setVariationData(variation);

            if (SubliumInstance.exclude_vars.length > 0 && $.inArray(variation.variation_id, SubliumInstance.exclude_vars) > -1) {
                SubliumInstance.handleHideVariation();
                return;
            }
            SubliumInstance.render();
        });

        $(document).on('reset_data', 'form.cart', function () {
            if (isModelOpen()) {
                fkcart_instance.hideSelectors();
                return; // Do not reset if the cart modal is open
            }
            SubliumInstance.setVariationData(null);
            SubliumInstance.updatePlans([]);
            SubliumInstance.$form.find('input.sublium-option-plan').val('');
            SubliumInstance.render();
        });

        $(document).on('hide_variation', 'form.cart', function () {
            if (isModelOpen()) {
                fkcart_instance.hideSelectors();
                return; // Do not reset if the cart modal is open
            }
            SubliumInstance.handleHideVariation();
        });

        $(document).on('show_variation', 'form.cart', function (e, variation) {
            if (isModelOpen()) {
                //return;// Do not reset if the cart modal is open
            }
            SubliumInstance.handleShowVariation(e, variation);
        });
        if (!isVariableProduct) {
            SubliumInstance.render();
        }
        // Make it available globally
        window.SubliumTemplates = SubliumTemplates;


        function render_plans_at_quick_view() {
            setTimeout(() => {
                const isQuickViewVariable = $('form.cart').hasClass('variations_form');
                SubliumInstance = new SubliumTemplates({
                    isVariableProduct: isQuickViewVariable, currentPlan: window.sublium_current_plan, one_time_available: window.sublium_onetime, plans: window.sublium_plans
                });

                $('.variations_form').wc_variation_form()
                if (!isQuickViewVariable) {
                    SubliumInstance.render();
                }
            }, 500);
        }

        $('body').on('wfob_quick_view_open', render_plans_at_quick_view);
        $('body').on('wfacp_quick_view_open', render_plans_at_quick_view);
    });
})(jQuery);
