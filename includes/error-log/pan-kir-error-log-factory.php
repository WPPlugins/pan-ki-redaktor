<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pan_kir_create_error_log() {
	static $instance = null;
	if ( null === $instance ) {
		$instance = new Pan_Kir_Error_Log(
			PAN_KIR_OPTION_KEY . '_errlog',
			PAN_KIR_SLUG,
			'Pan-KI-Redaktor'
		);
	}
	return $instance;
}
