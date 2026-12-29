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
				if ( window.matchMedia( '(max-width: 1023px)' ).matches ) {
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

	/*
	 * Lightbox: photos (href = full image) and YouTube videos (data-youtube).
	 * Links sharing a data-lightbox value form one group (prev/next). A card
	 * may have two links to the same item; items are de-duplicated.
	 */
	( function () {
		var box, stage, caption, counter, prevBtn, nextBtn, items = [], index = 0, opener = null, touchX = null;

		function build() {
			box = document.createElement( 'div' );
			box.className = 'lightbox';
			box.hidden = true;
			box.setAttribute( 'role', 'dialog' );
			box.setAttribute( 'aria-modal', 'true' );
			box.setAttribute( 'aria-label', 'Xem ảnh / video' );
			box.innerHTML =
				'<div class="lightbox__stage" data-lb-stage></div>' +
				'<p class="lightbox__caption" data-lb-caption></p>' +
				'<span class="lightbox__counter" data-lb-counter></span>' +
				'<button type="button" class="lightbox__btn lightbox__close" data-lb-close aria-label="Đóng">&times;</button>' +
				'<button type="button" class="lightbox__btn lightbox__prev" data-lb-prev aria-label="Ảnh trước">&#8249;</button>' +
				'<button type="button" class="lightbox__btn lightbox__next" data-lb-next aria-label="Ảnh sau">&#8250;</button>';
			document.body.appendChild( box );
			stage = box.querySelector( '[data-lb-stage]' );
			caption = box.querySelector( '[data-lb-caption]' );
			counter = box.querySelector( '[data-lb-counter]' );
			prevBtn = box.querySelector( '[data-lb-prev]' );
			nextBtn = box.querySelector( '[data-lb-next]' );

			box.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( '[data-lb-close]' ) || e.target === box || e.target === stage ) {
					close();
				} else if ( e.target.closest( '[data-lb-prev]' ) ) {
					show( index - 1 );
				} else if ( e.target.closest( '[data-lb-next]' ) ) {
					show( index + 1 );
				}
			} );
			box.addEventListener( 'touchstart', function ( e ) {
				touchX = e.touches[ 0 ].clientX;
			}, { passive: true } );
			box.addEventListener( 'touchend', function ( e ) {
				if ( null === touchX ) {
					return;
				}
				var dx = e.changedTouches[ 0 ].clientX - touchX;
				touchX = null;
				if ( Math.abs( dx ) > 50 ) {
					show( index + ( dx < 0 ? 1 : -1 ) );
				}
			} );
			document.addEventListener( 'keydown', function ( e ) {
				if ( box.hidden ) {
					return;
				}
				if ( 'Escape' === e.key ) {
					close();
				} else if ( 'ArrowLeft' === e.key ) {
					show( index - 1 );
				} else if ( 'ArrowRight' === e.key ) {
					show( index + 1 );
				} else if ( 'Tab' === e.key ) {
					// Keep focus inside the dialog.
					var f = [].slice.call( box.querySelectorAll( 'button:not([hidden]), iframe' ) );
					var i = f.indexOf( document.activeElement );
					if ( e.shiftKey && i <= 0 ) {
						f[ f.length - 1 ].focus();
						e.preventDefault();
					} else if ( ! e.shiftKey && i === f.length - 1 ) {
						f[ 0 ].focus();
						e.preventDefault();
					}
				}
			} );
		}

		function show( i ) {
			if ( ! items.length ) {
				return;
			}
			index = ( i + items.length ) % items.length;
			var item = items[ index ];
			stage.innerHTML = '';
			if ( item.youtube ) {
				var frame = document.createElement( 'iframe' );
				frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( item.youtube ) + '?autoplay=1&rel=0';
				frame.title = item.caption || 'YouTube video';
				frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
				frame.allowFullscreen = true;
				frame.referrerPolicy = 'strict-origin-when-cross-origin';
				frame.className = 'lightbox__video';
				stage.appendChild( frame );
			} else {
				var img = document.createElement( 'img' );
				img.className = 'lightbox__img';
				img.alt = item.caption || '';
				img.src = item.src;
				stage.appendChild( img );
				// Preload neighbours for instant next/prev.
				[ index + 1, index - 1 ].forEach( function ( n ) {
					var near = items[ ( n + items.length ) % items.length ];
					if ( near && ! near.youtube ) {
						( new Image() ).src = near.src;
					}
				} );
			}
			caption.textContent = item.caption || '';
			caption.hidden = ! item.caption;
			counter.textContent = items.length > 1 ? ( index + 1 ) + ' / ' + items.length : '';
			prevBtn.hidden = nextBtn.hidden = items.length < 2;
			box.setAttribute( 'aria-label', item.youtube ? 'Video' : 'Ảnh ' + ( index + 1 ) + ' / ' + items.length );
		}

		function close() {
			box.hidden = true;
			stage.innerHTML = ''; // Stops video playback.
			document.documentElement.classList.remove( 'has-lightbox' );
			if ( opener ) {
				opener.focus();
			}
		}

		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '[data-lightbox]' );
			if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey || 0 !== e.button ) {
				return;
			}
			e.preventDefault();
			if ( ! box ) {
				build();
			}
			var group = link.getAttribute( 'data-lightbox' );
			var seen = {};
			var key = function ( el ) {
				return el.getAttribute( 'data-youtube' ) || el.getAttribute( 'href' );
			};
			items = [];
			document.querySelectorAll( '[data-lightbox]' ).forEach( function ( el ) {
				var k = key( el );
				if ( el.getAttribute( 'data-lightbox' ) !== group || seen[ k ] ) {
					return;
				}
				seen[ k ] = true;
				items.push( { src: el.getAttribute( 'href' ), youtube: el.getAttribute( 'data-youtube' ), caption: el.getAttribute( 'data-caption' ) || '' } );
			} );
			opener = link;
			document.documentElement.classList.add( 'has-lightbox' );
			box.hidden = false;
			var current = key( link );
			show( Math.max( 0, items.findIndex( function ( it ) {
				return ( it.youtube || it.src ) === current;
			} ) ) );
			box.querySelector( '[data-lb-close]' ).focus();
		} );
	}() );

	/*
	 * Content images linked to their file (block editor "Link to media"):
	 * open in the lightbox above, one group per page, caption from figcaption.
	 */
	document.querySelectorAll( '.article__content a[href]' ).forEach( function ( a ) {
		var img = a.querySelector( 'img' );
		if ( ! img || a.hasAttribute( 'data-lightbox' ) || ! /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i.test( a.getAttribute( 'href' ) ) ) {
			return;
		}
		var cap = a.closest( 'figure' ) && a.closest( 'figure' ).querySelector( 'figcaption' );
		a.setAttribute( 'data-lightbox', 'content' );
		a.setAttribute( 'data-caption', cap ? cap.textContent.trim() : ( img.getAttribute( 'alt' ) || '' ) );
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
			var fallback = function () {
				window.prompt( 'Sao chép liên kết:', url );
			};
			// navigator.clipboard only exists on HTTPS (and localhost).
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( done, fallback );
			} else {
				fallback();
			}
		} );
	} );

	/*
	 * Email links: the mailto: still opens the visitor's mail app (when one is
	 * set up); the address is also copied and a toast confirms it, so visitors
	 * without a mail app (e.g. Gmail in the browser) can paste it.
	 */
	( function () {
		var toast = null;
		var timer = null;

		function copyText( text ) {
			if ( navigator.clipboard && window.isSecureContext ) {
				return navigator.clipboard.writeText( text ).then( function () {
					return true;
				}, function () {
					return legacyCopy( text );
				} );
			}
			return Promise.resolve( legacyCopy( text ) );
		}

		// Works on plain http, where navigator.clipboard is unavailable.
		function legacyCopy( text ) {
			var area = document.createElement( 'textarea' );
			var ok = false;
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.cssText = 'position:fixed;top:-1000px;opacity:0';
			document.body.appendChild( area );
			area.select();
			try {
				ok = document.execCommand( 'copy' );
			} catch ( err ) {
				ok = false;
			}
			document.body.removeChild( area );
			return ok;
		}

		function showToast( message ) {
			if ( ! toast ) {
				toast = document.createElement( 'div' );
				toast.className = 'toast';
				toast.setAttribute( 'role', 'status' );
				toast.setAttribute( 'aria-live', 'polite' );
				document.body.appendChild( toast );
			}
			toast.textContent = message;
			toast.classList.add( 'is-visible' );
			clearTimeout( timer );
			timer = setTimeout( function () {
				toast.classList.remove( 'is-visible' );
			}, 3500 );
		}

		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( 'a[href^="mailto:"]' );
			if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey || 0 !== e.button ) {
				return;
			}
			// Do not preventDefault: the mail app should still open.
			var address = decodeURIComponent( link.getAttribute( 'href' ).slice( 7 ).split( '?' )[ 0 ] );
			copyText( address ).then( function ( ok ) {
				showToast( ok ? 'Đã sao chép địa chỉ email: ' + address : 'Email: ' + address );
			} );
		} );
	}() );

	/*
	 * Sticky sidebar (see main.css). A sidebar that fits the screen sticks
	 * right below the nav. A taller one follows the scroll direction: going
	 * down it scrolls until its bottom is visible and sticks there; going up
	 * it comes back down until its top sits below the nav again. Done by
	 * moving the sticky `top` between minTop and the nav offset.
	 */
	var sidebar = document.querySelector( '.sidebar' );
	if ( sidebar && window.matchMedia ) {
		var wide = window.matchMedia( '(min-width: 961px)' );
		var stickTop = null;
		var lastY = window.scrollY;
		var ticking = false;

		var limits = function () {
			var offset = parseFloat( getComputedStyle( sidebar ).getPropertyValue( '--sidebar-offset' ) ) || 80;
			var minTop = Math.min( offset, window.innerHeight - sidebar.offsetHeight - 24 );
			return { max: offset, min: minTop };
		};

		var apply = function () {
			ticking = false;
			if ( ! wide.matches ) {
				sidebar.style.removeProperty( '--sidebar-top' );
				stickTop = null;
				lastY = window.scrollY;
				return;
			}
			var lim = limits();
			var y = window.scrollY;
			if ( null === stickTop ) {
				stickTop = lim.max;
			}
			// Down (positive delta) lowers top toward min, up raises it toward the nav.
			stickTop = Math.max( lim.min, Math.min( lim.max, stickTop - ( y - lastY ) ) );
			lastY = y;
			sidebar.style.setProperty( '--sidebar-top', Math.round( stickTop ) + 'px' );
		};

		var schedule = function () {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( apply );
			}
		};

		apply();
		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', schedule, { passive: true } );
		window.addEventListener( 'load', schedule );
		if ( window.ResizeObserver ) {
			// Lazy images and tab switches change the sidebar height.
			new ResizeObserver( schedule ).observe( sidebar );
		}
	}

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
