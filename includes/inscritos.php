<?php
/**
 * Lista de inscritos: uma linha por vaga, juntando cortesias e ingressos pagos, confirmadas e
 * pendentes. Só leitura. Os pedidos são lidos em lote pela API do WooCommerce.
 */
defined( 'ABSPATH' ) || exit;

/** Lê e saneia os filtros da tela de inscritos (evento_id, tipo, situacao, empresa, s). */
function cortesias_inscritos_filtros( $src ) {
	$texto = function ( $chave ) use ( $src ) {
		return isset( $src[ $chave ] ) && is_string( $src[ $chave ] ) ? trim( sanitize_text_field( wp_unslash( $src[ $chave ] ) ) ) : '';
	};
	$tipo     = $texto( 'tipo' );
	$situacao = $texto( 'situacao' );
	return array(
		'evento_id' => (int) $texto( 'evento_id' ),
		'tipo'      => in_array( $tipo, array( 'cortesia', 'pagante' ), true ) ? $tipo : '',
		'situacao'  => in_array( $situacao, array( 'confirmado', 'pendente' ), true ) ? $situacao : '',
		'empresa'   => $texto( 'empresa' ),
		'busca'     => $texto( 's' ),
	);
}

function cortesias_inscritos_woo() {
	return function_exists( 'wc_get_orders' );
}

/** Quais destes pedidos estão pagos hoje. @return array [id => true] */
function cortesias_pedidos_pagos( array $ids ) {
	$pagos = array();
	if ( ! cortesias_inscritos_woo() ) {
		return $pagos;
	}
	foreach ( array_chunk( array_unique( array_map( 'intval', $ids ) ), 1000 ) as $bloco ) {
		$achados = wc_get_orders( array( 'type' => 'shop_order', 'post__in' => $bloco, 'status' => wc_get_is_paid_statuses(), 'return' => 'ids', 'limit' => -1 ) );
		foreach ( $achados as $id ) {
			$pagos[ (int) $id ] = true;
		}
	}
	return $pagos;
}

/** Dados do comprador de cada pedido. @return array [id => array( numero, url, empresa, comprador, email )] */
function cortesias_inscritos_pedidos( array $ids ) {
	$mapa = array();
	if ( ! cortesias_inscritos_woo() ) {
		return $mapa;
	}
	foreach ( array_chunk( array_unique( array_map( 'intval', $ids ) ), 200 ) as $bloco ) {
		foreach ( wc_get_orders( array( 'type' => 'shop_order', 'post__in' => $bloco, 'limit' => -1 ) ) as $order ) {
			$mapa[ $order->get_id() ] = array(
				'numero'    => (string) $order->get_order_number(),
				'url'       => $order->get_edit_order_url(),
				'empresa'   => trim( $order->get_billing_company() ),
				'comprador' => trim( $order->get_formatted_billing_full_name() ),
				'email'     => (string) $order->get_billing_email(),
			);
		}
	}
	return $mapa;
}

/** Preenche número, link, comprador e empresa de cobrança nas linhas de ingresso pago. */
function cortesias_inscritos_completar( array $linhas ) {
	$ids = array();
	foreach ( $linhas as $l ) {
		if ( 'pagante' === $l->tipo && null === $l->comprador ) {
			$ids[] = $l->pedido_id;
		}
	}
	$pedidos = $ids ? cortesias_inscritos_pedidos( $ids ) : array();
	foreach ( $linhas as $l ) {
		if ( 'pagante' !== $l->tipo || null !== $l->comprador ) {
			continue;
		}
		if ( ! isset( $pedidos[ $l->pedido_id ] ) ) {
			// Pedido que não existe mais: fica a cópia da empresa guardada na inscrição.
			$l->comprador = '';
			continue;
		}
		$p                  = $pedidos[ $l->pedido_id ];
		$l->pedido_numero   = $p['numero'];
		$l->pedido_url      = $p['url'];
		$l->empresa         = $p['empresa'];
		$l->comprador       = $p['comprador'];
		$l->comprador_email = $p['email'];
	}
	return $linhas;
}

/** Texto para comparação sem diferenciar maiúsculas nem acentos. */
function cortesias_inscritos_comparavel( $v ) {
	return mb_strtolower( remove_accents( (string) $v ) );
}

/** A linha atende aos filtros de empresa e de busca? */
function cortesias_inscritos_atende( $l, $empresa, $busca ) {
	if ( '' !== $empresa && false === mb_strpos( cortesias_inscritos_comparavel( $l->empresa ), $empresa ) ) {
		return false;
	}
	if ( '' === $busca ) {
		return true;
	}

	// "#123": só o número do pedido.
	if ( preg_match( '/^#\s*(\d+)$/', $busca, $m ) ) {
		return $l->pedido_id && ( (int) $m[1] === $l->pedido_id || $m[1] === $l->pedido_numero );
	}
	if ( $l->pedido_id && ( (string) $l->pedido_id === $busca || cortesias_inscritos_comparavel( $l->pedido_numero ) === $busca ) ) {
		return true;
	}

	foreach ( array( $l->nome, $l->email, $l->comprador, $l->comprador_email, $l->codigo ) as $campo ) {
		if ( '' !== (string) $campo && false !== mb_strpos( cortesias_inscritos_comparavel( $campo ), $busca ) ) {
			return true;
		}
	}
	// Só trata como CPF o termo sem letras; senão "ana2@..." acharia todo CPF com o dígito 2.
	if ( '' !== $l->cpf && preg_match( '/^[\d.\-\s]+$/', $busca ) ) {
		$digitos = cortesias_somente_digitos( $busca );
		return '' !== $digitos && false !== strpos( $l->cpf, $digitos );
	}
	return false;
}

/**
 * Todas as vagas que atendem aos filtros, sem paginação. Os dados do pedido só vêm preenchidos
 * quando o filtro precisou deles; use cortesias_inscritos_completar() antes de exibir.
 *
 * @return object[]
 */
function cortesias_inscritos_listar( array $f ) {
	global $wpdb;

	$where = array( "c.status <> 'desativado'", "(i.id IS NOT NULL OR c.status = 'disponivel')" );
	if ( $f['evento_id'] ) {
		$where[] = $wpdb->prepare( 'c.evento_id = %d', $f['evento_id'] );
	}
	if ( $f['tipo'] ) {
		$where[] = $wpdb->prepare( 'c.origem = %s', $f['tipo'] );
	}
	if ( $f['situacao'] ) {
		$where[] = 'confirmado' === $f['situacao'] ? 'i.id IS NOT NULL' : 'i.id IS NULL';
	}
	if ( ! cortesias_inscritos_woo() ) {
		$where[] = "c.origem = 'cortesia'";
	}

	$rows = $wpdb->get_results(
		"SELECT c.codigo, c.origem, c.pedido_id, c.criado_em, c.empresa_nick, e.nome AS evento, emp.nome AS empresa_cadastro,
			i.id AS inscricao_id, i.nome, i.cpf, i.email, i.cargo, i.empresa, i.telefone, i.cadastrado_em
		FROM " . cortesias_cupons_from() . ' WHERE ' . implode( ' AND ', $where ) . '
		ORDER BY (e.data_evento IS NULL), e.data_evento DESC, e.id DESC, (i.id IS NULL), i.nome, c.pedido_id, c.item_id, c.posicao, c.id' // phpcs:ignore
	);

	// Cupom de ingresso sem participante só conta enquanto o pedido estiver pago.
	$sem_nome = array();
	foreach ( $rows as $r ) {
		if ( 'pagante' === $r->origem && ! $r->inscricao_id ) {
			$sem_nome[] = $r->pedido_id;
		}
	}
	$pagos = $sem_nome ? cortesias_pedidos_pagos( $sem_nome ) : array();

	$linhas = array();
	foreach ( $rows as $k => $r ) {
		unset( $rows[ $k ] ); // Libera a memória conforme converte.
		$pagante = 'pagante' === $r->origem;
		if ( $pagante && ! $r->inscricao_id && ! isset( $pagos[ (int) $r->pedido_id ] ) ) {
			continue;
		}
		if ( $pagante ) {
			$empresa = (string) $r->empresa;
		} else {
			$empresa = null !== $r->empresa_cadastro ? $r->empresa_cadastro : ( (string) $r->empresa ?: $r->empresa_nick );
		}
		$linhas[] = (object) array(
			'situacao'        => $r->inscricao_id ? 'confirmado' : 'pendente',
			'tipo'            => $pagante ? 'pagante' : 'cortesia',
			'evento'          => $r->evento,
			'nome'            => (string) $r->nome,
			'cpf'             => (string) $r->cpf,
			'email'           => (string) $r->email,
			'cargo'           => (string) $r->cargo,
			'empresa'         => $empresa,
			'telefone'        => (string) $r->telefone,
			'codigo'          => $r->codigo,
			'pedido_id'       => $pagante ? (int) $r->pedido_id : 0,
			'pedido_numero'   => $pagante ? (string) $r->pedido_id : '',
			'pedido_url'      => '',
			'comprador'       => $pagante ? null : '', // null: pedido ainda não lido.
			'comprador_email' => '',
			'data'            => $r->inscricao_id ? $r->cadastrado_em : $r->criado_em,
		);
	}

	$empresa = cortesias_inscritos_comparavel( $f['empresa'] );
	$busca   = cortesias_inscritos_comparavel( $f['busca'] );
	if ( '' === $empresa && '' === $busca ) {
		return $linhas;
	}
	// Empresa de cobrança, comprador e número vêm do pedido.
	$linhas = cortesias_inscritos_completar( $linhas );
	return array_values(
		array_filter(
			$linhas,
			function ( $l ) use ( $empresa, $busca ) {
				return cortesias_inscritos_atende( $l, $empresa, $busca );
			}
		)
	);
}

/** Ingressos pagos que ficam de fora por o WooCommerce estar desativado. */
function cortesias_inscritos_pagos_ocultos( $evento_id ) {
	global $wpdb;
	if ( cortesias_inscritos_woo() ) {
		return 0;
	}
	$t     = cortesias_tabela( 'cupons' );
	$where = $evento_id ? $wpdb->prepare( 'AND evento_id = %d', $evento_id ) : '';
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE origem = 'pagante' AND status <> 'desativado' {$where}" ); // phpcs:ignore
}

/** Nomes para sugerir no filtro de empresa: cadastro e empresas já gravadas nas inscrições. */
function cortesias_inscritos_empresas() {
	global $wpdb;
	$m = cortesias_tabela( 'empresas' );
	$i = cortesias_tabela( 'inscricoes' );
	return $wpdb->get_col( "SELECT nome FROM {$m} UNION SELECT empresa FROM {$i} WHERE status = 'confirmado' AND empresa <> '' ORDER BY 1" ); // phpcs:ignore
}

/* ---------- Exportação ---------- */

function cortesias_cabecalho_inscritos() {
	return array( 'Situação', 'Tipo', 'Evento', 'Nome', 'CPF', 'E-mail', 'Cargo', 'Empresa', 'Telefone', 'Código do Cupom', 'Pedido', 'Comprador', 'E-mail do Comprador', 'Data' );
}

function cortesias_inscrito_tipo_rotulo( $tipo ) {
	return 'pagante' === $tipo ? 'Pagante' : 'Cortesia';
}

function cortesias_inscrito_situacao_rotulo( $situacao ) {
	return 'pendente' === $situacao ? 'Pendente' : 'Confirmado';
}

function cortesias_linhas_inscritos( array $f ) {
	$linhas = array();
	foreach ( cortesias_inscritos_completar( cortesias_inscritos_listar( $f ) ) as $l ) {
		$linhas[] = array(
			cortesias_inscrito_situacao_rotulo( $l->situacao ),
			cortesias_inscrito_tipo_rotulo( $l->tipo ),
			$l->evento,
			$l->nome,
			cortesias_cpf_para_totem( $l->cpf ),
			$l->email,
			$l->cargo,
			$l->empresa,
			cortesias_telefone_formatar( $l->telefone ),
			$l->codigo,
			$l->pedido_numero,
			(string) $l->comprador,
			$l->comprador_email,
			cortesias_data_br( $l->data ),
		);
	}
	return $linhas;
}

add_action(
	'admin_post_cortesias_exportar_inscritos',
	function () {
		if ( ! current_user_can( CORTESIAS_CAP ) ) {
			wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cortesias_exportar' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}

		$linhas  = cortesias_linhas_inscritos( cortesias_inscritos_filtros( $_GET ) ); // phpcs:ignore
		$formato = isset( $_GET['formato'] ) && 'xlsx' === $_GET['formato'] ? 'xlsx' : 'csv';
		$nome    = 'inscritos-' . gmdate( 'Ymd-His' );

		if ( 'xlsx' === $formato && class_exists( 'ZipArchive' ) ) {
			cortesias_enviar_xlsx( $nome . '.xlsx', cortesias_cabecalho_inscritos(), $linhas );
		}
		cortesias_enviar_csv( $nome . '.csv', cortesias_cabecalho_inscritos(), $linhas );
	}
);
