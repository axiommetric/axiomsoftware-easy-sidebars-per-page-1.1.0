/* Page Sidebar block — editor side. The front end is rendered in PHP. */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var TD = 'axiomsoftware-easy-sidebars-per-page';

	function sideControl( props ) {
		return el( components.SelectControl, {
			label: __( 'Which sidebar', TD ),
			value: props.attributes.side || 'right',
			options: [
				{ label: __( 'Right sidebar', TD ), value: 'right' },
				{ label: __( 'Left sidebar', TD ), value: 'left' }
			],
			onChange: function ( value ) {
				props.setAttributes( { side: value } );
			},
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true
		} );
	}

	blocks.registerBlockType( 'sppjm/page-sidebar', {
		edit: function ( props ) {
			var side = props.attributes.side === 'left' ? 'left' : 'right';
			var blockProps = blockEditor.useBlockProps();

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el( components.PanelBody, { title: __( 'Settings', TD ) }, sideControl( props ) )
				),
				el(
					'div',
					blockProps,
					el(
						components.Placeholder,
						{
							icon: side === 'left' ? 'align-pull-left' : 'align-pull-right',
							label: side === 'left' ? __( 'Page Sidebar (left)', TD ) : __( 'Page Sidebar (right)', TD ),
							instructions: __( 'Each page shows the sidebar blocks set in its "Easy Sidebars per Page" box. Pages with no blocks show nothing here.', TD )
						},
						sideControl( props )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
