( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'docuknow/faq', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'FAQ settings', 'docuknow' ) },
						el( wp.components.TextControl, {
							label: __( 'FAQ group ID', 'docuknow' ),
							help: __( 'Find the ID in DocuKnow > FAQs.', 'docuknow' ),
							type: 'number',
							value: a.id || '',
							onChange: function ( v ) { props.setAttributes( { id: parseInt( v, 10 ) || 0 } ); }
						} ),
						el( wp.components.SelectControl, {
							label: __( 'Layout', 'docuknow' ),
							value: a.layout,
							options: [
								{ label: __( 'Accordion', 'docuknow' ), value: 'accordion' },
								{ label: __( 'Open list', 'docuknow' ), value: 'list' },
								{ label: __( 'Two columns', 'docuknow' ), value: 'columns' }
							],
							onChange: function ( v ) { props.setAttributes( { layout: v } ); }
						} )
					)
				),
				a.id
					? el( wp.serverSideRender, { block: 'docuknow/faq', attributes: a } )
					: el( 'p', null, __( 'Choose a FAQ group in the block settings.', 'docuknow' ) )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
