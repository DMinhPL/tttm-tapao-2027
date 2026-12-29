/**
 * Appearance > Sidebar widget: add / remove / sort / collapse blocks, and
 * add / remove / sort / pick images inside image blocks.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.usnewsSidebar || {};
	var $form = $( '[data-sw-form]' );
	var $blocks = $form.find( '[data-blocks]' );
	var $none = $form.find( '[data-none]' );
	var $addType = $form.find( '[data-add-type]' );
	var dirty = false;
	var uid = 0;

	function tmpl( id ) {
		return $( '#tmpl-usnews-sw-' + id ).html() || '';
	}

	function nextKey() {
		uid += 1;
		return 'n' + Date.now() + uid;
	}

	// Rewrite [blocks][x] and [items][y] so the posted order is the visible order.
	function reindex() {
		$blocks.children( '[data-block]' ).each( function ( b ) {
			var $block = $( this );
			$block.find( '[name]' ).each( function () {
				this.name = this.name.replace( /\[blocks\]\[[^\]]+\]/, '[blocks][' + b + ']' );
			} );
			$block.find( '[data-img]' ).each( function ( i ) {
				$( this ).find( '[name]' ).each( function () {
					this.name = this.name.replace( /\[items\]\[[^\]]+\]/, '[items][' + i + ']' );
				} );
			} );
		} );
		syncSingles();
		$none.prop( 'hidden', $blocks.children( '[data-block]' ).length > 0 );
	}

	// Posts and tags blocks are allowed once: disable them in the add menu when present.
	function syncSingles() {
		$addType.find( 'option' ).each( function () {
			var single = $( this ).data( 'single' ) === 1 || $( this ).data( 'single' ) === '1';
			var taken = single && $blocks.children( '[data-type="' + this.value + '"]' ).length > 0;
			$( this ).prop( 'disabled', taken );
		} );
		if ( $addType.find( 'option:selected' ).prop( 'disabled' ) ) {
			$addType.val( $addType.find( 'option:not(:disabled)' ).first().val() );
		}
	}

	function sortableImgs( $list ) {
		$list.sortable( {
			handle: '.usnews-sw-img__handle',
			axis: 'y',
			placeholder: 'usnews-sw-img usnews-sw-placeholder',
			forcePlaceholderSize: true,
			update: function () {
				reindex();
				dirty = true;
			}
		} );
	}

	function setOpen( $block, open ) {
		$block.toggleClass( 'is-open', open );
		$block.find( '[data-body]' ).prop( 'hidden', ! open );
		$block.find( '[data-toggle]' ).attr( 'aria-expanded', open ? 'true' : 'false' );
	}

	function choose( $row ) {
		var frame = wp.media( {
			title: cfg.chooseTitle,
			button: { text: cfg.chooseButton },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var url = file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url;
			var $alt = $row.find( 'input[name$="[alt]"]' );
			$row.find( '[data-id]' ).val( file.id );
			$row.find( '[data-choose]' ).empty().append( $( '<img alt="">' ).attr( 'src', url ) );
			if ( ! $alt.val() && file.alt ) {
				$alt.val( file.alt );
			}
			dirty = true;
		} );
		frame.open();
	}

	// Blocks.
	$form.on( 'click', '[data-add-block]', function ( e ) {
		e.preventDefault();
		var type = $addType.val();
		if ( ! type || $addType.find( 'option:selected' ).prop( 'disabled' ) ) {
			return;
		}
		if ( $blocks.children( '[data-block]' ).length >= ( cfg.maxBlocks || 12 ) ) {
			window.alert( cfg.maxBlocksText );
			return;
		}
		var $block = $( tmpl( type ).replace( /__b__/g, nextKey() ) );
		$blocks.append( $block );
		sortableImgs( $block.find( '[data-imgs]' ) );
		reindex();
		setOpen( $block, true );
		dirty = true;
	} );

	$form.on( 'click', '[data-toggle]', function ( e ) {
		e.preventDefault();
		var $block = $( this ).closest( '[data-block]' );
		setOpen( $block, ! $block.hasClass( 'is-open' ) );
	} );

	$form.on( 'change', '[data-enable]', function () {
		$( this ).closest( '[data-block]' ).toggleClass( 'is-off', ! this.checked );
	} );

	$form.on( 'input', '[data-title]', function () {
		var v = $.trim( this.value );
		$( this ).closest( '[data-block]' ).find( '[data-sub]' ).text( v ? ' – ' + v : '' );
	} );

	$form.on( 'click', '[data-remove-block]', function ( e ) {
		e.preventDefault();
		if ( ! window.confirm( cfg.confirmRemove ) ) {
			return;
		}
		$( this ).closest( '[data-block]' ).remove();
		reindex();
		dirty = true;
	} );

	// Images inside an image block.
	$form.on( 'click', '[data-add-img]', function ( e ) {
		e.preventDefault();
		var $block = $( this ).closest( '[data-block]' );
		var $list = $block.find( '[data-imgs]' );
		if ( $list.children( '[data-img]' ).length >= ( cfg.maxImages || 20 ) ) {
			window.alert( cfg.maxImagesText );
			return;
		}
		var $row = $( tmpl( 'img' ).replace( /__b__/g, 'x' ).replace( /__i__/g, nextKey() ) );
		$list.append( $row );
		reindex();
		dirty = true;
		choose( $row );
	} );

	$form.on( 'click', '[data-choose]', function ( e ) {
		e.preventDefault();
		choose( $( this ).closest( '[data-img]' ) );
	} );

	$form.on( 'click', '[data-remove-img]', function ( e ) {
		e.preventDefault();
		$( this ).closest( '[data-img]' ).remove();
		reindex();
		dirty = true;
	} );

	$blocks.sortable( {
		handle: '.usnews-sw-block__handle',
		axis: 'y',
		items: '> [data-block]',
		placeholder: 'usnews-sw-block usnews-sw-placeholder',
		forcePlaceholderSize: true,
		update: function () {
			reindex();
			dirty = true;
		}
	} );
	$blocks.find( '[data-imgs]' ).each( function () {
		sortableImgs( $( this ) );
	} );

	$form.on( 'change input', 'input, select', function () {
		dirty = true;
	} );
	$form.on( 'submit', function () {
		dirty = false;
	} );
	$( window ).on( 'beforeunload', function () {
		return dirty ? cfg.confirmLeave : undefined;
	} );

	reindex();
	dirty = false;
}( jQuery ) );
