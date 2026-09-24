<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pan_Kir_Settings {

	const MENU_SLUG = 'pan-ki-redaktor';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'pan_kir_error_log_nav', array( $this, 'render_error_log_nav' ) );
	}

	public function add_menu() {
		add_menu_page(
			'Pan-KI-Redaktor',
			'Pan-KI-Redaktor',
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			'dashicons-edit-page'
		);
	}

	/**
	 * FUND-Fix (WP.org-Review): kein direktes <style>-Tag mehr im HTML-
	 * Output — stattdessen korrekt über wp_add_inline_style() an ein
	 * bereits registriertes Handle gehängt.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}
		wp_register_style( 'pan-kir-settings', false, array(), PAN_KIR_VERSION );
		wp_enqueue_style( 'pan-kir-settings' );
		wp_add_inline_style( 'pan-kir-settings', '.pan-kir-card{background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:16px 20px;margin:16px 0;max-width:760px;}' );
	}

	public function render_error_log_nav() {
		?>
		<h1>Pan-KI-Redaktor</h1>
		<h2 class="nav-tab-wrapper">
			<a href="?page=<?php echo esc_attr( self::MENU_SLUG ); ?>" class="nav-tab"><?php esc_html_e( 'Hilfe', 'pan-ki-redaktor' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . PAN_KIR_SLUG . '-errorlog' ) ); ?>" class="nav-tab nav-tab-active"><?php esc_html_e( 'Fehlerprotokoll', 'pan-ki-redaktor' ); ?></a>
		</h2>
		<?php
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1>Pan-KI-Redaktor</h1>
			<h2 class="nav-tab-wrapper">
				<a href="?page=<?php echo esc_attr( self::MENU_SLUG ); ?>" class="nav-tab nav-tab-active"><?php esc_html_e( 'Hilfe', 'pan-ki-redaktor' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . PAN_KIR_SLUG . '-errorlog' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Fehlerprotokoll', 'pan-ki-redaktor' ); ?></a>
			</h2>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'So funktioniert es', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Im Editor jedes Beitrags/jeder Seite erscheint rechts eine Box "Pan-KI-Redaktor". Stichpunkte eintragen, Tonalität und Länge wählen, "Vorschlag generieren" klicken. Der Vorschlag erscheint bearbeitbar zur Kontrolle — erst nach Klick auf "Übernehmen" landet er tatsächlich im Beitrag.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'KI-Anbieter einrichten', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Dieses Plugin nutzt den WordPress-eigenen AI-Client (seit WordPress 7.0) — kein eigener API-Key im Plugin nötig. Den gewünschten KI-Anbieter einmalig zentral einrichten unter:', 'pan-ki-redaktor' ); ?></p>
				<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php esc_html_e( 'WordPress-Einstellungen → Connectors', 'pan-ki-redaktor' ); ?></a></p>
				<p class="description"><?php esc_html_e( 'Ist dort noch kein Anbieter eingerichtet, meldet der "Vorschlag generieren"-Button einen entsprechenden Hinweis.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Mehr Funktionen', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Die separate, eigenständig vertriebene Pro-Version "Beitragstext-Pan" (nicht Teil dieses WordPress.org-Plugins) bietet zusätzlich:', 'pan-ki-redaktor' ); ?></p>
				<ul style="margin:0 0 12px 20px;list-style:disc;">
					<li><?php esc_html_e( '4 direkt integrierte KI-Anbieter zur Auswahl (Mistral, OpenAI, Google Gemini, Anthropic Claude), jeweils mit eigenem API-Key', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Bulk-Modus: mehrere vorhandene Beiträge/Seiten auf einmal mit Textvorschlägen befüllen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Batch-Neuanlage: mehrere neue Entwürfe auf einmal anlegen und befüllen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Beitragsbild-Generierung per KI (eigener, vom Text-Anbieter unabhängiger Bild-Anbieter)', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Bild-zu-Text-Kontext: das vorhandene Beitragsbild fließt automatisch in die Textgenerierung ein', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Automatische Alt-Text-Generierung für das Beitragsbild', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Meta-Beschreibung (erkennt Yoast/Rank Math/AIOSEO automatisch)', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Titel-Varianten: mehrere Überschriften-Alternativen zur Auswahl', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Auszug (Excerpt) aus bestehendem Inhalt zusammenfassen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Fokus-Keyword-Check mit Ampel-Bewertung', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Ton-Konsistenz-Check gegen die letzten veröffentlichten Beiträge', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Interne Verlinkung: Vorschläge nur aus echten, vorhandenen Beiträgen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Tags- und Kategorien-Vorschläge', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Social-Media-Snippets für X und LinkedIn', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Popup-Headline-Vorschlag', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Kontext-Änderungs-Hinweis mit Diff-Modus', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'WP-CLI-Backfill: bestehende Altbeiträge per Kommandozeile nachziehen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Import/Export der kompletten Konfiguration', 'pan-ki-redaktor' ); ?></li>
				</ul>
				<p><a class="button button-primary" href="https://pan4.de/shop/beitragstext-pan-einmalig-statt-im-abo-ki-texte-direkt-im-editor/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Beitragstext-Pan ansehen', 'pan-ki-redaktor' ); ?></a></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Support', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Support:', 'pan-ki-redaktor' ); ?> info@pan4.de</p>
			</div>
		</div>
		<?php
	}
}
