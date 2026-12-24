<?php
/**
 * Bewusster No-Op — dieses schlanke Plugin hat keine "Gefahrenzone"-UI
 * (keine API-Keys, kaum Einstellungen), daher hier direkt die wenigen
 * eigenen Optionen entfernen: Fehlerprotokoll-Eintrag.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'pan_kir_settings_errlog' );
delete_option( 'pan_kir_adminbar' );
delete_option( 'pan_kir_model' );
