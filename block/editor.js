/* The block in the editor. Plain JavaScript: this file is the source, there is no build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var c = wp.components;
	var be = wp.blockEditor;
	var ServerSideRender = wp.serverSideRender;

	function GamePicker( props ) {
		var typed = useState( '' );
		var games = useState( [] );
		var failed = useState( '' );
		var query = typed[ 0 ];

		useEffect(
			function () {
				var current = true;
				var timer = setTimeout( function () {
					wp.apiFetch( { path: wp.url.addQueryArgs( '/bloxarchive-codes/v1/games', { q: query } ) } ).then(
						function ( found ) {
							if ( current ) {
								games[ 1 ]( found );
								failed[ 1 ]( '' );
							}
						},
						function ( error ) {
							if ( current ) {
								failed[ 1 ]( ( error && error.message ) || __( 'The game search did not answer.', 'bloxarchive-codes' ) );
							}
						}
					);
				}, 300 );
				return function () {
					current = false;
					clearTimeout( timer );
				};
			},
			[ query ]
		);

		var options = games[ 0 ].map( function ( g ) {
			return { value: g.slug, label: g.label };
		} );
		if ( props.game && ! options.some( function ( o ) { return o.value === props.game; } ) ) {
			options.unshift( { value: props.game, label: props.gameName || props.game } );
		}
		return el(
			'div',
			{ style: { marginBottom: '16px' } },
			el( c.ComboboxControl, {
				label: __( 'Game', 'bloxarchive-codes' ),
				value: props.game,
				options: options,
				onFilterValueChange: typed[ 1 ],
				onChange: function ( slug ) {
					var hit = options.filter( function ( o ) { return o.value === slug; } )[ 0 ];
					props.onPick( slug || '', hit ? hit.label : '' );
				},
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
			} ),
			failed[ 0 ] && el( c.Notice, { status: 'warning', isDismissible: false }, failed[ 0 ] )
		);
	}

	wp.blocks.registerBlockType( 'bloxarchive/codes', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var picker = el( GamePicker, {
				game: a.game,
				gameName: a.gameName,
				onPick: function ( game, gameName ) {
					set( { game: game, gameName: gameName } );
				},
			} );
			var languages = [ { value: '', label: __( 'Plugin setting', 'bloxarchive-codes' ) } ].concat( window.bloxarchiveCodesLanguages || [] );
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Codes', 'bloxarchive-codes' ) },
						a.game ? picker : null,
						el( c.RangeControl, {
							label: __( 'Codes shown', 'bloxarchive-codes' ),
							value: a.max,
							min: 1,
							max: 50,
							onChange: function ( max ) { set( { max: max || 10 } ); },
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( c.SelectControl, {
							label: __( 'Language', 'bloxarchive-codes' ),
							value: a.locale,
							options: languages,
							onChange: function ( locale ) { set( { locale: locale } ); },
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( c.SelectControl, {
							label: __( 'Colors', 'bloxarchive-codes' ),
							value: a.theme,
							options: [
								{ value: '', label: __( 'Plugin setting', 'bloxarchive-codes' ) },
								{ value: 'light', label: __( 'Light', 'bloxarchive-codes' ) },
								{ value: 'dark', label: __( 'Dark', 'bloxarchive-codes' ) },
								{ value: 'auto', label: __( 'Follow the visitor\'s device', 'bloxarchive-codes' ) },
							],
							onChange: function ( theme ) { set( { theme: theme } ); },
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} )
					)
				),
				a.game
					? el( c.Disabled, null, el( ServerSideRender, { block: 'bloxarchive/codes', attributes: a } ) )
					: el( c.Placeholder, { icon: 'tickets-alt', label: __( 'Roblox Game Codes', 'bloxarchive-codes' ), instructions: __( 'Search for a game to show its codes.', 'bloxarchive-codes' ) }, picker )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
