/**
 * "Ảnh trong album" meta box: pick photos from the Media Library (multi),
 * drag to reorder, remove. Keeps a hidden CSV of attachment IDs in sync.
 */
( function ( $ ) {
	'use strict';

	var $box = $( '[data-photos-box]' );
	if ( ! $box.length || ! window.wp || ! wp.media ) {
		return;
	}
	var $list = $box.find( '[data-photos-list]' );
	var $input = $box.find( '[data-photos-input]' );
	var $clear = $box.find( '[data-photos-clear]' );
	var $count = $box.find( '[data-photos-count]' );
	var frame;

	function sync() {
		var ids = $list.children().map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$input.val( ids.join( ',' ) );
		$clear.prop( 'hidden', ! ids.length );
		$count.text( ids.length ? ids.length + ' ảnh' : '' );
	}

	function item( attachment ) {
		var sizes = attachment.sizes || {};
		var src = ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || attachment.url;
		var $li = $( '<li class="usnews-photo"></li>' ).attr( 'data-id', attachment.id ).data( 'id', attachment.id );
		$( '<img alt="">' ).attr( 'src', src ).appendTo( $li );
		$( '<button type="button" class="usnews-photo__remove" data-photo-remove aria-label="Xóa ảnh">&times;</button>' ).appendTo( $li );
		return $li;
	}

	$box.on( 'click', '[data-photos-add]', function () {
		if ( ! frame ) {
			frame = wp.media( {
				title: 'Chọn ảnh cho album',
				button: { text: 'Thêm vào album' },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				var existing = $input.val().split( ',' );
				frame.state().get( 'selection' ).each( function ( model ) {
					var a = model.toJSON();
					if ( existing.indexOf( String( a.id ) ) === -1 ) {
						$list.append( item( a ) );
					}
				} );
				sync();
			} );
		}
		frame.open();
	} );

	$box.on( 'click', '[data-photo-remove]', function () {
		$( this ).closest( 'li' ).remove();
		sync();
	} );

	$clear.on( 'click', function () {
		// eslint-disable-next-line no-alert
		if ( window.confirm( 'Xóa tất cả ảnh khỏi album? (Ảnh vẫn còn trong Media Library.)' ) ) {
			$list.empty();
			sync();
		}
	} );

	$list.sortable( { tolerance: 'pointer', update: sync } );
}( jQuery ) );
