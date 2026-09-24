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
		add_action( 'wp_ajax_pan_kir_generate', array( $this, 'ajax_generate' ) );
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
		wp_localize_script( 'pan-kir-metabox', 'Pan4Ktv', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'pan_kir_generate' ),
			'postId'  => get_the_ID(),
			'i18n'    => array(
				'generating'     => __( 'Generiere …', 'pan-ki-redaktor' ),
				'error'          => __( 'Fehler bei der Generierung.', 'pan-ki-redaktor' ),
				'confirmReplace' => __( 'Vorhandenen Titel wirklich überschreiben?', 'pan-ki-redaktor' ),
				'applied'        => __( '✓ Übernommen', 'pan-ki-redaktor' ),
				'keywordsMissing'=> __( 'Bitte zuerst Stichpunkte eingeben.', 'pan-ki-redaktor' ),
			),
		) );
	}

	public function render( $post ) {
		wp_nonce_field( 'pan_kir_metabox', 'pan_kir_metabox_nonce' );

		$is_elementor_managed = 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true );
		$has_context           = '' !== trim( $post->post_title ) || has_category( '', $post ) || has_tag( '', $post );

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
				<a href="https://pan4.de/shop/beitragstext-pan-einmalig-statt-im-abo-ki-texte-direkt-im-editor/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Beitragstext-Pan ansehen', 'pan-ki-redaktor' ); ?></a>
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

		$context = Pan_Kir_Context::get_context_for_post( $post_id, $keywords );
		if ( ! $context ) {
			wp_send_json_error( array( 'message' => __( 'Beitrag/Seite nicht gefunden.', 'pan-ki-redaktor' ) ) );
		}

		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			wp_send_json_error( array( 'message' => __( 'Der WordPress-AI-Client ist auf dieser Website nicht verfügbar. Benötigt WordPress 7.0 oder höher.', 'pan-ki-redaktor' ) ) );
		}

		$prompt = Pan_Kir_Context::build_prompt( $context, $tone, $length );

		$result = wp_ai_client_prompt( $prompt )
			->using_temperature( 0.7 )
			->generate_text();

		if ( is_wp_error( $result ) ) {
			$this->error_log->error( 'generate', 'AI-Client-Fehler', array( 'message' => $result->get_error_message() ) );
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$result = Pan_Kir_Context::strip_markdown_code_fence( $result );

		$title_suggestion = '';
		if ( ! $context['has_title'] ) {
			$extracted        = Pan_Kir_Context::extract_title_suggestion( $result );
			$title_suggestion = $extracted['title'];
			$result           = $extracted['content'];
		}

		$this->error_log->info( 'generate', 'Vorschlag erfolgreich generiert', array( 'post_id' => $post_id ) );

		wp_send_json_success( array(
			'title'   => $title_suggestion,
			'content' => $result,
		) );
	}
}
