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

function cortesias_evento_salvar( $id, $nome, $data, $status ) {
	global $wpdb;
	$t      = cortesias_tabela( 'eventos' );
	$nome   = trim( wp_strip_all_tags( $nome ) );
	$status = in_array( $status, array( 'ativo', 'encerrado' ), true ) ? $status : 'ativo';
	$data   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $data ) ? $data : null;

	if ( '' === $nome ) {
		return new WP_Error( 'cortesias_nome', 'Informe o nome do evento.' );
	}
	$dados = array(
		'nome'        => mb_substr( $nome, 0, 190 ),
		'data_evento' => $data,
		'status'      => $status,
	);
	if ( $id ) {
		$wpdb->update( $t, $dados, array( 'id' => (int) $id ) );
		return (int) $id;
	}
	$dados['criado_em'] = current_time( 'mysql' );
	$wpdb->insert( $t, $dados );
	return (int) $wpdb->insert_id;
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
	return true;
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
function cortesias_gerar_cupons( $evento_id, $nick, $quantidade ) {
	global $wpdb;
	$t      = cortesias_tabela( 'cupons' );
	$nick   = cortesias_normalizar_nick( $nick );
	$quant  = (int) $quantidade;
	$evento = cortesias_evento( $evento_id );

	if ( ! $evento || 'ativo' !== $evento->status ) {
		return new WP_Error( 'cortesias_evento', 'Escolha um evento ativo.' );
	}
	if ( strlen( $nick ) < 2 || strlen( $nick ) > 10 ) {
		return new WP_Error( 'cortesias_nick', 'O prefixo da empresa deve ter de 2 a 10 letras ou números.' );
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
			$valores[] = $wpdb->prepare( '(%d,%s,%s,%s,%s,%s)', $evento->id, $nick, $codigo, 'disponivel', $lote, $agora );
		}
		// INSERT IGNORE: o índice UNIQUE barra qualquer duplicata que escape (corrida entre lotes).
		$wpdb->query( "INSERT IGNORE INTO {$t} (evento_id, empresa_nick, codigo, status, lote, criado_em) VALUES " . implode( ',', $valores ) ); // phpcs:ignore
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
	if ( ! empty( $f['empresa'] ) ) {
		$where[] = $wpdb->prepare( 'c.empresa_nick = %s', $f['empresa'] );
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
	return "{$c} c JOIN {$e} e ON e.id = c.evento_id LEFT JOIN {$i} i ON i.cupom_id = c.id AND i.status = 'confirmado'";
}

function cortesias_cupons_contar( $f ) {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . cortesias_cupons_from() . ' WHERE ' . cortesias_cupons_where( $f ) ); // phpcs:ignore
}

/** Lista cupons com evento e participante. $limite = 0 traz tudo (exportação). */
function cortesias_cupons_listar( $f, $limite = 0, $offset = 0, $ordem = 'c.id', $dir = 'DESC' ) {
	global $wpdb;
	$ordens = array( 'c.id', 'c.codigo', 'c.empresa_nick', 'e.nome', 'c.status', 'i.nome', 'c.utilizado_em' );
	$ordem  = in_array( $ordem, $ordens, true ) ? $ordem : 'c.id';
	$dir    = 'ASC' === strtoupper( $dir ) ? 'ASC' : 'DESC';

	$sql = 'SELECT c.*, e.nome AS evento_nome, i.id AS inscricao_id, i.nome AS participante, i.email AS participante_email, i.cpf AS participante_cpf, i.token AS token
		FROM ' . cortesias_cupons_from() . ' WHERE ' . cortesias_cupons_where( $f ) . " ORDER BY {$ordem} {$dir}, c.id DESC";
	if ( $limite > 0 ) {
		$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $limite, $offset );
	}
	return $wpdb->get_results( $sql ); // phpcs:ignore
}

function cortesias_empresas() {
	global $wpdb;
	return $wpdb->get_col( 'SELECT DISTINCT empresa_nick FROM ' . cortesias_tabela( 'cupons' ) . ' ORDER BY empresa_nick' ); // phpcs:ignore
}

/** Devolve o cupom: cancela a inscrição confirmada e libera o código. */
function cortesias_cupom_devolver( $cupom_id ) {
	global $wpdb;
	$c = cortesias_tabela( 'cupons' );
	$i = cortesias_tabela( 'inscricoes' );

	$wpdb->query( 'START TRANSACTION' );
	$cupom = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$c} WHERE id = %d FOR UPDATE", $cupom_id ) );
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
	$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s WHERE status = %s AND id IN ({$marcas})", array_merge( array( $novo, $de ), $ids ) ) ); // phpcs:ignore
	return (int) $wpdb->rows_affected;
}

/** Exclui cupons que nunca foram usados. Retorna quantos foram excluídos. */
function cortesias_cupons_excluir( array $ids ) {
	global $wpdb;
	$ids = array_filter( array_map( 'intval', $ids ) );
	if ( ! $ids ) {
		return 0;
	}
	$marcas = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	$c      = cortesias_tabela( 'cupons' );
	$i      = cortesias_tabela( 'inscricoes' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$c} WHERE status <> 'utilizado' AND id IN ({$marcas}) AND NOT EXISTS (SELECT 1 FROM {$i} WHERE {$i}.cupom_id = {$c}.id)", $ids ) ); // phpcs:ignore
	return (int) $wpdb->rows_affected;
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
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT i.*, c.codigo FROM {$i} i JOIN {$c} c ON c.id = i.cupom_id WHERE i.evento_id = %d AND i.status = 'confirmado' ORDER BY i.nome",
			$evento_id
		)
	);
}

/**
 * Valida e registra uma inscrição.
 *
 * @param array $d              Campos: cupom, nome, cpf, email, cargo, empresa, telefone, lgpd.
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
	$empresa  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( isset( $d['empresa'] ) ? $d['empresa'] : '' ) ) );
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
	if ( '' === $empresa || mb_strlen( $empresa ) > 190 ) {
		$erros['empresa'] = 'Informe a empresa.';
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
