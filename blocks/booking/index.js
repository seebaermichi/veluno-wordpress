/**
 * Editor of the block "Veluno Booking".
 *
 * Written by hand, without JSX and without a build step: this file is the source.
 * The editor shows a placeholder, never the real frame, so that editing a page
 * sends nothing to Veluno from the browser. The list of offers comes from this
 * website's own REST route (veluno/v1/offers).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ColorPalette = wp.components.ColorPalette;
	var BaseControl = wp.components.BaseControl;
	var Notice = wp.components.Notice;

	var editor = window.velunoEditor || {};
	var VELUNO_COLOR = '#C9391F';
	var request = null;

	/** One request for all blocks of the page. */
	function loadOffers() {
		if ( ! request ) {
			request = wp.apiFetch( { path: '/veluno/v1/offers' } ).catch( function () {
				request = null;

				return { connected: true, status: 'unreachable', name: '', embedding: true, offers: [] };
			} );
		}

		return request;
	}

	function isColor( value ) {
		return /^#[0-9a-fA-F]{6}$/.test( value || '' );
	}

	/** Dark or white text, whichever reads better on the accent colour. */
	function textOn( color ) {
		var luminance = [ 1, 3, 5 ]
			.map( function ( start ) {
				var channel = parseInt( color.substr( start, 2 ), 16 ) / 255;

				return channel <= 0.03928 ? channel / 12.92 : Math.pow( ( channel + 0.055 ) / 1.055, 2.4 );
			} )
			.reduce( function ( sum, channel, index ) {
				return sum + channel * [ 0.2126, 0.7152, 0.0722 ][ index ];
			}, 0 );

		return ( luminance + 0.05 ) / 0.0618 > 1.05 / ( luminance + 0.05 ) ? '#231815' : '#FFFFFF';
	}

	function notice( status, text ) {
		return el( Notice, { status: status, isDismissible: false }, text );
	}

	/**
	 * Opens Settings → Veluno in a new tab, so the page being edited stays as it is.
	 * The block sits in the editor's frame, where a plain link either does nothing
	 * (WordPress 6.8) or loads the settings in place of the page (7.2).
	 */
	function openSettings( event ) {
		event.preventDefault();
		window.open( editor.settingsUrl, '_blank', 'noopener' );
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var state = useState( null );
		var data = state[ 0 ];
		var setData = state[ 1 ];

		useEffect( function () {
			var active = true;

			loadOffers().then( function ( result ) {
				if ( active ) {
					setData( result );
				}
			} );

			return function () {
				active = false;
			};
		}, [] );

		var offers = ( data && data.offers ) || [];
		var chosen = offers.filter( function ( offer ) {
			return offer.id === attributes.offer;
		} )[ 0 ];
		var color = isColor( attributes.color ) ? attributes.color : isColor( editor.color ) ? editor.color : VELUNO_COLOR;
		var label = attributes.text || __( 'Book an appointment', 'veluno' );
		var options = [ { value: '', label: __( 'All offers', 'veluno' ) } ].concat(
			offers.map( function ( offer ) {
				return { value: offer.id, label: offer.title };
			} )
		);

		// An offer that is not bookable right now stays chosen and stays visible.
		if ( attributes.offer && ! chosen ) {
			options.push( { value: attributes.offer, label: __( 'Chosen offer (not bookable at the moment)', 'veluno' ) } );
		}

		var hints = [];

		if ( data && ! data.connected ) {
			hints.push(
				notice(
					'warning',
					editor.settingsUrl
						? el(
								'span',
								null,
								__( 'This website is not connected to Veluno yet.', 'veluno' ),
								' ',
								el( 'a', { href: editor.settingsUrl, onClick: openSettings }, __( 'Connect under Settings → Veluno', 'veluno' ) )
						  )
						: __( 'This website is not connected to Veluno yet. An administrator can connect it under Settings → Veluno.', 'veluno' )
				)
			);
		} else if ( data && data.status === 'unknown' ) {
			hints.push( notice( 'error', __( 'Veluno does not know the connected provider any more. An administrator can connect again under Settings → Veluno.', 'veluno' ) ) );
		} else if ( data && data.status === 'unreachable' ) {
			hints.push( notice( 'warning', __( 'The list of offers could not be read just now. The block works all the same.', 'veluno' ) ) );
		} else if ( data && ! data.embedding ) {
			hints.push( notice( 'warning', __( 'Your Veluno plan does not include embedding: visitors see a button that leads to your booking page at Veluno.', 'veluno' ) ) );
		}

		var controls = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Booking', 'veluno' ) },
				el( SelectControl, {
					label: __( 'Display', 'veluno' ),
					value: attributes.mode,
					options: [
						{ value: 'frame', label: __( 'Embedded in the page', 'veluno' ) },
						{ value: 'button', label: __( 'Button that opens the booking', 'veluno' ) },
					],
					onChange: function ( mode ) {
						setAttributes( { mode: mode } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Offer', 'veluno' ),
					value: attributes.offer,
					options: options,
					onChange: function ( offer ) {
						setAttributes( { offer: offer } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: attributes.mode === 'button' ? __( 'Text on the button', 'veluno' ) : __( 'Title of the frame (for screen readers)', 'veluno' ),
					value: attributes.text,
					placeholder: __( 'Book an appointment', 'veluno' ),
					onChange: function ( text ) {
						setAttributes( { text: text } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el(
					BaseControl,
					{
						id: 'veluno-booking-color',
						label: __( 'Accent colour', 'veluno' ),
						help: __( 'Without a choice the default colour from Settings → Veluno applies.', 'veluno' ),
						__nextHasNoMarginBottom: true,
					},
					el( ColorPalette, {
						value: attributes.color,
						onChange: function ( value ) {
							setAttributes( { color: isColor( value ) ? value : '' } );
						},
						disableAlpha: true,
						clearable: true,
					} )
				)
			)
		);

		var name = ( data && data.name ) || 'Veluno';
		var offerTitle = chosen ? chosen.title : attributes.offer ? __( 'Chosen offer', 'veluno' ) : __( 'All offers', 'veluno' );

		var preview =
			attributes.mode === 'button'
				? el(
						'span',
						{
							style: {
								display: 'inline-flex',
								alignItems: 'center',
								justifyContent: 'center',
								minHeight: '52px',
								padding: '0 28px',
								borderRadius: '999px',
								background: color,
								color: textOn( color ),
								font: '700 17px system-ui, sans-serif',
							},
						},
						label
				  )
				: el(
						'div',
						{
							style: {
								display: 'flex',
								flexDirection: 'column',
								alignItems: 'center',
								justifyContent: 'center',
								gap: '6px',
								minHeight: '220px',
								padding: '24px',
								border: '1px dashed #949494',
								borderTop: '4px solid ' + color,
								borderRadius: '4px',
								background: '#fff',
								color: '#1e1e1e',
								textAlign: 'center',
								font: '14px system-ui, sans-serif',
							},
						},
						el( 'strong', { style: { fontSize: '16px' } }, name ),
						el( 'span', null, offerTitle ),
						el( 'span', { style: { color: '#757575' } }, __( 'The booking appears here on the published page.', 'veluno' ) )
				  );

		return el.apply( null, [ 'div', useBlockProps(), controls ].concat( hints, [ preview ] ) );
	}

	wp.blocks.registerBlockType( 'veluno/booking', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
