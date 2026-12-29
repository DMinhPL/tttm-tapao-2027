/**
 * "Videos" meta box: add / remove / reorder rows, live thumbnail preview.
 */
( function () {
	'use strict';

	var box = document.querySelector( '.usnews-videos-box' );
	if ( ! box ) {
		return;
	}
	var list = box.querySelector( '[data-list]' );
	var tmpl = document.getElementById( 'tmpl-usnews-video-row' );
	var counter = list.children.length;

	function youtubeId( value ) {
		value = ( value || '' ).trim();
		if ( /^[A-Za-z0-9_-]{11}$/.test( value ) ) {
			return value;
		}
		var m = value.match( /(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/|v\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/ );
		return m ? m[ 1 ] : '';
	}

	function updateThumb( row ) {
		var id = youtubeId( row.querySelector( '[data-url]' ).value );
		var thumb = row.querySelector( '.usnews-video-row__thumb' );
		thumb.innerHTML = '';
		if ( id ) {
			var img = document.createElement( 'img' );
			img.alt = '';
			img.src = 'https://i.ytimg.com/vi/' + id + '/mqdefault.jpg';
			thumb.appendChild( img );
		}
		row.classList.toggle( 'is-invalid', !! row.querySelector( '[data-url]' ).value && ! id );
	}

	box.querySelector( '[data-add]' ).addEventListener( 'click', function () {
		var html = tmpl.innerHTML.replace( /__i__/g, 'n' + ( counter++ ) );
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = html.trim();
		var row = wrap.firstElementChild;
		// Newest first: long libraries (Video Clip) keep the latest video on top.
		list.insertBefore( row, list.firstChild );
		row.querySelector( 'input' ).focus();
	} );

	list.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '[data-row]' );
		if ( ! row ) {
			return;
		}
		if ( e.target.closest( '[data-remove]' ) ) {
			row.remove();
		} else if ( e.target.closest( '[data-up]' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
		} else if ( e.target.closest( '[data-down]' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
		}
	} );

	list.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( '[data-url]' ) ) {
			updateThumb( e.target.closest( '[data-row]' ) );
		}
	} );
}() );
