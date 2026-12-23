<?php
defined( 'ABSPATH' ) || exit;

/* =====================================================================
 * Eventos
 * ===================================================================== */

function cortesias_evento( $id ) {
	global $wpdb;
	$t = cortesias_tabela( 'eventos' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) );
}

function cortesias_eventos( $apenas_ativos = false ) {
	global $wpdb;
	$t     = cortesias_tabela( 'eventos' );
	$where = $apenas_ativos ? "WHERE status = 'ativo'" : '';
	return $wpdb->get_results( "SELECT * FROM {$t} {$where} ORDER BY (data_evento IS NULL), data_evento DESC, id DESC" );
}

/** Eventos com a contagem de cupons por status. */
function cortesias_eventos_com_contagens() {
	global $wpdb;
	$e = cortesias_tabela( 'eventos' );
	$c = cortesias_tabela( 'cupons' );
	return $wpdb->get_results(
		"SELECT e.*,
			COUNT(c.id) AS total,
			SUM(c.status = 'disponivel') AS disponiveis,
			SUM(c.status = 'utilizado') AS utilizados,
			SUM(c.status = 'desativado') AS desativados
		FROM {$e} e LEFT JOIN {$c} c ON c.evento_id = e.id
		GROUP BY e.id
		ORDER BY (e.data_evento IS NULL), e.data_evento DESC, e.id DESC"
	);
}

/**
 * Cria ou atualiza o evento.
 *
 * @param array $d nome, status, data_evento (início), hora_inicio, data_termino, hora_termino,
 *                 local_nome, local_endereco. Só o nome é obrigatório.
 * @return int|WP_Error
 */
function cortesias_evento_salvar( $id, array $d ) {
	global $wpdb;
	$t = cortesias_tabela( 'eventos' );
	$v = array();
	foreach ( array( 'nome', 'status', 'data_evento', 'hora_inicio', 'data_termino', 'hora_termino', 'local_nome', 'local_endereco' ) as $campo ) {
		$v[ $campo ] = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( isset( $d[ $campo ] ) ? (string) $d[ $campo ] : '' ) ) );
	}

	if ( '' === $v['nome'] ) {
		return new WP_Error( 'cortesias_nome', 'Informe o nome do evento.' );
	}
	$datas = array( 'data_evento' => 'Data de início', 'data_termino' => 'Data de término' );
	foreach ( $datas as $campo => $rotulo ) {
		if ( '' !== $v[ $campo ] && ! cortesias_data_valida( $v[ $campo ] ) ) {
			return new WP_Error( 'cortesias_data', $rotulo . ' inválida.' );
		}
	}
	$horas = array( 'hora_inicio' => 'Hora de início', 'hora_termino' => 'Hora de término' );
	foreach ( $horas as $campo => $rotulo ) {
		if ( '' !== $v[ $campo ] && ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v[ $campo ] ) ) {
			return new WP_Error( 'cortesias_hora', $rotulo . ' inválida.' );
		}
		$v[ $campo ] = substr( $v[ $campo ], 0, 5 );
	}
	if ( '' !== $v['data_termino'] && '' === $v['data_evento'] ) {
		return new WP_Error( 'cortesias_periodo', 'Informe a data de início (ou apague a data de término).' );
	}
	if ( '' !== $v['data_evento'] ) {
		$fim = '' !== $v['data_termino'] ? $v['data_termino'] : $v['data_evento'];
		if ( $fim < $v['data_evento'] ) {
			return new WP_Error( 'cortesias_periodo', 'A data de término não pode ser anterior à data de início.' );
		}
		if ( '' !== $v['hora_inicio'] && '' !== $v['hora_termino'] && $fim . $v['hora_termino'] <= $v['data_evento'] . $v['hora_inicio'] ) {
			return new WP_Error( 'cortesias_periodo', 'O término do evento deve ser depois do início. Confira as datas e os horários.' );
		}
	}

	$dados = array(
		'nome'           => mb_substr( $v['nome'], 0, 190 ),
		'status'         => in_array( $v['status'], array( 'ativo', 'encerrado' ), true ) ? $v['status'] : 'ativo',
		'data_evento'    => '' !== $v['data_evento'] ? $v['data_evento'] : null,
		'hora_inicio'    => '' !== $v['hora_inicio'] ? $v['hora_inicio'] . ':00' : null,
		'data_termino'   => '' !== $v['data_termino'] ? $v['data_termino'] : null,
		'hora_termino'   => '' !== $v['hora_termino'] ? $v['hora_termino'] . ':00' : null,
		'local_nome'     => mb_substr( $v['local_nome'], 0, 190 ),
		'local_endereco' => mb_substr( $v['local_endereco'], 0, 255 ),
	);
	if ( $id ) {
		$ok = $wpdb->update( $t, $dados, array( 'id' => (int) $id ) );
	} else {
		$dados['criado_em'] = current_time( 'mysql' );
		$ok                 = $wpdb->insert( $t, $dados );
		$id                 = $wpdb->insert_id;
	}
	if ( false === $ok ) {
		return new WP_Error( 'cortesias_erro', 'Não foi possível salvar o evento.' );
	}
	return (int) $id;
}

function cortesias_evento_definir_status( $id, $status ) {
	global $wpdb;
	if ( ! in_array( $status, array( 'ativo', 'encerrado' ), true ) ) {
		return false;
	}
	return false !== $wpdb->update( cortesias_tabela( 'eventos' ), array( 'status' => $status ), array( 'id' => (int) $id ) );
}

function cortesias_evento_excluir( $id ) {
	global $wpdb;
	$c = cortesias_tabela( 'cupons' );
	if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$c} WHERE evento_id = %d", $id ) ) > 0 ) {
		return new WP_Error( 'cortesias_evento_cupons', 'Este evento já tem cupons e não pode ser excluído. Encerre o evento.' );
	}
	$wpdb->delete( cortesias_tabela( 'eventos' ), array( 'id' => (int) $id ) );
	$wpdb->delete( cortesias_tabela( 'evento_produtos' ), array( 'evento_id' => (int) $id ) );
	return true;
}

/* =====================================================================
 * Empresas
 * ===================================================================== */

function cortesias_empresa( $id ) {
	global $wpdb;
	$t = cortesias_tabela( 'empresas' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) );
}

/** Empresas cadastradas, por nome. */
function cortesias_empresas() {
	global $wpdb;
	return $wpdb->get_results( 'SELECT * FROM ' . cortesias_tabela( 'empresas' ) . ' ORDER BY nome' ); // phpcs:ignore
}

/** Empresas com a contagem de cupons por status. */
function cortesias_empresas_com_contagens() {
	global $wpdb;
	$m = cortesias_tabela( 'empresas' );
	$c = cortesias_tabela( 'cupons' );
	return $wpdb->get_results(
		"SELECT m.*,
			COUNT(c.id) AS total,
			SUM(c.status = 'disponivel') AS disponiveis,
			SUM(c.status = 'utilizado') AS utilizados,
			SUM(c.status = 'desativado') AS desativados
		FROM {$m} m LEFT JOIN {$c} c ON c.empresa_id = m.id
		GROUP BY m.id
		ORDER BY m.nome"
	);
}

/** Cria ou atualiza a empresa. Mudar o prefixo não altera os cupons já gerados. */
function cortesias_empresa_salvar( $id, $nome, $prefixo ) {
	global $wpdb;
	$t       = cortesias_tabela( 'empresas' );
	$nome    = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $nome ) ) );
	$prefixo = cortesias_normalizar_nick( $prefixo );

	if ( '' === $nome ) {
		return new WP_Error( 'cortesias_nome', 'Informe o nome da empresa.' );
	}
	if ( strlen( $prefixo ) < 2 || strlen( $prefixo ) > 10 ) {
		return new WP_Error( 'cortesias_prefixo', 'O prefixo deve ter de 2 a 10 letras ou números.' );
	}
	if ( 'PAGO' === $prefixo ) {
		return new WP_Error( 'cortesias_prefixo', 'O prefixo PAGO é reservado aos ingressos pagos.' );
	}
	$existe = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE prefixo = %s AND id <> %d", $prefixo, (int) $id ) );
	if ( $existe ) {
		return new WP_Error( 'cortesias_prefixo', 'Já existe uma empresa com esse prefixo.' );
	}

	$dados = array(
		'nome'    => mb_substr( $nome, 0, 190 ),
		'prefixo' => $prefixo,
	);
	if ( $id ) {
		$wpdb->update( $t, $dados, array( 'id' => (int) $id ) );
		return (int) $id;
	}
	$dados['criado_em'] = current_time( 'mysql' );
	if ( ! $wpdb->insert( $t, $dados ) ) {
		return new WP_Error( 'cortesias_prefixo', 'Não foi possível salvar a empresa (prefixo repetido?).' );
	}
	return (int) $wpdb->insert_id;
}

function cortesias_empresa_excluir( $id ) {
	global $wpdb;
	$c = cortesias_tabela( 'cupons' );
	if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$c} WHERE empresa_id = %d", $id ) ) > 0 ) {
		return new WP_Error( 'cortesias_empresa_cupons', 'Esta empresa já tem cupons e não pode ser excluída.' );
	}
	$wpdb->delete( cortesias_tabela( 'empresas' ), array( 'id' => (int) $id ) );
	return true;
}

/** Nome da empresa do cupom (cadastro atual); reserva: o prefixo gravado no cupom. */
function cortesias_cupom_empresa_nome( $cupom ) {
	$empresa = ! empty( $cupom->empresa_id ) ? cortesias_empresa( $cupom->empresa_id ) : null;
	return $empresa ? $empresa->nome : $cupom->empresa_nick;
}

/* =====================================================================
 * Cupons
 * ===================================================================== */

function cortesias_cupom( $id ) {
	global $wpdb;
	$t = cortesias_tabela( 'cupons' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) );
}

function cortesias_cupom_por_codigo( $codigo ) {
	global $wpdb;
	$t = cortesias_tabela( 'cupons' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE codigo = %s", cortesias_normalizar_codigo( $codigo ) ) );
}

/**
 * Gera um lote de cupons. Retorna array( 'lote' => id, 'codigos' => [...] ) ou WP_Error.
 */
function cortesias_gerar_cupons( $evento_id, $empresa_id, $quantidade ) {
	global $wpdb;
	$t      = cortesias_tabela( 'cupons' );
	$quant   = (int) $quantidade;
	$evento  = cortesias_evento( $evento_id );
	$empresa = cortesias_empresa( $empresa_id );
	$nick    = $empresa ? $empresa->prefixo : '';

	if ( ! $evento || 'ativo' !== $evento->status ) {
		return new WP_Error( 'cortesias_evento', 'Escolha um evento ativo.' );
	}
	if ( ! $empresa || strlen( $nick ) < 2 || strlen( $nick ) > 10 ) {
		return new WP_Error( 'cortesias_empresa', 'Escolha uma empresa cadastrada.' );
	}
	if ( $quant < 1 || $quant > 1000 ) {
		return new WP_Error( 'cortesias_qtd', 'A quantidade deve ficar entre 1 e 1000.' );
	}

	$lote     = gmdate( 'ymdHis' ) . wp_rand( 100, 999 );
	$agora    = current_time( 'mysql' );
	$inseridos = 0;
	$rodadas  = 0;

	while ( $inseridos < $quant && $rodadas < 20 ) {
		++$rodadas;
		$faltam     = $quant - $inseridos;
		$candidatos = array();
		while ( count( $candidatos ) < $faltam ) {
			$candidatos[ $nick . cortesias_sufixo_aleatorio( 6 ) ] = true;
		}
		$candidatos = array_keys( $candidatos );

		// Descarta os que já existem no banco antes de gravar.
		$marcas  = implode( ',', array_fill( 0, count( $candidatos ), '%s' ) );
		$ja_tem  = $wpdb->get_col( $wpdb->prepare( "SELECT codigo FROM {$t} WHERE codigo IN ({$marcas})", $candidatos ) ); // phpcs:ignore
		$novos   = array_values( array_diff( $candidatos, $ja_tem ) );
		if ( ! $novos ) {
			continue;
		}

		$valores = array();
		foreach ( $novos as $codigo ) {
			$valores[] = $wpdb->prepare( '(%d,%d,%s,%s,%s,%s,%s)', $evento->id, $empresa->id, $nick, $codigo, 'disponivel', $lote, $agora );
		}
		// INSERT IGNORE: o índice UNIQUE barra qualquer duplicata que escape (corrida entre lotes).
		$wpdb->query( "INSERT IGNORE INTO {$t} (evento_id, empresa_id, empresa_nick, codigo, status, lote, criado_em) VALUES " . implode( ',', $valores ) ); // phpcs:ignore
		$inseridos = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE lote = %s", $lote ) );
	}

	if ( $inseridos < $quant ) {
		return new WP_Error( 'cortesias_gerar', 'Não foi possível gerar todos os cupons. Tente novamente.' );
	}

	return array(
		'lote'    => $lote,
		'codigos' => $wpdb->get_col( $wpdb->prepare( "SELECT codigo FROM {$t} WHERE lote = %s ORDER BY id", $lote ) ),
	);
}

/** Monta o WHERE dos filtros da tela de cupons. */
function cortesias_cupons_where( $f ) {
	global $wpdb;
	$where = array( '1=1' );

	if ( ! empty( $f['evento_id'] ) ) {
		$where[] = $wpdb->prepare( 'c.evento_id = %d', $f['evento_id'] );
	}
	if ( ! empty( $f['empresa_id'] ) ) {
		$where[] = $wpdb->prepare( 'c.empresa_id = %d', $f['empresa_id'] );
	}
	if ( ! empty( $f['status'] ) && in_array( $f['status'], array( 'disponivel', 'utilizado', 'desativado' ), true ) ) {
		$where[] = $wpdb->prepare( 'c.status = %s', $f['status'] );
	}
	if ( ! empty( $f['lote'] ) ) {
		$where[] = $wpdb->prepare( 'c.lote = %s', $f['lote'] );
	}
	if ( ! empty( $f['busca'] ) ) {
		$like    = '%' . $wpdb->esc_like( $f['busca'] ) . '%';
		$digitos = cortesias_somente_digitos( $f['busca'] );
		$partes  = array(
			$wpdb->prepare( 'c.codigo LIKE %s', $like ),
			$wpdb->prepare( 'emp.nome LIKE %s', $like ),
			$wpdb->prepare( 'i.nome LIKE %s', $like ),
			$wpdb->prepare( 'i.email LIKE %s', $like ),
		);
		if ( '' !== $digitos ) {
			$partes[] = $wpdb->prepare( 'i.cpf LIKE %s', '%' . $wpdb->esc_like( $digitos ) . '%' );
		}
		$where[] = '(' . implode( ' OR ', $partes ) . ')';
	}
	return implode( ' AND ', $where );
}

function cortesias_cupons_from() {
	$c = cortesias_tabela( 'cupons' );
	$e = cortesias_tabela( 'eventos' );
	$i = cortesias_tabela( 'inscricoes' );
	$m = cortesias_tabela( 'empresas' );
	return "{$c} c JOIN {$e} e ON e.id = c.evento_id LEFT JOIN {$m} emp ON emp.id = c.empresa_id LEFT JOIN {$i} i ON i.cupom_id = c.id AND i.status = 'confirmado'";
}

function cortesias_cupons_contar( $f ) {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cortesias_cupons_from() . ' WHERE ' . cortesias_cupons_where( $f ) ); // phpcs:ignore
}

/** Lista cupons com evento e participante. $limite = 0 traz tudo (exportação). */
function cortesias_cupons_listar( $f, $limite = 0, $offset = 0, $ordem = 'c.id', $dir = 'DESC' ) {
	global $wpdb;
	$ordens = array( 'c.id', 'c.codigo', 'emp.nome', 'e.nome', 'c.status', 'i.nome', 'c.utilizado_em' );
	$ordem  = in_array( $ordem, $ordens, true ) ? $ordem : 'c.id';
	$dir    = 'ASC' === strtoupper( $dir ) ? 'ASC' : 'DESC';

	$sql = "SELECT c.*, IF(c.origem = 'pagante', COALESCE(i.empresa, ''), COALESCE(emp.nome, c.empresa_nick)) AS empresa_nome, e.nome AS evento_nome, i.id AS inscricao_id, i.nome AS participante, i.email AS participante_email, i.cpf AS participante_cpf, i.token AS token
		FROM " . cortesias_cupons_from() . ' WHERE ' . cortesias_cupons_where( $f ) . " ORDER BY {$ordem} {$dir}, c.id DESC";
	if ( $limite > 0 ) {
		$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $limite, $offset );
	}
	return $wpdb->get_results( $sql ); // phpcs:ignore
}

/** Devolve o cupom: cancela a inscrição confirmada e libera o código. */
function cortesias_cupom_devolver( $cupom_id ) {
	global $wpdb;
	$c = cortesias_tabela( 'cupons' );
	$i = cortesias_tabela( 'inscricoes' );

	$wpdb->query( 'START TRANSACTION' );
	$cupom = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$c} WHERE id = %d FOR UPDATE", $cupom_id ) );
	if ( $cupom && 'pagante' === $cupom->origem ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'cortesias_devolver', 'Cupom de ingresso pago: a gestão é feita pelo pedido.' );
	}
	if ( ! $cupom || 'utilizado' !== $cupom->status ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'cortesias_devolver', 'Só é possível devolver um cupom utilizado.' );
	}
	$wpdb->query( $wpdb->prepare( "UPDATE {$i} SET status = 'cancelado', cancelado_em = %s WHERE cupom_id = %d AND status = 'confirmado'", current_time( 'mysql' ), $cupom_id ) );
	$wpdb->query( $wpdb->prepare( "UPDATE {$c} SET status = 'disponivel', utilizado_em = NULL WHERE id = %d", $cupom_id ) );
	$wpdb->query( 'COMMIT' );
	return true;
}

/** Desativa ou reativa cupons não utilizados. Retorna quantos foram alterados. */
function cortesias_cupons_definir_status( array $ids, $novo ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', $ids ) );
	if ( ! $ids || ! in_array( $novo, array( 'disponivel', 'desativado' ), true ) ) {
		return 0;
	}
	$de     = 'desativado' === $novo ? 'disponivel' : 'desativado';
	$marcas = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$t      = cortesias_tabela( 'cupons' );
	$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s WHERE status = %s AND origem = 'cortesia' AND id IN ({$marcas})", array_merge( array( $novo, $de ), $ids ) ) ); // phpcs:ignore
	return (int) $wpdb->rows_affected;
}

/**
 * Exclui cupons sem inscrição confirmada (disponíveis, desativados e devolvidos).
 * As inscrições canceladas desses cupons (devolvidos) são apagadas junto.
 * Retorna quantos cupons foram excluídos.
 */
function cortesias_cupons_excluir( array $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', $ids ) );
	if ( ! $ids ) {
		return 0;
	}
	$marcas = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$c      = cortesias_tabela( 'cupons' );
	$i      = cortesias_tabela( 'inscricoes' );

	$wpdb->query( 'START TRANSACTION' );
	// Só inscrições canceladas de cupons que não estão utilizados; a confirmada nunca é apagada.
	$wpdb->query( $wpdb->prepare( "DELETE i FROM {$i} i JOIN {$c} c ON c.id = i.cupom_id WHERE i.status = 'cancelado' AND c.status <> 'utilizado' AND c.origem = 'cortesia' AND c.id IN ({$marcas})", $ids ) ); // phpcs:ignore
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$c} WHERE status <> 'utilizado' AND origem = 'cortesia' AND id IN ({$marcas}) AND NOT EXISTS (SELECT 1 FROM {$i} WHERE {$i}.cupom_id = {$c}.id)", $ids ) ); // phpcs:ignore
	$excluidos = (int) $wpdb->rows_affected;
	$wpdb->query( 'COMMIT' );
	return $excluidos;
}

/* =====================================================================
 * Inscrições
 * ===================================================================== */

function cortesias_inscricao( $id ) {
	global $wpdb;
	$t = cortesias_tabela( 'inscricoes' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) );
}

function cortesias_inscricao_por_token( $token ) {
	global $wpdb;
	$t = cortesias_tabela( 'inscricoes' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE token = %s", $token ) );
}

function cortesias_inscricao_confirmada_do_cupom( $cupom_id ) {
	global $wpdb;
	$t = cortesias_tabela( 'inscricoes' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE cupom_id = %d AND status = 'confirmado'", $cupom_id ) );
}

/** Inscrições confirmadas de um evento (exportação do totem). */
function cortesias_inscricoes_confirmadas( $evento_id ) {
	global $wpdb;
	$i = cortesias_tabela( 'inscricoes' );
	$c = cortesias_tabela( 'cupons' );
	$m = cortesias_tabela( 'empresas' );
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT i.*, c.codigo, COALESCE(emp.nome, i.empresa) AS empresa FROM {$i} i JOIN {$c} c ON c.id = i.cupom_id LEFT JOIN {$m} emp ON emp.id = c.empresa_id WHERE i.evento_id = %d AND i.status = 'confirmado' ORDER BY i.nome",
			$evento_id
		)
	);
}

/** Recusa no formulário público o cupom de ingresso pago. Null se não for o caso. */
function cortesias_recusa_pagante( $codigo, $evento_fixo = 0 ) {
	if ( cortesias_rl_bloqueado() ) {
		return null; // A resposta de limite vem do fluxo normal.
	}
	$cupom = cortesias_cupom_por_codigo( $codigo );
	if ( ! $cupom || 'pagante' !== $cupom->origem || ( $evento_fixo && (int) $cupom->evento_id !== (int) $evento_fixo ) ) {
		return null;
	}
	$msg = 'Este é um ingresso pago. Informe os participantes pelo link que o comprador recebeu por e-mail.';
	return new WP_Error( 'cortesias_validacao', $msg, array( 'status' => 422, 'campos' => array( 'cupom' => $msg ) ) );
}

/**
 * Consulta o cupom para o formulário (AJAX): devolve a empresa e, se for o caso, um aviso.
 * Cupom inexistente conta no mesmo limite de tentativas da inscrição.
 *
 * @return array|WP_Error array( 'empresa' => nome, 'aviso' => texto ou '' ).
 */
function cortesias_consultar_cupom( $codigo, $evento_fixo = 0 ) {
	$codigo = cortesias_normalizar_codigo( $codigo );
	if ( '' === $codigo ) {
		return new WP_Error( 'cortesias_validacao', 'Informe o cupom de gratuidade.', array( 'status' => 422 ) );
	}
	if ( cortesias_rl_bloqueado() ) {
		return new WP_Error( 'cortesias_limite', 'Muitas tentativas com cupom inválido. Aguarde alguns minutos e tente de novo.', array( 'status' => 429 ) );
	}
	$cupom = cortesias_cupom_por_codigo( $codigo );
	if ( ! $cupom || ( $evento_fixo && (int) $cupom->evento_id !== (int) $evento_fixo ) ) {
		cortesias_rl_falha();
		return new WP_Error( 'cortesias_validacao', 'Cupom não encontrado.', array( 'status' => 422 ) );
	}

	$aviso  = '';
	$evento = cortesias_evento( $cupom->evento_id );
	if ( 'utilizado' === $cupom->status ) {
		$aviso = 'Este cupom já foi utilizado.';
	} elseif ( 'desativado' === $cupom->status ) {
		$aviso = 'Este cupom está desativado.';
	} elseif ( ! $evento || 'ativo' !== $evento->status ) {
		$aviso = 'Este evento não está recebendo inscrições.';
	}
	return array(
		'empresa' => cortesias_cupom_empresa_nome( $cupom ),
		'aviso'   => $aviso,
	);
}

/**
 * Valida e registra uma inscrição.
 *
 * @param array $d              Campos: cupom, nome, cpf, email, cargo, telefone, lgpd (a empresa vem do cupom).
 * @param int   $evento_fixo    Se > 0, só aceita cupons desse evento.
 * @param bool  $exigir_lgpd    Exige o aceite da política de privacidade.
 * @return object|WP_Error      Objeto da inscrição (com ->codigo) ou erro com data['campos'].
 */
function cortesias_registrar_inscricao( array $d, $evento_fixo = 0, $exigir_lgpd = false ) {
	global $wpdb;
	$tc = cortesias_tabela( 'cupons' );
	$te = cortesias_tabela( 'eventos' );
	$ti = cortesias_tabela( 'inscricoes' );

	$codigo   = cortesias_normalizar_codigo( isset( $d['cupom'] ) ? $d['cupom'] : '' );
	$nome     = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( isset( $d['nome'] ) ? $d['nome'] : '' ) ) );
	$cpf      = cortesias_somente_digitos( isset( $d['cpf'] ) ? $d['cpf'] : '' );
	$email    = sanitize_email( isset( $d['email'] ) ? $d['email'] : '' );
	$cargo    = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( isset( $d['cargo'] ) ? $d['cargo'] : '' ) ) );
	$telefone = cortesias_somente_digitos( isset( $d['telefone'] ) ? $d['telefone'] : '' );

	$erros = array();
	if ( '' === $codigo ) {
		$erros['cupom'] = 'Informe o cupom de gratuidade.';
	}
	if ( '' === $nome || mb_strlen( $nome ) < 3 || false === strpos( $nome, ' ' ) ) {
		$erros['nome'] = 'Informe o nome completo.';
	} elseif ( mb_strlen( $nome ) > 190 ) {
		$erros['nome'] = 'O nome é muito longo.';
	}
	if ( ! cortesias_cpf_valido( $cpf ) ) {
		$erros['cpf'] = 'CPF inválido.';
	}
	if ( '' === $email || ! is_email( $email ) || strlen( $email ) > 190 ) {
		$erros['email'] = 'Informe um e-mail válido.';
	}
	if ( '' === $cargo || mb_strlen( $cargo ) > 190 ) {
		$erros['cargo'] = 'Informe o cargo.';
	}
	if ( strlen( $telefone ) < 10 || strlen( $telefone ) > 11 ) {
		$erros['telefone'] = 'Informe um telefone com DDD.';
	}
	if ( $exigir_lgpd && empty( $d['lgpd'] ) ) {
		$erros['lgpd'] = 'É necessário aceitar a política de privacidade.';
	}
	if ( $erros ) {
		return new WP_Error( 'cortesias_validacao', 'Confira os campos destacados.', array( 'status' => 422, 'campos' => $erros ) );
	}

	if ( cortesias_rl_bloqueado() ) {
		return new WP_Error( 'cortesias_limite', 'Muitas tentativas com cupom inválido. Aguarde alguns minutos e tente de novo.', array( 'status' => 429 ) );
	}

	$cupom = cortesias_cupom_por_codigo( $codigo );
	if ( ! $cupom || ( $evento_fixo && (int) $cupom->evento_id !== (int) $evento_fixo ) ) {
		cortesias_rl_falha();
		return new WP_Error( 'cortesias_validacao', 'Cupom não encontrado.', array( 'status' => 422, 'campos' => array( 'cupom' => 'Cupom não encontrado.' ) ) );
	}

	// A empresa vem do cadastro ligado ao cupom; o participante não a informa.
	$empresa = mb_substr( cortesias_cupom_empresa_nome( $cupom ), 0, 190 );

	$wpdb->query( 'START TRANSACTION' );

	// Trava a linha do evento: serializa inscrições concorrentes (cupom e CPF).
	$evento = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$te} WHERE id = %d FOR UPDATE", $cupom->evento_id ) );
	if ( ! $evento || 'ativo' !== $evento->status ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'cortesias_validacao', 'Este evento não está recebendo inscrições.', array( 'status' => 422, 'campos' => array( 'cupom' => 'Este evento não está recebendo inscrições.' ) ) );
	}

	$ok = $wpdb->query( $wpdb->prepare( "UPDATE {$tc} SET status = 'utilizado', utilizado_em = %s WHERE id = %d AND status = 'disponivel'", current_time( 'mysql' ), $cupom->id ) );
	if ( 1 !== (int) $ok ) {
		$wpdb->query( 'ROLLBACK' );
		$atual = cortesias_cupom( $cupom->id );
		$msg   = ( $atual && 'desativado' === $atual->status ) ? 'Este cupom está desativado.' : 'Este cupom já foi utilizado.';
		return new WP_Error( 'cortesias_validacao', $msg, array( 'status' => 422, 'campos' => array( 'cupom' => $msg ) ) );
	}

	$repetido = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$ti} WHERE evento_id = %d AND cpf = %s AND status = 'confirmado' LIMIT 1", $cupom->evento_id, $cpf ) );
	if ( $repetido ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'cortesias_validacao', 'Este CPF já está inscrito neste evento.', array( 'status' => 422, 'campos' => array( 'cpf' => 'Este CPF já está inscrito neste evento.' ) ) );
	}

	$agora = current_time( 'mysql' );
	$token = bin2hex( random_bytes( 16 ) );
	$ins   = $wpdb->insert(
		$ti,
		array(
			'cupom_id'       => $cupom->id,
			'evento_id'      => $cupom->evento_id,
			'nome'           => $nome,
			'cpf'            => $cpf,
			'email'          => $email,
			'cargo'          => $cargo,
			'empresa'        => $empresa,
			'telefone'       => $telefone,
			'status'         => 'confirmado',
			'token'          => $token,
			'cadastrado_em'  => $agora,
			'lgpd_aceite_em' => $exigir_lgpd ? $agora : null,
		)
	);
	if ( ! $ins ) {
		$wpdb->query( 'ROLLBACK' );
		return new WP_Error( 'cortesias_erro', 'Não foi possível concluir a inscrição. Tente novamente.', array( 'status' => 500 ) );
	}
	$id = (int) $wpdb->insert_id;
	$wpdb->query( 'COMMIT' );

	$inscricao         = cortesias_inscricao( $id );
	$inscricao->codigo = $cupom->codigo;
	return $inscricao;
}
