/**
 * Degrees and Programs block: filtering and the details window.
 *
 * Plain JavaScript with no dependencies and no build step. Progressive
 * enhancement: without this script every card already shows its description
 * and program page link. With it, the filter form appears, each card's name
 * becomes a button that opens a native <dialog>, and the list filters as the
 * visitor types or checks a box.
 *
 * Accessibility notes:
 * - Filtering never moves focus. The result count is a role="status" region,
 *   updated after a short pause so typing does not flood a screen reader.
 * - The dialog is opened with showModal(), which makes the rest of the page
 *   inert and closes on Escape. Focus goes back to the button that opened it.
 */
( function () {
	'use strict';

	var STATUS_DELAY = 500;

	function each( list, callback ) {
		Array.prototype.forEach.call( list, callback );
	}

	/* The choices made in one filter group: the dropdown's value, or the checked boxes. */
	function chosenValues( group ) {
		var values = [];
		var select = group.querySelector( 'select' );
		if ( select ) {
			return select.value ? [ select.value ] : [];
		}
		each( group.querySelectorAll( 'input[type="checkbox"]' ), function ( input ) {
			if ( input.checked ) {
				values.push( input.value );
			}
		} );
		return values;
	}

	function format( template, values ) {
		var index = 0;
		return template.replace( /%(\d+\$)?d/g, function ( match, position ) {
			var value = position ? values[ parseInt( position, 10 ) - 1 ] : values[ index++ ];
			return String( value );
		} );
	}

	function init( root ) {
		if ( root.dataset.dpReady ) {
			return;
		}
		root.dataset.dpReady = '1';

		var strings = {};
		try {
			strings = JSON.parse( root.dataset.strings || '{}' );
		} catch ( error ) {
			strings = {};
		}

		var form = root.querySelector( '[data-dp-filters]' );
		var search = root.querySelector( '[data-dp-search]' );
		var groups = root.querySelectorAll( '[data-dp-group]' );
		var status = root.querySelector( '[data-dp-status]' );
		var empty = root.querySelector( '[data-dp-empty]' );
		var cards = root.querySelectorAll( '[data-dp-card]' );
		var sections = root.querySelectorAll( '[data-dp-section]' );
		var table = root.querySelector( '[data-dp-table]' );
		var dialog = root.querySelector( '[data-dp-dialog]' );
		var dialogTitle = root.querySelector( '[data-dp-dialog-title]' );
		var dialogBody = root.querySelector( '[data-dp-dialog-body]' );
		var opener = null;
		var statusTimer = null;
		var supportsDialog = dialog && typeof dialog.showModal === 'function';

		root.classList.add( 'is-enhanced' );
		if ( supportsDialog ) {
			root.classList.add( 'has-dialog' );
		}

		if ( form ) {
			form.hidden = false;
		}

		/* Cards: the name becomes the button that opens the details window. */
		if ( supportsDialog ) {
			each( cards, function ( card ) {
				var heading = card.querySelector( '[data-dp-name]' );
				// A table row links to its program page and has no details window.
				if ( ! heading ) {
					return;
				}
				var button = document.createElement( 'button' );
				button.type = 'button';
				// has-background and has-text-color tell WordPress themes not to restyle the button.
				button.className = 'uamswp-dp__open has-background has-text-color';
				button.setAttribute( 'aria-haspopup', 'dialog' );
				button.textContent = heading.textContent;
				heading.textContent = '';
				heading.appendChild( button );
				button.addEventListener( 'click', function () {
					openDialog( card, button );
				} );
			} );

			dialog.addEventListener( 'click', function ( event ) {
				// A click on the backdrop lands on the dialog element itself.
				if ( event.target === dialog ) {
					dialog.close();
				}
			} );
			dialog.addEventListener( 'close', function () {
				document.documentElement.classList.remove( 'uamswp-dp-locked' );
				dialogBody.innerHTML = '';
				if ( opener && document.contains( opener ) ) {
					opener.focus();
				}
				opener = null;
			} );
			root.querySelector( '[data-dp-close]' ).addEventListener( 'click', function () {
				dialog.close();
			} );
		}

		function openDialog( card, button ) {
			var name = card.querySelector( '[data-dp-name]' ).textContent;
			var college = card.querySelector( '.uamswp-dp__college' );
			var facts = card.querySelector( '[data-dp-facts]' );
			var details = card.querySelector( '[data-dp-details]' );

			dialogTitle.textContent = name;
			dialogBody.innerHTML = '';
			[ college, facts, details ].forEach( function ( part ) {
				if ( part ) {
					var copy = part.cloneNode( true );
					copy.removeAttribute( 'data-dp-details' );
					copy.removeAttribute( 'data-dp-facts' );
					// The compact rows keep these parts hidden for the window to show.
					copy.hidden = false;
					dialogBody.appendChild( copy );
				}
			} );

			opener = button;
			document.documentElement.classList.add( 'uamswp-dp-locked' );
			dialog.showModal();
			// Start at the program name, so a screen reader reads the window from the top.
			dialogTitle.focus();
		}

		/* Filtering. */
		function apply( announce ) {
			var query = search ? search.value.trim().toLowerCase() : '';
			var terms = query ? query.split( /\s+/ ) : [];
			var chosen = [];
			each( groups, function ( group ) {
				var values = chosenValues( group );
				if ( values.length ) {
					chosen.push( { attribute: 'data-dp-g-' + group.dataset.dpGroup, values: values } );
				}
			} );
			var shown = 0;

			each( cards, function ( card ) {
				var text = card.dataset.search || '';
				var match =
					terms.every( function ( term ) {
						return text.indexOf( term ) !== -1;
					} ) &&
					// Every group with a choice made narrows the list; choices within a group widen it.
					chosen.every( function ( filter ) {
						var cardValues = ( card.getAttribute( filter.attribute ) || '' ).split( ' ' );
						return filter.values.some( function ( value ) {
							return cardValues.indexOf( value ) !== -1;
						} );
					} );

				card.hidden = ! match;
				if ( match ) {
					shown++;
				}
			} );

			if ( empty ) {
				empty.hidden = shown !== 0;
			}

			// A section (`data-dp-section`) with no matching program hides, and so does its jump link.
			each( sections, function ( section ) {
				section.hidden = ! section.querySelector( '[data-dp-card]:not([hidden])' );
				var jump = root.querySelector( '[data-dp-jump="' + section.id + '"]' );
				if ( jump ) {
					jump.hidden = section.hidden;
				}
			} );

			if ( status && announce ) {
				var message =
					shown === cards.length && strings.all
						? format( strings.all, [ cards.length ] )
						: format( strings.showing || '%1$d / %2$d', [ shown, cards.length ] );
				window.clearTimeout( statusTimer );
				statusTimer = window.setTimeout( function () {
					status.textContent = message;
				}, STATUS_DELAY );
			}
		}

		if ( form ) {
			form.addEventListener( 'input', function () {
				apply( true );
			} );
			form.addEventListener( 'change', function () {
				apply( true );
			} );
			form.addEventListener( 'submit', function ( event ) {
				// Enter in the search box filters; it never reloads the page.
				event.preventDefault();
				apply( true );
			} );
			form.addEventListener( 'reset', function () {
				// The form clears its fields after this event, so filter on the next tick.
				window.setTimeout( function () {
					apply( true );
				}, 0 );
			} );
		}

		/* Table: each column header's button sorts the rows by that column. */
		if ( table ) {
			var body = table.tBodies[ 0 ];
			each( table.querySelectorAll( '[data-dp-sort]' ), function ( button ) {
				button.addEventListener( 'click', function () {
					var header = button.closest( 'th' );
					var column = parseInt( button.dataset.dpSort, 10 );
					var ascending = header.getAttribute( 'aria-sort' ) !== 'ascending';
					var rows = Array.prototype.slice.call( body.rows );
					rows.sort( function ( a, b ) {
						var order = a.cells[ column ].textContent.trim().localeCompare( b.cells[ column ].textContent.trim(), undefined, { numeric: true, sensitivity: 'base' } );
						return ascending ? order : -order;
					} );
					rows.forEach( function ( row ) {
						body.appendChild( row );
					} );
					each( table.querySelectorAll( 'thead th' ), function ( th ) {
						th.removeAttribute( 'aria-sort' );
					} );
					header.setAttribute( 'aria-sort', ascending ? 'ascending' : 'descending' );
				} );
			} );
		}

		var emptyReset = root.querySelector( '[data-dp-reset]' );
		if ( emptyReset && form ) {
			emptyReset.addEventListener( 'click', function () {
				form.reset();
				if ( search ) {
					search.focus();
				}
			} );
		}
	}

	function start() {
		each( document.querySelectorAll( '[data-uamswp-dp]' ), init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();

// haspopup: the ARIA attribute aria-haspopup.
// cspell:ignore haspopup
