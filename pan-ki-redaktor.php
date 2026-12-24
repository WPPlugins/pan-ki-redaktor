<?php
/**
 * Plugin Name:          Pan-KI-Redaktor
 * Plugin URI:           https://pan4.de/shop/pan-ki-redaktor-pro/
 * Description:          KI-gestützte Textvorschläge für WordPress-Beiträge und -Seiten – direkt im Editor, über den WordPress-eigenen AI-Client (WordPress 7.0+).
 * Version:              1.0.6
 * Requires PHP:         8.0
 * Requires at least:    7.0
 * Author:               Pan4
 * Author URI:           https://pan4.de/
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:           pan-ki-redaktor
 *
 * WICHTIG: Diese Version ist BEWUSST eine eigenständige, stark
 * abgespeckte Codebasis — ausschließlich für die Veröffentlichung im
 * WordPress.org-Verzeichnis. Enthält KEINERLEI Pro-/Lizenz-Logik (keine
 * Lizenzprüfung, keine gesperrten Funktionen) — WordPress.org
 * erlaubt keine im Code vorhandenen, aber lizenzgesperrten Funktionen,
 * auch nicht "vorhanden aber deaktiviert". Die vollständige Pro-Version
 * mit Bulk-Modus, Bulk-Generator, Bildgenerierung, mehreren
 * KI-Anbieter-Optionen usw. bleibt ausschließlich die separat über
 * pan4.de vertriebene Handelsversion ("Pan-KI-Redaktor Pro").
 *
 * Nutzt den WordPress-eigenen AI-Client (wp_ai_client_prompt(), seit
 * WordPress 7.0) statt einer eigenen, direkten Anbieter-Anbindung —
 * keine eigene API-Key-Verwaltung nötig, der Nutzer richtet seinen
 * KI-Anbieter einmalig zentral in WordPress selbst ein
 * (Einstellungen → KI-Verbindungen).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PAN_KIR_VERSION', '1.0.6' );
define( 'PAN_KIR_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAN_KIR_URL', plugin_dir_url( __FILE__ ) );
define( 'PAN_KIR_FILE', __FILE__ );
define( 'PAN_KIR_SLUG', 'pan-ki-redaktor' );
define( 'PAN_KIR_OPTION_KEY', 'pan_kir_settings' );

// Defensive Zusatzprüfung zum "Requires PHP"-Header: auf sehr alten
// Hosting-Umgebungen wird der Header von WordPress selbst nicht immer
// durchgesetzt (z.B. bei manuellem FTP-Upload ohne den Plugin-Installer).
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Pan-KI-Redaktor benötigt PHP 8.0 oder höher.', 'pan-ki-redaktor' ) . '</p></div>';
		}
	);
	return;
}

function pan_kir_init() {
	require_once PAN_KIR_DIR . 'includes/class-pan-kir-context.php';
	require_once PAN_KIR_DIR . 'includes/error-log/class-pan-kir-error-log.php';
	require_once PAN_KIR_DIR . 'includes/error-log/pan-kir-error-log-factory.php';
	require_once PAN_KIR_DIR . 'includes/admin/class-pan-kir-settings.php';
	require_once PAN_KIR_DIR . 'includes/admin/class-pan-kir-metabox.php';

	// Settings hängt auch die optionale Admin-Leiste ein (sichtbar im Frontend); die Admin-Hooks greifen nur im Backend.
	new Pan_Kir_Settings();
	if ( is_admin() ) {
		new Pan_Kir_Metabox();
	}
}
add_action( 'plugins_loaded', 'pan_kir_init' );
