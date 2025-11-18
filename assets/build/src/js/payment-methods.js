jQuery( function ( $ ) {
	/**
	 * Displays an appropriate error message when the delete token button is clicked for a token used by subscriptions.
	 */
	$( '.sublium_deletion_error' ).on( 'click', function ( e ) {
		e.preventDefault();

		var notice_content_container = $( '#sublium_delete_token_warning' ).find( 'li' );

		// For block based WC notices we need to find the notice content container.
		if ( $( '#sublium_delete_token_warning' ).find( '.wc-block-components-notice-banner' ).length > 0 ) {
			notice_content_container = $( '#sublium_delete_token_warning' ).find( '.wc-block-components-notice-banner__content' );
		}

		// Use the href to determine which notice needs to be displayed.
		if ( '#choose_default' === $( this ).attr( 'href' ) ) {
			notice_content_container.html( sublium_payment_methods.choose_default_error );
		} else {
			notice_content_container.html( sublium_payment_methods.add_method_error );
		}

		// Display the notice.
		$( '#sublium_delete_token_warning' ).slideDown();
	} );

	/**
	 * Move gateway checkboxes to their respective gateway containers and show/hide based on selection.
	 */
	function moveAndToggleGatewayCheckboxes() {
		var selectedGateway = $( 'input[name="payment_method"]:checked' ).val();
		
		// Move each gateway checkbox to its respective gateway container
		$( '.sublium-gateway-checkbox' ).each( function() {
			var $checkbox = $( this );
			var gatewayId = $checkbox.data( 'gateway' );
			var $gatewayContainer = $( '.payment_method_' + gatewayId );
			
			// Only move if not already moved and gateway container exists
			if ( ! $checkbox.data( 'moved' ) && $gatewayContainer.length ) {
				// Find the payment fields container within the gateway
				var $paymentFields = $gatewayContainer.find( '.payment_box, .payment-fields, .gateway-fields' );
				
				// If no specific payment fields container, append to the gateway container
				if ( $paymentFields.length ) {
					$paymentFields.append( $checkbox );
				} else {
					$gatewayContainer.append( $checkbox );
				}
				
				$checkbox.data( 'moved', true );
			}
		} );
		
		// Hide all gateway checkboxes first
		$( '.sublium-gateway-checkbox' ).hide();
		
		// Show checkbox for selected gateway
		if ( selectedGateway ) {
			$( '.sublium-gateway-checkbox[data-gateway="' + selectedGateway + '"]' ).show();
		}
	}

	// Move and toggle checkboxes when payment method changes
	$( 'input[name="payment_method"]' ).on( 'change', moveAndToggleGatewayCheckboxes );
	
	// Initial move and toggle on page load
	$( document ).ready( function() {
		// Small delay to ensure all gateway containers are rendered
		setTimeout( moveAndToggleGatewayCheckboxes, 100 );
	} );

	/**
	 * Handle the checkbox for updating all subscriptions when adding a payment method.
	 */
	$( 'form.woocommerce-AddPaymentMethodForm' ).on( 'submit', function( e ) {
		// Find all gateway-specific checkboxes
		var checkboxes = $( 'input[id^="sublium-"][id$="-update-subs-payment-method-card"]' );
		
		checkboxes.each( function() {
			var checkbox = $( this );
			if ( checkbox.is( ':checked' ) ) {
				var checkboxName = checkbox.attr( 'name' );
				// Add hidden input to ensure the checkbox value is submitted
				if ( $( 'input[name="' + checkboxName + '"]' ).length === 0 ) {
					$( 'form.woocommerce-AddPaymentMethodForm' ).append( '<input type="hidden" name="' + checkboxName + '" value="1">' );
				}
			}
		} );
	} );

	/**
	 * Handle change payment method functionality
	 * Check if we're on add payment method page with subscription ID parameter
	 */
	$( document ).ready( function() {
		var urlParams = new URLSearchParams( window.location.search );
		var subscriptionId = urlParams.get( 'change_payment_method' );
		
		if ( subscriptionId ) {
			
			// Show a notice that this payment method will be used for the specific subscription
			var notice = '<div class="woocommerce-info" style="margin-bottom: 20px;">' +
				'<span class="dashicons dashicons-info-outline"></span> ' +
				sublium_payment_methods.change_payment_method_notice.replace( '%s', subscriptionId ) +
				'</div>';
			
			// Try multiple selectors to find the form
			var $form = $( 'form.woocommerce-AddPaymentMethodForm, form.woocommerce-add-payment-method, form[action*="add-payment-method"]' );
			
			if ( $form.length === 0 ) {
				// Fallback: look for any form on the page
				$form = $( 'form' ).first();
			}
			
			if ( $form.length > 0 ) {
				$form.before( notice );
				
				// Add hidden input to track which subscription this payment method is for
				$form.append( '<input type="hidden" name="sublium_change_payment_subscription_id" value="' + subscriptionId + '">' );
			} else {
				console.log( 'Sublium: No form found!' );
			}
		}
	} );
} );

