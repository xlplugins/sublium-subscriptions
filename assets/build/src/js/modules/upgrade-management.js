/**
 * Upgrade Management Module
 * Handles subscription upgrades and upgrade actions
 */
(function ($) {
    'use strict';
    class UpgradePlansSelector {
        constructor(id, data) {
            this.id = id;
            this.plans = [];
            this.data = data;
			this.setData(data);
        }

        setData() {
			let data = this.data;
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
            const template = wp.template('sublium-upgrade-plans-selector');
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

                const $container = jQuery('#'+this.id);
                if ($container.length === 0) {
                    return;
                }

                $container.html(html);
				setTimeout(() => {
					$(document).trigger('sublium_upgrade_plans_selector_rendered', {id:this.id, data:this.data});
				}, 100);
            } catch (error) {
                console.info('Template data that caused error:', error);
            }
        }

        showSelectors(plans_data) {
            this.group_plans = plans_data.grouped_plans;
			this.group_discounts = plans_data.group_discounts;
            this.render();

        }

    }
    const UpgradeManagementModule = {
        upgradeData: {},
		upgradePlansSelector: {},
        init: function () {
            this.bindEvents();
            this.initUpgradeToggleButtons();
        },

        bindEvents: function () {
            const $body = $('body');

            // Handle upgrade modal triggers
            $body.on('click', '.sublium-upgradeModal-openModalBtn', this.handleUpgradeModal.bind(this));

            // Handle upgrade form submission
            $body.on('click', '.sublium-upgrade-preview-modal .sublium-btn-primary', this.handleUpgradeSubmit.bind(this));
            $body.on('click', '.sublium-btn-confirm-upgrade', this.confirmUpgrade.bind(this));

            // Handle upgrade toggle buttons
            $body.on('click', '.sublium-upgrade-toggle-btn', this.handleUpgradeToggle.bind(this));

            // Handle quantity controls in upgrades
            $body.on('click', '.sublium-upgrade-preview-item .sublium-quantity-btn', this.handleQuantityControls.bind(this));

            // Handle upgrade banner dismiss button
            $body.on('click', '.sublium-upgrade-banner__dismiss', this.handleUpgradeBannerDismiss.bind(this));

            // Handle upgrade dismiss modal actions
            $body.on('click', '.sublium-upgrade-banner-cancel-btn', this.handleUpgradeDismissConfirm.bind(this));
            $body.on('click', '.sublium-dropdown-options li', this.handlePlanSelections.bind(this));
            $(document).on('sublium_upgrade_modal_opened', this.triggerFirstPlan.bind(this));
            $(document).on('sublium_upgrade_plans_selector_rendered', this.triggerFirstPlanFromSelector.bind(this));

            // Handle upgrade success/failed modal close button
            $body.on('click', '.sublium-upgrade-modal .sublium-close-modal', this.handleUpgradeModalClose.bind(this));
			$body.on('click', '.sublium-dropdown-options .sublium-variation-item ',this.updateVariartionPlanSelector.bind(this));
			$body.on('sublium_upgrade_plans_selector_data_ready', (e, dataArray) => {
				this.upgradePlansSelector[dataArray.id] = new UpgradePlansSelector(dataArray.id, dataArray.data);
			});
        },
        updateVariartionPlanSelector(e) {
            e.preventDefault();
            let $this = $(e.currentTarget);
			let plans_data=$this.data('sublium-plans');
			let id=$this.parents('.subliun-upgrade-variation-dropdown').data('sublium-plans-selector-id');
			if(id) {
				if(this.upgradePlansSelector[id]) {
					$('#'+id).show();
					this.upgradePlansSelector[id].showSelectors(plans_data);
				}
			}
        },
		triggerFirstPlanFromSelector(e,v){
			let id=v.id;
			if($('#'+id).length > 0) {
				$('#'+id).find('ul li').not('.sublium-dropdown-header').eq(0).trigger('click');
			}
		},
        triggerFirstPlan() {
			if($('.sublium-upgrade-preview-item.is-new').length=== 0) {
				return;
			}
			$('.sublium-upgrade-preview-item.is-new').each(function() {
				let $dropdownOptions = $(this).find('.subliun-upgrade-variation-dropdown');
				if($dropdownOptions.length > 0) {
					setTimeout(() => {
						$dropdownOptions.find('li').eq(0).trigger('click');
					}, 500);

				}else{
					let currentPlan = $(this).find('input.sublium-option-plan').val();
					if(currentPlan > 0 && $(this).find('.sublium-dropdown-options li[data-plan-id="'+currentPlan+'"]').length > 0) {
						$(this).find('.sublium-dropdown-options li[data-plan-id="'+currentPlan+'"]').trigger('click');
					}else{
						$(this).find('.sublium-dropdown-options li').eq(0).trigger('click');
					}
				}
			});

        },
        handlePlanSelections(e) {
            e.preventDefault();
            let $this = $(e.currentTarget);
            if ($this.hasClass('sublium-dropdown-header')) {
                return;
            }

            const $listItem = $this;
            const $dropdown = $listItem.parents('.sublium-custom-dropdown');

            // Handle variation dropdowns - simpler logic
            if ($dropdown.hasClass('sublium-variation-dropdown')) {
                const variationId = $listItem.data('variation-id');
                const selectedText = $listItem.find('.sublium-select-li-title').text();

                $dropdown.find('.sublium-selected-text').text(selectedText);
                $dropdown.find('.sublium_variation_selector').val(variationId).trigger('change');

                // Ensure the radio button/checkbox for this upgrade item stays checked
                const $parent = $dropdown.closest('.sublium-upgrade-preview-item');
                if ($parent.length > 0) {
                    $parent.find('.sublium_new_upgrade_item').prop('checked', true);
                }

                setTimeout(() => {
                    $dropdown.removeClass('sublium-open');
                    $listItem.parents('.sublium-dropdown-options').removeClass('active');
                }, 100);
                return;
            }

            const planId = $listItem.data('plan-id');
            const singleData = $listItem.data('single') || {};
            const selectedText = $listItem.find('.sublium-select-li-title').text();
            // Update selection
            $dropdown.find('.sublium-selected-text').text(selectedText);

            // Update hidden input and trigger change
            const $parent = $dropdown.closest('.sublium-upgrade-preview-item');
            $parent.val(planId).trigger('change');
            $parent.data('plan-data', JSON.stringify(singleData));
            $parent.find('.sublium-upgrade-preview-item-price').html(singleData.discounted_price_html);
            $parent.find('.sublium-upgrade-preview-item-discount').html(singleData.discount_note);
            // Update description
            if (singleData.display_summary) {
                $dropdown.siblings('.sublium_summary').html(singleData.display_summary);
                $parent.find('.sublium-front-description').show();
            }
            // Ensure checkbox is checked
            $parent.find('.sublium_new_upgrade_item').prop('checked', true).trigger('change');

            setTimeout(($listItem) => {
                $listItem.parents('div.sublium-custom-dropdown').removeClass('sublium-open');// remove open class
                $listItem.parents('.sublium-dropdown-options').removeClass('active');// hide the selection list
            }, 100, $listItem);

        },

        handleUpgradeModal: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const hash = $button.data('offer');
            const sid = $button.data('sid');

            // Hide dismiss modal initially
            $('.sublium-upgrade-dismiss-modal').hide();

            let $modal = $button.closest('.sublium-modal-trigger-wrap, li').find('.sublium-modal-overlay').first();

            if (!$modal.length) {
                $modal = $('.sublium-upgrade-modal').first();
            }

            if ($modal.length) {
                // Show modal first
                $modal.fadeIn();

                // Hide footer initially
                $modal.find('.sublium-modal-footer').hide();

                // Load upgrade content via AJAX
                this.loadUpgradeContent($modal, sid, hash);
            }
        },

        loadUpgradeContent: function ($modal, sid, hash) {
            // Make AJAX call to load upgrade content
            $.ajax({
                url: '/wp-json/wc/v3/sublium-subscriptions/getupgrades',
                type: 'POST',
                contentType: 'application/json',
                headers: {
                    'X-WP-Nonce': wpApiSettings.nonce,
                    'Content-Type': 'application/json'
                },
                data: JSON.stringify({
                    id: sid,
                    offer: hash,
                    nonce: sublium_myaccount_params.nonce
                }),
                success: (response) => {
                    // Match original logic exactly - no success check
                    $modal.find('.sublium-modal-content').replaceWith(response.data.html);
                    $modal.find('.sublium-modal-footer').show();
                    // Trigger event to initialize upgrade buttons
                    $(document).trigger('sublium_upgrade_modal_opened');
                },
                error: (xhr, status, error) => {
                    $modal.find('.sublium-modal-content').html('<p>Failed to load upgrade options. Please try again.</p>');
                    $modal.find('.sublium-modal-footer').show();
                }
            });
        },

        handleUpgradeSubmit: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const $modal = $button.closest('.sublium-upgrade-modal');
            const $form = $modal.find('.sublium-upgrade-preview-items');

            // Add processing class
            SubliumUtils.setButtonLoading($button);

            // Collect upgrade data
            const upgradeId = $form.attr('data-offer');
            const subscriptionId = $form.data('subscription');
            const formData = this.collectUpgradeData($form);

            // Check if any upgrades were collected
            if (!formData || !Array.isArray(formData) || formData.length === 0) {
                alert('Please select at least one item to upgrade');
                SubliumUtils.resetButtonLoading($button);
                return;
            }

            // Prepare AJAX data - matching original format
            const ajaxData = {
                'upgrade_id': upgradeId,
                'subscription_id': subscriptionId,
                'products': [],
                'remove_items': {}
            };

            // Process form data - matching original logic exactly
            for (let i = 0; i < formData.length; i++) {
                ajaxData.products.push(formData[i].products);

                if (Object.keys(formData[i].remove_item).length > 0) {
                    let productId = formData[i].remove_item.product_id;

                    // Remove product_id from remove_item before adding to remove_items
                    delete formData[i].remove_item.product_id;
                    ajaxData.remove_items[productId] = formData[i].remove_item;
                }
            }

            this.submitUpgrade($form, ajaxData, $button);
        },
        confirmUpgrade: function (e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            let collectedData = this.upgradeData;
            if (Object.keys(collectedData).length === 0) {
                console.log('No data to process');
                return;
            }
            collectedData.place_instant_order = 'no';
            if ($button.hasClass('sublium_instant_upgrade_order')) {
                collectedData.place_instant_order = 'yes';
                SubliumUtils.setButtonLoading($button);
            } else if ($button.hasClass('sublium_upgrade_order_later')) {
                SubliumUtils.setButtonLoading($button, '#353030');
            } else {
                SubliumUtils.setButtonLoading($button);
            }
            collectedData.upgrade_submit = 'yes';
            this.submitUpgrade($('.sublium-upgrade-form'), collectedData, $button, (cartResponse) => {
                SubliumUtils.resetButtonLoading($button);
                this.handleUpgradeResponse(cartResponse);
            });

        },
        collectUpgradeData: function ($form) {
            const products = [];
            let hasUpgrades = false;


            // Process each group in the form
            $form.find('.sublium-upgrade-preview-item-wrapper').each(function () {
                const $group = $(this);
                const $checkbox = $group.find('.sublium_upgrade_item');
                const mainItemId = $checkbox.val();

                // Skip if main item isn't selected (no name attribute means not selected)
                if (!$checkbox.attr('name')) {
                    console.log('Main item not selected', mainItemId);
                    return;
                }

                const from_item_id = $group.data('item-id');
                const from_product_id = $group.data('product-id');
                const from_variation_id = $group.data('variation-id');
                const $upgradeProducts = $group.find('.sublium-upgrade-preview-item.is-new');
                hasUpgrades = true;

                if ($upgradeProducts.length > 0) {
                    // Process upgrades for this group
                    $upgradeProducts.each(function () {
                        const $upgrade = $(this);
                        const $upgradeCheckbox = $upgrade.find('.sublium_new_upgrade_item');

                        if ($upgradeCheckbox.length > 0 && !$upgradeCheckbox.is(':checked')) {
                            return;
                        }

                        let $planInput = $upgrade.find('.sublium_upgraded_plan');
                        if ($planInput.length === 0) {
                            $planInput = $upgrade.find('.sublium-option-plan');
                        }

                        const selected_plan = $upgrade.find('.sublium-option-plan');
                        let planId = $planInput.val();

                        if (selected_plan.val() > 0) {
                            planId = selected_plan.val();
                        }

                        if (planId === '0' || !planId) {
                            return;
                        }

                        const variationId = parseInt($upgrade.find('.sublium_variation_selector').val()) || 0;

                        // Add upgrade data - matching original format exactly
                        products.push({
                            'remove_item': {
                                'plan': parseInt(mainItemId),
                                'product_id': parseInt(from_product_id),
                                'item_id': parseInt(from_item_id)
                            },
                            'products': {
                                "id": parseInt($upgrade.data('product-id')),
                                "qty": parseInt($upgrade.find('.sublium-quantity').val()) || 1,
                                "plan": parseInt(planId),
                                "variation_id": variationId,
                                "old_plan": parseInt(mainItemId),
                                'old_item_id': parseInt(from_item_id),
                                'from_product_id': parseInt(from_product_id),
								'from_variation_id': parseInt(from_variation_id)
                            }
                        });
                    });
                }
            });

            return products;
        },

        submitUpgrade: async function ($form, processData, $button, callback) {
            const $submitButton = ($form && $form.find('button[type="submit"]')) || $button;
            const originalText = $submitButton && $submitButton.text();

            SubliumUtils.setButtonLoading($submitButton);

            try {
                const cartResponse = await $.ajax({
                    url: `/wp-json/wc/v3/sublium-subscriptions/${processData.subscription_id}/get_upgrade_summary`,
                    type: 'POST',
                    contentType: 'application/json',
                    headers: {
                        'X-WP-Nonce': wpApiSettings.nonce,
                        'Content-Type': 'application/json'
                    },
                    data: JSON.stringify(processData)
                });
                SubliumUtils.resetButtonLoading($button);

                // Match original logic exactly
                if (cartResponse.data.hasOwnProperty('sublium-upgrade-payment-failed')) {
                    window.location.href = cartResponse.data.view_pay_order;
                    return;
                }
                this.upgradeData = processData
                if (typeof callback == "function") {
                    callback(cartResponse);
                }
                // Process the updated cart data - match original logic
                $('.sublium-upgrade-summary-modal').remove();
                $('.sublium-upgrade-plans-modal').remove();

                // Close the preview modal before showing summary modal
                $('.sublium-upgrade-modal, .sublium-modal-overlay').fadeOut();

                $('body').append(cartResponse.data.upgrade_summary);

            } catch (error) {
                // Handle errors - match original by only resetting button loading
                SubliumUtils.resetButtonLoading($submitButton);
            }
        },

        initUpgradeToggleButtons: function () {
            const $body = $('body');

            // Initialize button states
            $('.sublium-upgrade-toggle-btn').each(function () {
                const $button = $(this);
                const upgradeId = $button.data('upgrade-id');
                const $wrapper = $button.closest('.sublium-upgrade-preview-item-wrapper');
                const $hiddenInput = $wrapper.find('.sublium_upgrade_item');

                // Set initial state based on hidden input having a name attribute (means it's selected)
                if ($hiddenInput.attr('name')) {
                    $button.addClass('selected');
                    $hiddenInput.prop('checked', true);
                    $button.find('.add-text').hide();
                    $button.find('.remove-text').show();
                }
            });
        },

        handleUpgradeToggle: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const upgradeId = $button.data('upgrade-id');
            const $wrapper = $button.closest('.sublium-upgrade-preview-item-wrapper');
            const $hiddenInput = $wrapper.find('.sublium_upgrade_item');
            const $addText = $button.find('.add-text');
            const $removeText = $button.find('.remove-text');

            // Toggle state
            if ($button.hasClass('selected')) {
                // Remove from upgrades
                $button.removeClass('selected');
                $hiddenInput.prop('checked', false);
                $hiddenInput.removeAttr('name');
                $hiddenInput.val('');
                $addText.show();
                $removeText.hide();
            } else {
                // Add to upgrades
                $button.addClass('selected');
                $hiddenInput.prop('checked', true);
                $hiddenInput.attr('name', `upgrades[${upgradeId}][selected]`);
                $hiddenInput.val($hiddenInput.data('plan'));
                $addText.hide();
                $removeText.show();
            }

            this.updateUpgradeCount();
        },

        updateUpgradeCount: function () {
            const $upgradeWrappers = $('.sublium-upgrade-preview-item-wrapper');
            const totalUpgrades = $upgradeWrappers.length;
            let selectedCount = 0;

            $upgradeWrappers.each(function () {
                const $wrapper = $(this);
                const $hiddenInput = $wrapper.find('.sublium_upgrade_item');
                const $button = $wrapper.find('.sublium-upgrade-toggle-btn');

                if ($hiddenInput.attr('name')) {
                    selectedCount++;
                }
            });

            // Update submit button state
            const $submitButton = $('.sublium-upgrade-submit-btn');
            if (selectedCount > 0) {
                $submitButton.removeClass('is-disabled').prop('disabled', false);
            } else {
                $submitButton.addClass('is-disabled').prop('disabled', true);
            }
        },

        handleQuantityControls: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const $input = $button.siblings('input.sublium-quantity');
            let value = parseInt($input.val()) || 1;
            const min = parseInt($input.attr('min')) || 1;
            const max = parseInt($input.attr('max')) || 999;

            if ($button.hasClass('plus')) {
                if (value < max) {
                    value++;
                }
            } else if ($button.hasClass('minus')) {
                if (value > min) {
                    value--;
                }
            }

            $input.val(value);
        },

        /**
         * Handle upgrade banner dismiss button click
         */
        handleUpgradeBannerDismiss: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const $banner = $button.closest('.sublium-upgrade-banner');
            const $dismissModal = $banner.find('.sublium-upgrade-dismiss-modal');

            // Show the dismiss modal
            if ($dismissModal.length) {
                $dismissModal.fadeIn();
            }
        },

        /**
         * Handle upgrade dismiss confirmation (actually dismiss the upgrade)
         */
        handleUpgradeDismissConfirm: function (e) {
            e.preventDefault();

            const $button = $(e.currentTarget);
            const sid = $button.data('sid');
            const upgradeId = $button.data('upgrade-id'); // Use numeric ID instead of hash

            // Add loading state
            SubliumUtils.setButtonLoading($button, '#353030');

            // Send dismiss request
            $.ajax({
                url: sublium_myaccount_params.ajax_url,
                type: 'POST',
                data: {
                    action: 'handle_subscription_action',
                    subscription_action: 'dismiss_upgrade',
                    subscription_id: sid,
                    upgrade_id: upgradeId,
                    nonce: sublium_myaccount_params.nonce
                },
                success: (response) => {
                    SubliumUtils.resetButtonLoading($button);

                    if (response.success) {
                        // Hide the modal
                        $('.sublium-upgrade-dismiss-modal').fadeOut();

                        // Hide the specific banner that was dismissed using the upgrade_id
                        const $banner = $('.sublium-upgrade-banner[data-upgrade-id="' + upgradeId + '"]');
                        if ($banner.length) {
                            $banner.fadeOut(300, function() {
                                $(this).remove();
                            });
                        }

                        // Reload page after a short delay to ensure banner is hidden
                        setTimeout(function() {
                            window.location.reload();
                        }, 500);
                    } else {
                        alert('Failed to dismiss upgrade. Please try again.');
                    }
                },
                error: (xhr, status, error) => {
                    SubliumUtils.resetButtonLoading($button);
                    alert('An error occurred. Please try again.');
                }
            });
        },

        /**
         * Handle Upgrade response
         */
        handleUpgradeResponse: function(response) {
            // Remove existing upgrade summary modal
            $('.sublium-upgrade-modal').remove();

            // Append the success/failed modal from the response
            if (response.data && response.data.upgrade_summary) {
                $('body').append(response.data.upgrade_summary);
            }
        },

        /**
         * Handle upgrade modal close button click
         */
        handleUpgradeModalClose: function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $button = $(e.currentTarget);

            // Verify the button element
            if (!$button.length) {
                console.log('Button not found');
                return;
            }
			$('.sublium-upgrade-success-modal').fadeOut();

            //SubliumUtils.setButtonLoading($button);
            window.location.reload();
        }
    };

    // Make module available globally
    window.SubliumUpgradeManagement = UpgradeManagementModule;

})(jQuery);
