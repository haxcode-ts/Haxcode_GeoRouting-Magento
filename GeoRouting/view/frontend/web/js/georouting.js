/**
 * Haxcode GeoRouting - Main JavaScript Module
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */
define([
    'jquery',
    'Magento_Ui/js/modal/confirm',
    'Magento_Ui/js/modal/alert',
    'mage/cookies'
], function ($, confirmation, alert, cookies) {
    'use strict';

    return function (config) {
        var routingConfig = config.config;
        var storeSwitchUrl = config.storeSwitchUrl;

        /**
         * Save user preference cookie
         * @param {string} storeCode
         */
        function saveUserPreference(storeCode) {
            var cookieLifetime = 30; // days
            var date = new Date();
            date.setTime(date.getTime() + (cookieLifetime * 24 * 60 * 60 * 1000));

            $.mage.cookies.set('georouting_preference', storeCode, {
                expires: date,
                path: '/'
            });
        }

        /**
         * Get store name by code
         * @param {string} storeCode
         * @returns {string}
         */
        function getStoreName(storeCode) {
            var store = routingConfig.stores.find(function(s) {
                return s.code === storeCode;
            });
            return store ? store.name : storeCode;
        }

        /**
         * Get store URL by code
         * @param {string} storeCode
         * @returns {string}
         */
        function getStoreUrl(storeCode) {
            var store = routingConfig.stores.find(function(s) {
                return s.code === storeCode;
            });
            return store ? store.url : '/';
        }

        /**
         * Build store URL with current path
         * @param {string} storeCode
         * @returns {string}
         */
        function buildStoreUrl(storeCode) {
            var currentPath = window.location.pathname;
            var currentStoreCode = routingConfig.currentStoreCode;

            // Remove current store code from path
            if (currentPath.indexOf('/' + currentStoreCode + '/') === 0) {
                currentPath = currentPath.substring(('/' + currentStoreCode).length);
            }

            var baseUrl = getStoreUrl(storeCode);
            var targetUrl = baseUrl.replace(/\/$/, '');

            // Add store code to URL if not default store
            if (storeCode !== 'default') {
                targetUrl += '/' + storeCode;
            }

            // Add current path
            if (currentPath && currentPath !== '/') {
                targetUrl += currentPath;
            }

            // Add query string
            if (window.location.search) {
                targetUrl += window.location.search;
            }

            return targetUrl;
        }

        /**
         * Show product availability popup
         * @param {string} targetStoreCode
         * @param {string} currentStoreCode
         */
        function showProductAvailabilityPopup(targetStoreCode, currentStoreCode) {
            var targetStoreName = getStoreName(targetStoreCode);
            var currentStoreName = getStoreName(currentStoreCode);

            confirmation({
                title: $.mage.__('Product Not Available'),
                content: $.mage.__(
                    'This product is not available in %1 store. ' +
                    'Do you want to continue in the %2 store?'
                ).replace('%1', targetStoreName).replace('%2', currentStoreName),
                buttons: [{
                    text: $.mage.__('Stay in %1').replace('%1', currentStoreName),
                    class: 'action-secondary action-dismiss',
                    click: function (event) {
                        // Save current store preference
                        saveUserPreference(currentStoreCode);
                        this.closeModal(event);
                    }
                }, {
                    text: $.mage.__('Go to %1 Store').replace('%1', targetStoreName),
                    class: 'action-primary action-accept',
                    click: function (event) {
                        // Redirect to target store
                        var targetUrl = buildStoreUrl(targetStoreCode);
                        saveUserPreference(targetStoreCode);
                        window.location.href = targetUrl;
                    }
                }]
            });
        }

        /**
         * Show manual store switch confirmation popup
         * @param {string} targetStoreCode
         */
        function showManualSwitchPopup(targetStoreCode) {
            var storeName = getStoreName(targetStoreCode);

            confirmation({
                title: $.mage.__('Switch Store'),
                content: $.mage.__(
                    'You are switching to %1 store. ' +
                    'Your cart items may change. Do you want to continue?'
                ).replace('%1', storeName),
                buttons: [{
                    text: $.mage.__('Cancel'),
                    class: 'action-secondary action-dismiss',
                    click: function (event) {
                        this.closeModal(event);
                    }
                }, {
                    text: $.mage.__('Continue'),
                    class: 'action-primary action-accept',
                    click: function (event) {
                        // Save preference and redirect
                        var targetUrl = buildStoreUrl(targetStoreCode);
                        saveUserPreference(targetStoreCode);
                        window.location.href = targetUrl;
                    }
                }]
            });
        }

        /**
         * Initialize store switcher event handlers
         */
        function initStoreSwitcher() {
            // Listen for store switcher clicks
            $('body').on('click', '[data-georouting-store]', function(e) {
                e.preventDefault();
                var targetStoreCode = $(this).data('georouting-store');

                // Check if in checkout process
                if (window.location.pathname.indexOf('/checkout') !== -1 ||
                    window.location.pathname.indexOf('/cart') !== -1) {
                    alert({
                        title: $.mage.__('Cannot Switch Store'),
                        content: $.mage.__('Store switching is not allowed during checkout. Please complete your order or clear your cart first.')
                    });
                    return false;
                }

                // Show confirmation popup
                showManualSwitchPopup(targetStoreCode);
            });
        }

        /**
         * Check product availability and show popup if needed
         */
        function checkProductAvailability() {
            if (!routingConfig.checkProductAvailability) {
                return;
            }

            // Check if we're on a product page
            if (window.location.pathname.indexOf('/product') === -1 &&
                !$('body').hasClass('catalog-product-view')) {
                return;
            }

            // Check if user has manual preference
            if (routingConfig.hasManualPreference) {
                return;
            }

            var currentStoreCode = routingConfig.currentStoreCode;
            var detectedCountry = routingConfig.detectedCountry;
            var productAvailability = routingConfig.productAvailability;

            if (!detectedCountry || !productAvailability || productAvailability.length === 0) {
                return;
            }

            // Determine target store based on country
            var targetStoreCode;
            if (detectedCountry === 'CA') {
                targetStoreCode = routingConfig.canadaStoreCode;
            } else {
                targetStoreCode = routingConfig.defaultStoreCode;
            }

            // If target store is same as current, no action needed
            if (targetStoreCode === currentStoreCode) {
                return;
            }

            // Check if product is available in target store
            var isAvailableInTarget = productAvailability.indexOf(targetStoreCode) !== -1;
            var isAvailableInCurrent = productAvailability.indexOf(currentStoreCode) !== -1;

            // If product not available in target store but available in current
            if (!isAvailableInTarget && isAvailableInCurrent) {
                // Show popup asking user if they want to stay in current store
                showProductAvailabilityPopup(targetStoreCode, currentStoreCode);
            }
        }

        /**
         * Initialize module
         */
        function init() {
            if (!routingConfig.enabled) {
                return;
            }

            // Initialize store switcher
            initStoreSwitcher();

            // Check product availability on page load
            $(document).ready(function() {
                checkProductAvailability();
            });
        }

        // Initialize
        init();

        // Return public API
        return {
            showManualSwitchPopup: showManualSwitchPopup,
            showProductAvailabilityPopup: showProductAvailabilityPopup,
            saveUserPreference: saveUserPreference
        };
    };
});
