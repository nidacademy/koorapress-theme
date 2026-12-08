( function ( wp ) {
	var el = wp.element.createElement;
	var C = wp.components;
	var BE = wp.blockEditor;
	var SSR = wp.serverSideRender;

	function field( spec, key, props ) {
		var parts = spec.split( ':' );
		var kind = parts[ 0 ];
		var label = parts[ 1 ];
		var val = props.attributes[ key ];
		var set = function ( v ) {
			var o = {};
			o[ key ] = v;
			props.setAttributes( o );
		};
		if ( kind === 'number' ) {
			return el( C.TextControl, { key: key, type: 'number', label: label, value: val, onChange: function ( v ) { set( parseInt( v || 0, 10 ) ); } } );
		}
		if ( kind === 'toggle' ) {
			return el( C.ToggleControl, { key: key, label: label, checked: !! val, onChange: set } );
		}
		if ( kind === 'competition' ) {
			return el( C.SelectControl, { key: key, label: label, value: val, options: window.KA_COMPETITIONS || [], onChange: function ( v ) { set( parseInt( v, 10 ) ); } } );
		}
		if ( kind === 'select' ) {
			var opts = parts.slice( 2 ).join( ':' ).split( ',' ).map( function ( o ) {
				var p = o.split( '=' );
				return { value: p[ 0 ], label: p[ 1 ] };
			} );
			return el( C.SelectControl, { key: key, label: label, value: val, options: opts, onChange: set } );
		}
		return el( C.TextControl, { key: key, label: label, value: val || '', onChange: set } );
	}

	Object.keys( window.KA_BLOCKS || {} ).forEach( function ( name ) {
		var cfg = window.KA_BLOCKS[ name ];
		wp.blocks.registerBlockType( name, {
			title: cfg.title,
			icon: cfg.icon,
			category: 'kora-arabs',
			edit: function ( props ) {
				var fields = Object.keys( cfg.fields || {} ).map( function ( k ) {
					return field( cfg.fields[ k ], k, props );
				} );
				return el(
					'div',
					BE.useBlockProps(),
					fields.length ? el( BE.InspectorControls, null, el( C.PanelBody, { title: 'الإعدادات' }, fields ) ) : null,
					el( SSR, {
						block: name,
						attributes: props.attributes,
						urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {},
						EmptyResponsePlaceholder: function () {
							return el( 'div', { className: 'ka-editor-ph' }, cfg.title + ' — يظهر المحتوى في صفحة الموقع' );
						},
					} )
				);
			},
			save: function () {
				return null;
			},
		} );
	} );
} )( window.wp );
