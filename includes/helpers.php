<?php
defined( 'ABSPATH' ) || exit;

/* ---------- Opções ---------- */

function cortesias_opcoes_padrao() {
	return array(
		'formato_cpf'  => 'numeros', // numeros | formatado
		'assunto'      => 'Seu voucher de cortesia - {evento}',
		'logo_url'     => '',
		'instrucoes'   => 'Apresente o QR Code na portaria do evento, no celular ou impresso. Leve um documento com foto.',
	);
}

function cortesias_opcoes() {
	$salvas = get_option( 'cortesias_opcoes', array() );
	return wp_parse_args( is_array( $salvas ) ? $salvas : array(), cortesias_opcoes_padrao() );
}

function cortesias_opcao( $chave ) {
	$o = cortesias_opcoes();
	return isset( $o[ $chave ] ) ? $o[ $chave ] : '';
}

/* ---------- CPF ---------- */

function cortesias_somente_digitos( $v ) {
	return preg_replace( '/\D+/', '', (string) $v );
}

function cortesias_cpf_valido( $cpf ) {
	$cpf = cortesias_somente_digitos( $cpf );
	if ( strlen( $cpf ) !== 11 || preg_match( '/^(\d)\1{10}$/', $cpf ) ) {
		return false;
	}
	for ( $t = 9; $t < 11; $t++ ) {
		$soma = 0;
		for ( $i = 0; $i < $t; $i++ ) {
			$soma += (int) $cpf[ $i ] * ( ( $t + 1 ) - $i );
		}
		$dv = ( ( 10 * $soma ) % 11 ) % 10;
		if ( (int) $cpf[ $t ] !== $dv ) {
			return false;
		}
	}
	return true;
}

function cortesias_cpf_formatar( $cpf ) {
	$cpf = cortesias_somente_digitos( $cpf );
	if ( strlen( $cpf ) !== 11 ) {
		return $cpf;
	}
	return substr( $cpf, 0, 3 ) . '.' . substr( $cpf, 3, 3 ) . '.' . substr( $cpf, 6, 3 ) . '-' . substr( $cpf, 9, 2 );
}

/** Única fonte do CPF usado no QR Code e na exportação do totem. */
function cortesias_cpf_para_totem( $cpf ) {
	return 'formatado' === cortesias_opcao( 'formato_cpf' )
		? cortesias_cpf_formatar( $cpf )
		: cortesias_somente_digitos( $cpf );
}

/* ---------- Telefone ---------- */

function cortesias_telefone_formatar( $tel ) {
	$d = cortesias_somente_digitos( $tel );
	if ( strlen( $d ) === 11 ) {
		return '(' . substr( $d, 0, 2 ) . ') ' . substr( $d, 2, 5 ) . '-' . substr( $d, 7 );
	}
	if ( strlen( $d ) === 10 ) {
		return '(' . substr( $d, 0, 2 ) . ') ' . substr( $d, 2, 4 ) . '-' . substr( $d, 6 );
	}
	return $d;
}

/* ---------- Datas ---------- */

function cortesias_data_br( $mysql, $com_hora = true ) {
	if ( empty( $mysql ) || '0000-00-00' === substr( $mysql, 0, 10 ) ) {
		return '';
	}
	$ts = strtotime( $mysql );
	return $ts ? gmdate( $com_hora ? 'd/m/Y H:i' : 'd/m/Y', $ts ) : '';
}

/* ---------- Códigos de cupom ---------- */

function cortesias_normalizar_nick( $nick ) {
	return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $nick ) );
}

function cortesias_normalizar_codigo( $codigo ) {
	return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $codigo ) );
}

/** Sufixo de 6 caracteres sem 0, O, 1, I (nem outros ambíguos). */
function cortesias_sufixo_aleatorio( $tamanho = 6 ) {
	$alfabeto = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
	$max      = strlen( $alfabeto ) - 1;
	$s        = '';
	for ( $i = 0; $i < $tamanho; $i++ ) {
		$s .= $alfabeto[ random_int( 0, $max ) ];
	}
	return $s;
}

/* ---------- Rate limit (cupons inexistentes) ---------- */

function cortesias_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

function cortesias_rl_chave() {
	return 'cortesias_rl_' . md5( cortesias_ip() );
}

function cortesias_rl_bloqueado() {
	return (int) get_transient( cortesias_rl_chave() ) >= 10;
}

function cortesias_rl_falha() {
	set_transient( cortesias_rl_chave(), (int) get_transient( cortesias_rl_chave() ) + 1, 15 * MINUTE_IN_SECONDS );
}

/* ---------- Rótulos ---------- */

function cortesias_status_rotulo( $status ) {
	$map = array(
		'disponivel' => 'Disponível',
		'utilizado'  => 'Utilizado',
		'desativado' => 'Desativado',
		'ativo'      => 'Ativo',
		'encerrado'  => 'Encerrado',
		'confirmado' => 'Confirmado',
		'cancelado'  => 'Cancelado',
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : $status;
}
