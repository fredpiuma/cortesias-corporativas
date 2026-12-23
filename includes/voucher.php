<?php
defined( 'ABSPATH' ) || exit;

function cortesias_voucher_url( $inscricao ) {
	return add_query_arg( 'cortesias_voucher', $inscricao->token, home_url( '/' ) );
}

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'cortesias_voucher';
		$vars[] = 'cortesias_ics';
		return $vars;
	}
);

/**
 * Inscrição confirmada dona do token, para as páginas públicas (voucher e .ics).
 * Encerra a requisição com 404 (token inválido) ou 410 (inscrição cancelada).
 */
function cortesias_inscricao_publica( $token ) {
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );

	$inscricao = is_string( $token ) && preg_match( '/^[a-f0-9]{32}$/', $token ) ? cortesias_inscricao_por_token( $token ) : null;
	if ( ! $inscricao ) {
		wp_die( 'Voucher não encontrado.', 'Voucher', array( 'response' => 404 ) );
	}
	if ( 'confirmado' !== $inscricao->status ) {
		wp_die( 'Este voucher foi cancelado. Entre em contato com a organização do evento.', 'Voucher cancelado', array( 'response' => 410 ) );
	}
	return $inscricao;
}

/** Página pública do voucher, para imprimir, e o arquivo .ics da agenda. */
add_action(
	'template_redirect',
	function () {
		$token = get_query_var( 'cortesias_ics' );
		if ( $token ) {
			cortesias_enviar_ics( cortesias_inscricao_publica( $token ) );
		}

		$token = get_query_var( 'cortesias_voucher' );
		if ( ! $token ) {
			return;
		}
		echo cortesias_voucher_html( cortesias_inscricao_publica( $token ), 'web' ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
);
