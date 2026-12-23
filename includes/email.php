<?php
defined( 'ABSPATH' ) || exit;

/** Dados usados pelo template do voucher (e-mail e página web). */
function cortesias_voucher_contexto( $inscricao, $modo = 'email' ) {
	$evento = cortesias_evento( $inscricao->evento_id );
	$cupom  = cortesias_cupom( $inscricao->cupom_id );
	$cpf_qr = cortesias_qr_conteudo( $inscricao->cpf, $cupom ? $cupom->codigo : '' );

	return array(
		'inscricao'  => $inscricao,
		'evento'     => $evento,
		'cupom'      => $cupom,
		// No ingresso pago a empresa é a da cobrança do pedido.
		'empresa'    => $cupom && 'pagante' !== $cupom->origem ? cortesias_cupom_empresa_nome( $cupom ) : $inscricao->empresa,
		'pagante'    => $cupom && 'pagante' === $cupom->origem,
		'cpf_qr'     => $cpf_qr,
		'cpf_texto'  => cortesias_cpf_formatar( $inscricao->cpf ),
		'logo_url'   => cortesias_opcao( 'logo_url' ),
		'instrucoes' => cortesias_opcao( 'instrucoes' ),
		'link'       => cortesias_voucher_url( $inscricao ),
		'agenda'     => cortesias_agenda_links( $evento, $inscricao ),
		'qr_src'     => 'email' === $modo ? 'cid:cortesias-qrcode' : cortesias_qr_data_uri( $cpf_qr ),
		'modo'       => $modo,
	);
}

function cortesias_voucher_html( $inscricao, $modo = 'email' ) {
	$ctx = cortesias_voucher_contexto( $inscricao, $modo );
	ob_start();
	include CORTESIAS_DIR . 'templates/email-voucher.php';
	return ob_get_clean();
}

/**
 * Envia (ou reenvia) o voucher. O QR Code vai embutido no e-mail por CID.
 * Retorna true/false e grava email_enviado_em quando o wp_mail aceita a mensagem.
 */
function cortesias_enviar_voucher( $inscricao ) {
	global $wpdb;
	$evento = cortesias_evento( $inscricao->evento_id );
	if ( ! $evento || 'confirmado' !== $inscricao->status ) {
		return false;
	}

	$cupom   = cortesias_cupom( $inscricao->cupom_id );
	$png     = cortesias_qr_png( cortesias_qr_conteudo( $inscricao->cpf, $cupom ? $cupom->codigo : '' ) );
	$assunto = str_replace( '{evento}', $evento->nome, cortesias_opcao( $cupom && 'pagante' === $cupom->origem ? 'assunto_ingresso' : 'assunto' ) );
	$html    = cortesias_voucher_html( $inscricao, $png ? 'email' : 'email-sem-qr' );

	$anexar_qr = function ( $phpmailer ) use ( $png ) {
		if ( $png ) {
			$phpmailer->addStringEmbeddedImage( $png, 'cortesias-qrcode', 'qrcode.png', 'base64', 'image/png' );
		}
	};
	$tipo_html = function () {
		return 'text/html';
	};

	add_action( 'phpmailer_init', $anexar_qr );
	add_filter( 'wp_mail_content_type', $tipo_html );
	$enviado = wp_mail( $inscricao->email, $assunto, $html );
	remove_filter( 'wp_mail_content_type', $tipo_html );
	remove_action( 'phpmailer_init', $anexar_qr );

	if ( $enviado ) {
		$wpdb->update( cortesias_tabela( 'inscricoes' ), array( 'email_enviado_em' => current_time( 'mysql' ) ), array( 'id' => (int) $inscricao->id ) );
	}
	return (bool) $enviado;
}
