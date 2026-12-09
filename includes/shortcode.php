<?php
defined( 'ABSPATH' ) || exit;

add_shortcode( 'sl_validador_cupom', 'cortesias_shortcode' );

function cortesias_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'evento'   => 0,
			'politica' => '',
		),
		$atts,
		'sl_validador_cupom'
	);

	$evento_id = (int) $atts['evento'];
	$politica  = esc_url( $atts['politica'] );

	wp_enqueue_style( 'cortesias-formulario', CORTESIAS_URL . 'assets/css/formulario.css', array(), CORTESIAS_VERSION );
	wp_enqueue_script( 'cortesias-formulario', CORTESIAS_URL . 'assets/js/formulario.js', array(), CORTESIAS_VERSION, true );

	$cupom = isset( $_GET['cupom'] ) ? cortesias_normalizar_codigo( wp_unslash( $_GET['cupom'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$sig   = cortesias_assinar( $evento_id, (bool) $politica );
	$url   = esc_url_raw( rest_url( 'cortesias/v1/inscricao' ) );
	$url_cupom = esc_url_raw( rest_url( 'cortesias/v1/cupom' ) );

	ob_start();
	include CORTESIAS_DIR . 'templates/formulario.php';
	return ob_get_clean();
}
