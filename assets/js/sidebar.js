( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.editPost || ! wp.element || ! wp.components ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var C = wp.components;
	var cfg = window.Pan4KirSidebar || { i18n: {} };
	var t = cfg.i18n;

	function Panel() {
		var kw = useState( '' ), keywords = kw[ 0 ], setKeywords = kw[ 1 ];
		var tn = useState( 'sachlich' ), tone = tn[ 0 ], setTone = tn[ 1 ];
		var ln = useState( 'mittel' ), length = ln[ 0 ], setLength = ln[ 1 ];
		var nt = useState( false ), newTitle = nt[ 0 ], setNewTitle = nt[ 1 ];
		var bs = useState( false ), busy = bs[ 0 ], setBusy = bs[ 1 ];
		var er = useState( '' ), error = er[ 0 ], setError = er[ 1 ];
		var ti = useState( '' ), title = ti[ 0 ], setTitle = ti[ 1 ];
		var co = useState( '' ), content = co[ 0 ], setContent = co[ 1 ];
		var ap = useState( '' ), note = ap[ 0 ], setNote = ap[ 1 ];

		function flash( text ) {
			setNote( text );
			setTimeout( function () {
				setNote( '' );
			}, 2500 );
		}

		function generate() {
			if ( '' === keywords.trim() ) {
				setError( t.keywordsMissing );
				return;
			}
			setError( '' );
			setTitle( '' );
			setContent( '' );
			setNote( '' );
			setBusy( true );
			var body = new window.FormData();
			body.append( 'action', 'pan_kir_generate' );
			body.append( 'nonce', cfg.nonce );
			body.append( 'post_id', wp.data.select( 'core/editor' ).getCurrentPostId() );
			body.append( 'title', wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '' );
			body.append( 'keywords', keywords );
			body.append( 'new_title', newTitle ? '1' : '0' );
			body.append( 'tone', tone );
			body.append( 'length', length );
			window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					if ( res && res.success ) {
						setContent( res.data.content || '' );
						setTitle( res.data.title || '' );
					} else {
						setError( ( res && res.data && res.data.message ) || t.error );
					}
				} )
				.catch( function () {
					setError( t.error );
				} )
				.then( function () {
					setBusy( false );
				} );
		}

		function applyTitle() {
			var current = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' );
			if ( current && ! window.confirm( t.confirmReplace ) ) {
				return;
			}
			wp.data.dispatch( 'core/editor' ).editPost( { title: title } );
			flash( t.applied );
		}

		function applyContent() {
			var blocks = wp.blocks.rawHandler( { HTML: content } );
			wp.data.dispatch( 'core/block-editor' ).resetBlocks( blocks );
			flash( t.applied );
		}

		return el(
			C.PanelBody,
			{ initialOpen: true },
			el( C.TextareaControl, {
				label: t.keywords,
				help: t.keywordsHelp,
				value: keywords,
				rows: 4,
				onChange: setKeywords
			} ),
			el( C.CheckboxControl, {
				label: t.newTitle,
				help: t.newTitleHelp,
				checked: newTitle,
				onChange: setNewTitle
			} ),
			el( C.SelectControl, {
				label: t.tone,
				value: tone,
				options: [
					{ label: t.toneSachlich, value: 'sachlich' },
					{ label: t.toneEmotional, value: 'emotional' },
					{ label: t.toneTechnisch, value: 'technisch' },
					{ label: t.toneVerkaufsstark, value: 'verkaufsstark' }
				],
				onChange: setTone
			} ),
			el( C.SelectControl, {
				label: t.length,
				value: length,
				options: [
					{ label: t.lengthKurz, value: 'kurz' },
					{ label: t.lengthMittel, value: 'mittel' },
					{ label: t.lengthLang, value: 'lang' }
				],
				onChange: setLength
			} ),
			el( C.Button, { variant: 'primary', isBusy: busy, disabled: busy, onClick: generate, style: { width: '100%', justifyContent: 'center' } }, busy ? t.generating : t.generate ),
			error ? el( C.Notice, { status: 'error', isDismissible: false }, error ) : null,
			title ? el(
				'div',
				{ style: { marginTop: '16px' } },
				el( C.TextControl, { label: t.titleSuggestion, value: title, onChange: setTitle } ),
				el( C.Button, { variant: 'secondary', onClick: applyTitle, style: { width: '100%', justifyContent: 'center' } }, t.applyTitle )
			) : null,
			content ? el(
				'div',
				{ style: { marginTop: '16px' } },
				el( C.TextareaControl, { label: t.textSuggestion, value: content, rows: 10, onChange: setContent } ),
				el( C.Button, { variant: 'secondary', onClick: applyContent, style: { width: '100%', justifyContent: 'center' } }, t.applyContent )
			) : null,
			note ? el( 'p', { style: { color: '#1f8a5f', fontWeight: 600 } }, note ) : null,
			el(
				'p',
				{ style: { marginTop: '16px', fontSize: '12px', color: '#646970' } },
				t.proText + ' ',
				el( 'a', { href: cfg.proUrl, target: '_blank', rel: 'noopener noreferrer' }, t.proLink )
			)
		);
	}

	var icon = el(
		'svg',
		{ width: 24, height: 24, viewBox: '0 0 24 24', 'aria-hidden': true, focusable: false },
		el( 'defs', null, el( 'linearGradient', { id: 'pan-kir-grad', x1: 0, y1: 0, x2: 1, y2: 1 }, el( 'stop', { offset: 0, stopColor: '#ff9a2e' } ), el( 'stop', { offset: 1, stopColor: '#e8590c' } ) ) ),
		el( 'rect', { width: 24, height: 24, rx: 5.5, fill: 'url(#pan-kir-grad)' } ),
		el( 'path', { fill: '#fff', d: 'M6.4 17.6 7.1 14 14.9 6.2a1.2 1.2 0 0 1 1.7 0l1.1 1.1a1.2 1.2 0 0 1 0 1.7L9.9 16.9z' } ),
		el( 'path', { fill: '#fff', d: 'M17.2 13.4l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z' } )
	);

	function Sidebar() {
		return el(
			wp.element.Fragment,
			null,
			el( wp.editPost.PluginSidebarMoreMenuItem, { target: 'pan-ki-redaktor', icon: icon }, 'Pan-KI-Redaktor' ),
			el( wp.editPost.PluginSidebar, { name: 'pan-ki-redaktor', title: 'Pan-KI-Redaktor', icon: icon }, el( Panel ) )
		);
	}

	wp.plugins.registerPlugin( 'pan-ki-redaktor', { render: Sidebar } );

	/**
	 * Das Symbol verschwindet aus der Leiste, wenn es abgewählt (Stecknadel)
	 * oder die Editor-Einstellungen zurückgesetzt wurden. Bei jedem Laden des
	 * Editors wird es deshalb wieder angeheftet, damit es immer sichtbar ist.
	 */
	window.setTimeout( function () {
		try {
			var id = 'pan-ki-redaktor/pan-ki-redaktor';
			var sel = wp.data.select( 'core/interface' );
			var act = wp.data.dispatch( 'core/interface' );
			if ( sel && act && act.pinItem && sel.isItemPinned && ! sel.isItemPinned( 'core', id ) ) {
				act.pinItem( 'core', id );
			}
		} catch ( e ) {
			// Kein Fehler im Editor auslösen.
		}
	}, 1500 );
} )( window.wp );
