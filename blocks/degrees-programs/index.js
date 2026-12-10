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
	var backgrounds = settings.backgrounds || [ { value: 'bg-auto', label: __( 'Auto', 'uamswp-degrees-programs' ) } ];
	var panelStyles = settings.panelStyles || [ { value: 'band', label: __( 'Band color', 'uamswp-degrees-programs' ) } ];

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

	function HeadingPanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var description = attributes.description || '';

		return el(
			components.PanelBody,
			{ title: __( 'Heading and filters', 'uamswp-degrees-programs' ) },
			el( components.TextControl, {
				label: __( 'Heading', 'uamswp-degrees-programs' ),
				help: __( 'Required. Like every UAMS block, the block starts with this heading. Capitalize it as a composition title in AP style.', 'uamswp-degrees-programs' ),
				value: attributes.heading,
				onChange: function ( value ) {
					setAttributes( { heading: value } );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			'' === ( attributes.heading || '' ).trim()
				? el(
						components.Notice,
						{ status: 'warning', isDismissible: false },
						__( 'Add a heading. Without one, the block uses "Programs", hidden from view.', 'uamswp-degrees-programs' )
				  )
				: null,
			2 !== attributes.headingLevel
				? el(
						components.Notice,
						{
							status: 'warning',
							isDismissible: false,
							actions: [
								{
									label: __( 'Use Heading 2', 'uamswp-degrees-programs' ),
									onClick: function () {
										setAttributes( { headingLevel: 2 } );
									},
								},
							],
						},
						/* translators: %d: heading level, such as 3. */
						wp.i18n.sprintf( __( 'This heading is a Heading %d. UAMS blocks start with a Heading 2, and the setting for other levels has been removed.', 'uamswp-degrees-programs' ), attributes.headingLevel )
				  )
				: null,
			el( components.ToggleControl, {
				label: __( 'Hide heading', 'uamswp-degrees-programs' ),
				help: __( 'Screen readers and search engines still get the heading. Hiding it is strongly discouraged: the visible heading is where people scanning the page start reading.', 'uamswp-degrees-programs' ),
				checked: attributes.hideHeading,
				onChange: function ( value ) {
					setAttributes( { hideHeading: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextareaControl, {
				label: __( 'Description', 'uamswp-degrees-programs' ),
				/* translators: %d: number of characters used. */
				help: wp.i18n.sprintf( __( 'Optional. Shown under the heading. Up to 518 characters, 317 or fewer recommended (%d used).', 'uamswp-degrees-programs' ), description.length ),
				value: description,
				maxLength: 518,
				rows: 3,
				onChange: function ( value ) {
					setAttributes( { description: value } );
				},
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
		);
	}

	function MorePanel( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		function field( key, label, help, type ) {
			return el( components.TextControl, {
				label: label,
				help: help,
				type: type || 'text',
				value: attributes[ key ],
				onChange: function ( value ) {
					var update = {};
					update[ key ] = value;
					setAttributes( update );
				},
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
		}

		return el(
			components.PanelBody,
			{ title: __( 'Link to more', 'uamswp-degrees-programs' ), initialOpen: false },
			el( components.ToggleControl, {
				label: __( 'Include a link to more', 'uamswp-degrees-programs' ),
				help: __( 'A button under the programs, such as a link to the full catalog or to admissions.', 'uamswp-degrees-programs' ),
				checked: attributes.showMore,
				onChange: function ( value ) {
					setAttributes( { showMore: value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showMore
				? el(
						Fragment,
						null,
						field( 'moreIntro', __( 'Introduction', 'uamswp-degrees-programs' ), __( 'Optional. A sentence above the button.', 'uamswp-degrees-programs' ) ),
						field( 'moreText', __( 'Button text', 'uamswp-degrees-programs' ), __( 'Two to four words that say what to do, such as "Explore all programs". Avoid "Click here" and "Learn more".', 'uamswp-degrees-programs' ) ),
						field( 'moreUrl', __( 'Button URL', 'uamswp-degrees-programs' ), null, 'url' ),
						field( 'moreDescription', __( 'Link description', 'uamswp-degrees-programs' ), __( 'Describes where the link goes, for screen readers. Make it unique on the page, and do not repeat the button text or a heading.', 'uamswp-degrees-programs' ) ),
						! attributes.moreText || ! attributes.moreUrl
							? el(
									components.Notice,
									{ status: 'warning', isDismissible: false },
									__( 'The button shows once it has both text and a URL.', 'uamswp-degrees-programs' )
							  )
							: null
				  )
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
			el( HeadingPanel, props ),
			el(
				components.PanelBody,
				{ title: __( 'Background', 'uamswp-degrees-programs' ), initialOpen: false },
				el( components.SelectControl, {
					label: __( 'Background color', 'uamswp-degrees-programs' ),
					help: __( 'Auto alternates white and gray with the UAMS blocks next to it. Keep the vivid colors for blocks of particular importance, and do not use Red or Eggplant on the last block of a page. The colors come from the UAMS 2020 theme.', 'uamswp-degrees-programs' ),
					value: attributes.backgroundColor,
					options: backgrounds,
					onChange: function ( value ) {
						setAttributes( { backgroundColor: value } );
					},
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el(
					'p',
					null,
					el(
						components.ExternalLink,
						{ href: 'https://communications.uams.edu/web/kb/backgrounds-of-uams-blocks/' },
						__( 'Backgrounds of UAMS blocks', 'uamswp-degrees-programs' )
					)
				),
				-1 === [ 'bg-auto', 'bg-white', 'bg-gray' ].indexOf( attributes.backgroundColor )
					? el( components.SelectControl, {
							label: __( 'Panels on vivid colors', 'uamswp-degrees-programs' ),
							help: __( 'Band color: the filters and programs take the background color, with white text. Darker shade: a darker shade of it. White panel: a white panel, as on a light background. All three meet WCAG 2.1 AA contrast.', 'uamswp-degrees-programs' ),
							value: attributes.panelStyle,
							options: panelStyles,
							onChange: function ( value ) {
								setAttributes( { panelStyle: value } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
					  } )
					: null,
				el( components.ToggleControl, {
					label: __( 'Outlines', 'uamswp-degrees-programs' ),
					help: __( 'Outlines around the filter panel, cards and rows. The accent bars, the table\'s row lines and the button outlines stay either way.', 'uamswp-degrees-programs' ),
					checked: false !== attributes.outlines,
					onChange: function ( value ) {
						setAttributes( { outlines: value } );
					},
					__nextHasNoMarginBottom: true,
				} )
			),
			el( MorePanel, props )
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
