<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eindeutig präfixte, eigenständige Klasse — kein geteilter Klassenname
 * mit anderen -Pan-Plugins, daher kein Kollisionsschutz nötig.
 */
class Pan_Kir_Error_Log {

	const MAX_ENTRIES  = 200;
	const MAX_AGE_DAYS = 90;

	private $option_key;
	private $parent_slug;
	private $plugin_label;
	private $export_action;

	public function __construct( $option_key, $parent_slug, $plugin_label ) {
		$this->option_key    = $option_key;
		$this->parent_slug   = $parent_slug;
		$this->plugin_label  = $plugin_label;
		$this->export_action = $option_key . '_export';

		add_action( 'admin_menu', array( $this, 'add_page' ), 25 );
		add_action( 'admin_post_' . $this->export_action, array( $this, 'handle_export' ) );
	}

	public function log( $severity, $context, $message, $data = array() ) {
		$severity = sanitize_key( $severity );
		if ( ! in_array( $severity, array( 'info', 'warning', 'error' ), true ) ) {
			$severity = 'error' === $severity ? 'error' : 'info';
		}

		$entries   = get_option( $this->option_key, array() );
		$entries[] = array(
			'time'     => current_time( 'mysql' ),
			'severity' => $severity,
			'context'  => sanitize_text_field( $context ),
			'message'  => sanitize_text_field( $message ),
			'data'     => $this->mask_sensitive( $data ),
		);

		$cutoff  = strtotime( '-' . self::MAX_AGE_DAYS . ' days' );
		$entries = array_values(
			array_filter(
				$entries,
				function ( $e ) use ( $cutoff ) {
					$t = isset( $e['time'] ) ? strtotime( $e['time'] ) : false;
					return false === $t || $t >= $cutoff;
				}
			)
		);
		if ( count( $entries ) > self::MAX_ENTRIES ) {
			$entries = array_slice( $entries, -1 * self::MAX_ENTRIES );
		}

		update_option( $this->option_key, $entries, false );
	}

	public function error( $context, $message, $data = array() ) {
		$this->log( 'error', $context, $message, $data );
	}

	public function warning( $context, $message, $data = array() ) {
		$this->log( 'warning', $context, $message, $data );
	}

	public function info( $context, $message, $data = array() ) {
		$this->log( 'info', $context, $message, $data );
	}

	private function mask_sensitive( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$out = array();
		foreach ( $data as $k => $v ) {
			$out[ $k ] = is_array( $v ) ? $this->mask_sensitive( $v ) : $v;
		}
		return $out;
	}

	public function add_page() {
		add_submenu_page(
			null,
			__( 'Fehlerprotokoll', 'pan-ki-redaktor' ),
			__( 'Fehlerprotokoll', 'pan-ki-redaktor' ),
			'manage_options',
			$this->parent_slug . '-errorlog',
			array( $this, 'render' )
		);
	}

	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( $this->export_action ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'pan-ki-redaktor' ) );
		}
		$entries  = get_option( $this->option_key, array() );
		$filename = sanitize_key( $this->option_key ) . '-' . gmdate( 'Y-m-d' ) . '.json';
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'pan-ki-redaktor' ) );
		}
		if ( isset( $_POST['pan_kir_errlog_clear'] ) && check_admin_referer( $this->option_key . '_clear' ) ) {
			delete_option( $this->option_key );
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Protokoll geleert.', 'pan-ki-redaktor' ) . '</p></div>';
		}
		$entries = array_reverse( get_option( $this->option_key, array() ) );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $this->plugin_label ); ?> – <?php esc_html_e( 'Fehlerprotokoll', 'pan-ki-redaktor' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Erfasst Fehler bei der Textgenerierung über den WordPress-AI-Client (keine allgemeinen PHP-Meldungen).', 'pan-ki-redaktor' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . $this->export_action ), $this->export_action ) ); ?>">⬇ <?php esc_html_e( 'Protokoll exportieren (JSON)', 'pan-ki-redaktor' ); ?></a>
				<form method="post" style="display:inline-block;margin-left:8px;" onsubmit="return confirm('<?php echo esc_js( __( 'Protokoll wirklich leeren?', 'pan-ki-redaktor' ) ); ?>');">
					<?php wp_nonce_field( $this->option_key . '_clear' ); ?>
					<button type="submit" name="pan_kir_errlog_clear" value="1" class="button"><?php esc_html_e( 'Protokoll leeren', 'pan-ki-redaktor' ); ?></button>
				</form>
			</p>
			<table class="widefat striped">
				<thead>
					<tr>
						<th style="width:150px;"><?php esc_html_e( 'Zeit', 'pan-ki-redaktor' ); ?></th>
						<th style="width:90px;"><?php esc_html_e( 'Schweregrad', 'pan-ki-redaktor' ); ?></th>
						<th style="width:140px;"><?php esc_html_e( 'Bereich', 'pan-ki-redaktor' ); ?></th>
						<th><?php esc_html_e( 'Meldung', 'pan-ki-redaktor' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $entries ) ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'Keine Einträge. 👍', 'pan-ki-redaktor' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $entries as $e ) : ?>
							<tr>
								<td><?php echo esc_html( $e['time'] ); ?></td>
								<td><?php echo esc_html( $e['severity'] ?? 'info' ); ?></td>
								<td><?php echo esc_html( $e['context'] ?? '' ); ?></td>
								<td>
									<?php echo esc_html( $e['message'] ?? '' ); ?>
									<?php if ( ! empty( $e['data'] ) ) : ?>
										<br/><code style="font-size:11px;color:#777;"><?php echo esc_html( wp_json_encode( $e['data'] ) ); ?></code>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
