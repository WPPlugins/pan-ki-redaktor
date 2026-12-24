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
		add_action( 'admin_init', array( $this, 'register_options' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar_node' ), 80 );
	}

	public function register_options() {
		register_setting(
			'pan_kir_options',
			'pan_kir_model',
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'pan_kir_options',
			'pan_kir_adminbar',
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
	}

	/**
	 * Optionaler Eintrag in der schwarzen Admin-Leiste (Einstellung auf der Hilfe-Seite).
	 *
	 * @param WP_Admin_Bar $bar Admin-Leiste.
	 */
	public function admin_bar_node( $bar ) {
		if ( ! get_option( 'pan_kir_adminbar', false ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'pan-kir',
				'title' => '<span style="display:inline-flex;align-items:center;gap:6px;vertical-align:top;height:32px;white-space:nowrap;"><img alt="" width="18" height="18" style="display:block;width:18px;height:18px;max-width:18px;margin:0;padding:0;" src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCI+PGRlZnM+PGxpbmVhckdyYWRpZW50IGlkPSJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+PHN0b3Agb2Zmc2V0PSIwIiBzdG9wLWNvbG9yPSIjZmY5YTJlIi8+PHN0b3Agb2Zmc2V0PSIxIiBzdG9wLWNvbG9yPSIjZTg1OTBjIi8+PC9saW5lYXJHcmFkaWVudD48L2RlZnM+PHJlY3Qgd2lkdGg9IjI0IiBoZWlnaHQ9IjI0IiByeD0iNS41IiBmaWxsPSJ1cmwoI2cpIi8+PHBhdGggZmlsbD0iI2ZmZiIgZD0iTTYuNCAxNy42IDcuMSAxNCAxNC45IDYuMmExLjIgMS4yIDAgMCAxIDEuNyAwbDEuMSAxLjFhMS4yIDEuMiAwIDAgMSAwIDEuN0w5LjkgMTYuOXoiLz48cGF0aCBmaWxsPSIjZmZmIiBkPSJNMTcuMiAxMy40bC44IDIuMiAyLjIuOC0yLjIuOC0uOCAyLjItLjgtMi4yLTIuMi0uOCAyLjItLjh6Ii8+PC9zdmc+" />Pan-KI-Redaktor</span>',
				'href'  => admin_url( 'post-new.php' ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'pan-kir',
				'id'     => 'pan-kir-post',
				'title'  => __( 'Neuer Beitrag', 'pan-ki-redaktor' ),
				'href'   => admin_url( 'post-new.php' ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'pan-kir',
				'id'     => 'pan-kir-page',
				'title'  => __( 'Neue Seite', 'pan-ki-redaktor' ),
				'href'   => admin_url( 'post-new.php?post_type=page' ),
			)
		);
		if ( current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'parent' => 'pan-kir',
					'id'     => 'pan-kir-help',
					'title'  => __( 'Hilfe', 'pan-ki-redaktor' ),
					'href'   => admin_url( 'admin.php?page=' . self::MENU_SLUG ),
				)
			);
		}
	}

	public function add_menu() {
		add_menu_page(
			'Pan-KI-Redaktor',
			'Pan-KI-Redaktor',
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZmlsbD0iI2E3YWFhZCIgZD0iTTYuNCAxNy42IDcuMSAxNCAxNC45IDYuMmExLjIgMS4yIDAgMCAxIDEuNyAwbDEuMSAxLjFhMS4yIDEuMiAwIDAgMSAwIDEuN0w5LjkgMTYuOXoiLz48cGF0aCBmaWxsPSIjYTdhYWFkIiBkPSJNMTcuMiAxMy40bC44IDIuMiAyLjIuOC0yLjIuOC0uOCAyLjItLjgtMi4yLTIuMi0uOCAyLjItLjh6Ii8+PC9zdmc+'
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . PAN_KIR_SLUG . '-errorlog' ) ); ?>" class="nav-tab nav-tab-active"><?php esc_html_e( 'Fehlerprotokoll', 'pan-ki-redaktor' ); ?></a>
			<a href="?page=<?php echo esc_attr( self::MENU_SLUG ); ?>" class="nav-tab"><?php esc_html_e( 'Hilfe', 'pan-ki-redaktor' ); ?></a>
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
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . PAN_KIR_SLUG . '-errorlog' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Fehlerprotokoll', 'pan-ki-redaktor' ); ?></a>
				<a href="?page=<?php echo esc_attr( self::MENU_SLUG ); ?>" class="nav-tab nav-tab-active"><?php esc_html_e( 'Hilfe', 'pan-ki-redaktor' ); ?></a>
			</h2>

			<div class="pan-kir-hero" style="max-width:760px;margin:16px 0;border-radius:8px;overflow:hidden;background:linear-gradient(135deg,#14213d,#1f3a6b);color:#fff;padding:22px 24px;display:flex;gap:18px;align-items:center;flex-wrap:wrap;">
				<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="pan-kir-hero-grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff9a2e"/><stop offset="1" stop-color="#e8590c"/></linearGradient></defs><rect width="24" height="24" rx="5.5" fill="url(#pan-kir-hero-grad)"/><path fill="#fff" d="M6.4 17.6 7.1 14 14.9 6.2a1.2 1.2 0 0 1 1.7 0l1.1 1.1a1.2 1.2 0 0 1 0 1.7L9.9 16.9z"/><path fill="#fff" d="M17.2 13.4l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z"/></svg>
				<div style="flex:1;min-width:240px;">
					<div style="font-size:20px;font-weight:700;line-height:1.3;"><?php esc_html_e( 'KI-Textvorschläge direkt im Editor', 'pan-ki-redaktor' ); ?></div>
					<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;font-size:13px;">
						<span style="background:rgba(255,255,255,.14);border-radius:999px;padding:4px 12px;">1 · <?php esc_html_e( 'Stichpunkte eintragen', 'pan-ki-redaktor' ); ?></span>
						<span style="background:rgba(255,255,255,.14);border-radius:999px;padding:4px 12px;">2 · <?php esc_html_e( 'Vorschlag generieren', 'pan-ki-redaktor' ); ?></span>
						<span style="background:#ff8a1f;border-radius:999px;padding:4px 12px;font-weight:600;">3 · <?php esc_html_e( 'Prüfen und übernehmen', 'pan-ki-redaktor' ); ?></span>
					</div>
				</div>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Einstellung', 'pan-ki-redaktor' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'pan_kir_options' ); ?>
					<p>
						<label for="pan_kir_model"><strong><?php esc_html_e( 'KI-Modell (optional)', 'pan-ki-redaktor' ); ?></strong></label><br />
						<input type="text" id="pan_kir_model" name="pan_kir_model" class="regular-text" list="pan-kir-model-list" value="<?php echo esc_attr( (string) get_option( 'pan_kir_model', '' ) ); ?>" placeholder="mistral-small-latest" />
						<datalist id="pan-kir-model-list">
							<option value="mistral-small-latest"></option>
							<option value="ministral-8b-latest"></option>
							<option value="mistral-large-latest"></option>
							<option value="gemini-2.5-flash"></option>
							<option value="gpt-4o-mini"></option>
							<option value="claude-haiku-4-5"></option>
						</datalist><br />
						<span class="description"><?php esc_html_e( 'Leer lassen: das Plugin bevorzugt schnelle, günstige Modelle und nimmt sonst, was WordPress auswählt. Bei „Too Many Requests“ (Limit im kostenlosen Tarif) hilft oft ein kleines Modell, z. B. mistral-small-latest bei Mistral. Das Modell muss zum verbundenen Anbieter unter Connectors passen.', 'pan-ki-redaktor' ); ?></span>
					</p>
					<input type="hidden" name="pan_kir_adminbar" value="0" />
					<p>
						<label>
							<input type="checkbox" name="pan_kir_adminbar" value="1" <?php checked( (bool) get_option( 'pan_kir_adminbar', false ) ); ?> />
							<?php esc_html_e( 'In der schwarzen Admin-Leiste oben anzeigen (Schnellzugriff: Neuer Beitrag, Neue Seite, Hilfe)', 'pan-ki-redaktor' ); ?>
						</label>
					</p>
					<?php submit_button( __( 'Speichern', 'pan-ki-redaktor' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Direkt loslegen', 'pan-ki-redaktor' ); ?></h3>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><span class="dashicons dashicons-edit" style="margin-top:4px;"></span> <?php esc_html_e( 'Neuen Beitrag erstellen', 'pan-ki-redaktor' ); ?></a>
					<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><span class="dashicons dashicons-admin-page" style="margin-top:4px;"></span> <?php esc_html_e( 'Neue Seite erstellen', 'pan-ki-redaktor' ); ?></a>
				</p>
				<p class="description"><?php esc_html_e( 'Im Editor findest du Pan-KI-Redaktor oben in der Leiste als Symbol (Stift-Seite) und zusätzlich unten im Bereich „Metaboxen“.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'So funktioniert es', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Im Editor jedes Beitrags/jeder Seite öffnet das Symbol „Pan-KI-Redaktor“ oben rechts in der Leiste eine Seitenleiste (dieselben Funktionen gibt es als Box unten im Bereich „Metaboxen“). Stichpunkte eintragen, Tonalität und Länge wählen, "Vorschlag generieren" klicken. Der Vorschlag erscheint bearbeitbar zur Kontrolle — erst nach Klick auf "Übernehmen" landet er tatsächlich im Beitrag.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'KI-Anbieter einrichten', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Dieses Plugin nutzt den WordPress-eigenen AI-Client (seit WordPress 7.0) — kein eigener API-Key im Plugin nötig. Den gewünschten KI-Anbieter einmalig zentral einrichten unter:', 'pan-ki-redaktor' ); ?></p>
				<p><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php esc_html_e( 'WordPress-Einstellungen → Connectors', 'pan-ki-redaktor' ); ?></a></p>
				<p class="description"><?php esc_html_e( 'Ist dort noch kein Anbieter eingerichtet, meldet der "Vorschlag generieren"-Button einen entsprechenden Hinweis.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'KI-Kosten und Datenschutz', 'pan-ki-redaktor' ); ?></h3>
				<ul style="margin:0 0 12px 20px;list-style:disc;">
					<li><strong><?php esc_html_e( 'Kosten:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Die KI läuft über den KI-Anbieter, den du in WordPress unter „Connectors“ verbunden hast. Die Kosten dort trägst du selbst. Je nach Anbieter gibt es einen kostenlosen Einstieg mit Limits.', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Limit setzen:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Lege beim Anbieter ein Ausgabenlimit fest, damit keine unerwarteten Kosten entstehen.', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Schlüssel:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Dieses Plugin speichert keinen Schlüssel. Er liegt im Connector von WordPress.', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Datenschutz:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Beim Klick auf „Vorschlag generieren“ gehen Titel, Kategorie, Schlagwörter und deine Stichpunkte an den verbundenen KI-Anbieter. Das ist eine Fremdanbindung und nur aktiv, wenn du sie nutzt. Nichts wird im Hintergrund gesendet.', 'pan-ki-redaktor' ); ?></li>
				</ul>
				<p><em><?php esc_html_e( 'Wer bezahlt die KI?', 'pan-ki-redaktor' ); ?></em> <?php esc_html_e( 'Du, direkt beim KI-Anbieter, nach seinem Tarif. Pan4 verdient daran nichts.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Mehr Funktionen mit Pan-KI-Redaktor Pro', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Dieses kostenlose Plugin schreibt einen Beitrag oder eine Seite nach dem anderen. Wenn du regelmäßig und in größerer Menge Texte erstellst, spart dir die separate Pro-Version viel Zeit. Sie wird eigenständig vertrieben und ist nicht Teil dieses WordPress.org-Plugins.', 'pan-ki-redaktor' ); ?></p>
				<p><strong><?php esc_html_e( 'Die wichtigsten Vorteile:', 'pan-ki-redaktor' ); ?></strong></p>
				<ul style="margin:0 0 12px 20px;list-style:disc;">
					<li><strong><?php esc_html_e( 'Bulk:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'viele Beiträge auf einmal befüllen oder bis zu 15 neue Entwürfe in einem Durchgang anlegen', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Eigene KI-Anbindung im Plugin:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'funktioniert auch ohne WordPress 7, zusätzlich mit OpenRouter oder jedem OpenAI-kompatiblen Anbieter, mit Schlüssel- und Verbindungstest direkt im Plugin', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Bilder:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Beitragsbild als Kontext, automatischer Alt-Text, optional KI-Beitragsbild', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'SEO:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Meta-Beschreibung direkt ins Feld von Seo-Pan, Yoast, Rank Math oder AIOSEO, dazu Titel-Varianten, Fokus-Keyword-Check und interne Verlinkung', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Kein Abo:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'einmal kaufen, Lizenz für bis zu 3 Websites', 'pan-ki-redaktor' ); ?></li>
				</ul>
				<p><strong><?php esc_html_e( 'Alle zusätzlichen Funktionen im Überblick:', 'pan-ki-redaktor' ); ?></strong></p>
				<ul style="margin:0 0 12px 20px;list-style:disc;">
					<li><strong><?php esc_html_e( 'Kein Abo:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'einmal kaufen, Lizenz für bis zu 3 Websites', 'pan-ki-redaktor' ); ?></li>
					<li><strong><?php esc_html_e( 'Eigene KI-Anbindung im Plugin:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'OpenRouter, Mistral AI, OpenAI, Google Gemini, Anthropic Claude oder ein eigener OpenAI-kompatibler Anbieter, mit eigenem Schlüssel und eigenem Modell direkt im Plugin. Läuft auch ohne WordPress 7 und unabhängig von den WordPress-Konnektoren.', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Einmal einrichten mit Pan-KI-Schlüssel: ein Zusatz-Plugin, das jeder Bestellung beiliegt, richtet die KI zentral für alle Pan4 KI-Plugins ein', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Bulk-Modus: mehrere vorhandene Beiträge/Seiten auf einmal mit Textvorschlägen befüllen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Bulk-Generator: bis zu 15 neue Entwürfe auf einmal anlegen und befüllen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Bild-zu-Text-Kontext: das vorhandene Beitragsbild fließt in die Textgenerierung ein, dazu automatischer Alt-Text', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Beitragsbild-Generierung per KI (OpenAI, Google Gemini oder Stability AI), standardmäßig aus', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Meta-Beschreibung direkt ins Feld von', 'pan-ki-redaktor' ); ?> <strong>Seo-Pan</strong><?php esc_html_e( ', Yoast, Rank Math oder AIOSEO', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Titel-Varianten und Auszug (Excerpt) per Klick', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Fokus-Keyword-Check mit Ampel und Ton-Konsistenz-Check gegen die letzten Beiträge', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Interne Verlinkung: Vorschläge nur aus echten, vorhandenen Beiträgen', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Tags- und Kategorien-Vorschläge', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Social-Media-Snippets für X und LinkedIn, Popup-Headline-Vorschlag', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Kontext-Änderungs-Hinweis mit Diff-Modus und Lesbarkeits-Hinweis', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'WP-CLI-Backfill mit Dry-Run-Vorschau', 'pan-ki-redaktor' ); ?></li>
					<li><?php esc_html_e( 'Import/Export der Einstellungen und Gefahrenzone zum gezielten Entfernen der Plugin-Daten', 'pan-ki-redaktor' ); ?></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Die KI-Kosten beim Anbieter sind nicht im Preis enthalten.', 'pan-ki-redaktor' ); ?></p>
				<p><a class="button button-primary" href="https://pan4.de/shop/pan-ki-redaktor-pro/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pan-KI-Redaktor Pro ansehen', 'pan-ki-redaktor' ); ?></a></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Plugin löschen / deinstallieren', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Dieses Plugin speichert fast nichts. Wenn du es unter „Plugins“ löschst, werden die Programmdateien, das Fehlerprotokoll und deine Einstellungen (Modell, Admin-Leiste) aus der Datenbank entfernt. Es gibt keine Gefahrenzone und nichts, was zurückbleibt.', 'pan-ki-redaktor' ); ?></p>
				<p><strong><?php esc_html_e( 'Was immer bleibt:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'alle Texte und Titel, die du übernommen hast. Das sind normale Inhalte deiner Beiträge und Seiten. Auch der KI-Anbieter unter „Connectors“ bleibt, er gehört zu WordPress.', 'pan-ki-redaktor' ); ?></p>
				<p><strong><?php esc_html_e( 'Tipp:', 'pan-ki-redaktor' ); ?></strong> <?php esc_html_e( 'Wenn du das Fehlerprotokoll für den Support brauchst, exportiere es vorher im Tab „Fehlerprotokoll“.', 'pan-ki-redaktor' ); ?></p>
			</div>

			<div class="pan-kir-card">
				<h3><?php esc_html_e( 'Support', 'pan-ki-redaktor' ); ?></h3>
				<p><?php esc_html_e( 'Support:', 'pan-ki-redaktor' ); ?> info@pan4.de</p>
			</div>
		</div>
		<?php
	}
}
