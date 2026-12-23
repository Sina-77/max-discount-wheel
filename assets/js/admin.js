/**
 * Max Discount Wheel - admin segments repeater.
 */
( function () {
	'use strict';

	var table = document.getElementById( 'mdwheel-sections' );
	var template = document.getElementById( 'mdwheel-section-template' );
	var addButton = document.getElementById( 'mdwheel-add-section' );
	var totalNode = document.getElementById( 'mdwheel-weight-total' );
	var config = window.mdwAdmin || { maxSections: 12, i18n: {} };
	var nextIndex = 100;

	if ( ! table || ! template || ! addButton ) {
		return;
	}

	var body = table.querySelector( 'tbody' );
	var strings = config.i18n || {};

	/**
	 * Counts the current segment rows.
	 *
	 * @return {number} Row count.
	 */
	function rowCount() {
		return body.querySelectorAll( '.mdwheel-section-row' ).length;
	}

	/**
	 * Updates the total weight label.
	 *
	 * @return {void}
	 */
	function updateTotal() {
		var total = 0;

		body.querySelectorAll( '.mdwheel-section-weight' ).forEach( function ( input ) {
			var value = parseInt( input.value, 10 );
			if ( ! isNaN( value ) && value > 0 ) {
				total += value;
			}
		} );

		if ( totalNode ) {
			totalNode.textContent = ( strings.weightTotal || 'مجموع وزن' ) + ': ' + total;
		}
	}

	/**
	 * Disables the amount input for blank segments.
	 *
	 * @param {HTMLElement} row Segment row.
	 * @return {void}
	 */
	function syncRow( row ) {
		var type = row.querySelector( '.mdwheel-section-type' );
		var amount = row.querySelector( '.mdwheel-section-amount' );

		if ( ! type || ! amount ) {
			return;
		}

		var blank = type.value === 'none';
		amount.disabled = blank;
		amount.closest( 'td' ).style.opacity = blank ? '0.45' : '1';
	}

	/**
	 * Adds a new segment row from the template.
	 *
	 * @return {void}
	 */
	function addRow() {
		if ( rowCount() >= ( config.maxSections || 12 ) ) {
			window.alert( strings.limitReached || 'حداکثر تعداد بخش‌ها انتخاب شده است.' );
			return;
		}

		var html = template.innerHTML.replace( /__i__/g, String( nextIndex++ ) );
		var wrapper = document.createElement( 'tbody' );

		wrapper.innerHTML = html;

		var row = wrapper.querySelector( '.mdwheel-section-row' );
		if ( ! row ) {
			return;
		}

		body.appendChild( row );
		syncRow( row );

		var label = row.querySelector( 'input[type="text"]' );
		if ( label ) {
			label.focus();
		}

		updateTotal();
	}

	addButton.addEventListener( 'click', addRow );

	body.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.mdwheel-remove-section' );

		if ( ! button ) {
			return;
		}

		var row = button.closest( '.mdwheel-section-row' );
		if ( ! row ) {
			return;
		}

		if ( rowCount() <= 1 ) {
			window.alert( strings.confirmRemove || 'دست‌کم یک بخش لازم است.' );
			return;
		}

		row.parentNode.removeChild( row );
		updateTotal();
	} );

	body.addEventListener( 'change', function ( event ) {
		if ( event.target.classList.contains( 'mdwheel-section-type' ) ) {
			syncRow( event.target.closest( '.mdwheel-section-row' ) );
		}

		if ( event.target.classList.contains( 'mdwheel-section-weight' ) ) {
			updateTotal();
		}
	} );

	body.addEventListener( 'input', function ( event ) {
		if ( event.target.classList.contains( 'mdwheel-section-weight' ) ) {
			updateTotal();
		}
	} );

	body.querySelectorAll( '.mdwheel-section-row' ).forEach( syncRow );
	updateTotal();
}() );
