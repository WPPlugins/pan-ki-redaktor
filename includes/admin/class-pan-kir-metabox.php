<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pan_Kir_Metabox {

	private $error_log;

	public function __construct() {
		$this->error_log = pan_kir_create_error_log();

		add_action( 'add_meta_boxes', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_sidebar' ) );
		add_action( 'wp_ajax_pan_kir_generate', array( $this, 'ajax_generate' ) );
	}

	/**
	 * Symbol in der Editor-Leiste oben (Block-Editor): öffnet die Seitenleiste
	 * „Pan-KI-Redaktor“ mit denselben Funktionen wie die Box unten.
	 */
	public function enqueue_sidebar() {
		$post_type = get_post_type();
		if ( ! in_array( $post_type, array( 'post', 'page' ), true ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script(
			'pan-kir-sidebar',
			PAN_KIR_URL . 'assets/js/sidebar.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-blocks' ),
			PAN_KIR_VERSION,
			true
		);
		wp_localize_script(
			'pan-kir-sidebar',
			'Pan4KirSidebar',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'pan_kir_generate' ),
				'proUrl'  => 'https://pan4.de/shop/pan-ki-redaktor-pro/',
				'i18n'    => array(
					'keywords'          => __( 'Stichpunkte (Pflicht)', 'pan-ki-redaktor' ),
					'newTitleHelp'      => __( 'Ohne Haken wird nur bei leerem Titel einer vorgeschlagen.', 'pan-ki-redaktor' ),
					'newTitle'          => __( 'Neuen Titel vorschlagen', 'pan-ki-redaktor' ),
					'keywordsHelp'      => __( 'z. B. Zielgruppe, Ton, worauf es ankommt …', 'pan-ki-redaktor' ),
					'tone'              => __( 'Tonalität', 'pan-ki-redaktor' ),
					'toneSachlich'      => __( 'Sachlich', 'pan-ki-redaktor' ),
					'toneEmotional'     => __( 'Emotional', 'pan-ki-redaktor' ),
					'toneTechnisch'     => __( 'Technisch', 'pan-ki-redaktor' ),
					'toneVerkaufsstark' => __( 'Verkaufsstark', 'pan-ki-redaktor' ),
					'length'            => __( 'Länge', 'pan-ki-redaktor' ),
					'lengthKurz'        => __( 'Kurz', 'pan-ki-redaktor' ),
					'lengthMittel'      => __( 'Mittel', 'pan-ki-redaktor' ),
					'lengthLang'        => __( 'Ausführlich', 'pan-ki-redaktor' ),
					'generate'          => __( 'Vorschlag generieren', 'pan-ki-redaktor' ),
					'generating'        => __( 'Generiere …', 'pan-ki-redaktor' ),
					'error'             => __( 'Fehler bei der Generierung.', 'pan-ki-redaktor' ),
					'keywordsMissing'   => __( 'Bitte zuerst Stichpunkte eingeben.', 'pan-ki-redaktor' ),
					'titleSuggestion'   => __( 'Titelvorschlag', 'pan-ki-redaktor' ),
					'applyTitle'        => __( 'Titel übernehmen', 'pan-ki-redaktor' ),
					'textSuggestion'    => __( 'Textvorschlag (bearbeitbar)', 'pan-ki-redaktor' ),
					'applyContent'      => __( 'Inhalt übernehmen', 'pan-ki-redaktor' ),
					'confirmReplace'    => __( 'Vorhandenen Titel wirklich überschreiben?', 'pan-ki-redaktor' ),
					'applied'           => __( '✓ Übernommen', 'pan-ki-redaktor' ),
					'proText'           => __( 'Mehr Funktionen in der separaten Pro-Version.', 'pan-ki-redaktor' ),
					'proLink'           => __( 'Pan-KI-Redaktor Pro ansehen', 'pan-ki-redaktor' ),
				),
			)
		);
	}

	public function register() {
		foreach ( array( 'post', 'page' ) as $post_type ) {
			add_meta_box(
				'pan-kir-metabox',
				__( 'Pan-KI-Redaktor', 'pan-ki-redaktor' ),
				array( $this, 'render' ),
				$post_type,
				'side',
				'high'
			);
		}
	}

	public function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_style( 'pan-kir-metabox', PAN_KIR_URL . 'assets/css/metabox.css', array(), PAN_KIR_VERSION );
		wp_enqueue_script( 'pan-kir-metabox', PAN_KIR_URL . 'assets/js/metabox.js', array( 'jquery', 'wp-data', 'wp-blocks' ), PAN_KIR_VERSION, true );
		wp_localize_script(
			'pan-kir-metabox',
			'Pan4Ktv',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'pan_kir_generate' ),
				'postId'  => get_the_ID(),
				'i18n'    => array(
					'generating'      => __( 'Generiere …', 'pan-ki-redaktor' ),
					'error'           => __( 'Fehler bei der Generierung.', 'pan-ki-redaktor' ),
					'confirmReplace'  => __( 'Vorhandenen Titel wirklich überschreiben?', 'pan-ki-redaktor' ),
					'applied'         => __( '✓ Übernommen', 'pan-ki-redaktor' ),
					'keywordsMissing' => __( 'Bitte zuerst Stichpunkte eingeben.', 'pan-ki-redaktor' ),
				),
			)
		);
	}

	public function render( $post ) {
		wp_nonce_field( 'pan_kir_metabox', 'pan_kir_metabox_nonce' );

		$is_elementor_managed = 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true );
		$has_context          = '' !== trim( $post->post_title ) || has_category( '', $post ) || has_tag( '', $post );

		?>
		<div class="pan-kir-metabox">
			<?php if ( $is_elementor_managed ) : ?>
				<div class="notice notice-warning inline" style="margin:0 0 10px;padding:6px 10px;">
					<p style="margin:0;font-size:12px;"><?php esc_html_e( 'Diese Seite wird mit Elementor gebaut. Elementor zeigt im Frontend seinen eigenen, separat gespeicherten Inhalt an — ein hier übernommener Text erscheint möglicherweise nicht sichtbar, solange Elementor die Seite verwaltet.', 'pan-ki-redaktor' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! $has_context ) : ?>
				<p class="description" style="background:#fff8e5;border-left:4px solid #dba617;padding:6px 8px;">
					💡 <?php esc_html_e( 'Noch kein Titel/Kategorie/Schlagwörter gesetzt — die KI liefert trotzdem einen Titelvorschlag mit, wenn du unten Stichpunkte einträgst.', 'pan-ki-redaktor' ); ?>
				</p>
			<?php endif; ?>

			<p>
				<label for="pan-kir-keywords"><strong><?php esc_html_e( 'Stichpunkte (Pflicht)', 'pan-ki-redaktor' ); ?></strong></label><br/>
				<textarea id="pan-kir-keywords" rows="3" style="width:100%;" placeholder="<?php esc_attr_e( 'z.B. Zielgruppe, Ton, worauf es ankommt …', 'pan-ki-redaktor' ); ?>"></textarea>
			</p>

			<p>
				<label for="pan-kir-tone"><?php esc_html_e( 'Tonalität', 'pan-ki-redaktor' ); ?></label>
				<select id="pan-kir-tone" style="width:100%;">
					<option value="sachlich"><?php esc_html_e( 'Sachlich', 'pan-ki-redaktor' ); ?></option>
					<option value="emotional"><?php esc_html_e( 'Emotional', 'pan-ki-redaktor' ); ?></option>
					<option value="technisch"><?php esc_html_e( 'Technisch', 'pan-ki-redaktor' ); ?></option>
					<option value="verkaufsstark"><?php esc_html_e( 'Verkaufsstark', 'pan-ki-redaktor' ); ?></option>
				</select>
			</p>
			<p>
				<label for="pan-kir-length"><?php esc_html_e( 'Länge', 'pan-ki-redaktor' ); ?></label>
				<select id="pan-kir-length" style="width:100%;">
					<option value="kurz"><?php esc_html_e( 'Kurz', 'pan-ki-redaktor' ); ?></option>
					<option value="mittel" selected><?php esc_html_e( 'Mittel', 'pan-ki-redaktor' ); ?></option>
					<option value="lang"><?php esc_html_e( 'Ausführlich', 'pan-ki-redaktor' ); ?></option>
				</select>
			</p>

			<p>
				<button type="button" class="button button-primary" id="pan-kir-generate" style="width:100%;"><?php esc_html_e( 'Vorschlag generieren', 'pan-ki-redaktor' ); ?></button>
			</p>

			<div id="pan-kir-result" style="display:none;">
				<div id="pan-kir-title-box" style="display:none;margin-bottom:8px;">
					<label><strong><?php esc_html_e( 'Titelvorschlag', 'pan-ki-redaktor' ); ?></strong></label>
					<input type="text" id="pan-kir-title-preview" style="width:100%;" readonly />
					<button type="button" class="button pan-kir-apply-btn" id="pan-kir-apply-title" style="width:100%;margin-top:4px;background:#1f8a5f;border-color:#1a7350;color:#fff;"><?php esc_html_e( 'Titel übernehmen', 'pan-ki-redaktor' ); ?></button>
				</div>
				<label><strong><?php esc_html_e( 'Textvorschlag (bearbeitbar)', 'pan-ki-redaktor' ); ?></strong></label>
				<textarea id="pan-kir-content-preview" rows="10" style="width:100%;"></textarea>
				<button type="button" class="button pan-kir-apply-btn" id="pan-kir-apply-content" style="width:100%;margin-top:4px;background:#1f8a5f;border-color:#1a7350;color:#fff;"><?php esc_html_e( 'Inhalt übernehmen', 'pan-ki-redaktor' ); ?></button>
				<span id="pan-kir-applied-note" style="display:none;color:#1f8a5f;font-weight:600;"></span>
			</div>
			<div id="pan-kir-error" class="notice notice-error inline" style="display:none;padding:4px 8px;"></div>

			<hr style="margin:16px 0;" />
			<p style="font-size:12px;color:#646970;">
				<?php esc_html_e( 'Mehr Funktionen (Bulk-Modus, mehrere KI-Anbieter, Beitragsbild-Generierung, Meta-Beschreibung u.v.m.) in der separaten Pro-Version.', 'pan-ki-redaktor' ); ?>
				<a href="https://pan4.de/shop/pan-ki-redaktor-pro/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pan-KI-Redaktor Pro ansehen', 'pan-ki-redaktor' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Generiert den Vorschlag über den WordPress-eigenen AI-Client
	 * (wp_ai_client_prompt(), seit WordPress 7.0) — keine eigene
	 * Anbieter-Anbindung, kein eigener API-Key nötig.
	 */
	public function ajax_generate() {
		check_ajax_referer( 'pan_kir_generate', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'pan-ki-redaktor' ) ) );
		}

		$keywords = isset( $_POST['keywords'] ) ? sanitize_textarea_field( wp_unslash( $_POST['keywords'] ) ) : '';
		if ( '' === trim( $keywords ) ) {
			wp_send_json_error( array( 'message' => __( 'Stichpunkte fehlen.', 'pan-ki-redaktor' ) ) );
		}

		$tone   = isset( $_POST['tone'] ) ? sanitize_key( $_POST['tone'] ) : 'sachlich';
		$length = isset( $_POST['length'] ) ? sanitize_key( $_POST['length'] ) : 'mittel';

		$editor_title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : null;
		$new_title    = isset( $_POST['new_title'] ) && '1' === sanitize_key( wp_unslash( $_POST['new_title'] ) );
		if ( $new_title ) {
			$editor_title = '';
		}
		$context = Pan_Kir_Context::get_context_for_post( $post_id, $keywords, $editor_title );
		if ( ! $context ) {
			wp_send_json_error( array( 'message' => __( 'Beitrag/Seite nicht gefunden.', 'pan-ki-redaktor' ) ) );
		}

		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			wp_send_json_error( array( 'message' => __( 'Der WordPress-AI-Client ist auf dieser Website nicht verfügbar. Benötigt WordPress 7.0 oder höher.', 'pan-ki-redaktor' ) ) );
		}

		$prompt = Pan_Kir_Context::build_prompt( $context, $tone, $length );

		// Bevorzugte Modelle: eigene Eingabe zuerst, danach schnelle/günstige Standardmodelle.
		// Passt keines zum verbundenen Anbieter, wählt WordPress selbst ein Modell.
		$own_model = trim( (string) get_option( 'pan_kir_model', '' ) );
		$attempts  = '' !== $own_model
			? array( array( $own_model ) )
			: array(
				array( 'mistral-small-latest', 'gemini-2.5-flash', 'gpt-4o-mini', 'claude-haiku-4-5' ),
				array( 'ministral-8b-latest', 'ministral-3b-latest', 'gemini-2.5-flash-lite', 'gpt-4o-mini', 'claude-haiku-4-5' ),
			);

		// Der WordPress-AI-Client bricht standardmäßig nach 30 Sekunden ab — für lange Texte zu knapp.
		$timeout_filter = static function () {
			return 120;
		};
		add_filter( 'wp_ai_client_default_request_timeout', $timeout_filter );

		$result = null;
		foreach ( $attempts as $preferred ) {
			$result = wp_ai_client_prompt( $prompt )
				->using_temperature( 0.7 )
				->using_model_preference( ...$preferred )
				->generate_text();

			// Bei Überlastung/Limit eines Modells (z. B. kostenloser Tarif) mit einem kleineren Modell erneut versuchen.
			if ( ! is_wp_error( $result ) ) {
				break;
			}
			$err = $result->get_error_message();
			if ( false === stripos( $err, '429' ) && false === stripos( $err, 'rate limit' ) && false === stripos( $err, 'too many' ) && false === stripos( $err, 'overload' ) && false === stripos( $err, 'capacity' ) && false === stripos( $err, '503' ) ) {
				break;
			}
		}

		remove_filter( 'wp_ai_client_default_request_timeout', $timeout_filter );

		if ( is_wp_error( $result ) ) {
			$this->error_log->error( 'generate', 'AI-Client-Fehler', array( 'message' => $result->get_error_message() ) );
			$message = $result->get_error_message();
			if ( false !== stripos( $message, 'timed out' ) || false !== stripos( $message, 'timeout' ) ) {
				wp_send_json_error( array( 'message' => __( 'Der KI-Anbieter hat zu lange gebraucht (Zeitüberschreitung). Wähle eine kürzere Länge oder ein kleineres Modell und versuche es erneut.', 'pan-ki-redaktor' ) ) );
			}
			if ( false !== stripos( $message, '429' ) || false !== stripos( $message, 'rate limit' ) || false !== stripos( $message, 'too many requests' ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					$message = __( 'Der KI-Anbieter meldet: zu viele Anfragen oder Überlastung (Limit erreicht, z. B. im kostenlosen Tarif). Bitte etwa eine Minute warten und erneut versuchen. Hilft das nicht, trage in der Hilfe unter „Einstellung“ ein kleineres Modell ein, z. B. mistral-small-latest.', 'pan-ki-redaktor' );
				} else {
					$message = __( 'Der KI-Anbieter meldet: zu viele Anfragen. Bitte etwa eine Minute warten und erneut versuchen.', 'pan-ki-redaktor' );
				}
				wp_send_json_error( array( 'message' => $message ) );
			}
			if ( false !== stripos( $message, 'no models found' ) || false !== stripos( $message, 'no provider' ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					$message = __( 'Es ist noch kein KI-Anbieter verbunden. Verbinde unter Einstellungen → Connectors einen KI-Anbieter (z. B. mit deinem API-Schlüssel) und versuche es erneut.', 'pan-ki-redaktor' );
				} else {
					$message = __( 'Es ist noch kein KI-Anbieter verbunden. Bitte einen Administrator, unter Einstellungen → Connectors einen KI-Anbieter zu verbinden.', 'pan-ki-redaktor' );
				}
			}
			wp_send_json_error( array( 'message' => $message ) );
		}

		$result = Pan_Kir_Context::strip_markdown_code_fence( $result );

		$title_suggestion = '';
		if ( ! $context['has_title'] ) {
			$extracted        = Pan_Kir_Context::extract_title_suggestion( $result );
			$title_suggestion = $extracted['title'];
			$result           = $extracted['content'];
		}

		$title_suggestion = Pan_Kir_Context::clean_title( $title_suggestion );
		$cleaned          = Pan_Kir_Context::clean_html( $result );
		$result           = $cleaned['content'];
		if ( '' === $title_suggestion && ! $context['has_title'] && '' !== $cleaned['h1'] ) {
			$title_suggestion = Pan_Kir_Context::clean_title( $cleaned['h1'] );
		}

		$this->error_log->info( 'generate', 'Vorschlag erfolgreich generiert', array( 'post_id' => $post_id ) );

		wp_send_json_success(
			array(
				'title'   => $title_suggestion,
				'content' => $result,
			)
		);
	}
}
