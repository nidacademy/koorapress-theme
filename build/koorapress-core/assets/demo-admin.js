/* KooraPress → Demo content: runs the import one step per request. */
( function () {
	'use strict';
	var cfg = window.KA_DEMO;
	if ( ! cfg ) {
		return;
	}
	removal();
	var btn = document.getElementById( 'kd-demo-run' );
	if ( ! btn ) {
		return;
	}
	var keys = Object.keys( cfg.steps );
	var list = document.getElementById( 'kd-demo-steps' );
	var bar = document.querySelector( '.kd-demo__bar' );
	var fill = document.getElementById( 'kd-demo-fill' );
	var err = document.getElementById( 'kd-demo-error' );
	var view = document.getElementById( 'kd-demo-view' );
	var skip = document.getElementById( 'kd-demo-skip' );

	function row( key ) {
		return list.querySelector( '[data-step="' + key + '"]' );
	}
	function mark( key, state, info ) {
		var li = row( key );
		li.className = 'is-' + state;
		li.querySelector( '.kd-demo__info' ).textContent = info || '';
	}
	function progress( done ) {
		fill.style.width = Math.round( ( done / keys.length ) * 100 ) + '%';
	}
	function call( step ) {
		return fetch( cfg.rest, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify( { step: step } )
		} ).then( function ( r ) {
			return r.json().catch( function () {
				return { message: 'The server stopped the request (' + r.status + ').' };
			} ).then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( j.message || 'Error ' + r.status );
				}
				return j.result;
			} );
		} );
	}
	function info( key, res ) {
		if ( 'photos' === key ) {
			return ( res.photos ? res.photos + ' photos' : '' ) + ( res.photos && res.failed ? ', ' : '' ) + ( res.failed ? res.failed + ' replaced by a stock picture' : '' );
		}
		if ( 'plugins' === key ) {
			return ( res.active.length ? res.active.join( ', ' ) + ' active' : '' ) + ( res.failed.length ? ( res.active.length ? '; ' : '' ) + 'install ' + res.failed.join( ', ' ) + ' from Plugins' : '' );
		}
		if ( 'settings' === key ) {
			return res.lang ? 'Site language: Arabic' : 'Arabic could not be installed: set it in Settings → General';
		}
		if ( 'content' === key ) {
			return res.posts + ' posts, ' + res.competitions + ' leagues, ' + res.teams + ' teams';
		}
		return '';
	}

	async function run() {
		btn.disabled = true;
		btn.textContent = 'Importing…';
		if ( skip ) {
			skip.hidden = true;
		}
		err.hidden = true;
		bar.hidden = false;
		for ( var i = 0; i < keys.length; i++ ) {
			var key = keys[ i ];
			mark( key, 'run' );
			try {
				var res = await call( key );
				var got = 0;
				var failed = 0;
				while ( 'photos' === key && res.left > 0 ) {
					got += res.photos || 0;
					failed += res.failed || 0;
					mark( key, 'run', got + ' of ' + cfg.total );
					res = await call( key );
				}
				if ( 'photos' === key ) {
					res = { photos: got + ( res.photos || 0 ), failed: failed + ( res.failed || 0 ) };
				}
				mark( key, 'ok', info( key, res ) );
				progress( i + 1 );
			} catch ( e ) {
				mark( key, 'fail', e.message );
				err.textContent = 'The import stopped at "' + cfg.steps[ key ] + '": ' + e.message + ' Press the button to continue; nothing is added twice.';
				err.hidden = false;
				btn.disabled = false;
				btn.textContent = 'Continue the import';
				return;
			}
		}
		btn.hidden = true;
		view.hidden = false;
		var note = document.getElementById( 'kd-demo-note' );
		if ( note ) {
			note.textContent = 'The demo is imported. To remove it later, reload this page and use Remove demo content.';
		}
	}
	btn.addEventListener( 'click', run );

	/* Remove demo content: one request after a confirm. */
	function removal() {
		var go = document.getElementById( 'kd-demo-remove' );
		if ( ! go ) {
			return;
		}
		var fail = document.getElementById( 'kd-demo-remove-error' );
		var done = document.getElementById( 'kd-demo-remove-done' );
		go.addEventListener( 'click', function () {
			if ( ! window.confirm( 'Delete the demo posts, pages, leagues, teams, menus and photos for good? This cannot be undone. Anything you edited after the import is kept.' ) ) {
				return;
			}
			go.disabled = true;
			go.textContent = 'Removing…';
			fail.hidden = true;
			fetch( cfg.remove, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': cfg.nonce }
			} ).then( function ( r ) {
				return r.json().catch( function () {
					return { message: 'The server stopped the request (' + r.status + ').' };
				} ).then( function ( j ) {
					if ( ! r.ok ) {
						throw new Error( j.message || 'Error ' + r.status );
					}
					return j.result;
				} );
			} ).then( function ( res ) {
				var d = res.deleted;
				go.hidden = true;
				done.textContent = 'Removed ' + d.posts + ' posts, ' + d.pages + ' pages, ' + d.leagues + ' leagues and teams, ' + d.menus + ' menus, ' + d.media + ' photos and ' + d.terms + ' categories and countries.' + ( res.kept ? ' Kept ' + res.kept + ' you edited.' : '' ) + ' Reload this page to import the demo again.';
				done.hidden = false;
			} ).catch( function ( e ) {
				fail.textContent = 'The demo content was not fully removed: ' + e.message + ' Press the button to try again.';
				fail.hidden = false;
				go.disabled = false;
				go.textContent = 'Remove demo content';
			} );
		} );
	}
}() );
