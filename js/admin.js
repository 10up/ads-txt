( function ( $ ) {
	const submit = $( document.getElementById( 'submit' ) ),
		notificationArea = $(
			document.getElementById( 'adstxt-notification-area' )
		),
		notificationTemplate = wp.template( 'adstext-notice' ),
		editor = wp.CodeMirror.fromTextArea(
			document.getElementById( 'adstxt_content' ),
			{
				lineNumbers: true,
				mode: 'shell',
			}
		);

	function checkForAdsFile( e ) {
		const spinner = $( '.existing-adstxt .spinner' );

		if ( false !== e ) {
			spinner.addClass( 'is-active' );
			e.preventDefault();
		}

		const adstxtType = $( 'input[name=adstxt_type]' ).val();
		const wpnonce = $( 'input[name=_wpnonce]' ).val();

		$.get( {
			url: window.ajaxurl,
			type: 'POST',
			data: {
				action: 'adstxts_check_for_existing_file',
				adstxt_type:
					adstxtType === '' || adstxtType === undefined
						? null
						: adstxtType,
				_wpnonce: wpnonce,
			},
			success( response ) {
				spinner.removeClass( 'is-active' );
				if ( ! response.file_exist ) {
					// Ads.txt not found
					$( '.existing-adstxt' ).hide();
				} else {
					$( '.existing-adstxt' ).show();
				}
			},
		} );
	}

	// Call our check when we first load the page
	checkForAdsFile( false );

	$( '.ads-txt-rerun-check' ).on( 'click', checkForAdsFile );

	submit.on( 'click', function ( e ) {
		e.preventDefault();

		const textarea = $( document.getElementById( 'adstxt_content' ) ),
			notices = $( '.adstxt-notice' ),
			submitWrap = $( 'p.submit' ),
			spinner = submitWrap.find( '.spinner' );
		let saveSuccess = false;

		submit.attr( 'disabled', 'disabled' );
		spinner.addClass( 'is-active' );

		// clear any existing messages
		notificationArea.hide();
		notices.remove();

		// Copy the code mirror contents into form for submission.
		textarea.val( editor.getValue() );

		$.ajax( {
			type: 'POST',
			dataType: 'json',
			url: window.ajaxurl,
			data: $( '.adstxt-settings-form' ).serialize(),
			success( r ) {
				const templateData = {};

				spinner.removeClass( 'is-active' );

				if ( 'undefined' !== typeof r.sanitized ) {
					textarea.val( r.sanitized );
				}

				if ( 'undefined' !== typeof r.saved && r.saved ) {
					saveSuccess = true;
				} else {
					templateData.errors = {
						error_message: window.adstxt.unknown_error,
					};
				}

				if ( 'undefined' !== typeof r.errors && r.errors.length > 0 ) {
					templateData.errors = {
						error_message: window.adstxt.error_message,
						errors: r.errors,
					};
				}

				// Refresh after a successful save, otherwise show the error message.
				if ( saveSuccess ) {
					document.location = document.location + '&ads_txt_saved=1';
				} else {
					notificationArea
						.html( notificationTemplate( templateData ) )
						.show();
				}
			},
		} );
	} );

	$( '.wrap' ).on( 'click', '#adstxt-ays-checkbox', function () {
		if ( true === $( this ).prop( 'checked' ) ) {
			submit.removeAttr( 'disabled' );
		} else {
			submit.attr( 'disabled', 'disabled' );
		}
	} );

	editor.on( 'change', function () {
		$( '.adstxt-ays' ).remove();
		submit.removeAttr( 'disabled' );
	} );
} )( window.jQuery );
