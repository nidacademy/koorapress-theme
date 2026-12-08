/* Editor sidebar: "Page settings" for pages and news articles (meta keys from page-settings.php). Default = Customizer → Pages / Article page. */
( function ( wp ) {
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel || ! wp.plugins ) {
		return;
	}
	var D = window.KA_PS || {};

	/* Small layout pictures: grey bars for text, a darker block for the sidebar. */
	function pic( kind ) {
		var r = function ( x, y, w, h, c ) { return el( 'rect', { x: x, y: y, width: w, height: h, rx: 1, fill: c || '#c3c4c7' } ); };
		var lines = function ( x, w ) {
			return [ 8, 13, 18, 23, 28 ].map( function ( y ) { return r( x, y, w, 2.5 ); } );
		};
		var kids = [ el( 'rect', { key: 'f', x: 0.5, y: 0.5, width: 47, height: 35, rx: 2, fill: '#fff', stroke: '#a7aaad' } ) ];
		if ( 'default' === kind ) {
			kids.push( el( 'path', { key: 'd', d: 'M24 9v14m-5-5 5 5 5-5', stroke: '#787c82', strokeWidth: 2, fill: 'none', strokeLinecap: 'round' } ) );
		} else if ( 'narrow' === kind ) {
			kids = kids.concat( lines( 16, 16 ) );
		} else if ( 'full' === kind ) {
			kids = kids.concat( lines( 4, 40 ) );
		} else if ( 'left' === kind ) {
			kids.push( r( 4, 6, 12, 24, '#dcdcde' ) );
			kids = kids.concat( lines( 20, 24 ) );
		} else if ( 'right' === kind ) {
			kids.push( r( 32, 6, 12, 24, '#dcdcde' ) );
			kids = kids.concat( lines( 4, 24 ) );
		} else {
			kids = kids.concat( lines( 10, 28 ) );
		}
		return el( 'svg', { viewBox: '0 0 48 36', width: 48, height: 36, 'aria-hidden': true }, kids.map( function ( k, i ) { return k.key ? k : wp.element.cloneElement( k, { key: i } ); } ) );
	}

	var box = { display: 'flex', flexWrap: 'wrap', gap: '6px', marginBottom: '20px' };
	function title( t ) {
		return el( 'p', { style: { fontWeight: 600, margin: '0 0 8px' } }, t );
	}
	function Choice( props ) {
		var opts = [ [ '', 'Default' ] ].concat( props.choices );
		return el( 'div', null,
			title( props.label ),
			el( 'div', { style: box, role: 'radiogroup', 'aria-label': props.label },
				opts.map( function ( o ) {
					var on = ( props.value || '' ) === o[ 0 ];
					return el( wp.components.Button, {
						key: o[ 0 ] || 'default',
						variant: on ? 'primary' : 'secondary',
						size: 'compact',
						role: 'radio',
						'aria-checked': on,
						onClick: function () { props.onChange( o[ 0 ] ); },
						style: { textTransform: 'uppercase', fontSize: '11px', fontWeight: 600 },
					}, o[ 1 ] );
				} )
			)
		);
	}
	function Layout( props ) {
		var opts = [ [ '', 'Default', 'default' ] ].concat( props.choices.map( function ( c ) { return [ c[ 0 ], c[ 1 ], c[ 0 ] ]; } ) );
		return el( 'div', null,
			title( props.label ),
			el( 'div', { style: { display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '6px', marginBottom: '20px' }, role: 'radiogroup', 'aria-label': props.label },
				opts.map( function ( o ) {
					var on = ( props.value || '' ) === o[ 0 ];
					return el( 'button', {
						key: o[ 0 ] || 'default',
						type: 'button',
						role: 'radio',
						'aria-checked': on,
						onClick: function () { props.onChange( o[ 0 ] ); },
						style: { display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '4px', padding: '8px 0 6px', cursor: 'pointer', borderRadius: '2px', border: '1px solid ' + ( on ? 'var(--wp-admin-theme-color, #3858e9)' : '#dcdcde' ), background: on ? 'var(--wp-admin-theme-color, #3858e9)' : '#fff', color: on ? '#fff' : '#1e1e1e' },
					}, pic( 'side' === o[ 2 ] ? 'normal' : o[ 2 ] ), el( 'span', { style: { fontSize: '9.5px', fontWeight: 600, textTransform: 'uppercase', lineHeight: 1.2, textAlign: 'center', whiteSpace: 'nowrap' } }, o[ 1 ] ) );
				} )
			)
		);
	}

	function PageSettings() {
		var data = wp.data.useSelect( function ( select ) {
			var ed = select( 'core/editor' );
			return { type: ed.getCurrentPostType(), meta: ed.getEditedPostAttribute( 'meta' ) || {}, template: ed.getEditedPostAttribute( 'template' ) || '' };
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		var C = ( D.choices || {} )[ data.type ];
		if ( ! C ) {
			return null;
		}
		var set = function ( key ) {
			return function ( v ) {
				var m = {};
				m[ key ] = v;
				edit( { meta: m } );
			};
		};
		var pairs = function ( key ) {
			return Object.keys( C[ key ] ).map( function ( k ) { return [ k, C[ key ][ k ] ]; } );
		};
		/* Pages on their own template (home, matches, tables) keep their layout. */
		var wide = 'page' === data.type && data.template && 'default' !== data.template;
		var m = data.meta;
		var kids = [
			el( Choice, { key: 'th', label: 'Transparent Header', value: m._ka_ps_th, choices: pairs( '_ka_ps_th' ), onChange: set( '_ka_ps_th' ) } ),
		];
		if ( ! wide ) {
			kids.push(
				el( Choice, { key: 'title', label: 'post' === data.type ? 'Article Title' : 'Page Title', value: m._ka_ps_title, choices: pairs( '_ka_ps_title' ), onChange: set( '_ka_ps_title' ) } ),
				el( Layout, { key: 'layout', label: 'post' === data.type ? 'Article Layout' : 'Page Layout', value: m._ka_ps_layout, choices: pairs( '_ka_ps_layout' ), onChange: set( '_ka_ps_layout' ) } ),
				el( Choice, { key: 'style', label: 'Content Style', value: m._ka_ps_style, choices: pairs( '_ka_ps_style' ), onChange: set( '_ka_ps_style' ) } )
			);
		}
		kids.push( el( Choice, { key: 'space', label: 'Content Vertical Spacing', value: m._ka_ps_space, choices: pairs( '_ka_ps_space' ), onChange: set( '_ka_ps_space' ) } ) );
		if ( ! wide ) {
			kids.push( el( Choice, { key: 'img', label: 'Show Featured Image', value: m._ka_ps_img, choices: pairs( '_ka_ps_img' ), onChange: set( '_ka_ps_img' ) } ) );
		} else {
			kids.push( el( 'p', { key: 'note', style: { color: '#757575', margin: '0 0 16px' } }, 'This page uses its own template, so title, layout, content style and featured image follow that template.' ) );
		}
		kids.push(
			el( wp.components.TextControl, { key: 'class', label: 'Additional CSS class(es)', value: m._ka_ps_class || '', help: 'Added to the body of this page. Separate multiple classes with a space.', onChange: set( '_ka_ps_class' ), __nextHasNoMarginBottom: true } ),
			el( 'div', { key: 'sw', style: { marginTop: '16px' } },
				el( wp.components.ToggleControl, { label: 'Disable Header', checked: !! m._ka_ps_nohead, onChange: function ( v ) { set( '_ka_ps_nohead' )( !! v ); }, __nextHasNoMarginBottom: true } ),
				el( wp.components.ToggleControl, { label: 'Disable Footer', checked: !! m._ka_ps_nofoot, onChange: function ( v ) { set( '_ka_ps_nofoot' )( !! v ); }, __nextHasNoMarginBottom: true } )
			),
			el( 'p', { key: 'help', style: { color: '#757575', margin: '16px 0 0' } }, 'Default = ', el( 'a', { href: D.customize ? D.customize[ data.type ] : '#', target: '_blank', rel: 'noopener' }, 'post' === data.type ? 'Customizer → Article page' : 'Customizer → Pages' ), '.' )
		);
		return el.apply( null, [ Panel, { name: 'ka-page-settings', title: 'Page settings', icon: 'admin-page', className: 'ka-ps-panel' } ].concat( kids ) );
	}

	wp.plugins.registerPlugin( 'ka-page-settings', { render: PageSettings } );
} )( window.wp );
