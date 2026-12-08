/* KooraPress front-end behaviour (no dependencies). */
( function () {
	'use strict';
	var KA = window.KA || { rest: '/wp-json/ka/v1/', i18n: {} };
	var $$ = function ( sel, ctx ) { return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) ); };
	var store = {
		get: function ( k, d ) { try { var v = localStorage.getItem( k ); return v ? JSON.parse( v ) : d; } catch ( e ) { return d; } },
		set: function ( k, v ) { try { localStorage.setItem( k, JSON.stringify( v ) ); } catch ( e ) {} }
	};
	function post( path, body ) {
		return fetch( KA.rest + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( body || {} ) } )
			.then( function ( r ) { return r.json().then( function ( j ) { if ( ! r.ok ) { throw j; } return j; } ); } );
	}

	/* Horizontal scrollers with arrow buttons (RTL aware). */
	function scroller( wrap, trackSel ) {
		var track = wrap.querySelector( trackSel );
		if ( ! track ) { return; }
		$$( ':scope > .ka-arrow', wrap ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var dir = btn.classList.contains( 'ka-arrow--next' ) ? -1 : 1; // RTL: "next" moves left.
				track.scrollBy( { left: dir * track.clientWidth * 0.8, behavior: 'smooth' } );
			} );
		} );
	}
	$$( '.ka-dates' ).forEach( function ( w ) { scroller( w, '.ka-dates__track' ); } );
	$$( '.ka-strip__cards' ).forEach( function ( w ) { scroller( w, '.ka-strip__track' ); } );
	$$( '[data-ka="carousel"]' ).forEach( function ( w ) { scroller( w, '.ka-carousel__track' ); } );

	function centerActive( root ) {
		var a = root.querySelector( '.ka-date.is-active' );
		if ( a ) {
			var t = a.parentNode;
			t.scrollLeft = a.offsetLeft - t.clientWidth / 2 + a.clientWidth / 2;
		}
	}

	/* Homepage match strip: filter by date + competition. */
	$$( '[data-ka="strip"]' ).forEach( function ( root ) {
		var state = { date: ( root.querySelector( '.ka-date.is-active' ) || {} ).dataset.date, comp: '0' };
		var cards = $$( '.ka-mcard', root );
		var empty = root.querySelector( '.ka-empty' );
		function apply() {
			var n = 0;
			cards.forEach( function ( c ) {
				var ok = c.dataset.date === state.date && ( state.comp === '0' || c.dataset.comp === state.comp );
				c.hidden = ! ok;
				n += ok ? 1 : 0;
			} );
			empty.hidden = n > 0;
		}
		$$( '.ka-date', root ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				$$( '.ka-date', root ).forEach( function ( x ) { x.classList.remove( 'is-active' ); x.setAttribute( 'aria-selected', 'false' ); } );
				b.classList.add( 'is-active' );
				b.setAttribute( 'aria-selected', 'true' );
				state.date = b.dataset.date;
				apply();
			} );
		} );
		var sel = root.querySelector( '[data-ka-filter="comp"]' );
		if ( sel ) { sel.addEventListener( 'change', function () { state.comp = sel.value; apply(); } ); }
		centerActive( root );
		apply();
	} );

	/* Today's matches list: date + live filter + favourites. */
	$$( '[data-ka="mlist"]' ).forEach( function ( root ) {
		var state = { date: ( root.querySelector( '.ka-date.is-active' ) || {} ).dataset.date, status: 'all' };
		var empty = root.querySelector( ':scope > .ka-empty' );
		var favBox = root.querySelector( '.ka-mgroup--fav' );
		var favList = root.querySelector( '[data-ka-fav-list]' );
		function apply() {
			var follows = store.get( 'ka_follow', {} );
			var shown = 0;
			favList.innerHTML = '';
			$$( '.ka-mgroup:not(.ka-mgroup--fav)', root ).forEach( function ( g ) {
				var n = 0;
				$$( '.ka-mrow', g ).forEach( function ( r ) {
					var ok = r.dataset.date === state.date && ( state.status === 'all' || r.dataset.status === state.status );
					r.hidden = ! ok;
					if ( ok ) {
						n++;
						var fav = r.dataset.teams.split( ',' ).some( function ( t ) { return follows[ 'team' + t ]; } );
						if ( fav ) { favList.appendChild( r.cloneNode( true ) ); }
					}
				} );
				g.hidden = n === 0;
				shown += n;
			} );
			var favN = favList.children.length;
			favBox.hidden = favN === 0;
			root.querySelector( '[data-ka-fav-count]' ).textContent = favN;
			empty.hidden = shown > 0;
		}
		$$( '.ka-date', root ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				$$( '.ka-date', root ).forEach( function ( x ) { x.classList.remove( 'is-active' ); } );
				b.classList.add( 'is-active' );
				state.date = b.dataset.date;
				apply();
			} );
		} );
		$$( '[data-ka-status]', root ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				$$( '[data-ka-status]', root ).forEach( function ( x ) { x.classList.remove( 'is-active' ); } );
				b.classList.add( 'is-active' );
				state.status = b.dataset.kaStatus;
				apply();
			} );
		} );
		centerActive( root );
		apply();
	} );

	/* Tabs: buttons toggle elements with class ka-panel-{name} on the page. */
	$$( '[data-ka="tabs"]' ).forEach( function ( nav ) {
		var btns = $$( 'button[data-tab]', nav );
		var names = btns.map( function ( b ) { return b.dataset.tab; } );
		function show( name ) {
			if ( names.indexOf( name ) === -1 ) { name = names[ 0 ]; }
			btns.forEach( function ( b ) { var on = b.dataset.tab === name; b.classList.toggle( 'is-active', on ); b.setAttribute( 'aria-selected', on ); } );
			var any = $$( '.ka-panel-' + name ).length;
			if ( ! any ) { return; }
			names.forEach( function ( n ) {
				$$( '.ka-panel-' + n ).forEach( function ( p ) { p.hidden = n !== name && ! p.classList.contains( 'ka-panel-' + name ); } );
			} );
		}
		btns.forEach( function ( b ) {
			b.setAttribute( 'role', 'tab' );
			b.addEventListener( 'click', function () { show( b.dataset.tab ); history.replaceState( null, '', '#' + b.dataset.tab ); } );
		} );
		show( ( location.hash || '' ).slice( 1 ) );
	} );

	/* Follow buttons (stored in this browser). */
	function paintFollow() {
		var f = store.get( 'ka_follow', {} );
		$$( '[data-ka-follow]' ).forEach( function ( b ) {
			var on = !! f[ b.dataset.kaFollow ];
			b.classList.toggle( 'is-on', on );
			b.textContent = on ? KA.i18n.following : KA.i18n.follow;
			b.setAttribute( 'aria-pressed', on );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-ka-follow]' );
		if ( ! b ) { return; }
		var f = store.get( 'ka_follow', {} );
		var k = b.dataset.kaFollow;
		if ( f[ k ] ) { delete f[ k ]; } else { f[ k ] = b.dataset.label || 1; }
		store.set( 'ka_follow', f );
		paintFollow();
	} );
	paintFollow();

	/* Prediction poll. */
	$$( '[data-ka="poll"]' ).forEach( function ( box ) {
		var id = box.dataset.match;
		var voted = store.get( 'ka_poll', {} );
		function paint( res, choice ) {
			box.classList.add( 'is-voted' );
			$$( 'button', box ).forEach( function ( b ) {
				b.disabled = true;
				if ( res ) { b.querySelector( '.ka-poll__pct' ).textContent = Math.round( ( res.votes[ b.dataset.choice ] || 0 ) * 100 / Math.max( 1, res.total ) ) + '%'; }
				b.classList.toggle( 'is-chosen', b.dataset.choice === choice );
			} );
			if ( res ) { box.querySelector( '[data-ka-total]' ).textContent = res.total; }
		}
		if ( box.classList.contains( 'is-closed' ) ) { paint( null, voted[ id ] ); return; }
		if ( voted[ id ] ) { paint( null, voted[ id ] ); }
		$$( 'button', box ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				post( 'poll/' + id, { choice: b.dataset.choice } ).then( function ( res ) {
					voted[ id ] = b.dataset.choice;
					store.set( 'ka_poll', voted );
					paint( res, b.dataset.choice );
				} ).catch( function () {} );
			} );
		} );
	} );

	/* Share. */
	$$( '[data-ka="share"], .ka-share--row' ).forEach( function ( box ) {
		var btn = box.querySelector( '.ka-share__btn' );
		var menu = box.querySelector( '.ka-share__menu' );
		if ( btn ) btn.addEventListener( 'click', function () {
			if ( navigator.share && window.matchMedia( '(pointer:coarse)' ).matches ) {
				navigator.share( { title: document.title, url: location.href } ).catch( function () {} );
				return;
			}
			menu.hidden = ! menu.hidden;
			btn.setAttribute( 'aria-expanded', ! menu.hidden );
		} );
		var copy = box.querySelector( '[data-ka-copy]' );
		if ( copy ) {
			copy.addEventListener( 'click', function () {
				( navigator.clipboard ? navigator.clipboard.writeText( copy.dataset.kaCopy ) : Promise.reject() ).then( function () { copy.textContent = KA.i18n.copied; } ).catch( function () {} );
			} );
		}
	} );

	/* Contact form. */
	$$( '[data-ka="contact"]' ).forEach( function ( form ) {
		var msg = form.querySelector( '.ka-form-contact__msg' );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! form.reportValidity() ) { return; }
			var data = {};
			new FormData( form ).forEach( function ( v, k ) { data[ k ] = v; } );
			var btn = form.querySelector( 'button[type=submit]' );
			btn.disabled = true;
			msg.className = 'ka-form-contact__msg';
			msg.textContent = KA.i18n.sending;
			post( 'contact', data ).then( function ( r ) {
				msg.textContent = r.message || 'تم الإرسال';
				msg.classList.add( 'is-ok' );
				form.reset();
			} ).catch( function ( err ) {
				msg.textContent = ( err && err.message ) || 'حدث خطأ، حاول مرة أخرى.';
				msg.classList.add( 'is-error' );
			} ).finally( function () { btn.disabled = false; } );
		} );
	} );

	/* View counter for articles (drives "الأكثر رواجًا"). */
	if ( KA.isPost && KA.postId ) {
		setTimeout( function () { post( 'view/' + KA.postId ).catch( function () {} ); }, 3000 );
	}

	/* Cookie banner. */
	var cookie = document.querySelector( '.ka-cookie' );
	if ( cookie ) {
		cookie.hidden = !! store.get( 'ka_consent', null );
		$$( '[data-ka-cookie]', cookie ).forEach( function ( b ) {
			b.addEventListener( 'click', function () { store.set( 'ka_consent', b.dataset.kaCookie ); cookie.hidden = true; } );
		} );
	}
	$$( '.ka-cookie-settings, a[href$="#cookies"]' ).forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) { e.preventDefault(); if ( cookie ) { cookie.hidden = false; } } );
	} );

	/* ProScores: show team / league / country names in Arabic (list editable in Competitions → Arabic Names). */
	var psNames = window.KA_PS_NAMES;
	var psRoots = $$( '.ka-ps, .ka-ps-table' );
	if ( psNames && psRoots.length ) {
		var months = { January: 'يناير', February: 'فبراير', March: 'مارس', April: 'أبريل', May: 'مايو', June: 'يونيو', July: 'يوليو', August: 'أغسطس', September: 'سبتمبر', October: 'أكتوبر', November: 'نوفمبر', December: 'ديسمبر' };
		var countryOf = function ( el ) {
			var lig = el.closest( '.prolig' );
			if ( ! lig ) { return ''; }
			for ( var p = lig.previousElementSibling; p; p = p.previousElementSibling ) {
				if ( p.classList.contains( 'proulke' ) ) { return p.getAttribute( 'data-ka-en' ) || p.textContent.trim(); }
			}
			return '';
		};
		var psLogos = window.KA_PS_LOGOS || {};
		/* Crest before each team name in the match list / strip (ProScores only shows crests in tables). */
		var addCrest = function ( team, en ) {
			if ( team.querySelector( ':scope > .ka-ps-crest' ) ) { return; }
			var id = psLogos[ en ], crest;
			if ( id ) {
				crest = document.createElement( 'img' );
				crest.src = 'https://livescores.pro/logo/a/' + id + '/75.png';
				crest.alt = '';
				crest.loading = 'lazy';
				crest.width = crest.height = 24;
				crest.addEventListener( 'error', function () { crest.removeAttribute( 'src' ); crest.classList.add( 'ka-ps-crest--none' ); } );
			} else {
				crest = document.createElement( 'span' );
				crest.classList.add( 'ka-ps-crest--none' );
				crest.setAttribute( 'aria-hidden', 'true' );
			}
			crest.classList.add( 'ka-ps-crest' );
			/* List rows: crests sit on the outer edges (home right, away left). Strip cards: before both names. */
			if ( 'PRO_AWAY' === team.tagName && team.closest( '.ka-ps--list' ) ) {
				team.appendChild( crest );
			} else {
				team.insertBefore( crest, team.firstChild );
			}
		};
		/* Uploaded league logo before the league name in the widget's match lists. */
		var leagueLogos = window.KA_PS_LEAGUE_LOGOS || {};
		var addLeagueLogo = function ( lig ) {
			if ( lig.querySelector( '.ka-ps-llogo' ) ) { return; }
			var a = lig.querySelector( '[href]' ), m = a && ( a.getAttribute( 'href' ) || '' ).match( /\/a\/(\d+)\// );
			var url = m && leagueLogos[ m[1] ];
			if ( ! url ) { return; }
			var img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			img.loading = 'lazy';
			img.width = img.height = 20;
			img.className = 'ka-ps-llogo';
			lig.insertBefore( img, lig.firstChild );
		};
		var translate = function ( root ) {
			if ( root.querySelectorAll ) { $$( '.prolig', root ).forEach( addLeagueLogo ); }
			var walker = document.createTreeWalker( root, NodeFilter.SHOW_TEXT ), node, list = [];
			while ( ( node = walker.nextNode() ) ) { list.push( node ); }
			list.forEach( function ( n ) {
				var raw = n.nodeValue, t = raw.trim();
				if ( ! t || t.length > 60 || /[؀-ۿ]/.test( t ) ) { return; }
				var el = n.parentElement, ar = null;
				var team = el && el.closest( 'pro_home, pro_away, .prostandingsTeam' );
				if ( team && ! team.hasAttribute( 'data-ka-en' ) ) { team.setAttribute( 'data-ka-en', t ); }
				if ( team && 'SPAN' !== team.tagName ) { addCrest( team, t ); }
				if ( el && el.closest( '.prolig' ) ) {
					var c = countryOf( el );
					if ( ! el.hasAttribute( 'data-ka-en' ) ) { el.setAttribute( 'data-ka-en', t ); }
					ar = ( c && psNames[ c + ' | ' + t ] ) || psNames[ t ];
				} else if ( Object.prototype.hasOwnProperty.call( psNames, t ) ) {
					ar = psNames[ t ];
					var ulke = el && el.closest( '.proulke' );
					if ( ulke ) { ulke.setAttribute( 'data-ka-en', t ); }
				} else {
					var m = t.match( /^(\d{1,2}) ([A-Z][a-z]+) (\d{4})$/ );
					if ( m && months[ m[2] ] ) { ar = parseInt( m[1], 10 ) + ' ' + months[ m[2] ] + ' ' + m[3]; }
				}
				if ( ar ) { n.nodeValue = raw.replace( t, ar ); }
			} );
		};
		/* Team pages: keep only the team's matches and highlight its row in the league table. */
		var teamFocus = function ( root ) {
			var name = root.getAttribute( 'data-ka-team' );
			if ( ! name ) { return; }
			var isTeam = function ( el ) { return el && ( el.getAttribute( 'data-ka-en' ) || el.textContent.trim() ) === name; };
			$$( '.prostandingsTeam', root ).forEach( function ( s ) {
				var row = s.closest( '.prostandingsPdrow' ) || s.parentElement;
				row.classList.toggle( 'ka-ps-hl', isTeam( s ) );
			} );
			var rows = $$( '.promac', root );
			if ( ! rows.length ) { return; }
			var shown = 0;
			rows.forEach( function ( r ) {
				var mine = isTeam( r.querySelector( 'pro_home' ) ) || isTeam( r.querySelector( 'pro_away' ) );
				r.classList.toggle( 'ka-ps-other', ! mine );
				if ( mine ) { shown++; }
			} );
			$$( '.protar', root ).forEach( function ( d ) {
				var any = false;
				for ( var n = d.nextElementSibling; n && ! n.classList.contains( 'protar' ); n = n.nextElementSibling ) {
					if ( n.classList.contains( 'promac' ) && ! n.classList.contains( 'ka-ps-other' ) ) { any = true; break; }
				}
				d.classList.toggle( 'ka-ps-other', ! any );
			} );
			var empty = root.querySelector( '.ka-ps__none' );
			if ( ! shown && ! empty ) {
				empty = document.createElement( 'p' );
				empty.className = 'ka-ps__none ka-empty';
				empty.textContent = 'لا توجد مباريات للفريق في جدول هذا الأسبوع.';
				( root.querySelector( '.ka-ps__body' ) || root ).appendChild( empty );
			} else if ( shown && empty ) {
				empty.remove();
			}
		};
		/* Leagues and matches the site never shows (whole countries, e.g. Israel). The widget lists
		   date, country, league and match rows side by side, so a row hides until the next country / date. */
		var psHide = window.KA_PS_HIDE || {}, hideC = {}, hideL = {};
		( psHide.c || [] ).forEach( function ( c ) { hideC[ c.toLowerCase() ] = 1; if ( psNames[ c ] ) { hideC[ psNames[ c ].toLowerCase() ] = 1; } } );
		( psHide.l || [] ).forEach( function ( l ) { hideL[ l ] = 1; } );
		/* "Only my leagues" (Customizer → Home page / Match lists): day lists show only the site's own
		   competitions (league numbers in KA_PS_ONLY.l). League and team pages are never filtered. */
		var psOnly = window.KA_PS_ONLY || {}, myL = {};
		( psOnly.l || [] ).forEach( function ( l ) { myL[ l ] = 1; } );
		var onlyMine = function ( root ) {
			if ( 'day' !== root.getAttribute( 'data-ka-list' ) ) { return false; }
			return root.classList.contains( 'ka-ps--strip' ) ? !! psOnly.s : !! psOnly.m;
		};
		/* Rows from el up to the next row of one of the stop classes. */
		var rowsUntil = function ( el, stops ) {
			var out = [];
			for ( var n = el.nextElementSibling; n && ! stops.some( function ( c ) { return n.classList.contains( c ); } ); n = n.nextElementSibling ) { out.push( n ); }
			return out;
		};
		var mineOnly = function ( root ) {
			/* Country and date rows left with nothing under them go too. */
			$$( '.proulke', root ).forEach( function ( u ) {
				if ( ! rowsUntil( u, [ 'proulke', 'protar' ] ).some( function ( n ) { return n.classList.contains( 'prolig' ) && ! n.classList.contains( 'ka-ps-hide' ); } ) ) { u.classList.add( 'ka-ps-hide' ); }
			} );
			$$( '.protar', root ).forEach( function ( d ) {
				d.classList.toggle( 'ka-ps-hide', ! rowsUntil( d, [ 'protar' ] ).some( function ( n ) { return n.classList.contains( 'promac' ) && ! n.classList.contains( 'ka-ps-hide' ); } ) );
			} );
			var all = $$( '.promac', root ), shown = all.filter( function ( r ) { return ! r.classList.contains( 'ka-ps-hide' ); } ).length;
			var note = root.querySelector( '.ka-ps__mine-none' );
			if ( all.length && ! shown && ! note ) {
				note = document.createElement( 'p' );
				note.className = 'ka-ps__mine-none ka-empty';
				note.textContent = 'لا توجد مباريات في الدوريات المختارة.';
				if ( psOnly.all ) {
					var a = document.createElement( 'a' );
					a.href = psOnly.all;
					a.textContent = 'جميع المباريات';
					note.appendChild( document.createTextNode( ' ' ) );
					note.appendChild( a );
				}
				( root.querySelector( '.ka-ps__track, .ka-ps__body' ) || root ).appendChild( note );
			} else if ( note && shown ) {
				note.remove();
			}
		};
		var hideRows = function ( root ) {
			var only = onlyMine( root );
			if ( ! only && ! Object.keys( hideC ).length && ! Object.keys( hideL ).length ) { return; }
			var country = false, league = false;
			$$( '.protar, .proulke, .prolig, .promac', root ).forEach( function ( el ) {
				var cl = el.classList;
				if ( cl.contains( 'protar' ) ) { country = league = false; return; }
				if ( cl.contains( 'proulke' ) ) {
					country = !! hideC[ ( el.getAttribute( 'data-ka-en' ) || el.textContent ).trim().toLowerCase() ];
					league = false;
				} else if ( cl.contains( 'prolig' ) ) {
					var a = el.querySelector( '[href]' ), m = a && ( a.getAttribute( 'href' ) || '' ).match( /\/a\/(\d+)\// );
					league = !! ( m && hideL[ m[1] ] ) || ( only && ! ( m && myL[ m[1] ] ) );
				}
				cl.toggle( 'ka-ps-hide', country || league );
			} );
			if ( only ) { mineOnly( root ); }
		};
		psRoots.forEach( function ( root ) {
			var queued = false;
			/* Each match carries its league's name (data-ka-lg), for looks that show it above the match. */
			var tagLeagues = function () {
				var name = '';
				$$( '.prolig, .promac', root ).forEach( function ( el ) {
					if ( el.classList.contains( 'prolig' ) ) { name = el.textContent.trim(); }
					else if ( el.getAttribute( 'data-ka-lg' ) !== name ) { el.setAttribute( 'data-ka-lg', name ); }
				} );
			};
			var run = function () { queued = false; translate( root ); hideRows( root ); teamFocus( root ); tagLeagues(); };
			run();
			new MutationObserver( function () {
				if ( ! queued ) { queued = true; requestAnimationFrame( run ); }
			} ).observe( root, { childList: true, subtree: true, characterData: true } );
		} );
	}

	/* ProScores league links: for logged-in editors, report which leagues the widget shows so
	   competitions without a league link get one automatically (Competitions → League links). */
	var learn = window.KA_PS_LEARN;
	/* On the day-tabs page, also read yesterday's and tomorrow's lists in hidden frames (at most hourly),
	   so leagues that aren't playing today are found too. */
	if ( learn && window === window.top && $$( '.ka-ps__days' ).length ) {
		var last = 0;
		try { last = +localStorage.getItem( 'ka-ps-scan' ) || 0; } catch ( e ) {}
		if ( Date.now() - last > 3600000 ) {
			try { localStorage.setItem( 'ka-ps-scan', String( Date.now() ) ); } catch ( e ) {}
			var here = new URL( location.href );
			[ 'yesterday', 'tomorrow' ].forEach( function ( day, i ) {
				if ( here.searchParams.get( 'ka_day' ) === day ) { return; }
				setTimeout( function () {
					var u = new URL( location.href );
					u.searchParams.set( 'ka_day', day );
					u.searchParams.set( 'ka_scan', String( Date.now() ) ); // Skips the page cache (logged-out copy has no learning).
					var f = document.createElement( 'iframe' );
					f.src = u.toString();
					f.setAttribute( 'aria-hidden', 'true' );
					f.tabIndex = -1;
					f.style.cssText = 'position:absolute;top:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;left:-9999px';
					document.body.appendChild( f );
					setTimeout( function () { f.remove(); }, 45000 );
				}, 8000 + i * 4000 );
			} );
		}
	}
	if ( learn && $$( '.ka-ps, .ka-ps-table' ).length ) {
		var sent = {};
		var report = function () {
			var leagues = [];
			$$( '.ka-ps .prolig:not(.ka-ps-hide) [href]' ).forEach( function ( sp ) {
				var m = ( sp.getAttribute( 'href' ) || '' ).match( /\/a\/(\d+)\// );
				if ( ! m || sent[ m[1] ] ) { return; }
				var country = '', flag = 0;
				for ( var p = sp.closest( '.prolig' ).previousElementSibling; p; p = p.previousElementSibling ) {
					if ( p.classList.contains( 'proulke' ) ) {
						country = p.getAttribute( 'data-ka-en' ) || p.textContent.trim();
						var fi = p.querySelector( '.proflag img' ), fm = fi && ( fi.getAttribute( 'src' ) || '' ).match( /\/flag\/a\/(\d+)\./ );
						flag = fm ? +fm[1] : 0;
						break;
					}
				}
				sent[ m[1] ] = 1;
				leagues.push( { id: +m[1], c: country, f: flag, n: sp.getAttribute( 'data-ka-en' ) || sp.textContent.trim() } );
			} );
			/* Crest numbers from league tables (the only place the widget shows them). */
			var crests = [];
			$$( '.prostandingsPdrow' ).forEach( function ( row ) {
				var tl = row.querySelector( '.prostandingsTL' ), team = row.querySelector( '.prostandingsTeam' );
				var m = tl && ( tl.getAttribute( 'style' ) || '' ).match( /logo\/a\/(\d+)\// );
				var n = team && ( team.getAttribute( 'data-ka-en' ) || team.textContent.trim() );
				if ( m && n && ! /[؀-ۿ]/.test( n ) && ! sent[ 'c' + n ] ) { sent[ 'c' + n ] = 1; crests.push( { n: n, id: +m[1] } ); }
			} );
			/* Leagues of teams still without a crest: their tables are loaded in a hidden frame. */
			var want = [], byId = {};
			var cache = window.proLib && window.proLib.cache && window.proLib.cache.m;
			if ( cache ) { Object.keys( cache ).forEach( function ( k ) { var x = cache[ k ]; if ( x && x.id ) { byId[ x.id ] = x.lid; } } ); }
			$$( '.ka-ps .promac' ).forEach( function ( r ) {
				if ( r.classList.contains( 'ka-ps-hide' ) || ! r.querySelector( '.ka-ps-crest--none' ) ) { return; }
				var lid = byId[ ( r.getAttribute( 'proid' ) || '' ).split( '-' ).pop() ];
				if ( lid && ! sent[ 'w' + lid ] ) { sent[ 'w' + lid ] = 1; want.push( lid ); }
			} );
			if ( leagues.length || crests.length || want.length ) {
				fetch( KA.rest + 'ps-seen', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learn.nonce }, body: JSON.stringify( { leagues: leagues.slice( 0, 300 ), crests: crests.slice( 0, 600 ), want: want.slice( 0, 100 ) } ) } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( d ) {
						if ( d && d.pending && learn.crestUrl && window === window.top && ! document.getElementById( 'ka-crest-learn' ) ) {
							var f = document.createElement( 'iframe' );
							f.id = 'ka-crest-learn';
							f.src = learn.crestUrl;
							f.setAttribute( 'aria-hidden', 'true' );
							f.tabIndex = -1;
							f.style.cssText = 'position:absolute;top:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;left:-9999px';
							document.body.appendChild( f );
						}
					} )
					.catch( function () {} );
			}
		};
		setTimeout( report, 6000 );
		setTimeout( report, 20000 );
	}

	/* League tables page: one league at a time, chosen from the side list (desktop) or chips (phone). */
	$$( '[data-ka-sh]' ).forEach( function ( hub ) {
		var tabs = $$( '.ka-sh__tab', hub );
		var store = 'ka-sh-league';
		var show = function ( tab, focus, fromHash ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				document.getElementById( t.getAttribute( 'aria-controls' ) ).hidden = ! on;
			} );
			if ( focus ) { tab.focus(); }
			/* Keep the chosen chip in view on phones (horizontal list only). */
			var list = tab.parentElement;
			if ( list.scrollWidth > list.clientWidth ) {
				list.scrollTo( { left: tab.offsetLeft - ( list.clientWidth - tab.offsetWidth ) / 2, behavior: fromHash ? 'auto' : 'smooth' } );
			}
			var key = tab.getAttribute( 'data-key' );
			try { localStorage.setItem( store, key ); } catch ( e ) {}
			if ( ! fromHash && history.replaceState ) { history.replaceState( null, '', '#' + key ); }
		};
		var byKey = function ( key ) { return tabs.filter( function ( t ) { return t.getAttribute( 'data-key' ) === key; } )[0]; };
		var saved = null;
		try { saved = localStorage.getItem( store ); } catch ( e ) {}
		var first = byKey( location.hash.slice( 1 ) ) || byKey( saved );
		if ( first ) { show( first, false, true ); }
		tabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function () { show( t ); } );
			t.addEventListener( 'keydown', function ( e ) {
				var rtl = 'rtl' === getComputedStyle( hub ).direction;
				var vertical = t.parentElement.scrollWidth <= t.parentElement.clientWidth && getComputedStyle( t.parentElement ).flexDirection === 'column';
				var next = vertical ? 'ArrowDown' : ( rtl ? 'ArrowLeft' : 'ArrowRight' );
				var prev = vertical ? 'ArrowUp' : ( rtl ? 'ArrowRight' : 'ArrowLeft' );
				var to = null;
				if ( e.key === next ) { to = tabs[ ( i + 1 ) % tabs.length ]; }
				if ( e.key === prev ) { to = tabs[ ( i - 1 + tabs.length ) % tabs.length ]; }
				if ( 'Home' === e.key ) { to = tabs[0]; }
				if ( 'End' === e.key ) { to = tabs[ tabs.length - 1 ]; }
				if ( to ) { e.preventDefault(); show( to, true ); }
			} );
		} );
		window.addEventListener( 'hashchange', function () { var t = byKey( location.hash.slice( 1 ) ); if ( t ) { show( t, false, true ); } } );
	} );

	/* Table key (qualification colours) in Arabic. */
	var promAr = { 'Champions League': 'دوري أبطال أوروبا', 'Champions League Qualification': 'تصفيات دوري الأبطال', 'Europa League': 'الدوري الأوروبي', 'Europa League Qualification': 'تصفيات الدوري الأوروبي', 'Conference League': 'دوري المؤتمر الأوروبي', 'Conference League Qualification': 'تصفيات دوري المؤتمر', 'Relegation': 'الهبوط', 'Relegation Playoff': 'ملحق الهبوط', 'Relegation Play-off': 'ملحق الهبوط', 'Promotion': 'الصعود', 'Promotion Playoff': 'ملحق الصعود', 'Promotion Play-off': 'ملحق الصعود', 'Playoffs': 'الأدوار الإقصائية', 'Play-offs': 'الأدوار الإقصائية', 'Next Round': 'الدور التالي', 'AFC Champions League': 'دوري أبطال آسيا', 'AFC Champions League Elite': 'دوري أبطال آسيا للنخبة', 'AFC Champions League Two': 'دوري أبطال آسيا 2', 'CAF Champions League': 'دوري أبطال إفريقيا', 'CAF Confederation Cup': 'كأس الكونفدرالية الإفريقية' };
	var promFix = function () {
		$$( '.ka-ps-table .prostandingsPromsRow' ).forEach( function ( row ) {
			var n = row.lastChild;
			if ( n && 3 === n.nodeType ) {
				var t = n.nodeValue.trim();
				var ar = promAr[ t ] || ( psNames && psNames[ t ] );
				if ( ar ) { n.nodeValue = ar; }
			}
		} );
		/* Qualification colour of each position, shown as a thin bar on the league tables page. */
		$$( '.ka-sh .prostandingsPos:not(.ka-pos-on)' ).forEach( function ( p ) {
			var m = ( p.getAttribute( 'style' ) || '' ).match( /background:\s*(#[0-9a-f]{3,8})/i );
			if ( m ) { p.classList.add( 'ka-pos-on' ); p.style.setProperty( '--ka-pos', m[1] ); }
		} );
	};
	if ( $$( '.ka-ps-table' ).length && window.MutationObserver ) {
		var promTimer;
		new MutationObserver( function () { clearTimeout( promTimer ); promTimer = setTimeout( promFix, 150 ); } ).observe( document.body, { childList: true, subtree: true } );
		promFix();
	}

	/* Ads further down the page (in-article, in-feed): load the ad code only when the reader scrolls near it. */
	var lazyAds = $$( '.ka-ad__box[data-ka-lazy]' );
	var fillAd = function ( box ) {
		var tpl = box.querySelector( 'template' );
		box.removeAttribute( 'data-ka-lazy' );
		if ( ! tpl ) { return; }
		var frag = tpl.content.cloneNode( true );
		$$( 'script', frag ).forEach( function ( old ) {
			var s = document.createElement( 'script' );
			Array.prototype.forEach.call( old.attributes, function ( a ) { s.setAttribute( a.name, a.value ); } );
			s.text = old.textContent;
			old.replaceWith( s );
		} );
		tpl.replaceWith( frag );
	};
	if ( lazyAds.length ) {
		if ( 'IntersectionObserver' in window ) {
			var adIo = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( e ) {
					if ( e.isIntersecting ) { adIo.unobserve( e.target ); fillAd( e.target ); }
				} );
			}, { rootMargin: '600px 0px' } );
			lazyAds.forEach( function ( b ) { adIo.observe( b ); } );
		} else {
			lazyAds.forEach( fillAd );
		}
	}

	/* Reading extras (Customizer → Reading extras): back-to-top button and reading progress bar. */
	var toTop = document.querySelector( '.ka-totop' );
	var bar = document.querySelector( '.ka-progress span' );
	var article = bar && document.querySelector( '.ka-article .wp-block-post-content' );
	if ( toTop ) {
		toTop.hidden = false;
		toTop.addEventListener( 'click', function () {
			var calm = window.matchMedia && matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			window.scrollTo( { top: 0, behavior: calm ? 'auto' : 'smooth' } );
		} );
	}
	if ( toTop || article ) {
		var ticking = false;
		var onScroll = function () {
			ticking = false;
			if ( toTop ) { toTop.classList.toggle( 'is-on', window.scrollY > 600 ); }
			if ( article ) {
				var r = article.getBoundingClientRect();
				var done = ( window.innerHeight - r.top ) / ( r.height || 1 );
				bar.style.transform = 'scaleX(' + Math.max( 0, Math.min( 1, done ) ) + ')';
			}
		};
		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) { ticking = true; window.requestAnimationFrame( onScroll ); }
		}, { passive: true } );
		onScroll();
	}

	/* Dark mode moon button: sits next to the header search, remembers the reader's choice. */
	var darkBtn = document.querySelector( '.ka-dark-btn' );
	if ( darkBtn ) {
		var spots = $$( '.ka-site-header .wp-block-search' );
		spots.forEach( function ( search, i ) {
			var btn = i ? darkBtn.cloneNode( true ) : darkBtn;
			search.parentNode.insertBefore( btn, search.nextSibling );
		} );
		if ( ! spots.length ) { darkBtn.classList.add( 'ka-dark-btn--float' ); }
		var root = document.documentElement;
		var sync = function () {
			$$( '.ka-dark-btn' ).forEach( function ( b ) { b.setAttribute( 'aria-pressed', root.classList.contains( 'ka-dark' ) ? 'true' : 'false' ); } );
		};
		$$( '.ka-dark-btn' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var on = root.classList.toggle( 'ka-dark' );
				store.set( 'ka-dark', on ? 1 : 0 );
				sync();
			} );
		} );
		sync();
	}

	var html = document.documentElement;

	/* Header shrinks after scrolling (Customizer → Header → Shrink when scrolling). */
	var shrinkTick = false;
	window.addEventListener( 'scroll', function () {
		if ( html.getAttribute( 'data-ka-hshrink' ) !== 'on' || shrinkTick ) { return; }
		shrinkTick = true;
		window.requestAnimationFrame( function () {
			shrinkTick = false;
			html.classList.toggle( 'ka-scrolled', window.scrollY > 80 );
		} );
	}, { passive: true } );

	/* Transparent header (Page settings): room for the header when no photo is under it, and its background back after scrolling. */
	if ( document.body && document.body.classList.contains( 'ka-th' ) ) {
		var thBody = document.body;
		var thHead = document.querySelector( '.ka-site-header' );
		var thSize = function () {
			if ( thHead ) { thBody.style.setProperty( '--ka-th-h', thHead.offsetHeight + 'px' ); }
		};
		thSize();
		window.addEventListener( 'resize', thSize, { passive: true } );
		window.addEventListener( 'load', thSize );
		if ( thBody.classList.contains( 'ka-th-sticky' ) ) {
			var thTick = false;
			var thSolid = function () {
				thTick = false;
				thBody.classList.toggle( 'ka-th-solid', window.scrollY > 10 );
			};
			thSolid();
			window.addEventListener( 'scroll', function () {
				if ( thTick ) { return; }
				thTick = true;
				window.requestAnimationFrame( thSolid );
			}, { passive: true } );
		}
	}

	/* Arabic-Indic numbers (Customizer → Fonts & text → Numbers), also in live scores as they load. */
	var digits = '٠١٢٣٤٥٦٧٨٩';
	var skipTags = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, INPUT: 1, CODE: 1, PRE: 1, NOSCRIPT: 1 };
	var numsPending = false;
	var numsRun = function () {
		numsPending = false;
		if ( html.getAttribute( 'data-ka-nums' ) !== 'arabic' || ! document.body ) { return; }
		var walker = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT, {
			acceptNode: function ( n ) {
				var p = n.parentNode;
				if ( ! /[0-9]/.test( n.nodeValue ) || ! p || skipTags[ p.nodeName ] || ( p.closest && p.closest( '.ka-no-digits, [contenteditable]' ) ) ) { return NodeFilter.FILTER_REJECT; }
				return NodeFilter.FILTER_ACCEPT;
			}
		} );
		var list = [];
		while ( walker.nextNode() ) { list.push( walker.currentNode ); }
		list.forEach( function ( n ) { n.nodeValue = n.nodeValue.replace( /[0-9]/g, function ( d ) { return digits.charAt( +d ); } ); } );
	};
	var numsSoon = function () { if ( ! numsPending ) { numsPending = true; setTimeout( numsRun, 150 ); } };
	if ( window.MutationObserver ) {
		new MutationObserver( function () { if ( html.getAttribute( 'data-ka-nums' ) === 'arabic' ) { numsSoon(); } } ).observe( document.body, { childList: true, subtree: true, characterData: true } );
		new MutationObserver( numsSoon ).observe( html, { attributes: true, attributeFilter: [ 'data-ka-nums' ] } );
	}
	numsSoon();

	/* "Load more" button instead of page numbers (Customizer → News & category pages). */
	var moreLabel = 'المزيد من الأخبار';
	$$( '.wp-block-query-pagination' ).forEach( function ( pager ) {
		var next = pager.querySelector( '.wp-block-query-pagination-next' );
		var list = pager.parentNode && pager.parentNode.querySelector( '.wp-block-post-template' );
		if ( ! next || ! list ) { return; }
		pager.classList.add( 'ka-has-more' );
		var wrap = document.createElement( 'div' );
		wrap.className = 'ka-load-more';
		wrap.innerHTML = '<button type="button" class="ka-btn ka-btn--brand"></button>';
		pager.parentNode.insertBefore( wrap, pager.nextSibling );
		var btn = wrap.firstChild, url = next.href;
		btn.textContent = moreLabel;
		var syncMore = function () { wrap.hidden = html.getAttribute( 'data-ka-pager' ) !== 'more' || ! url; };
		syncMore();
		if ( window.MutationObserver ) { new MutationObserver( syncMore ).observe( html, { attributes: true, attributeFilter: [ 'data-ka-pager' ] } ); }
		btn.addEventListener( 'click', function () {
			if ( ! url ) { return; }
			btn.disabled = true;
			btn.textContent = '…';
			fetch( url, { credentials: 'same-origin' } ).then( function ( r ) { return r.text(); } ).then( function ( text ) {
				var doc = new DOMParser().parseFromString( text, 'text/html' );
				var more = doc.querySelector( '.wp-block-post-template' );
				if ( more ) { Array.prototype.slice.call( more.children ).forEach( function ( li ) { list.appendChild( document.importNode( li, true ) ); } ); }
				var n = doc.querySelector( '.wp-block-query-pagination-next' );
				url = n ? n.href : '';
				btn.disabled = false;
				btn.textContent = moreLabel;
				syncMore();
			} ).catch( function () { window.location.href = url; } );
		} );
	} );

	/* Phone bottom bar: the search item opens the search box of the header that is showing (phones and
	   computers have separate headers; the hidden one must not be used, or an empty search is sent).
	   With no visible search box the link opens the search page. */
	$$( '[data-ka-pb-search]' ).forEach( function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			var box = $$( '.ka-site-header .wp-block-search' ).filter( function ( s ) { return s.offsetParent !== null; } )[0];
			var field = box && box.querySelector( '.wp-block-search__input' );
			if ( ! field ) { return; }
			e.preventDefault();
			/* The Customizer preview opens every clicked link itself (even cancelled ones): keep the click here. */
			e.stopPropagation();
			window.scrollTo( 0, 0 );
			var hidden = 'wp-block-search__searchfield-hidden';
			var toggle = box.querySelector( '.wp-block-search__button' );
			/* A closed "button only" search box: its own button opens it (it does not send the search while closed). */
			if ( box.classList.contains( hidden ) && toggle ) { toggle.click(); }
			setTimeout( function () {
				if ( box.classList.contains( hidden ) ) {
					box.classList.remove( hidden );
					if ( toggle ) { toggle.setAttribute( 'aria-expanded', 'true' ); }
				}
				field.focus();
			}, 80 );
		} );
	} );

	/* Phone menu (Customizer → Phone menu): tap the dark area beside a side panel to close it; folded sub-menus open with their arrow. */
	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! t || ! t.closest ) { return; }
		if ( 'NAV' === t.tagName && t.classList.contains( 'ka-mmenu' ) ) {
			var x = t.querySelector( '.is-menu-open .wp-block-navigation__responsive-container-close' );
			if ( x ) { x.click(); }
			return;
		}
		var b = t.closest( '.ka-mmenu .is-menu-open .has-child > .wp-block-navigation__submenu-icon' );
		if ( b && 'fold' === document.documentElement.getAttribute( 'data-ka-mmsub' ) ) {
			e.preventDefault();
			e.stopPropagation();
			var li = b.parentNode, open = ! li.classList.contains( 'ka-mm-open' );
			li.classList.toggle( 'ka-mm-open', open );
			b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
	}, true );
} )();
