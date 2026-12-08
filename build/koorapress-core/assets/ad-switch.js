/* Editor sidebar: one "Hide" switch per ad size for the page being edited (meta keys from ad-visibility.php). */
( function ( wp ) {
	var el = wp.element.createElement;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel || ! wp.plugins ) {
		return;
	}
	var SIZES = [
		{ key: '_ka_hide_leaderboard', label: 'Hide the leaderboard (970×250)', on: 'No leaderboard on this page.', off: 'Shows at the top of this page on computers.' },
		{ key: '_ka_hide_ad_rectangle', label: 'Hide the rectangle (300×250)', on: 'No rectangle ad on this page.', off: 'Shows in the sidebar and inside the content.' },
		{ key: '_ka_hide_ad_skyscraper', label: 'Hide the skyscraper (300×600)', on: 'No skyscraper ad on this page.', off: 'Shows in the sidebar on computers.' },
		{ key: '_ka_hide_ad_mobile', label: 'Hide the mobile banner (320×100)', on: 'No mobile banner on this page.', off: 'Replaces the leaderboard on phones.' },
		{ key: '_ka_hide_ad_inarticle', label: 'Hide the in-article ads', on: 'No ads inside this article.', off: 'Added between the paragraphs of long articles.' },
		{ key: '_ka_hide_ad_infeed', label: 'Hide the in-feed ads', on: 'No ads between the sections of this page.', off: 'Added between home page sections and news cards.' },
		{ key: '_ka_hide_ad_leagues', label: 'Hide the ad under the leagues list', on: 'No ad under the leagues list on this page.', off: 'Shows below the competitions list at the top of the home page.' },
	];

	function AdSwitch() {
		var meta = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var edit = wp.data.useDispatch( 'core/editor' ).editPost;
		return el.apply( null, [ Panel, { name: 'ka-ad-switch', title: 'KooraPress ads', icon: 'megaphone' } ].concat(
			SIZES.map( function ( s ) {
				var hidden = !! meta[ s.key ];
				return el( wp.components.ToggleControl, {
					key: s.key,
					label: s.label,
					help: hidden ? s.on : s.off,
					checked: hidden,
					onChange: function ( v ) {
						var m = {};
						m[ s.key ] = !! v;
						edit( { meta: m } );
					},
				} );
			} )
		) );
	}

	wp.plugins.registerPlugin( 'ka-ad-switch', { render: AdSwitch } );
} )( window.wp );
