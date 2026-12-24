( function ( $ ) {
	'use strict';

	$( function () {
		var $generateBtn = $( '#pan-kir-generate' );
		var $keywords     = $( '#pan-kir-keywords' );
		var $result       = $( '#pan-kir-result' );
		var $titleBox     = $( '#pan-kir-title-box' );
		var $titlePreview = $( '#pan-kir-title-preview' );
		var $contentPreview = $( '#pan-kir-content-preview' );
		var $error        = $( '#pan-kir-error' );
		var $appliedNote  = $( '#pan-kir-applied-note' );

		function isBlockEditor() {
			return !! ( window.wp && wp.data && wp.data.select( 'core/editor' ) );
		}

		function showApplied() {
			$appliedNote.text( Pan4Ktv.i18n.applied ).show();
			setTimeout( function () {
				$appliedNote.fadeOut();
			}, 2500 );
		}

		$generateBtn.on( 'click', function () {
			var keywords = $keywords.val();
			if ( '' === $.trim( keywords ) ) {
				$error.text( Pan4Ktv.i18n.keywordsMissing ).show();
				return;
			}
			$error.hide();
			$result.hide();
			$titleBox.hide();
			$titlePreview.val( '' );
			$contentPreview.val( '' );
			$generateBtn.prop( 'disabled', true ).text( Pan4Ktv.i18n.generating );

			$.post( Pan4Ktv.ajaxUrl, {
				action: 'pan_kir_generate',
				nonce: Pan4Ktv.nonce,
				post_id: Pan4Ktv.postId,
				title: isBlockEditor() ? ( wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '' ) : $( '#title' ).val(),
				keywords: keywords,
				tone: $( '#pan-kir-tone' ).val(),
				length: $( '#pan-kir-length' ).val()
			} ).done( function ( response ) {
				if ( response.success ) {
					$contentPreview.val( response.data.content );
					if ( response.data.title ) {
						$titlePreview.val( response.data.title );
						$titleBox.show();
					} else {
						$titleBox.hide();
					}
					$result.show();
				} else {
					$error.text( ( response.data && response.data.message ) || Pan4Ktv.i18n.error ).show();
				}
			} ).fail( function () {
				$error.text( Pan4Ktv.i18n.error ).show();
			} ).always( function () {
				$generateBtn.prop( 'disabled', false ).text( wp.i18n ? wp.i18n.__( 'Vorschlag generieren' ) : 'Vorschlag generieren' );
			} );
		} );

		// --- Titel übernehmen ---
		$( '#pan-kir-apply-title' ).on( 'click', function () {
			var newTitle = $titlePreview.val();

			if ( isBlockEditor() ) {
				var currentTitle = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' );
				if ( currentTitle && ! window.confirm( Pan4Ktv.i18n.confirmReplace ) ) {
					return;
				}
				wp.data.dispatch( 'core/editor' ).editPost( { title: newTitle } );
			} else {
				var $titleField = $( '#title' );
				if ( $titleField.val() && ! window.confirm( Pan4Ktv.i18n.confirmReplace ) ) {
					return;
				}
				$titleField.val( newTitle );
			}
			showApplied();
		} );

		// --- Inhalt übernehmen (Block-Editor über wp.blocks, klassisch über TinyMCE/#content) ---
		$( '#pan-kir-apply-content' ).on( 'click', function () {
			var newContent = $contentPreview.val();

			if ( isBlockEditor() ) {
				var blocks = wp.blocks.rawHandler( { HTML: newContent } );
				wp.data.dispatch( 'core/block-editor' ).resetBlocks( blocks );
			} else if ( window.tinymce && tinymce.get( 'content' ) && ! tinymce.get( 'content' ).isHidden() ) {
				tinymce.get( 'content' ).setContent( newContent );
			} else {
				$( '#content' ).val( newContent );
			}
			showApplied();
		} );
	} );
} )( jQuery );
