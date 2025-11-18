/**
 * Product Management Module
 */
(function($) {
    'use strict';

    const ProductManagementModule = {
        selectedProductIds: [],
        categories: [],

        /**
         * Initialize product management
         */
        init: function() {
            this.bindEvents();
            this.setupGlobalFunctions();
        },

        /**
         * Bind product management events
         */
        bindEvents: function() {
            const $body = $('body');

            // Add product modal trigger
            $body.on('click', '.sublium-add-product-modal', this.handleAddProductModal.bind(this));

            // Search products
            $body.on('input', '.sublium-product-modal input[name="search-product"]',
                SubliumUtils.debounce(this.searchProducts.bind(this), 500)
            );

            // Category filter
            $body.on('change', '.sublium-product-modal select[name="select-category"]', this.searchProducts.bind(this));

            // Product to plan flow
            $body.on('click', '.sublium-product-modal .sublium-modal-actions .sublium-btn-primary', this.handleProductToPlan.bind(this));
            $body.on('click', '.sublium-choose-plan-modal .sublium-back-button', this.handleBackToProducts.bind(this));
            $body.on('click', '.sublium-choose-plan-modal .sublium-modal-actions .sublium-btn-primary', this.handlePlanSelection.bind(this));
        },

        /**
         * Setup global functions for backward compatibility
         */
        setupGlobalFunctions: function() {
            const self = this;

            window.handleProductSelection = function(event, id) {
                self.handleProductSelection(event, id);
            };
        },

        /**
         * Handle product selection
         */
        handleProductSelection: function(event, id) {
            if (event.target.checked) {
                if (!this.selectedProductIds.includes(id)) {
                    this.selectedProductIds.push(id);
                }
            } else {
                const index = this.selectedProductIds.indexOf(id);
                if (index > -1) {
                    this.selectedProductIds.splice(index, 1);
                }
            }

            this.updateProductSelectionUI();
        },

        /**
         * Update product selection UI
         */
        updateProductSelectionUI: function() {
            const $modal = $('.sublium-product-modal');
            const $countDisplay = $modal.find('.sublium-fks-selected-product-count');
            const $primaryButton = $modal.find('.sublium-modal-actions .sublium-btn-primary');

            if (this.selectedProductIds.length > 0) {
                $countDisplay.show();
                $countDisplay.find('span').text(this.selectedProductIds.length);
                $primaryButton.removeClass('is-disabled');
            } else {
                $countDisplay.hide();
                $primaryButton.addClass('is-disabled');
            }
        },

        /**
         * Handle add product modal opening
         */
        handleAddProductModal: function(e) {
            this.searchProducts();
            if (this.categories.length === 0) {
                this.getCategories();
            } else {
                this.setCategoriesHtml(this.categories);
            }
        },

        /**
         * Get categories from API
         */
        getCategories: async function() {
            try {
                const response = await $.ajax({
                    url: '/wp-json/sublium-admin/v1/fk-wc/categories',
                    data: {
                        _locale: 'user',
                    },
                    headers: {
                        'X-WP-Nonce': wpApiSettings.nonce,
                        'Content-Type': 'application/json'
                    },
                });

                this.categories = response.data.items;
                this.setCategoriesHtml(this.categories);
            } catch (error) {
                console.log('Error fetching categories:', error);
            }
        },

        /**
         * Set categories dropdown HTML
         */
        setCategoriesHtml: function(data) {
            const $select = $('.sublium-product-modal select[name="select-category"]');
            $select.html('');

            const $defaultOption = $('<option></option>')
                .attr('value', '')
                .text('All Categories');
            $select.append($defaultOption);

            data.forEach((category) => {
                const $option = $('<option></option>')
                    .attr('value', category.key)
                    .text(category.label);
                $select.append($option);
            });

            $('.sublium-fks-search-bar.is-placeholder').hide();
            $('.sublium-fks-search-bar:not(.is-placeholder)').show();
        },

        /**
         * Search products
         */
        searchProducts: function() {
            const searchVal = $('.sublium-product-modal input[name="search-product"]').val().toLowerCase();
            const category = $('.sublium-product-modal select[name="select-category"]').val();
            const $list = $('.sublium-product-modal .sublium-fks-product-list.listing-wrap');
            const $placeholder = $('.sublium-product-modal .sublium-fks-product-list.is-placeholder');

            $list.hide();
            $placeholder.show();

            $.ajax({
                url: '/wp-json/sublium-admin/v1/fk-wc/products',
                data: {
                    search: searchVal,
                    category_ids: category ? category : undefined,
                    _locale: 'user',
                },
                headers: {
                    'X-WP-Nonce': wpApiSettings.nonce,
                    'Content-Type': 'application/json'
                },
                success: (response) => {
                    this.renderProductList(response, $list, $placeholder);
                },
                error: (error) => {
                    console.log('Error searching products:', error);
                    $placeholder.hide();
                    $list.show();
                }
            });
        },

        /**
         * Render product list
         */
        renderProductList: function(response, $list, $placeholder) {
            $placeholder.hide();

            if (response.data.items.length === 0) {
                $list.html(`
                    <div class="sublium-fks-product-empty">
                        <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M27.2497 4.62583C25.1636 3.79139 22.8364 3.79139 20.7503 4.62583L6.35729 10.383C4.93357 10.9525 4 12.3314 4 13.8648V32.9797C4 34.5131 4.93357 35.892 6.35729 36.4615L20.7503 42.2187C22.8364 43.0531 25.1636 43.0531 27.2497 42.2187L41.6427 36.4615C43.0664 35.892 44 34.5131 44 32.9797V13.8648C44 12.3314 43.0664 10.9525 41.6427 10.383L27.2497 4.62583ZM21.6788 6.94702C23.1689 6.35099 24.8311 6.35099 26.3212 6.94702L39.3845 12.1724L33.6879 14.451L18.3033 8.29721L21.6788 6.94702ZM14.9376 9.6435L30.3221 15.7973L24.0004 18.326L8.61584 12.1722L14.9376 9.6435ZM25.2504 20.5186L41.5 14.0188V32.9797C41.5 33.4908 41.1888 33.9504 40.7142 34.1403L26.3212 39.8975C25.9722 40.0371 25.6138 40.144 25.2504 40.2182V20.5186ZM22.7504 20.5186V40.2183C22.3867 40.1441 22.028 40.0372 21.6788 39.8975L7.28576 34.1403C6.81119 33.9504 6.5 33.4908 6.5 32.9797V14.0185L22.7504 20.5186Z" fill="#353030"></path>
                        </svg>
                        No product Found…
                    </div>
                `);
            } else {
                const productsHtml = response.data.items.map((item) => `
                    <div class="sublium-fks-product-item">
                        <input type="checkbox" class="sublium-fks-product-checkbox"
                               ${this.selectedProductIds.includes(`${item.id}`) ? 'checked' : ''}
                               onchange="handleProductSelection(event, '${item.id}')" />
                        <div class="sublium-fks-product-image">
                            <img src="${item.image}" alt="${item.title}">
                        </div>
                        <div class="sublium-fks-product-info">
                            ${item.title}
                        </div>
                        <div class="sublium-fks-product-price">
                            ${item.price}
                        </div>
                    </div>
                `).join('');

                $list.html(productsHtml);
            }

            $list.show();
        },

        /**
         * Handle product to plan transition
         */
        handleProductToPlan: function(e) {
            e.preventDefault();
            $('.sublium-modal-overlay.sublium-product-modal').fadeOut();
            $('.sublium-modal-overlay.sublium-choose-plan-modal').fadeIn();
            this.getProductPlans();
        },

        /**
         * Handle back to products
         */
        handleBackToProducts: function(e) {
            e.preventDefault();
            $('.sublium-modal-overlay.sublium-product-modal').fadeIn();
            $('.sublium-modal-overlay.sublium-choose-plan-modal').fadeOut();
        },

        /**
         * Handle plan selection
         */
        handlePlanSelection: function(e) {
            e.preventDefault();
            const formData = $('.sublium-choose-plan-modal form').serializeArray();
            $('.sublium-modal-overlay.sublium-choose-plan-modal').fadeOut();
            $('.sublium-modal-overlay.sublium-add-product-new-subscription-modal').fadeIn();
        },

        /**
         * Get product plans
         */
        getProductPlans: function() {
            const $list = $('.sublium-choose-plan-modal .sublium-product-list.listing-wrap');
            const $placeholder = $('.sublium-choose-plan-modal .sublium-product-list.is-placeholder');

            $list.hide();
            $placeholder.show();

            $.ajax({
                url: `/wp-json/sublium-admin/v1/subscriptions/plans`,
                data: {
                    products: this.selectedProductIds.join(','),
                    _locale: 'user',
                },
                headers: {
                    'X-WP-Nonce': wpApiSettings.nonce,
                    'Content-Type': 'application/json'
                },
                success: (response) => {
                    this.renderProductPlans(response, $list, $placeholder);
                },
                error: (error) => {
                    console.log('Error fetching product plans:', error);
                    $placeholder.hide();
                    $list.show();
                }
            });
        },

        /**
         * Render product plans
         */
        renderProductPlans: function(response, $list, $placeholder) {
            if (response.data.items.length !== 0) {
                $placeholder.hide();
                $list.show();

                const plansHtml = response.data.items.map((item) => this.generatePlanItemHtml(item)).join('');
                $list.html(plansHtml);
            }
        },

        /**
         * Generate plan item HTML
         */
        generatePlanItemHtml: function(item) {
            const plansSection = item.plans.length > 0
                ? this.generatePlansSection(item)
                : this.generateErrorSection();

            return `
                <div>
                    <div class="sublium-product-item">
                        <div class="product-details">
                            <div class="img-wrap">
                                <img src="${item.image}" alt="product">
                            </div>
                            <div>
                                ${item.name}
                                <div class="sublium-text-light">${item.desc}</div>
                            </div>
                        </div>
                        <div class="sublium-qty-switcher">
                            <button type="button" class="sublium-qty-switcher-minus" onclick="decreaseQty(event)">-</button>
                            <input name="items[${item.id}][qty]" value="1" type="number" class="sublium-qty-switcher-input" />
                            <button type="button" class="sublium-qty-switcher-plus" onclick="increaseQty(event)">+</button>
                        </div>
                        <div class="product-price">${item.price}</div>
                    </div>
                    ${plansSection}
                </div>
            `;
        },

        /**
         * Generate plans section HTML
         */
        generatePlansSection: function(item) {
            const plansOptions = item.plans.map((plan) => `
                <li data-value="${plan.id}" onclick="selectDropdownValue(event)">
                    <span class="sublium-select-li-title">${plan.title}</span>
                    <span class="sublium-price">
                        <span class="woocommerce-Price-amount amount">
                            <bdi>
                                <span class="woocommerce-Price-currencySymbol">₹</span>${item.price}
                            </bdi>
                        </span>
                    </span>
                </li>
            `).join('');

            return `
                <div class="product-plans-wrap">
                    <div class="plans-details">
                        Recurring
                        <span class="sublium-tag is-warning-filled">Save 20%</span>
                    </div>
                    <div class="sublium-custom-dropdown" onclick="toggleDropdown(event)">
                        <input type="hidden" name="items[${item.id}][plan]" value="${item.plans[0].id}" class="select-option">
                        <div class="sublium-selected-option">
                            <span class="sublium-selected-text">${item.plans[0].title}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="8" viewBox="0 0 12 8" fill="none">
                                <path d="M11.6911 0.982387C11.501 0.792329 11.1938 0.792329 11.0038 0.982387L6.00031 5.98583L0.996874 0.982387C0.806816 0.792329 0.499593 0.792329 0.309535 0.982387C0.119478 1.17245 0.119478 1.47967 0.309535 1.66973L5.65665 7.01685C5.75144 7.11164 5.87587 7.15928 6.00033 7.15928C6.12479 7.15928 6.24922 7.11164 6.34401 7.01685L11.6911 1.66973C11.8812 1.47967 11.8812 1.17245 11.6911 0.982387Z" fill="black"></path>
                            </svg>
                        </div>
                        <ul class="sublium-dropdown-options">
                            ${plansOptions}
                        </ul>
                    </div>
                </div>
            `;
        },

        /**
         * Generate error section HTML
         */
        generateErrorSection: function() {
            return `
                <div class="sublium-notification-banner error">
                    <span class="dashicons dashicons-info-outline"></span>
                    <div class="sublium-notification-content">
                        <span>
                            <strong>Error:</strong> The product you have added cannot be added to the subscription because this product is not part of any subscription.
                        </span>
                    </div>
                </div>
            `;
        }
    };

    // Export to global scope
    window.Sublium_WCS_ProductManagement = ProductManagementModule;

})(jQuery);
