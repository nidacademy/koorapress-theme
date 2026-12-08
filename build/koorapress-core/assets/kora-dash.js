/* KooraPress: Overview, Leagues and Teams. Every change saves straight away. */
( function () {
	'use strict';
	var D = window.KA_DASH;
	var app = document.getElementById( 'kd-app' );
	if ( ! D || ! app ) { return; }
	var tab = app.closest( '.kd' ).getAttribute( 'data-tab' );
	var leagues = D.leagues || [];
	var teams = D.teams || [];
	var seenById = {};
	( D.seen || [] ).forEach( function ( s ) { seenById[ s.id ] = s.name; } );

	/* ---------- helpers ---------- */
	var esc = function ( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ]; } );
	};
	var el = function ( html ) { var t = document.createElement( 'template' ); t.innerHTML = html.trim(); return t.content.firstElementChild; };
	var crestUrl = function ( id ) { return 'https://livescores.pro/logo/a/' + id + '/75.png'; };
	var api = function ( path, method, body ) {
		return fetch( D.rest + path, {
			method: method || 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': D.nonce },
			body: body ? JSON.stringify( body ) : undefined
		} ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( d ) {
				if ( ! r.ok ) { throw new Error( ( d && d.message ) || 'Could not save. Please try again.' ); }
				return d;
			} );
		} );
	};
	var toastTimer;
	var toast = function ( msg, bad ) {
		var t = document.getElementById( 'kd-toast' );
		t.textContent = msg;
		t.classList.toggle( 'is-bad', !! bad );
		t.hidden = false;
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () { t.hidden = true; }, bad ? 6000 : 2600 );
	};
	var leagueTitle = function ( id ) { var l = leagues.filter( function ( x ) { return x.id === id; } )[0]; return l ? l.title : ''; };
	var sw = function ( on, label, data ) {
		return '<label class="kd-switch" title="' + esc( label ) + '"><input type="checkbox" ' + data + ( on ? ' checked' : '' ) + '><span aria-hidden="true"></span><span class="screen-reader-text">' + esc( label ) + '</span></label>';
	};

	/* ---------- overview ---------- */
	function overview() {
		var linked = leagues.filter( function ( l ) { return l.league; } );
		var waiting = leagues.filter( function ( l ) { return ! l.league; } );
		var withCrest = teams.filter( function ( t ) { return t.crest; } );
		var noName = teams.filter( function ( t ) { return ! t.en; } );
		var card = function ( num, label, sub, href ) {
			return '<a class="kd-stat" href="' + esc( href ) + '"><strong>' + num + '</strong><span>' + esc( label ) + '</span>' + ( sub ? '<small>' + esc( sub ) + '</small>' : '' ) + '</a>';
		};
		var base = 'admin.php?page=koorapress&tab=';
		var html = '<div class="kd-stats">' +
			card( leagues.length, 'Leagues', linked.length + ' linked · ' + waiting.length + ' waiting', base + 'leagues' ) +
			card( leagues.filter( function ( l ) { return l.menu; } ).length, 'Leagues in the menu', 'قائمة الدوريات dropdown', base + 'leagues' ) +
			card( leagues.filter( function ( l ) { return l.tables; } ).length, 'Leagues on the tables page', 'جدول الترتيب', base + 'leagues' ) +
			card( teams.length, 'Teams', withCrest.length + ' with a crest', base + 'teams' ) +
			card( ( D.available || [] ).length, 'Leagues ready to add', 'From the scores widget', base + 'leagues#available' ) +
			card( Object.keys( D.crests || {} ).length, 'Crests learned', 'From league tables', base + 'teams' ) +
			'</div>';

		var todo = [];
		waiting.forEach( function ( l ) { todo.push( { text: '<b dir="auto">' + esc( l.title ) + '</b> has no league link yet, so its page shows no matches or table.', act: 'Link league', kind: 'league', id: l.id } ); } );
		noName.forEach( function ( t ) { todo.push( { text: '<b dir="auto">' + esc( t.title ) + '</b> has no English name, so it has no crest and its page can’t pick out its matches.', act: 'Add name', kind: 'team', id: t.id } ); } );
		teams.filter( function ( t ) { return t.en && ! t.crest; } ).forEach( function ( t ) { todo.push( { text: '<b dir="auto">' + esc( t.title ) + '</b> has no crest yet. It appears once its league table has been seen.', act: 'Edit', kind: 'team', id: t.id } ); } );

		html += '<div class="kd-grid">';
		html += '<section class="kd-card"><h2><span class="kd-tile dashicons dashicons-flag" aria-hidden="true"></span>Needs attention <span class="kd-count">' + todo.length + '</span></h2>';
		if ( todo.length ) {
			html += '<ul class="kd-todo">' + todo.map( function ( x ) {
				return '<li><span>' + x.text + '</span><button type="button" class="button" data-open="' + x.kind + '" data-id="' + x.id + '">' + esc( x.act ) + '</button></li>';
			} ).join( '' ) + '</ul>';
			if ( waiting.length ) { html += '<p class="kd-note">A league can only be linked once the widget has shown it, which happens while it has matches yesterday, today or tomorrow.</p>'; }
		} else {
			html += '<p class="kd-empty">Everything is linked. Nice.</p>';
		}
		html += '</section>';
		html += '<section class="kd-card"><h2><span class="kd-tile dashicons dashicons-admin-tools" aria-hidden="true"></span>Quick actions</h2><div class="kd-actions">' +
			'<button type="button" class="button button-primary" data-open="league">Add league</button>' +
			'<button type="button" class="button" data-open="team">Add team</button>' +
			'<a class="button" href="' + esc( D.links.tables ) + '" target="_blank">View جدول الترتيب</a>' +
			'<a class="button" href="' + esc( D.links.list ) + '" target="_blank">View قائمة الدوريات</a>' +
			'<a class="button" href="' + esc( D.links.names ) + '">Arabic names</a>' +
			'</div><p class="kd-note">Changes save straight away. The header menu, جدول الترتيب and قائمة الدوريات update on their own.</p></section>';
		html += '</div>';
		app.innerHTML = html;
	}

	/* ---------- lists ---------- */
	function leagueRow( l ) {
		var status = l.league
			? '<span class="kd-badge is-ok" title="' + esc( l.leagueName ) + '">' + ( l.auto ? 'Linked automatically' : 'Linked' ) + '</span><small class="kd-sub" dir="ltr">' + esc( l.leagueName ) + '</small>'
			: '<span class="kd-badge is-wait">Waiting for its league</span>';
		var off = l.live ? '' : ' disabled';
		return '<li class="kd-row' + ( l.live ? '' : ' is-off' ) + '" data-id="' + l.id + '" draggable="true">' +
			'<span class="kd-handle" title="Drag to reorder" aria-hidden="true"></span>' +
			leagueIcon( l ) +
			'<span class="kd-main"><a class="kd-name" dir="auto" href="' + esc( l.url ) + '" target="_blank">' + esc( l.title ) + '</a><small class="kd-sub" dir="auto">' + esc( l.country || '—' ) + ( l.live ? '' : ' · <b>Off the site</b>' ) + '</small></span>' +
			'<span class="kd-col kd-col--status">' + status + '</span>' +
			'<span class="kd-col kd-col--sw">' + sw( l.live, 'Show on the site', 'data-key="live" data-id="' + l.id + '"' ) + '</span>' +
			'<span class="kd-col kd-col--sw">' + sw( l.menu, 'Show in the menu', 'data-key="menu" data-id="' + l.id + '"' + off ) + '</span>' +
			'<span class="kd-col kd-col--sw">' + sw( l.tables, 'Show on جدول الترتيب', 'data-key="tables" data-id="' + l.id + '"' + off ) + '</span>' +
			'<span class="kd-col kd-col--act"><button type="button" class="button button-small" data-open="league" data-id="' + l.id + '">Edit</button><button type="button" class="kd-del" data-del="' + l.id + '" aria-label="Delete ' + esc( l.title ) + '" title="Move to Trash">✕</button></span>' +
			'</li>';
	}
	function teamRow( t ) {
		var crest = t.crest ? '<img src="' + crestUrl( t.crest ) + '" alt="" width="28" height="28" loading="lazy">' : '<span class="kd-nocrest" title="No crest yet"></span>';
		return '<li class="kd-row" data-id="' + t.id + '" draggable="true">' +
			'<span class="kd-handle" title="Drag to reorder" aria-hidden="true"></span>' +
			'<span class="kd-icon kd-icon--crest">' + crest + '</span>' +
			'<span class="kd-main"><a class="kd-name" dir="auto" href="' + esc( t.url ) + '" target="_blank">' + esc( t.title ) + '</a><small class="kd-sub" dir="ltr">' + esc( t.en || 'No English name' ) + '</small></span>' +
			'<span class="kd-col kd-col--status"><span dir="auto">' + esc( leagueTitle( t.competition ) || '—' ) + '</span></span>' +
			'<span class="kd-col kd-col--sw">' + sw( t.menu, 'Show in the menu', 'data-key="menu" data-id="' + t.id + '"' ) + '</span>' +
			'<span class="kd-col kd-col--act"><button type="button" class="button button-small" data-open="team" data-id="' + t.id + '">Edit</button><button type="button" class="kd-del" data-del="' + t.id + '" aria-label="Delete ' + esc( t.title ) + '" title="Move to Trash">✕</button></span>' +
			'</li>';
	}
	function list( kind ) {
		var isL = 'league' === kind;
		var items = isL ? leagues : teams;
		var head = isL
			? '<span></span><span></span><span>League</span><span class="kd-col kd-col--status">Scores &amp; tables</span><span class="kd-col kd-col--sw">On site</span><span class="kd-col kd-col--sw">Menu</span><span class="kd-col kd-col--sw">Tables page</span><span></span>'
			: '<span></span><span></span><span>Team</span><span class="kd-col kd-col--status">League</span><span class="kd-col kd-col--sw">Menu</span><span></span>';
		app.innerHTML = '<div class="kd-bar"><input type="search" class="kd-search" placeholder="Search ' + ( isL ? 'leagues' : 'teams' ) + '…" aria-label="Search"><span class="kd-hint">Drag rows to change the order on the site.</span><button type="button" class="button button-primary" data-open="' + kind + '">Add ' + kind + '</button></div>' +
			'<div class="kd-card kd-card--list"><div class="kd-row kd-row--head kd-list--' + kind + '">' + head + '</div><ul class="kd-list kd-list--' + kind + '">' +
			( items.length ? items.map( isL ? leagueRow : teamRow ).join( '' ) : '<li class="kd-empty">No ' + kind + 's yet. Add the first one.</li>' ) + '</ul></div>';
		if ( isL ) { app.insertAdjacentHTML( 'beforeend', availableHtml() ); bindAvailable(); }
		var ul = app.querySelector( '.kd-list' );
		dragSort( ul, kind );
		app.querySelector( '.kd-search' ).addEventListener( 'input', function ( e ) {
			var q = e.target.value.trim().toLowerCase();
			ul.classList.toggle( 'is-filtered', !! q );
			Array.prototype.forEach.call( ul.children, function ( li ) { li.hidden = !! q && li.textContent.toLowerCase().indexOf( q ) < 0; } );
		} );
	}

	/* ---------- leagues the widget has shown, ready to add ---------- */
	var available = D.available || [];
	function availableHtml() {
		var rows = available.map( function ( a ) {
			var name = a.title || a.en;
			return '<li class="kd-row kd-row--avail" data-league="' + a.league + '">' +
				leagueIcon( a ) +
				'<span class="kd-main"><span class="kd-name" dir="auto">' + esc( name ) + ( a.title ? '' : ' <span class="kd-badge is-muted">No Arabic name yet</span>' ) + '</span>' +
				'<small class="kd-sub" dir="ltr">' + esc( a.countryEn + ' | ' + a.en ) + ' · #' + a.league + '</small></span>' +
				'<span class="kd-col kd-col--add"><button type="button" class="button" data-add="' + a.league + '">Add to site</button></span></li>';
		} ).join( '' );
		return '<section class="kd-avail" id="available"><div class="kd-bar"><h2>Available from the scores widget <span class="kd-count">' + available.length + '</span></h2>' +
			'<button type="button" class="button kd-scan">Look for new leagues</button>' +
			( available.length ? '<input type="search" class="kd-search kd-search--avail" placeholder="Search by league or country…" aria-label="Search available leagues">' : '' ) + '</div>' +
			'<p class="kd-note">Every league the free widget has shown so far, already linked to its matches and table. Click <b>Add to site</b> to give it a page and list it on قائمة الدوريات, then switch on Menu or Tables page if you want it there too. ' +
			'New leagues appear here when the widget shows them, which happens while a league has matches yesterday, today or tomorrow and you browse مباريات اليوم logged in.</p>' +
			'<div class="kd-card kd-card--list"><ul class="kd-list kd-list--avail">' + ( rows || '<li class="kd-empty">Nothing new right now. Every league the widget has shown is already on your site.</li>' ) + '</ul></div></section>';
	}
	function bindAvailable() {
		var box = app.querySelector( '.kd-avail' );
		var q = box.querySelector( '.kd-search--avail' );
		if ( q ) {
			q.addEventListener( 'input', function () {
				var v = q.value.trim().toLowerCase();
				box.querySelectorAll( '.kd-row--avail' ).forEach( function ( li ) { li.hidden = !! v && li.textContent.toLowerCase().indexOf( v ) < 0; } );
			} );
		}
		box.querySelector( '.kd-scan' ).addEventListener( 'click', function () { scan( this ); } );
		box.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-add]' );
			if ( ! b ) { return; }
			var lid = +b.getAttribute( 'data-add' );
			b.disabled = true;
			b.textContent = 'Adding…';
			api( 'activate', 'POST', { league: lid } ).then( function ( row ) {
				leagues.push( row );
				available = available.filter( function ( a ) { return a.league !== lid; } );
				toast( 'Added ' + row.title + ' to the site.' );
				var y = window.scrollY;
				render();
				window.scrollTo( 0, y );
				var added = app.querySelector( '.kd-list--league .kd-row[data-id="' + row.id + '"]' );
				if ( added ) { added.classList.add( 'is-new' ); }
			} ).catch( function ( err ) { b.disabled = false; b.textContent = 'Add to site'; toast( err.message, true ); } );
		} );
	}

	/* Read yesterday's, today's and tomorrow's lists in hidden frames, then refresh. */
	function scan( btn ) {
		if ( ! D.links.today ) { toast( 'The مباريات اليوم page is missing.', true ); return; }
		var before = available.length;
		var waiting = leagues.filter( function ( l ) { return ! l.league; } ).length;
		btn.disabled = true;
		var frames = [ 'yesterday', 'today', 'tomorrow' ].map( function ( day ) {
			var u = new URL( D.links.today );
			u.searchParams.set( 'ka_day', day );
			u.searchParams.set( 'ka_scan', String( Date.now() ) );
			var f = document.createElement( 'iframe' );
			f.src = u.toString();
			f.className = 'kd-scan-frame';
			f.setAttribute( 'aria-hidden', 'true' );
			f.tabIndex = -1;
			document.body.appendChild( f );
			return f;
		} );
		var left = 25;
		btn.textContent = 'Looking… ' + left + 's';
		var tick = setInterval( function () {
			left--;
			btn.textContent = 'Looking… ' + left + 's';
			if ( left > 0 ) { return; }
			clearInterval( tick );
			frames.forEach( function ( f ) { f.remove(); } );
			fetch( D.rest + 'state', { credentials: 'same-origin', headers: { 'X-WP-Nonce': D.nonce } } ).then( function ( r ) { return r.json(); } ).then( function ( d ) {
				leagues = d.leagues || leagues;
				available = d.available || available;
				var found = available.length - before;
				var linked = waiting - leagues.filter( function ( l ) { return ! l.league; } ).length;
				var y = window.scrollY;
				render();
				window.scrollTo( 0, y );
				toast( ( found > 0 ? found + ' new league' + ( found > 1 ? 's' : '' ) + ' found' : 'No new leagues right now' ) + ( linked > 0 ? ', ' + linked + ' waiting league' + ( linked > 1 ? 's' : '' ) + ' linked.' : '.' ) );
			} ).catch( function () { toast( 'Could not refresh. Reload the page.', true ); btn.disabled = false; btn.textContent = 'Look for new leagues'; } );
		}, 1000 );
	}

	/* ---------- drag to reorder ---------- */
	function dragSort( ul, kind ) {
		var dragging = null;
		ul.addEventListener( 'dragstart', function ( e ) {
			if ( ul.classList.contains( 'is-filtered' ) ) { e.preventDefault(); return; }
			dragging = e.target.closest( '.kd-row' );
			if ( ! dragging ) { return; }
			dragging.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', dragging.getAttribute( 'data-id' ) );
		} );
		ul.addEventListener( 'dragover', function ( e ) {
			if ( ! dragging ) { return; }
			e.preventDefault();
			var over = e.target.closest( '.kd-row' );
			if ( ! over || over === dragging ) { return; }
			var r = over.getBoundingClientRect();
			ul.insertBefore( dragging, e.clientY > r.top + r.height / 2 ? over.nextSibling : over );
		} );
		/* One save after the moves stop; a new save waits for the previous one, so the last order wins. */
		var timer, busy = null;
		var send = function () {
			var ids = Array.prototype.map.call( ul.querySelectorAll( '.kd-row' ), function ( li ) { return +li.getAttribute( 'data-id' ); } );
			var src = 'league' === kind ? leagues : teams;
			var sorted = ids.map( function ( id ) { return src.filter( function ( x ) { return x.id === id; } )[0]; } ).filter( Boolean );
			if ( 'league' === kind ) { leagues = sorted; } else { teams = sorted; }
			busy = ( busy || Promise.resolve() ).then( function () { return api( 'order', 'POST', { type: kind, ids: ids } ); } )
				.then( function () { toast( 'Order saved.' ); } )
				.catch( function ( err ) { toast( err.message, true ); } );
		};
		var save = function () { clearTimeout( timer ); timer = setTimeout( send, 500 ); };
		ul.addEventListener( 'dragend', function () {
			if ( ! dragging ) { return; }
			dragging.classList.remove( 'is-dragging' );
			dragging = null;
			save();
		} );
		/* Keyboard: Alt + ↑ / ↓ while a row's Edit button has focus moves the row. */
		ul.addEventListener( 'keydown', function ( e ) {
			if ( ! e.altKey || ( 'ArrowUp' !== e.key && 'ArrowDown' !== e.key ) || ul.classList.contains( 'is-filtered' ) ) { return; }
			var row = e.target.closest( '.kd-row' );
			var sib = row && ( 'ArrowUp' === e.key ? row.previousElementSibling : row.nextElementSibling );
			if ( ! sib ) { return; }
			e.preventDefault();
			ul.insertBefore( row, 'ArrowUp' === e.key ? sib : sib.nextSibling );
			e.target.focus();
			save();
		} );
	}

	/* ---------- add / edit dialog ---------- */
	var dlg = el( '<dialog class="kd-dialog"><form method="dialog" class="kd-form"></form></dialog>' );
	document.body.appendChild( dlg );

	var icons = [ '⚽', '🏆', '⭐', '🌍', '🇸🇦', '🇪🇬', '🇲🇦', '🇩🇿', '🇹🇳', '🇦🇪', '🇶🇦', '🏴󠁧󠁢󠁥󠁮󠁧󠁿', '🇪🇸', '🇮🇹', '🇩🇪', '🇫🇷' ];

	function field( label, input, help ) {
		return '<label class="kd-field"><span class="kd-label">' + label + '</span>' + input + ( help ? '<small class="kd-help">' + help + '</small>' : '' ) + '</label>';
	}
	function check( name, on, label ) {
		return '<label class="kd-check"><input type="checkbox" name="' + name + '"' + ( on ? ' checked' : '' ) + '> ' + label + '</label>';
	}

	/* Uploaded logo, else the widget's country flag, else the emoji. */
	function leagueIcon( l ) {
		if ( l.logo ) { return '<span class="kd-icon kd-icon--logo" aria-hidden="true"><img src="' + esc( l.logo ) + '" alt=""></span>'; }
		if ( l.flag ) { return '<span class="kd-icon kd-icon--flag" aria-hidden="true"><img src="' + esc( l.flag ) + '" alt=""></span>'; }
		return '<span class="kd-icon" aria-hidden="true">' + esc( l.icon || '🏆' ) + '</span>';
	}

	function openForm( kind, id ) {
		var isL = 'league' === kind;
		var item = id ? ( isL ? leagues : teams ).filter( function ( x ) { return x.id === id; } )[0] : null;
		var v = item || ( isL ? { menu: true, tables: true, icon: '🏆' } : { menu: false } );
		var f = dlg.querySelector( 'form' );
		var countries = '<datalist id="kd-countries">' + ( D.countries || [] ).map( function ( c ) { return '<option value="' + esc( c ) + '">'; } ).join( '' ) + '</datalist>';
		var html = '<header class="kd-dialog__head"><h2>' + ( item ? 'Edit ' : 'Add ' ) + kind + '</h2><button type="button" class="kd-x" value="cancel" aria-label="Close">✕</button></header><div class="kd-dialog__body">';
		html += field( 'Name in Arabic', '<input name="title" required dir="auto" value="' + esc( v.title ) + '" placeholder="' + ( isL ? 'الدوري السعودي' : 'الهلال' ) + '">' );
		if ( isL ) {
			html += field( 'Logo', '<div class="kd-llogo"><span class="kd-llogo__preview"></span><input type="hidden" name="logo" value="' + ( v.logoId || 0 ) + '">' +
				'<button type="button" class="button kd-llogo__pick">Upload logo</button> <button type="button" class="button-link kd-llogo__remove">Remove</button></div>',
				'Square PNG or SVG works best. Without a logo the league shows its country flag from the scores widget, then the emoji below.' );
			html += field( 'Emoji (used only when there is no logo or flag)', '<div class="kd-icons"><input name="icon" class="kd-icon-input" maxlength="8" value="' + esc( v.icon ) + '" aria-label="Icon">' + icons.map( function ( i ) { return '<button type="button" class="kd-icon-pick" data-icon="' + i + '">' + i + '</button>'; } ).join( '' ) + '</div>' );
			html += field( 'Country', '<input name="country" list="kd-countries" dir="auto" value="' + esc( v.country ) + '" placeholder="السعودية">' + countries );
			var cur = v.league ? ( seenById[ v.league ] || ( '#' + v.league ) ) + ' (#' + v.league + ')' : '';
			html += field( 'League in the scores widget', '<input name="league" list="kd-seen" dir="ltr" value="' + esc( cur ) + '" placeholder="Start typing, e.g. Saudi Arabia | Pro League">' +
				'<datalist id="kd-seen">' + ( D.seen || [] ).map( function ( s ) { return '<option value="' + esc( s.name + ' (#' + s.id + ')' ) + '">'; } ).join( '' ) + '</datalist>',
				'Gives this league its matches and table. Only leagues the widget has shown are listed (' + ( D.seen || [] ).length + ' so far); a league appears once it has matches yesterday, today or tomorrow. Leave empty to link it later.' );
			html += '<div class="kd-checks">' + check( 'menu', v.menu, 'Show in the menu (قائمة الدوريات)' ) + check( 'tables', v.tables, 'Show on جدول الترتيب' ) + '</div>';
		} else {
			html += field( 'Name in the scores widget (English)', '<div class="kd-en"><span class="kd-en__crest"></span><input name="en" list="kd-teams" dir="ltr" value="' + esc( v.en ) + '" placeholder="Start typing, e.g. Al Hilal"></div>' +
				'<datalist id="kd-teams">' + Object.keys( D.crests || {} ).map( function ( n ) { return '<option value="' + esc( n ) + '">'; } ).join( '' ) + '</datalist>',
				'Must match the widget’s spelling. It gives the team its crest and picks out its matches. Teams listed here already have a crest.' );
			html += field( 'League', '<select name="competition"><option value="">—</option>' + leagues.map( function ( l ) { return '<option value="' + l.id + '"' + ( l.id === v.competition ? ' selected' : '' ) + '>' + esc( l.title ) + '</option>'; } ).join( '' ) + '</select>' );
			html += field( 'Country', '<input name="country" list="kd-countries" dir="auto" value="' + esc( v.country ) + '" placeholder="السعودية">' + countries );
			html += '<div class="kd-checks">' + check( 'menu', v.menu, 'Show in the menu (فرق)' ) + '</div>';
		}
		html += '<p class="kd-error" role="alert" hidden></p></div><footer class="kd-dialog__foot">' +
			( item ? '<a class="kd-more" href="' + esc( item.edit ) + '">More settings</a>' : '<span></span>' ) +
			'<span><button type="button" class="button" value="cancel">Cancel</button> <button type="submit" class="button button-primary">' + ( item ? 'Save' : 'Add ' + kind ) + '</button></span></footer>';
		f.innerHTML = html;

		f.querySelectorAll( '[value="cancel"]' ).forEach( function ( b ) { b.addEventListener( 'click', function () { dlg.close(); } ); } );
		f.querySelectorAll( '.kd-icon-pick' ).forEach( function ( b ) { b.addEventListener( 'click', function () { f.icon.value = b.getAttribute( 'data-icon' ); f.icon.dispatchEvent( new Event( 'input' ) ); f.icon.focus(); } ); } );
		if ( isL ) {
			var logoUrl = v.logo || '';
			var showLogo = function () {
				f.querySelector( '.kd-llogo__preview' ).innerHTML = logoUrl ? '<img src="' + esc( logoUrl ) + '" alt="">' : ( v.flag ? '<img class="is-flag" src="' + esc( v.flag ) + '" alt="">' : esc( f.icon.value || '🏆' ) );
				f.querySelector( '.kd-llogo__remove' ).hidden = ! logoUrl;
				f.querySelector( '.kd-llogo__pick' ).textContent = logoUrl ? 'Change logo' : 'Upload logo';
			};
			var frame;
			f.querySelector( '.kd-llogo__pick' ).addEventListener( 'click', function () {
				if ( ! window.wp || ! wp.media ) { return; }
				if ( ! frame ) {
					frame = wp.media( { title: 'League logo', button: { text: 'Use this logo' }, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						var a = frame.state().get( 'selection' ).first().toJSON();
						f.logo.value = a.id;
						logoUrl = ( a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url );
						showLogo();
					} );
				}
				/* The media window must sit above the open <dialog>. */
				dlg.close();
				frame.once( 'close', function () { if ( ! dlg.open ) { dlg.showModal(); } } );
				frame.open();
			} );
			f.querySelector( '.kd-llogo__remove' ).addEventListener( 'click', function () { f.logo.value = 0; logoUrl = ''; showLogo(); } );
			f.icon.addEventListener( 'input', showLogo );
			showLogo();
		}
		if ( ! isL ) {
			var showCrest = function () {
				var id2 = ( D.crests || {} )[ f.en.value.trim() ];
				f.querySelector( '.kd-en__crest' ).innerHTML = id2 ? '<img src="' + crestUrl( id2 ) + '" alt="" width="28" height="28">' : '<span class="kd-nocrest"></span>';
			};
			f.en.addEventListener( 'input', showCrest );
			showCrest();
		}
		f.onsubmit = function ( e ) {
			e.preventDefault();
			var err = f.querySelector( '.kd-error' );
			err.hidden = true;
			var body = { type: kind, id: item ? item.id : 0, title: f.elements.title.value.trim(), country: f.country.value.trim(), menu: f.menu.checked };
			if ( isL ) {
				body.icon = f.icon.value.trim();
				body.logo = +f.logo.value || 0;
				body.tables = f.tables.checked;
				var raw = f.league.value.trim();
				var m = raw.match( /#(\d+)\)?\s*$/ ) || raw.match( /^(\d+)$/ );
				if ( raw && ! m ) { err.textContent = 'Pick a league from the list (it ends with its number, like #300).'; err.hidden = false; f.league.focus(); return; }
				body.league = m ? +m[1] : 0;
			} else {
				body.en = f.en.value.trim();
				body.competition = +f.competition.value || 0;
			}
			var btn = f.querySelector( '[type="submit"]' );
			btn.disabled = true;
			api( 'item', 'POST', body ).then( function ( row ) {
				var src = isL ? leagues : teams;
				var i = src.map( function ( x ) { return x.id; } ).indexOf( row.id );
				if ( i > -1 ) { src[ i ] = row; } else { src.push( row ); }
				dlg.close();
				toast( ( item ? 'Saved ' : 'Added ' ) + row.title + '.' );
				render();
			} ).catch( function ( e2 ) { err.textContent = e2.message; err.hidden = false; } ).then( function () { btn.disabled = false; } );
		};
		dlg.showModal();
		f.elements.title.focus();
	}

	/* ---------- events ---------- */
	app.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '[data-open]' );
		if ( open ) { openForm( open.getAttribute( 'data-open' ), +open.getAttribute( 'data-id' ) || 0 ); return; }
		var del = e.target.closest( '[data-del]' );
		if ( del ) {
			var id = +del.getAttribute( 'data-del' );
			var isL = 'leagues' === tab;
			var item = ( isL ? leagues : teams ).filter( function ( x ) { return x.id === id; } )[0];
			if ( ! item || ! window.confirm( 'Move “' + item.title + '” to Trash?\n\nIt disappears from the site and the menu. You can restore it from Trash for 30 days.' ) ) { return; }
			api( 'item/' + id, 'DELETE' ).then( function () {
				if ( isL ) { leagues = leagues.filter( function ( x ) { return x.id !== id; } ); } else { teams = teams.filter( function ( x ) { return x.id !== id; } ); }
				toast( 'Moved ' + item.title + ' to Trash.' );
				render();
			} ).catch( function ( err ) { toast( err.message, true ); } );
		}
	} );
	app.addEventListener( 'change', function ( e ) {
		var input = e.target.closest( '.kd-switch input' );
		if ( ! input ) { return; }
		var id = +input.getAttribute( 'data-id' ), key = input.getAttribute( 'data-key' ), on = input.checked;
		var src = 'leagues' === tab ? leagues : teams;
		var item = src.filter( function ( x ) { return x.id === id; } )[0];
		input.disabled = true;
		api( 'toggle', 'POST', { id: id, key: key, value: on } ).then( function () {
			if ( item ) { item[ key ] = on; }
			var where = { menu: [ ' in the menu.', ' from the menu.' ], tables: [ ' on جدول الترتيب.', ' from جدول الترتيب.' ], live: [ ' on the site.', ' from the site. Its settings are kept.' ] }[ key ];
			toast( ( on ? 'Showing ' : 'Hid ' ) + ( item ? item.title : '' ) + where[ on ? 0 : 1 ] );
			if ( 'live' === key ) { var y = window.scrollY; render(); window.scrollTo( 0, y ); }
		} ).catch( function ( err ) { input.checked = ! on; toast( err.message, true ); } ).then( function () { input.disabled = false; } );
	} );

	function render() {
		if ( 'leagues' === tab ) { list( 'league' ); } else if ( 'teams' === tab ) { list( 'team' ); } else { overview(); }
	}
	render();
} )();
