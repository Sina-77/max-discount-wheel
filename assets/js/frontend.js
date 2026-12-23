/**
 * Max Discount Wheel - front-end wheel, modal and AJAX spin.
 * Vanilla JavaScript, no dependencies.
 */
( function () {
	'use strict';

	var config = window.mdwWheel || null;
	var root = document.getElementById( 'mdwheel' );

	if ( ! config || ! root ) {
		return;
	}

	var modal = root.querySelector( '#mdwheel-modal' );
	var panel = root.querySelector( '.mdwheel-panel' );
	var form = root.querySelector( '#mdwheel-form' );
	var emailInput = root.querySelector( '#mdwheel-email' );
	var submitButton = root.querySelector( '.mdwheel-submit' );
	var errorBox = root.querySelector( '.mdwheel-error' );
	var resultBox = root.querySelector( '.mdwheel-result' );
	var resultMessage = root.querySelector( '.mdwheel-result-message' );
	var couponBox = root.querySelector( '.mdwheel-coupon' );
	var couponCode = root.querySelector( '.mdwheel-coupon-code' );
	var copyButton = root.querySelector( '.mdwheel-copy' );
	var expiryBox = root.querySelector( '.mdwheel-expiry' );
	var emailNote = root.querySelector( '.mdwheel-email-note' );
	var closeButton = root.querySelector( '.mdwheel-close' );
	var floatButton = root.querySelector( '.mdwheel-float' );
	var canvas = root.querySelector( '#mdwheel-canvas' );

	if ( ! modal || ! form || ! canvas || ! canvas.getContext ) {
		return;
	}

	var strings = config.strings || {};
	var sections = Array.isArray( config.sections ) ? config.sections : [];
	var segAngle = ( Math.PI * 2 ) / Math.max( 1, sections.length );
	var reducedMotion = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : { matches: false };
	var context = canvas.getContext( '2d' );
	var cssSize = 320;
	var rotation = 0;
	var spinning = false;
	var opened = false;
	var lastFocused = null;
	var cookieName = 'mdwheel_seen';

	/**
	 * Cookie helpers.
	 *
	 * @param {string} name Cookie name.
	 * @return {boolean} Whether the cookie exists.
	 */
	function hasCookie( name ) {
		return document.cookie.split( '; ' ).some( function ( item ) {
			return item.indexOf( name + '=' ) === 0;
		} );
	}

	/**
	 * Writes the "already seen" cookie.
	 *
	 * @return {void}
	 */
	function writeCookie() {
		var days = parseInt( config.cookieDays, 10 ) || 0;
		var age = days > 0 ? days * 86400 : '';
		var cookie = cookieName + '=1; path=/; SameSite=Lax';

		if ( age ) {
			cookie += '; max-age=' + age;
		}

		document.cookie = cookie;
	}

	/**
	 * Resizes the canvas for the device pixel ratio.
	 *
	 * @return {void}
	 */
	function resizeCanvas() {
		var dpr = Math.min( window.devicePixelRatio || 1, 2 );
		cssSize = canvas.clientWidth || 320;

		canvas.width = Math.round( cssSize * dpr );
		canvas.height = Math.round( cssSize * dpr );

		context.setTransform( dpr, 0, 0, dpr, 0, 0 );
		drawWheel();
	}

	/**
	 * Shortens a label so it fits inside a segment.
	 *
	 * @param {string} label Label text.
	 * @param {number} limit Maximum characters.
	 * @return {string} Label.
	 */
	function shorten( label, limit ) {
		label = String( label || '' );

		return label.length > limit ? label.slice( 0, limit - 1 ) + '…' : label;
	}

	/**
	 * Draws the wheel at the current rotation.
	 *
	 * @return {void}
	 */
	function drawWheel() {
		var size = cssSize;
		var center = size / 2;
		var radius = center - 3;
		var count = Math.max( 1, sections.length );
		var fontSize = Math.max( 9, Math.min( 15, size / ( count * 1.6 ) ) );
		var startAngle;
		var endAngle;
		var index;
		var section;
		var textAngle;

		context.clearRect( 0, 0, size, size );
		context.save();
		context.translate( center, center );
		context.rotate( rotation );

		for ( index = 0; index < count; index++ ) {
			section = sections[ index ] || { label: '', color: '#4b7bec' };
			startAngle = -Math.PI / 2 + index * segAngle;
			endAngle = startAngle + segAngle;

			context.beginPath();
			context.moveTo( 0, 0 );
			context.arc( 0, 0, radius, startAngle, endAngle );
			context.closePath();
			context.fillStyle = section.color || '#4b7bec';
			context.fill();
			context.lineWidth = 2;
			context.strokeStyle = 'rgba(255, 255, 255, 0.65)';
			context.stroke();

			textAngle = startAngle + segAngle / 2;
			context.save();
			context.rotate( textAngle );
			context.textAlign = 'right';
			context.textBaseline = 'middle';
			context.fillStyle = config.colorText || '#ffffff';
			context.font = '700 ' + fontSize + 'px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif';
			context.fillText( shorten( section.label, count > 9 ? 12 : 16 ), radius - 12, 0 );
			context.restore();
		}

		context.restore();

		// Center hub.
		context.beginPath();
		context.arc( center, center, size * 0.13, 0, Math.PI * 2 );
		context.fillStyle = '#ffffff';
		context.fill();
		context.lineWidth = 4;
		context.strokeStyle = config.colorPrimary || '#8854d0';
		context.stroke();

		context.beginPath();
		context.arc( center, center, size * 0.055, 0, Math.PI * 2 );
		context.fillStyle = config.colorAccent || '#f7b731';
		context.fill();
	}

	/**
	 * Rotates the wheel so the segment in the middle of `index` lands under the pointer.
	 *
	 * @param {number} index Segment index returned by the server.
	 * @return {Promise<void>} Resolves when the animation ends.
	 */
	function spinTo( index ) {
		var turns = 5 + Math.floor( Math.random() * 2 );
		var jitter = ( Math.random() * 0.6 - 0.3 ) * segAngle;
		var desired = ( -( ( index + 0.5 ) * segAngle ) + jitter ) % ( Math.PI * 2 );
		var current = rotation % ( Math.PI * 2 );
		var delta = ( ( desired - current ) % ( Math.PI * 2 ) + Math.PI * 2 ) % ( Math.PI * 2 );
		var target = rotation + turns * Math.PI * 2 + delta;

		if ( reducedMotion.matches ) {
			rotation = target;
			drawWheel();

			return Promise.resolve();
		}

		return new Promise( function ( resolve ) {
			var started = 0;
			var duration = 4200;
			var from = rotation;

			function frame( now ) {
				if ( ! started ) {
					started = now;
				}

				var progress = Math.min( 1, ( now - started ) / duration );
				var eased = 1 - Math.pow( 1 - progress, 4 );

				rotation = from + ( target - from ) * eased;
				drawWheel();

				if ( progress < 1 ) {
					window.requestAnimationFrame( frame );
					return;
				}

				rotation = target;
				drawWheel();
				resolve();
			}

			window.requestAnimationFrame( frame );
		} );
	}

	/**
	 * Returns focusable elements of the dialog.
	 *
	 * @return {HTMLElement[]} Elements.
	 */
	function focusable() {
		return Array.prototype.slice
			.call( panel.querySelectorAll( 'button, [href], input, select, textarea, [tabindex]' ) )
			.filter( function ( element ) {
				return (
					! element.disabled &&
					element.offsetParent !== null &&
					element.getAttribute( 'tabindex' ) !== '-1' &&
					element.getAttribute( 'aria-hidden' ) !== 'true'
				);
			} );
	}

	/**
	 * Opens the wheel dialog.
	 *
	 * @return {void}
	 */
	function openWheel() {
		if ( opened || spinning ) {
			return;
		}

		opened = true;
		lastFocused = document.activeElement;
		modal.hidden = false;
		root.classList.add( 'is-open' );
		document.documentElement.classList.add( 'mdwheel-lock' );

		if ( config.oncePerVisit ) {
			writeCookie();
		}

		window.setTimeout( function () {
			if ( emailInput ) {
				emailInput.focus();
			}
		}, 60 );
	}

	/**
	 * Closes the wheel dialog.
	 *
	 * @return {void}
	 */
	function closeWheel() {
		modal.hidden = true;
		root.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'mdwheel-lock' );
		opened = false;

		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus();
		}
	}

	/**
	 * Keeps Tab inside the dialog and closes it with Escape.
	 *
	 * @param {KeyboardEvent} event Key event.
	 * @return {void}
	 */
	function onKeydown( event ) {
		var items;
		var first;
		var last;

		if ( event.key === 'Escape' ) {
			event.preventDefault();
			closeWheel();
			return;
		}

		if ( event.key !== 'Tab' ) {
			return;
		}

		items = focusable();

		if ( ! items.length ) {
			return;
		}

		first = items[ 0 ];
		last = items[ items.length - 1 ];

		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	/**
	 * Shows an inline error.
	 *
	 * @param {string} message Message.
	 * @return {void}
	 */
	function showError( message ) {
		errorBox.textContent = message || strings.genericError || '';
		errorBox.hidden = false;
	}

	/**
	 * Clears the inline error.
	 *
	 * @return {void}
	 */
	function clearError() {
		errorBox.textContent = '';
		errorBox.hidden = true;
	}

	/**
	 * Locks or unlocks the form while the request runs.
	 *
	 * @param {boolean} busy Busy state.
	 * @return {void}
	 */
	function setBusy( busy ) {
		spinning = busy;
		submitButton.disabled = busy;
		emailInput.disabled = busy;
		submitButton.textContent = busy ? strings.sending || '…' : strings.button || '';
	}

	/**
	 * Renders the server response.
	 *
	 * @param {object} data Response payload.
	 * @return {void}
	 */
	function showResult( data ) {
		var isWin = data.status === 'win';

		form.hidden = true;
		clearError();
		resultBox.hidden = false;
		resultMessage.textContent = data.message || ( isWin ? '' : strings.alreadySpun || '' );

		if ( isWin && data.coupon ) {
			couponBox.hidden = false;
			couponCode.textContent = data.coupon;
			copyButton.disabled = false;
		} else {
			couponBox.hidden = true;
		}

		if ( isWin && data.expiry_date ) {
			expiryBox.hidden = false;
			expiryBox.textContent = ( strings.expiry || 'معتبر تا %s' ).replace( '%s', data.expiry_date );
		} else {
			expiryBox.hidden = true;
		}

		if ( isWin && data.email_sent ) {
			emailNote.hidden = false;
			emailNote.textContent = strings.emailSent || '';
		} else if ( isWin && data.email_failed ) {
			emailNote.hidden = false;
			emailNote.textContent = data.email_failed;
		} else {
			emailNote.hidden = true;
		}

		if ( isWin && data.coupon ) {
			copyButton.focus();
		}
	}

	/**
	 * Copies the coupon code to the clipboard.
	 *
	 * @return {void}
	 */
	function copyCoupon() {
		var code = couponCode.textContent || '';
		var done = function () {
			copyButton.textContent = strings.copied || 'کپی شد!';
			window.setTimeout( function () {
				copyButton.textContent = strings.copy || 'کپی کد';
			}, 2000 );
		};
		var fallback = function () {
			var selection = window.getSelection();
			var range = document.createRange();

			range.selectNodeContents( couponCode );
			selection.removeAllRanges();
			selection.addRange( range );

			try {
				if ( document.execCommand( 'copy' ) ) {
					done();
				} else {
					copyButton.textContent = strings.copyFailed || '';
				}
			} catch ( error ) {
				copyButton.textContent = strings.copyFailed || '';
			}
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( code ).then( done ).catch( fallback );
			return;
		}

		fallback();
	}

	/**
	 * Submits the email and receives the server-side result.
	 *
	 * @param {Event} event Submit event.
	 * @return {void}
	 */
	function onSubmit( event ) {
		event.preventDefault();

		if ( spinning ) {
			return;
		}

		clearError();

		if ( ! emailInput.value || ! emailInput.checkValidity() ) {
			showError( strings.emailInvalid || '' );
			emailInput.focus();
			return;
		}

		var body = new URLSearchParams();
		var honeypot = form.querySelector( '[name="mdwheel_hp"]' );

		body.append( 'action', 'mdwheel_spin' );
		body.append( 'nonce', config.nonce );
		body.append( 'email', emailInput.value );
		body.append( 'mdwheel_hp', honeypot ? honeypot.value : '' );

		setBusy( true );

		window
			.fetch( config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
			.then( function ( response ) {
				return response.json().catch( function () {
					throw new Error( 'bad-json' );
				} );
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success || ! json.data ) {
					var message = json && json.data && json.data.message ? json.data.message : strings.genericError;
					throw new Error( message );
				}

				return spinTo( parseInt( json.data.index, 10 ) || 0 ).then( function () {
					setBusy( false );
					showResult( json.data );
				} );
			} )
			.catch( function ( error ) {
				setBusy( false );
				showError( error && error.message && error.message !== 'bad-json' ? error.message : strings.networkError );
			} );
	}

	// Initial paint.
	resizeCanvas();
	window.addEventListener( 'resize', function () {
		window.clearTimeout( resizeCanvas.timer );
		resizeCanvas.timer = window.setTimeout( resizeCanvas, 150 );
	} );

	if ( reducedMotion.addEventListener ) {
		reducedMotion.addEventListener( 'change', drawWheel );
	}

	if ( config.oncePerVisit && hasCookie( cookieName ) ) {
		root.classList.add( 'mdwheel--dismissed' );
		return;
	}

	form.addEventListener( 'submit', onSubmit );
	copyButton.addEventListener( 'click', copyCoupon );
	closeButton.addEventListener( 'click', closeWheel );

	root.querySelector( '.mdwheel-overlay' ).addEventListener( 'click', closeWheel );

	document.addEventListener( 'keydown', function ( event ) {
		if ( opened ) {
			onKeydown( event );
		}
	} );

	if ( floatButton ) {
		floatButton.addEventListener( 'click', openWheel );
	}

	if ( config.trigger === 'button' ) {
		// The floating button is the only entry point.
	} else if ( config.trigger === 'exit' ) {
		document.addEventListener( 'mouseout', function ( event ) {
			if ( event.clientY <= 0 && ! event.relatedTarget && ! opened ) {
				openWheel();
			}
		} );
	} else {
		window.setTimeout( openWheel, parseInt( config.delay, 10 ) || 0 );
	}
}() );
