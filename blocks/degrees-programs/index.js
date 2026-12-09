/**
 * Degrees and Programs block: the editor.
 *
 * Written against the `wp` globals with createElement, not JSX, because the
 * plugin deploys from a branch with no build step. The block is dynamic, so
 * save() returns null and the preview comes from the server through
 * ServerSideRender, wrapped in Disabled so its buttons do not act in the editor.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;

	var settings = window.uamswpDegreesPrograms || {};
	var tables = settings.tables || [];
	var styles = settings.styles || [ { value: 'cards', label: __( 'Cards with filters', 'uamswp-degrees-programs' ) } ];
	var roles = settings.roles || [];

	function tableOptions() {
		var options = [ { value: '', label: __( 'Choose a table', 'uamswp-degrees-programs' ) } ];
		tables.forEach( function ( table ) {
			options.push( {
				value: table.id,
				/* translators: 1: table name, 2: table ID. */
				label: wp.i18n.sprintf( __( '%1$s (ID %2$s)', 'uamswp-degrees-programs' ), table.name, table.id ),
			} );
		} );
		return options;
	}

	function TableAndStyle( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return el(
			Fragment,
			null,
			el( components.SelectControl, {
				label: __( 'TablePress table', 'uamswp-degrees-programs' ),
				help: __( 'Any TablePress table with a header row. Set what each column does under Columns.', 'uamswp-degrees-programs' ),
				value: attributes.tableId,
				options: tableOptions(),
				onChange: function ( value ) {
					setAttributes( { tableId: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( components.SelectControl, {
				label: __( 'Display style', 'uamswp-degrees-programs' ),
				help:
					attributes.displayStyle === 'table'
						? __( 'In a narrow content column the table shows as stacked rows. Set the block to Wide or Full width for a side-by-side table.', 'uamswp-degrees-programs' )
						: undefined,
				value: attributes.displayStyle,
				options: styles,
				onChange: function ( value ) {
					setAttributes( { displayStyle: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			attributes.displayStyle === 'grouped' && attributes.tableId ? el( GroupBy, props ) : null
		);
	}


	/*
	 * The chosen table's columns, read from the plugin's REST route:
	 * { tableId, columns: [ { key, label, role } ], error }.
	 */
	function useTableColumns( tableId ) {
		var state = useState( { tableId: null, columns: [], error: '' } );
		var loaded = state[ 0 ];
		var setLoaded = state[ 1 ];

		useEffect(
			function () {
				var current = true;
				if ( ! tableId ) {
					return undefined;
				}
				wp.apiFetch( { path: '/uamswp-degrees-programs/v1/tables/' + encodeURIComponent( tableId ) + '/columns' } ).then(
					function ( response ) {
						if ( current ) {
							setLoaded( { tableId: tableId, columns: response.columns || [], error: '' } );
						}
					},
					function ( error ) {
						if ( current ) {
							setLoaded( { tableId: tableId, columns: [], error: ( error && error.message ) || __( 'The columns could not be loaded.', 'uamswp-degrees-programs' ) } );
						}
					}
				);
				return function () {
					current = false;
				};
			},
			[ tableId ]
		);

		return loaded;
	}

	/*
	 * The grouped list's grouping column: the college unless another column is chosen.
	 */
	function GroupBy( props ) {
		var attributes = props.attributes;
		var loaded = useTableColumns( attributes.tableId );
		var options = [ { value: '', label: __( 'College (default)', 'uamswp-degrees-programs' ) } ];

		loaded.columns.forEach( function ( column ) {
			var role = ( attributes.columns || {} )[ column.key ] || column.role;
			if ( [ 'college', 'credential', 'department', 'filter', 'fact', 'option' ].indexOf( role ) !== -1 ) {
				options.push( { value: column.key, label: column.label } );
			}
		} );

		return el( components.SelectControl, {
			label: __( 'Group by', 'uamswp-degrees-programs' ),
			help: __( 'A program with several values in the column is listed under the first.', 'uamswp-degrees-programs' ),
			value: attributes.groupBy,
			options: options,
			onChange: function ( value ) {
				props.setAttributes( { groupBy: value } );
			},
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	/*
	 * The Columns panel: every column of the chosen table, read from the plugin's
	 * REST route, with a role picker for each one. A column keeps its default role
	 * until it is changed here; only changed roles are saved in the block.
	 */
	function ColumnsPanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var loaded = useTableColumns( attributes.tableId );

		if ( loaded.tableId !== attributes.tableId ) {
			return el( components.Spinner );
		}
		if ( loaded.error ) {
			return el( components.Notice, { status: 'error', isDismissible: false }, loaded.error );
		}

		var chosen = attributes.columns || {};
		var hasOption = false;
		var fields = loaded.columns.map( function ( column ) {
			var role = chosen[ column.key ] || column.role;
			if ( role === 'option' ) {
				hasOption = true;
			}
			return el( components.SelectControl, {
				key: column.key,
				label: column.label,
				value: role,
				options: roles,
				onChange: function ( value ) {
					var next = Object.assign( {}, chosen );
					if ( value === column.role ) {
						delete next[ column.key ];
					} else {
						next[ column.key ] = value;
					}
					setAttributes( { columns: next } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
		} );

		return el(
			Fragment,
			null,
			el( 'p', null, __( 'Choose what each column of the table does. Filters build their choices from the values in the column.', 'uamswp-degrees-programs' ) ),
			el( 'div', { className: 'uamswp-dp-editor-columns' }, fields ),
			hasOption
				? el( components.TextControl, {
						label: __( 'Yes/no options group name', 'uamswp-degrees-programs' ),
						help: __( 'The filter heading and card label for the yes/no columns. Leave blank for "Format".', 'uamswp-degrees-programs' ),
						value: attributes.optionsLabel,
						onChange: function ( value ) {
							setAttributes( { optionsLabel: value } );
						},
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
				  } )
				: null
		);
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = blockEditor.useBlockProps();

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Source and style', 'uamswp-degrees-programs' ) },
				el( TableAndStyle, props )
			),
			attributes.tableId
				? el(
						components.PanelBody,
						{ title: __( 'Columns', 'uamswp-degrees-programs' ), initialOpen: false },
						el( ColumnsPanel, props )
				  )
				: null,
			el(
				components.PanelBody,
				{ title: __( 'Heading and filters', 'uamswp-degrees-programs' ) },
				el( components.TextControl, {
					label: __( 'Heading', 'uamswp-degrees-programs' ),
					help: __( 'Shown above the list. Leave blank for no heading.', 'uamswp-degrees-programs' ),
					value: attributes.heading,
					onChange: function ( value ) {
						setAttributes( { heading: value } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( components.SelectControl, {
					label: __( 'Heading level', 'uamswp-degrees-programs' ),
					help: __( 'Pick the level that fits the page outline. Program names use the next level down.', 'uamswp-degrees-programs' ),
					value: String( attributes.headingLevel ),
					options: [ 2, 3, 4, 5 ].map( function ( level ) {
						return { value: String( level ), label: 'H' + level };
					} ),
					onChange: function ( value ) {
						setAttributes( { headingLevel: parseInt( value, 10 ) } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( components.ToggleControl, {
					label: __( 'Show search and filters', 'uamswp-degrees-programs' ),
					checked: attributes.showFilters,
					onChange: function ( value ) {
						setAttributes( { showFilters: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			)
		);

		if ( ! settings.tablepressActive ) {
			return el(
				'div',
				blockProps,
				el(
					components.Placeholder,
					{ icon: 'welcome-learn-more', label: __( 'Degrees and Programs', 'uamswp-degrees-programs' ) },
					el( 'p', null, __( 'This block reads its programs from TablePress. Activate the TablePress plugin to use it.', 'uamswp-degrees-programs' ) )
				)
			);
		}

		if ( ! attributes.tableId ) {
			return el(
				'div',
				blockProps,
				inspector,
				el(
					components.Placeholder,
					{
						icon: 'welcome-learn-more',
						label: __( 'Degrees and Programs', 'uamswp-degrees-programs' ),
						instructions: tables.length
							? __( 'Choose the TablePress table that holds the programs, and a display style.', 'uamswp-degrees-programs' )
							: __( 'No TablePress tables yet. Import a spreadsheet of programs into TablePress first.', 'uamswp-degrees-programs' ),
					},
					tables.length
						? el( 'div', { className: 'uamswp-dp-editor-setup' }, el( TableAndStyle, props ) )
						: el(
								components.ExternalLink,
								{ href: settings.importUrl },
								__( 'Import a table in TablePress', 'uamswp-degrees-programs' )
						  )
				)
			);
		}

		return el(
			'div',
			blockProps,
			inspector,
			el(
				components.Disabled,
				null,
				el( ServerSideRender, {
					block: 'uamswp/degrees-programs',
					attributes: attributes,
				} )
			)
		);
	}

	registerBlockType( 'uamswp/degrees-programs', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
