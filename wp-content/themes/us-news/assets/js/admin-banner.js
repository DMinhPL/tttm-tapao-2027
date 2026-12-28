/**
 * Home Banner admin page: media picker for desktop / mobile images.
 */
( function ( $ ) {
	'use strict';

	$( '[data-picker]' ).each( function () {
		var $picker = $( this );
		var $input = $picker.find( '[data-input]' );
		var $preview = $picker.find( '[data-preview]' );
		var $remove = $picker.find( '[data-remove]' );
		var $empty = $picker.find( '.usnews-banner-picker__empty' );
		var placeholder = $preview.data( 'placeholder' ) || '';
		var frame = null;

		function show( url, isDefault ) {
			$preview.find( 'img, [data-default-badge]' ).remove();
			if ( url ) {
				$preview.prepend( $( '<img alt="">' ).attr( 'src', url ) );
				$empty.prop( 'hidden', true );
			} else {
				$empty.prop( 'hidden', false );
			}
			if ( isDefault ) {
				$preview.append( $( '<span class="usnews-banner-picker__badge" data-default-badge></span>' ).text( window.usnewsBanner.defaultLabel ) );
			}
		}

		$picker.find( '[data-choose]' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: window.usnewsBanner.chooseTitle,
					button: { text: window.usnewsBanner.chooseButton },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var file = frame.state().get( 'selection' ).first().toJSON();
					var url = file.sizes && file.sizes.large ? file.sizes.large.url : file.url;
					$input.val( file.id );
					show( url, false );
					$remove.prop( 'hidden', false );
				} );
			}
			frame.open();
		} );

		$remove.on( 'click', function ( e ) {
			e.preventDefault();
			$input.val( 0 );
			show( placeholder, !! placeholder );
			$remove.prop( 'hidden', true );
		} );
	} );
}( jQuery ) );
