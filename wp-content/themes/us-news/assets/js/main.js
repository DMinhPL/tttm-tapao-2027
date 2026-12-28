/**
 * US News — front-end interactions (no dependencies).
 */
( function () {
	'use strict';

	var nav = document.querySelector( '.main-nav' );

	/* Mobile menu toggle */
	var navToggle = document.querySelector( '.nav-toggle' );
	if ( nav && navToggle ) {
		navToggle.addEventListener( 'click', function () {
			var open = nav.classList.toggle( 'is-open' );
			navToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );

		/* On mobile, first tap on a dropdown parent expands it instead of navigating. */
		nav.querySelectorAll( '.has-dropdown > a, .menu-item-has-children > a' ).forEach( function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				if ( window.matchMedia( '(max-width: 1279px)' ).matches ) {
					var item = link.parentElement;
					if ( ! item.classList.contains( 'is-expanded' ) ) {
						e.preventDefault();
						item.classList.add( 'is-expanded' );
					}
				}
			} );
		} );
	}

	/* Search panel */
	var searchToggle = document.querySelector( '.search-toggle' );
	var searchPanel = document.getElementById( 'usnews-search' );
	if ( searchToggle && searchPanel ) {
		searchToggle.addEventListener( 'click', function () {
			var open = searchPanel.hasAttribute( 'hidden' );
			searchPanel.toggleAttribute( 'hidden', ! open );
			searchToggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) {
				searchPanel.querySelector( 'input' ).focus();
			}
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! searchPanel.hasAttribute( 'hidden' ) ) {
				searchPanel.setAttribute( 'hidden', '' );
				searchToggle.setAttribute( 'aria-expanded', 'false' );
				searchToggle.focus();
			}
		} );
	}

	/* Ticker: duplicate items so the CSS loop (translateX -50%) is seamless. */
	document.querySelectorAll( '.ticker__track' ).forEach( function ( track ) {
		Array.prototype.slice.call( track.children ).forEach( function ( item ) {
			var clone = item.cloneNode( true );
			clone.setAttribute( 'aria-hidden', 'true' );
			clone.querySelectorAll( 'a' ).forEach( function ( a ) {
				a.setAttribute( 'tabindex', '-1' );
			} );
			track.appendChild( clone );
		} );
	} );

	/* Tabs (with arrow-key support) */
	document.querySelectorAll( '[data-tabs]' ).forEach( function ( widget ) {
		var tabs = Array.prototype.slice.call( widget.querySelectorAll( '[role="tab"]' ) );

		function select( tab ) {
			tabs.forEach( function ( t ) {
				var active = t === tab;
				t.setAttribute( 'aria-selected', active ? 'true' : 'false' );
				t.setAttribute( 'tabindex', active ? '0' : '-1' );
				document.getElementById( t.getAttribute( 'aria-controls' ) ).toggleAttribute( 'hidden', ! active );
			} );
		}

		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				select( tab );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var next = null;
				if ( 'ArrowRight' === e.key ) {
					next = tabs[ ( i + 1 ) % tabs.length ];
				} else if ( 'ArrowLeft' === e.key ) {
					next = tabs[ ( i - 1 + tabs.length ) % tabs.length ];
				}
				if ( next ) {
					e.preventDefault();
					select( next );
					next.focus();
				}
			} );
		} );
	} );

	/* Video gallery: thumbnail first, YouTube iframe only on click. */
	document.querySelectorAll( '[data-video-gallery]' ).forEach( function ( gallery ) {
		var player = gallery.querySelector( '[data-player]' );
		var now = gallery.querySelector( '[data-now]' );

		function play( id ) {
			var iframe = document.createElement( 'iframe' );
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( id ) + '?autoplay=1&rel=0';
			iframe.title = now ? now.textContent : 'YouTube video';
			iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			iframe.allowFullscreen = true;
			iframe.referrerPolicy = 'strict-origin-when-cross-origin';
			player.innerHTML = '';
			player.appendChild( iframe );
			player.setAttribute( 'data-id', id );
		}

		player.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-play]' ) ) {
				play( player.getAttribute( 'data-id' ) );
			}
		} );

		gallery.querySelectorAll( '[data-video]' ).forEach( function ( item ) {
			item.addEventListener( 'click', function () {
				gallery.querySelectorAll( '[data-video]' ).forEach( function ( other ) {
					other.classList.toggle( 'is-active', other === item );
					if ( other === item ) {
						other.setAttribute( 'aria-current', 'true' );
					} else {
						other.removeAttribute( 'aria-current' );
					}
				} );
				if ( now ) {
					now.textContent = item.getAttribute( 'data-title' );
				}
				play( item.getAttribute( 'data-video' ) );
				var top = gallery.getBoundingClientRect().top + window.scrollY - 90;
				if ( window.scrollY > top ) {
					window.scrollTo( { top: top, behavior: 'smooth' } );
				}
			} );
		} );
	} );

	/* Reading progress (article pages) */
	var progress = document.querySelector( '.reading-progress' );
	var article = document.querySelector( '.article' );
	if ( progress && article ) {
		var updateProgress = function () {
			var rect = article.getBoundingClientRect();
			var total = rect.height - window.innerHeight;
			var ratio = total > 0 ? Math.min( 1, Math.max( 0, -rect.top / total ) ) : 1;
			progress.style.setProperty( '--progress', ratio.toFixed( 4 ) );
		};
		window.addEventListener( 'scroll', updateProgress, { passive: true } );
		window.addEventListener( 'resize', updateProgress );
		updateProgress();
	}

	/* Copy link */
	document.querySelectorAll( '[data-copy-url]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var url = btn.getAttribute( 'data-copy-url' );
			var done = function () {
				var text = btn.querySelector( '.share__text' );
				var original = text ? text.textContent : '';
				btn.classList.add( 'is-copied' );
				if ( text ) {
					text.textContent = btn.getAttribute( 'data-copied-label' );
				}
				setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					if ( text ) {
						text.textContent = original;
					}
				}, 2000 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( url ).then( done );
			} else {
				window.prompt( '', url );
			}
		} );
	} );

	/* Back to top */
	var toTop = document.querySelector( '.back-to-top' );
	if ( toTop ) {
		window.addEventListener( 'scroll', function () {
			toTop.toggleAttribute( 'hidden', window.scrollY < 600 );
		}, { passive: true } );
		toTop.addEventListener( 'click', function () {
			window.scrollTo( { top: 0 } );
		} );
	}
}() );
