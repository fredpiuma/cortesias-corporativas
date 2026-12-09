<?php
defined( 'ABSPATH' ) || exit;

function cortesias_voucher_url( $inscricao ) {
	return add_query_arg( 'cortesias_voucher', $inscricao->token, home_url( '/' ) );
}

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'cortesias_voucher';
		return $vars;
	}
);

/** Página pública do voucher, para imprimir. */
add_action(
	'template_redirect',
	function () {
		$token = get_query_var( 'cortesias_voucher' );
		if ( ! $token ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );

		$inscricao = preg_match( '/^[a-f0-9]{32}$/', $token ) ? cortesias_inscricao_por_token( $token ) : null;
		if ( ! $inscricao ) {
			status_header( 404 );
			wp_die( 'Voucher não encontrado.', 'Voucher', array( 'response' => 404 ) );
		}
		if ( 'confirmado' !== $inscricao->status ) {
			status_header( 410 );
			wp_die( 'Este voucher foi cancelado. Entre em contato com a organização do evento.', 'Voucher cancelado', array( 'response' => 410 ) );
		}

		echo cortesias_voucher_html( $inscricao, 'web' ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);
