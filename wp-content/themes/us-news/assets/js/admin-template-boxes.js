/**
 * Show each template-bound meta box only while the page uses its template.
 * Follows the block editor's Template setting live (no reload needed), and
 * the classic editor's "Template" dropdown as a fallback.
 * Map comes from PHP: usnewsTemplateBoxes = { boxId: 'template-file.php' }.
 */
( function () {
	'use strict';

	var map = window.usnewsTemplateBoxes || {};

	function apply( template ) {
		Object.keys( map ).forEach( function ( id ) {
			var box = document.getElementById( id );
			if ( box ) {
				box.classList.toggle( 'usnews-box-off', map[ id ] !== template );
			}
		} );
	}

	// Block editor.
	if ( window.wp && wp.data && wp.data.select( 'core/editor' ) ) {
		var last = null;
		wp.data.subscribe( function () {
			var editor = wp.data.select( 'core/editor' );
			var template = editor && editor.getEditedPostAttribute ? editor.getEditedPostAttribute( 'template' ) || '' : '';
			if ( template !== last ) {
				last = template;
				apply( template );
			}
		} );
		return;
	}

	// Classic editor.
	var select = document.getElementById( 'page_template' );
	if ( select ) {
		select.addEventListener( 'change', function () {
			apply( select.value === 'default' ? '' : select.value );
		} );
	}
}() );
