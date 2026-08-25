/* global PPO_DATA */
( function () {
	'use strict';

	var data = window.PPO_DATA || {};
	var wrap = document.querySelector( '.ppo-wrap' );
	if ( ! wrap ) {
		return;
	}

	var form = wrap.querySelector( '.ppo-form' );
	var dropzone = wrap.querySelector( '#ppo-dropzone' );
	var fileInput = wrap.querySelector( '#ppo-file' );
	var fileInfo = wrap.querySelector( '#ppo-file-info' );
	var progress = wrap.querySelector( '#ppo-progress' );
	var pagesTotal = wrap.querySelector( '#ppo-pages-total' );
	var pageFrom = wrap.querySelector( '#ppo-page-from' );
	var pageTo = wrap.querySelector( '#ppo-page-to' );
	var summary = wrap.querySelector( '#ppo-summary' );
	var message = wrap.querySelector( '#ppo-message' );
	var submit = wrap.querySelector( '#ppo-submit' );
	var tokenField = wrap.querySelector( '#ppo-token' );
	var note = wrap.querySelector( '#ppo-note' );
	var quoteTimer = null;
	var pending = null;

	function say( text, isError ) {
		if ( ! text ) {
			message.hidden = true;
			message.textContent = '';
			return;
		}
		message.hidden = false;
		message.textContent = text;
		message.classList.toggle( 'ppo-message-error', !! isError );
	}

	function checked( name ) {
		var node = wrap.querySelector( 'input[name="' + name + '"]:checked' );
		return node ? node.value : '';
	}

	function payload( action ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', data.nonce );
		body.append( 'token', tokenField.value );
		body.append( 'pages_total', pagesTotal.value || 0 );
		body.append( 'page_from', pageFrom.value || 1 );
		body.append( 'page_to', pageTo.value || pagesTotal.value || 1 );
		body.append( 'duplex', checked( 'ppo_duplex' ) || 'single' );
		body.append( 'pages_per_side', checked( 'ppo_pages_per_side' ) || 1 );
		body.append( 'size', wrap.querySelector( '#ppo-size' ).value );
		body.append( 'color', wrap.querySelector( '#ppo-color' ).value );
		body.append( 'copies', wrap.querySelector( '#ppo-copies' ).value || 1 );
		body.append( 'note', note ? note.value : '' );

		Array.prototype.forEach.call( wrap.querySelectorAll( '.ppo-extra-input:checked' ), function ( input ) {
			body.append( 'extras[]', input.value );
		} );

		return body;
	}

	function post( action, body ) {
		return fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body || payload( action ),
		} ).then( function ( response ) {
			return response.json().catch( function () {
				throw new Error( data.i18n.error );
			} );
		} ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				throw new Error( ( json && json.data && json.data.message ) || data.i18n.error );
			}
			return json.data;
		} );
	}

	function clampRange() {
		var total = parseInt( pagesTotal.value, 10 );
		if ( ! total || total < 1 ) {
			return;
		}
		pagesTotal.value = total;
		pageFrom.max = total;
		pageTo.max = total;

		var from = Math.min( Math.max( parseInt( pageFrom.value, 10 ) || 1, 1 ), total );
		var to = Math.min( Math.max( parseInt( pageTo.value, 10 ) || total, from ), total );
		pageFrom.value = from;
		pageTo.value = to;
	}

	function refreshQuote() {
		clampRange();

		if ( ! tokenField.value ) {
			submit.disabled = true;
			return;
		}
		if ( ! parseInt( pagesTotal.value, 10 ) ) {
			submit.disabled = true;
			say( data.i18n.needPages, true );
			return;
		}

		summary.classList.add( 'ppo-loading' );
		var request = post( 'ppo_quote' );
		pending = request;

		request.then( function ( result ) {
			if ( pending !== request ) {
				return;
			}
			summary.innerHTML = result.html;
			summary.classList.remove( 'ppo-loading' );
			submit.disabled = ! result.quote.meets_minimum;
			say( '' );
		} ).catch( function ( error ) {
			if ( pending !== request ) {
				return;
			}
			summary.classList.remove( 'ppo-loading' );
			submit.disabled = true;
			say( error.message, true );
		} );
	}

	function scheduleQuote() {
		window.clearTimeout( quoteTimer );
		quoteTimer = window.setTimeout( refreshQuote, 350 );
	}

	function upload( file ) {
		if ( ! file ) {
			return;
		}
		if ( data.maxUploadMb && file.size > data.maxUploadMb * 1024 * 1024 ) {
			say( data.i18n.tooLarge, true );
			return;
		}

		var body = new FormData();
		body.append( 'action', 'ppo_upload' );
		body.append( 'nonce', data.nonce );
		body.append( 'file', file );

		say( data.i18n.uploading );
		progress.hidden = false;
		progress.removeAttribute( 'value' );
		submit.disabled = true;

		post( 'ppo_upload', body ).then( function ( result ) {
			progress.hidden = true;
			tokenField.value = result.token;
			fileInfo.hidden = false;
			fileInfo.textContent = result.name + ' — ' + result.size;

			if ( result.pages > 0 ) {
				pagesTotal.value = result.pages;
				pageFrom.value = 1;
				pageTo.value = result.pages;
				say( result.message );
			} else {
				pagesTotal.value = '';
				say( result.message, true );
				pagesTotal.focus();
			}

			refreshQuote();
		} ).catch( function ( error ) {
			progress.hidden = true;
			tokenField.value = '';
			say( error.message, true );
		} );
	}

	dropzone.addEventListener( 'click', function () {
		fileInput.click();
	} );

	fileInput.addEventListener( 'change', function () {
		upload( fileInput.files[ 0 ] );
	} );

	[ 'dragenter', 'dragover' ].forEach( function ( type ) {
		dropzone.addEventListener( type, function ( event ) {
			event.preventDefault();
			dropzone.classList.add( 'ppo-dragging' );
		} );
	} );

	[ 'dragleave', 'drop' ].forEach( function ( type ) {
		dropzone.addEventListener( type, function ( event ) {
			event.preventDefault();
			dropzone.classList.remove( 'ppo-dragging' );
		} );
	} );

	dropzone.addEventListener( 'drop', function ( event ) {
		if ( event.dataTransfer && event.dataTransfer.files.length ) {
			upload( event.dataTransfer.files[ 0 ] );
		}
	} );

	form.addEventListener( 'input', scheduleQuote );
	form.addEventListener( 'change', scheduleQuote );

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();

		if ( ! tokenField.value ) {
			say( data.i18n.needFile, true );
			return;
		}

		submit.disabled = true;
		say( data.i18n.adding );

		post( 'ppo_add_to_cart' ).then( function ( result ) {
			window.location.href = result.cart_url;
		} ).catch( function ( error ) {
			submit.disabled = false;
			say( error.message, true );
		} );
	} );
}() );
