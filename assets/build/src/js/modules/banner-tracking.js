/**
 * Banner Tracking Module
 * Tracks banner views using Intersection Observer
 */
(function($) {
    'use strict';

    const BannerTrackingModule = {
        
        init: function() {
            this.trackBannerViews({
                selector: '.sublium-upgrade-banner',
                minRatio: 0.5,
                minTime: 3000
            });
        },

        trackBannerViews: function({
            selector = '.sublium-upgrade-banner',
            minRatio = 0.5,
            minTime = 3000
        } = {}) {
            
            const banners = document.querySelectorAll(selector);
            if (banners.length === 0) return;

            const seen = new WeakSet();         // banners already logged
            const timers = new WeakMap();       // banner -> timeout id
            const inViewSince = new WeakMap();  // banner -> start time (performance.now)

            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    const el = entry.target;

                    if (entry.isIntersecting && entry.intersectionRatio >= minRatio) {
                        // Banner came into view
                        if (!seen.has(el)) {
                            inViewSince.set(el, performance.now());
                            
                            // Set timer to track view after minimum time
                            const timeoutId = setTimeout(() => {
                                if (!seen.has(el)) {
                                    seen.add(el);
                                    const id = el.getAttribute('data-banner-id') || undefined;
                                    
                                    if (id) {
                                        this.enqueueView({ id, el });
                                    }
                                }
                            }, minTime);
                            
                            timers.set(el, timeoutId);
                        }
                    } else {
                        // Banner went out of view
                        const t = timers.get(el);
                        if (t) {
                            clearTimeout(t);
                            timers.delete(el);
                        }
                        inViewSince.delete(el);
                    }
                });
            }, {
                threshold: [minRatio]
            });

            // Start observing all banners
            banners.forEach(banner => io.observe(banner));
        },

        enqueueView: async function(payload) {
            const { id, el } = payload;
            const sid = el.getAttribute('data-sid');

            // Check if already tracked today via cookie
            const cookieName = '_sublium_upgrade_viewed';
            const comboKey = sid + ':' + id;
            const today = new Date().toISOString().split('T')[0]; // YYYY-MM-DD format

            // Parse existing cookie
            let cookieData = {};
            const cookieValue = SubliumUtils.getCookie(cookieName);
            if (cookieValue) {
                try {
                    cookieData = JSON.parse(decodeURIComponent(cookieValue));
                } catch (e) {
                    cookieData = {};
                }
            }

            // Check if already tracked today
            if (cookieData[today] && cookieData[today].includes(comboKey)) {
                console.log('View already tracked today for:', comboKey);
                return;
            }

            // Track the view via AJAX
            try {
                const response = await $.ajax({
                    url: sublium_myaccount_params.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'handle_subscription_action',
                        subscription_id: sid,
                        subscription_action: 'sublium_track_upgrade_view',
                        upgrade_id: id,
                        nonce: sublium_myaccount_params.nonce
                    }
                });

                if (response.success) {
                    // Update cookie
                    if (!cookieData[today]) {
                        cookieData[today] = [];
                    }
                    cookieData[today].push(comboKey);

                    // Keep only last 7 days of data
                    const sevenDaysAgo = new Date();
                    sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 7);
                    const cutoffDate = sevenDaysAgo.toISOString().split('T')[0];

                    Object.keys(cookieData).forEach(date => {
                        if (date < cutoffDate) {
                            delete cookieData[date];
                        }
                    });

                    // Save updated cookie (expires in 30 days)
                    SubliumUtils.setCookie(cookieName, encodeURIComponent(JSON.stringify(cookieData)), 30);
                    
                    console.log('Banner view tracked:', comboKey);
                }
            } catch (error) {
                console.log('Failed to track banner view:', error);
            }
        }
    };

    // Make module available globally
    window.SubliumBannerTracking = BannerTrackingModule;

})(jQuery);
