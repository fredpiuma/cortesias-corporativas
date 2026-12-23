<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'cortesias/v1',
			'/inscricao',
			array(
				'methods'             => 'POST',
				'callback'            => 'cortesias_rest_inscricao',
				// Público de propósito: o formulário roda em páginas com cache (sem nonce que vença).
				'permission_callback' => '__return_true',
			)
		);

		// Consulta o cupom ao digitá-lo: devolve a empresa para o formulário.
		register_rest_route(
			'cortesias/v1',
			'/cupom',
			array(
				'methods'             => 'POST',
				'callback'            => 'cortesias_rest_cupom',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/** Assinatura dos parâmetros do shortcode, para o cliente não trocar o evento nem o aceite LGPD. */
function cortesias_assinar( $evento_id, $lgpd ) {
	return wp_hash( (int) $evento_id . '|' . ( $lgpd ? 1 : 0 ), 'auth' );
}

function cortesias_rest_cupom( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $req->get_body_params();
	}
	$evento_fixo  = isset( $p['evento'] ) ? (int) $p['evento'] : 0;
	$lgpd_exigida = ! empty( $p['lgpd_exigida'] );
	$sig          = isset( $p['sig'] ) ? (string) $p['sig'] : '';
	if ( ! hash_equals( cortesias_assinar( $evento_fixo, $lgpd_exigida ), $sig ) ) {
		return new WP_Error( 'cortesias_sig', 'Formulário expirado. Recarregue a página e tente de novo.', array( 'status' => 400 ) );
	}

	$codigo   = isset( $p['cupom'] ) && is_scalar( $p['cupom'] ) ? (string) $p['cupom'] : '';
	$pagante = cortesias_recusa_pagante( $codigo, $evento_fixo );
	if ( $pagante ) {
		return $pagante;
	}
	$r = cortesias_consultar_cupom( $codigo, $evento_fixo );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	return rest_ensure_response( array( 'ok' => true, 'empresa' => $r['empresa'], 'aviso' => $r['aviso'] ) );
}

function cortesias_rest_inscricao( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	if ( ! is_array( $p ) ) {
		$p = $req->get_body_params();
	}

	$evento_fixo = isset( $p['evento'] ) ? (int) $p['evento'] : 0;
	$lgpd_exigida = ! empty( $p['lgpd_exigida'] );
	$sig         = isset( $p['sig'] ) ? (string) $p['sig'] : '';
	if ( ! hash_equals( cortesias_assinar( $evento_fixo, $lgpd_exigida ), $sig ) ) {
		return new WP_Error( 'cortesias_sig', 'Formulário expirado. Recarregue a página e tente de novo.', array( 'status' => 400 ) );
	}

	// Honeypot: robôs preenchem; respondemos "sucesso" sem registrar nada.
	if ( ! empty( $p['website'] ) ) {
		return rest_ensure_response( array( 'ok' => true, 'mensagem' => 'Inscrição recebida.' ) );
	}

	$campos = array( 'cupom', 'nome', 'cpf', 'email', 'cargo', 'telefone', 'lgpd' );
	$dados  = array();
	foreach ( $campos as $c ) {
		$dados[ $c ] = isset( $p[ $c ] ) && is_scalar( $p[ $c ] ) ? (string) $p[ $c ] : '';
	}

	$pagante = cortesias_recusa_pagante( $dados['cupom'], $evento_fixo );
	if ( $pagante ) {
		return $pagante;
	}

	$inscricao = cortesias_registrar_inscricao( $dados, $evento_fixo, $lgpd_exigida );
	if ( is_wp_error( $inscricao ) ) {
		return $inscricao;
	}

	$evento  = cortesias_evento( $inscricao->evento_id );
	$enviado = cortesias_enviar_voucher( $inscricao );

	return rest_ensure_response(
		array(
			'ok'            => true,
			'nome'          => $inscricao->nome,
			'evento'        => $evento ? $evento->nome : '',
			'email'         => $inscricao->email,
			'email_enviado' => $enviado,
			'voucher_url'   => cortesias_voucher_url( $inscricao ),
		)
	);
}
