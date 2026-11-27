/* BookWhip Booking: "Booking Form" block. Server-rendered preview, no build step. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var D = window.bwliteBlock || { services: [], staff: [] };
	var SSR = wp.serverSideRender;
	var IC = wp.blockEditor.InspectorControls;
	var useBP = wp.blockEditor.useBlockProps;
	var Panel = wp.components.PanelBody;
	var Select = wp.components.SelectControl;
	var Disabled = wp.components.Disabled;

	wp.blocks.registerBlockType( 'bookwhip-booking/booking-form', {
		apiVersion: 2,
		title: __( 'BookWhip Booking · Booking Form', 'bookwhip-booking' ),
		description: __( 'Appointment booking form: service, specialist, date and time, details.', 'bookwhip-booking' ),
		icon: 'calendar-alt',
		category: 'widgets',
		keywords: [ __( 'booking', 'bookwhip-booking' ), __( 'appointment', 'bookwhip-booking' ), 'bookwhip' ],
		attributes: {
			service: { type: 'number', default: 0 },
			staff: { type: 'number', default: 0 }
		},
		supports: { html: false },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el( 'div', useBP(),
				el( IC, null,
					el( Panel, { title: __( 'Booking form', 'bookwhip-booking' ) },
						el( Select, {
							label: __( 'Start with service', 'bookwhip-booking' ),
							value: a.service,
							options: D.services,
							onChange: function ( v ) { set( { service: parseInt( v, 10 ) || 0 } ); }
						} ),
						el( Select, {
							label: __( 'Specialist', 'bookwhip-booking' ),
							value: a.staff,
							options: D.staff,
							onChange: function ( v ) { set( { staff: parseInt( v, 10 ) || 0 } ); }
						} )
					)
				),
				el( Disabled, null, el( SSR, { block: 'bookwhip-booking/booking-form', attributes: a } ) )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
