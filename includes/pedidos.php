<?php
/**
 * Ingressos pagos do WooCommerce: cupons PAGOXXXXXX por participante, inscrições e vouchers.
 *
 * Os participantes vêm do plugin Participantes Ingresso (meta _pi_participant_data:
 * [item_id][indice] = name, cpf, email). Sem WooCommerce nada daqui é acionado.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CORTESIAS_FILE, true );
		}
	}
);

/* ---------- Vínculo produto x evento ---------- */

/** Produtos vinculados ao evento (ou todos), indexados pelo ID do produto. */
function cortesias_vinculos( $evento_id = 0 ) {
	global $wpdb;
	$t     = cortesias_tabela( 'evento_produtos' );
	$where = $evento_id ? $wpdb->prepare( 'WHERE evento_id = %d', $evento_id ) : '';
	$mapa  = array();
	foreach ( $wpdb->get_results( "SELECT * FROM {$t} {$where}" ) as $v ) { // phpcs:ignore
		$mapa[ (int) $v->produto_id ] = $v;
	}
	return $mapa;
}

/**
 * Troca os produtos do evento. Quem já estava mantém a data do vínculo; produto de outro
 * evento não é tomado (chave primária). Cupons já criados não mudam de evento.
 */
function cortesias_evento_definir_produtos( $evento_id, array $produtos ) {
	global $wpdb;
	$t        = cortesias_tabela( 'evento_produtos' );
	$produtos = array_unique( array_filter( array_map( 'intval', $produtos ) ) );
	foreach ( array_diff( array_keys( cortesias_vinculos( $evento_id ) ), $produtos ) as $sai ) {
		$wpdb->delete( $t, array( 'produto_id' => $sai, 'evento_id' => (int) $evento_id ) );
	}
	foreach ( $produtos as $p ) {
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$t} (produto_id, evento_id, vinculado_em) VALUES (%d, %d, %s)", $p, $evento_id, current_time( 'mysql', true ) ) ); // phpcs:ignore
	}
}

/** O pedido foi pago depois do vínculo? Pedido antigo nunca gera cupom sozinho. */
function cortesias_pago_depois_do_vinculo( $order, $vinculo ) {
	$pago = $order->get_date_paid();
	return $pago && $pago->getTimestamp() > strtotime( $vinculo->vinculado_em . ' UTC' );
}

/** Participantes que o item compra (0 se não for ingresso). */
function cortesias_item_participantes( $item ) {
	$produto = (int) $item->get_product_id();
	if ( ! function_exists( 'pi_is_ticket' ) || ! function_exists( 'pi_get_ticket_count' ) || ! pi_is_ticket( $produto ) ) {
		return 0;
	}
	return max( 0, (int) pi_get_ticket_count( $produto ) * (int) $item->get_quantity() );
}

/* ---------- Cupons do pedido ---------- */

function cortesias_cupons_do_pedido( $order_id ) {
	global $wpdb;
	$t = cortesias_tabela( 'cupons' );
	return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE pedido_id = %d AND origem = 'pagante' ORDER BY item_id, posicao", $order_id ) ); // phpcs:ignore
}

/**
 * Cria o cupom que faltar para cada participante. O índice único (pedido, item, posição)
 * impede duplicar quando dois avisos de pagamento chegam juntos.
 *
 * Um item que já tem cupons continua no evento deles. Item novo exige produto vinculado e
 * pagamento posterior ao vínculo, salvo na geração manual ($manual_evento > 0).
 *
 * @return int Cupons criados.
 */
function cortesias_pedido_gerar_cupons( $order, $manual_evento = 0 ) {
	global $wpdb;
	$t        = cortesias_tabela( 'cupons' );
	$vinculos = cortesias_vinculos();
	$tem      = array();
	foreach ( cortesias_cupons_do_pedido( $order->get_id() ) as $c ) {
		$tem[ (int) $c->item_id ][ (int) $c->posicao ] = (int) $c->evento_id;
	}

	$criados = 0;
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( isset( $tem[ $item_id ] ) ) {
			$evento_id = reset( $tem[ $item_id ] );
		} else {
			$produto = (int) $item->get_product_id();
			$v       = isset( $vinculos[ $produto ] ) ? $vinculos[ $produto ] : null;
			if ( ! $v || ( $manual_evento ? (int) $v->evento_id !== (int) $manual_evento : ! cortesias_pago_depois_do_vinculo( $order, $v ) ) ) {
				continue;
			}
			$evento_id = (int) $v->evento_id;
		}

		$total = cortesias_item_participantes( $item );
		for ( $pos = 0; $pos < $total; $pos++ ) {
			if ( isset( $tem[ $item_id ][ $pos ] ) ) {
				continue;
			}
			// Repete só se o código sorteado colidir; a posição ocupada por outra requisição encerra.
			for ( $tentativa = 0; $tentativa < 10; $tentativa++ ) {
				$ok = $wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO {$t} (evento_id, empresa_id, empresa_nick, codigo, status, lote, criado_em, origem, pedido_id, item_id, posicao) VALUES (%d, 0, 'PAGO', %s, 'disponivel', '', %s, 'pagante', %d, %d, %d)", // phpcs:ignore
						$evento_id,
						'PAGO' . cortesias_sufixo_aleatorio( 6 ),
						current_time( 'mysql' ),
						$order->get_id(),
						$item_id,
						$pos
					)
				);
				if ( $ok ) {
					++$criados;
					break;
				}
				if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE pedido_id = %d AND item_id = %d AND posicao = %d", $order->get_id(), $item_id, $pos ) ) ) { // phpcs:ignore
					break;
				}
			}
		}
	}
	return $criados;
}

/** Trava as linhas dos eventos (a mesma trava da inscrição de cortesia), sempre na mesma ordem. */
function cortesias_travar_eventos( array $cupons ) {
	global $wpdb;
	$te  = cortesias_tabela( 'eventos' );
	$ids = array_unique( array_map( 'intval', wp_list_pluck( $cupons, 'evento_id' ) ) );
	sort( $ids );
	foreach ( $ids as $id ) {
		$wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$te} WHERE id = %d FOR UPDATE", $id ) ); // phpcs:ignore
	}
}

/** Linha de participante pronta para virar inscrição, ou null se incompleta ou inválida. */
function cortesias_participante_valido( $linha ) {
	if ( ! is_array( $linha ) ) {
		return null;
	}
	$nome  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( isset( $linha['name'] ) ? (string) $linha['name'] : '' ) ) );
	$cpf   = cortesias_somente_digitos( isset( $linha['cpf'] ) ? $linha['cpf'] : '' );
	$email = sanitize_email( isset( $linha['email'] ) ? (string) $linha['email'] : '' );
	if ( '' === $nome || ! cortesias_cpf_valido( $cpf ) || ! is_email( $email ) || strlen( $email ) > 190 ) {
		return null;
	}
	return array( 'nome' => mb_substr( $nome, 0, 190 ), 'cpf' => $cpf, 'email' => $email );
}

/** Há inscrição confirmada com este CPF no evento, fora deste pedido? */
function cortesias_cpf_ocupado( $evento_id, $cpf, $order_id ) {
	global $wpdb;
	$ti = cortesias_tabela( 'inscricoes' );
	$tc = cortesias_tabela( 'cupons' );
	return (bool) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT i.id FROM {$ti} i LEFT JOIN {$tc} c ON c.id = i.cupom_id WHERE i.evento_id = %d AND i.cpf = %s AND i.status = 'confirmado' AND (c.pedido_id IS NULL OR c.pedido_id <> %d) LIMIT 1", // phpcs:ignore
			$evento_id,
			$cpf,
			$order_id
		)
	);
}

/**
 * Entre os dados desejados, quais não podem ser gravados por CPF repetido no evento.
 * Avalia o pedido inteiro de uma vez, para permitir a troca de CPFs entre participantes.
 *
 * @return int[] IDs dos cupons recusados.
 */
function cortesias_conflitos_de_cpf( array $cupons, array $desejado, array $atual, $order_id ) {
	$recusados = array();
	do {
		$dono = array();
		// Quem não muda de CPF tem prioridade sobre quem está mudando.
		foreach ( $cupons as $c ) {
			$id   = (int) $c->id;
			$novo = isset( $desejado[ $id ] ) && ! in_array( $id, $recusados, true ) ? $desejado[ $id ]['cpf'] : null;
			if ( isset( $atual[ $id ] ) && ( null === $novo || $novo === $atual[ $id ]->cpf ) ) {
				$dono[ $c->evento_id . '|' . $atual[ $id ]->cpf ] = $id;
			}
		}
		$mudou = false;
		foreach ( $cupons as $c ) {
			$id = (int) $c->id;
			if ( ! isset( $desejado[ $id ] ) || in_array( $id, $recusados, true ) ) {
				continue;
			}
			$chave = $c->evento_id . '|' . $desejado[ $id ]['cpf'];
			if ( ( isset( $dono[ $chave ] ) && $dono[ $chave ] !== $id ) || cortesias_cpf_ocupado( $c->evento_id, $desejado[ $id ]['cpf'], $order_id ) ) {
				$recusados[] = $id;
				$mudou       = true;
				break; // O recusado volta a ocupar o CPF antigo: recalcula.
			}
			$dono[ $chave ] = $id;
		}
	} while ( $mudou );
	return $recusados;
}

/**
 * Uma tentativa de gravar as inscrições, numa transação.
 *
 * @return array|false array( 'cupons', 'atual', 'recusados', 'enviar' ) ou false se algo falhou (nada gravado).
 */
function cortesias_pedido_gravar( $order, array $cupons ) {
	global $wpdb;
	$tc = cortesias_tabela( 'cupons' );
	$ti = cortesias_tabela( 'inscricoes' );

	$dados   = get_post_meta( $order->get_id(), '_pi_participant_data', true );
	$empresa = mb_substr( trim( wp_strip_all_tags( $order->get_billing_company() ) ), 0, 190 );
	$enviar  = array();
	$falhou  = false;

	$wpdb->query( 'START TRANSACTION' );
	cortesias_travar_eventos( $cupons );

	$ids        = implode( ',', array_map( 'intval', wp_list_pluck( $cupons, 'id' ) ) );
	$atual      = array();
	$canceladas = array();
	foreach ( $wpdb->get_results( "SELECT * FROM {$ti} WHERE cupom_id IN ({$ids}) ORDER BY id FOR UPDATE" ) as $i ) { // phpcs:ignore
		if ( 'confirmado' === $i->status ) {
			$atual[ (int) $i->cupom_id ] = $i;
		} else {
			$canceladas[ (int) $i->cupom_id ][] = $i;
		}
	}

	$cupons = cortesias_cupons_do_pedido( $order->get_id() );

	$desejado = array();
	foreach ( $cupons as $c ) {
		$linha = isset( $dados[ $c->item_id ][ $c->posicao ] ) ? cortesias_participante_valido( $dados[ $c->item_id ][ $c->posicao ] ) : null;
		if ( $linha ) {
			$desejado[ (int) $c->id ] = $linha;
		}
	}
	$recusados = cortesias_conflitos_de_cpf( $cupons, $desejado, $atual, $order->get_id() );

	foreach ( $cupons as $c ) {
		$id    = (int) $c->id;
		$i     = isset( $atual[ $id ] ) ? $atual[ $id ] : null;
		$d     = isset( $desejado[ $id ] ) && ! in_array( $id, $recusados, true ) ? $desejado[ $id ] : null;
		$agora = current_time( 'mysql' );

		if ( $d && $i ) {
			$campos = $d + array( 'empresa' => $empresa );
			$mudou  = $i->nome !== $d['nome'] || $i->cpf !== $d['cpf'] || $i->email !== $d['email'];
			if ( $i->cpf !== $d['cpf'] || $i->email !== $d['email'] ) {
				// Token novo: o link antigo não pode mostrar os dados da nova pessoa.
				$campos['token'] = bin2hex( random_bytes( 16 ) );
			}
			if ( $mudou ) {
				$campos['email_enviado_em'] = null;
				$enviar[]                   = (int) $i->id;
			}
			// Sem mudança não grava: o envio do voucher atualiza a mesma linha fora da trava.
			if ( $mudou || $i->empresa !== $empresa ) {
				$falhou = false === $wpdb->update( $ti, $campos, array( 'id' => (int) $i->id ) ) || $falhou;
			}
		} elseif ( $d ) {
			// Pedido que voltou a pago: a mesma pessoa recupera a inscrição e o link.
			$antiga = null;
			foreach ( isset( $canceladas[ $id ] ) ? $canceladas[ $id ] : array() as $x ) {
				if ( $x->cpf === $d['cpf'] && $x->email === $d['email'] ) {
					$antiga = $x;
				}
			}
			if ( $antiga ) {
				$falhou = false === $wpdb->update( $ti, $d + array( 'empresa' => $empresa, 'status' => 'confirmado', 'cancelado_em' => null ), array( 'id' => (int) $antiga->id ) ) || $falhou;
				if ( ! $antiga->email_enviado_em || $antiga->nome !== $d['nome'] ) {
					$enviar[] = (int) $antiga->id;
				}
			} else {
				$ok = $wpdb->insert(
					$ti,
					$d + array(
						'cupom_id'      => $id,
						'evento_id'     => (int) $c->evento_id,
						'cargo'         => '',
						'empresa'       => $empresa,
						'telefone'      => '',
						'status'        => 'confirmado',
						'token'         => bin2hex( random_bytes( 16 ) ),
						'cadastrado_em' => $agora,
					)
				);
				if ( $ok ) {
					$enviar[] = (int) $wpdb->insert_id;
				} else {
					$falhou = true;
				}
			}
		}

		$status = ( $d || $i ) ? 'utilizado' : 'disponivel';
		if ( $status !== $c->status ) {
			$falhou = false === $wpdb->update( $tc, array( 'status' => $status, 'utilizado_em' => 'utilizado' === $status ? $agora : null ), array( 'id' => $id ) ) || $falhou;
		}
	}

	if ( $falhou ) {
		$wpdb->query( 'ROLLBACK' );
		return false;
	}
	$wpdb->query( 'COMMIT' );
	return compact( 'cupons', 'atual', 'recusados', 'enviar' );
}

/**
 * Grava as inscrições dos participantes preenchidos e envia o voucher de quem é novo ou mudou.
 * Chamada só com o pedido pago.
 */
function cortesias_pedido_inscrever( $order ) {
	$cupons = cortesias_cupons_do_pedido( $order->get_id() );
	if ( ! $cupons ) {
		return;
	}
	$r = false;
	for ( $tentativa = 0; $tentativa < 3 && false === $r; $tentativa++ ) {
		$r = cortesias_pedido_gravar( $order, $cupons );
	}
	if ( false === $r ) {
		$order->add_order_note( 'Cortesias: não foi possível gravar as inscrições deste pedido. Salve os participantes novamente.' );
		return;
	}

	foreach ( $r['cupons'] as $c ) {
		if ( in_array( (int) $c->id, $r['recusados'], true ) ) {
			cortesias_nota_conflito( $order, $c, isset( $r['atual'][ (int) $c->id ] ) );
		}
	}
	foreach ( $r['enviar'] as $inscricao_id ) {
		if ( ! cortesias_enviar_voucher( cortesias_inscricao( $inscricao_id ) ) ) {
			$order->add_order_note( 'Cortesias: falha ao enviar um voucher. Use "Reenviar voucher" em Cortesias > Cupons.' );
		}
	}
}

/** Nota de CPF repetido, uma vez por cupom. */
function cortesias_nota_conflito( $order, $cupom, $tinha ) {
	$chave = '_cortesias_conflito_' . (int) $cupom->id;
	$dados = get_post_meta( $order->get_id(), '_pi_participant_data', true );
	$marca = md5( wp_json_encode( isset( $dados[ $cupom->item_id ][ $cupom->posicao ] ) ? $dados[ $cupom->item_id ][ $cupom->posicao ] : '' ) );
	if ( $order->get_meta( $chave ) === $marca ) {
		return;
	}
	$texto = sprintf(
		'Cortesias: o CPF do participante %d (cupom %s) já está inscrito neste evento. %s',
		(int) $cupom->posicao + 1,
		$cupom->codigo,
		$tinha ? 'A inscrição anterior foi mantida.' : 'O cupom ficou pendente, sem voucher.'
	);
	if ( function_exists( 'pi_get_filling_url' ) ) {
		$texto .= ' Para corrigir: ' . pi_get_filling_url( $order->get_id() );
	}
	$order->add_order_note( $texto );
	$order->update_meta_data( $chave, $marca );
	$order->save_meta_data();
}

/** Pedido cancelado, reembolsado, malsucedido ou excluído: cancela inscrições e desativa cupons. */
function cortesias_pedido_cancelar( $order_id ) {
	global $wpdb;
	$tc     = cortesias_tabela( 'cupons' );
	$ti     = cortesias_tabela( 'inscricoes' );
	$cupons = cortesias_cupons_do_pedido( $order_id );
	if ( ! $cupons ) {
		return 0;
	}
	$wpdb->query( 'START TRANSACTION' );
	cortesias_travar_eventos( $cupons );
	$wpdb->query( $wpdb->prepare( "UPDATE {$ti} i JOIN {$tc} c ON c.id = i.cupom_id SET i.status = 'cancelado', i.cancelado_em = %s WHERE c.pedido_id = %d AND c.origem = 'pagante' AND i.status = 'confirmado'", current_time( 'mysql' ), $order_id ) ); // phpcs:ignore
	$wpdb->query( $wpdb->prepare( "UPDATE {$tc} SET status = 'desativado', utilizado_em = NULL WHERE pedido_id = %d AND origem = 'pagante' AND status <> 'desativado'", $order_id ) ); // phpcs:ignore
	$mudou = (int) $wpdb->rows_affected;
	$wpdb->query( 'COMMIT' );
	return $mudou;
}

/**
 * Concilia o pedido com os cupons e inscrições. Pode ser chamada quantas vezes for preciso,
 * em qualquer ordem (pagamento antes ou depois dos nomes).
 *
 * @param WC_Order|int $order
 * @param int          $manual_evento Geração manual dos pedidos antigos deste evento.
 * @return int Cupons criados.
 */
function cortesias_pedido_sincronizar( $order, $manual_evento = 0 ) {
	if ( ! function_exists( 'wc_get_order' ) ) {
		return 0;
	}
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $order instanceof WC_Order ) {
		return 0;
	}
	if ( in_array( $order->get_status(), array( 'cancelled', 'refunded', 'failed', 'trash' ), true ) ) {
		if ( cortesias_pedido_cancelar( $order->get_id() ) ) {
			$order->add_order_note( 'Cortesias: ingressos deste pedido cancelados; os vouchers deixaram de valer.' );
		}
		return 0;
	}
	if ( ! in_array( $order->get_status(), wc_get_is_paid_statuses(), true ) ) {
		return 0;
	}
	$criados = cortesias_pedido_gerar_cupons( $order, $manual_evento );
	cortesias_pedido_inscrever( $order );
	return $criados;
}

/* ---------- Pedidos antigos (geração com confirmação) ---------- */

/**
 * Pedidos pagos com produto do evento e ainda sem cupons.
 *
 * @return array array( 'pedidos' => int[], 'cupons' => int, 'vouchers' => int ).
 */
function cortesias_pedidos_sem_cupom( $evento_id ) {
	global $wpdb;
	$r        = array( 'pedidos' => array(), 'cupons' => 0, 'vouchers' => 0 );
	$produtos = array_keys( cortesias_vinculos( $evento_id ) );
	if ( ! $produtos || ! function_exists( 'wc_get_order' ) ) {
		return $r;
	}
	$marcas = implode( ',', array_fill( 0, count( $produtos ), '%d' ) );
	$tc     = cortesias_tabela( 'cupons' );
	// Itens que já têm cupom ficam fora da consulta, para não carregar os pedidos já processados.
	$ids    = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT oi.order_id FROM {$wpdb->prefix}woocommerce_order_items oi JOIN {$wpdb->prefix}woocommerce_order_itemmeta m ON m.order_item_id = oi.order_item_id AND m.meta_key = '_product_id' WHERE oi.order_item_type = 'line_item' AND m.meta_value IN ({$marcas}) AND NOT EXISTS (SELECT 1 FROM {$tc} c WHERE c.pedido_id = oi.order_id AND c.item_id = oi.order_item_id AND c.origem = 'pagante') ORDER BY oi.order_id", $produtos ) ); // phpcs:ignore
	$pagos  = $ids ? cortesias_pedidos_pagos( $ids ) : array();

	foreach ( array_keys( $pagos ) as $id ) {
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order || ! in_array( $order->get_status(), wc_get_is_paid_statuses(), true ) ) {
			continue;
		}
		$tem   = array_map( 'intval', wp_list_pluck( cortesias_cupons_do_pedido( $id ), 'item_id' ) );
		$dados = get_post_meta( $id, '_pi_participant_data', true );
		foreach ( $order->get_items() as $item_id => $item ) {
			$total = in_array( (int) $item->get_product_id(), $produtos, true ) && ! in_array( $item_id, $tem, true ) ? cortesias_item_participantes( $item ) : 0;
			if ( ! $total ) {
				continue;
			}
			$r['pedidos'][ $id ] = (int) $id;
			$r['cupons']        += $total;
			for ( $pos = 0; $pos < $total; $pos++ ) {
				$r['vouchers'] += isset( $dados[ $item_id ][ $pos ] ) && cortesias_participante_valido( $dados[ $item_id ][ $pos ] ) ? 1 : 0;
			}
		}
	}
	return $r;
}

/* ---------- Contrato com o Participantes Ingresso ---------- */

/** Evento de cada item de ingresso do pedido que este plugin controla: [item_id => evento]. */
function cortesias_eventos_dos_itens( $order ) {
	$vinculos = cortesias_vinculos();
	$cupons   = array();
	foreach ( cortesias_cupons_do_pedido( $order->get_id() ) as $c ) {
		$cupons[ (int) $c->item_id ] = (int) $c->evento_id;
	}
	$mapa = array();
	foreach ( $order->get_items() as $item_id => $item ) {
		$evento_id = 0;
		$produto   = (int) $item->get_product_id();
		if ( isset( $cupons[ $item_id ] ) ) {
			$evento_id = $cupons[ $item_id ];
		} elseif ( isset( $vinculos[ $produto ] ) && ( ! $order->get_date_paid() || cortesias_pago_depois_do_vinculo( $order, $vinculos[ $produto ] ) ) ) {
			$evento_id = (int) $vinculos[ $produto ]->evento_id;
		}
		$evento = $evento_id ? cortesias_evento( $evento_id ) : null;
		if ( $evento ) {
			$mapa[ $item_id ] = $evento;
		}
	}
	return $mapa;
}

add_filter(
	'pi_validar_participantes',
	function ( $erros, $order, $dados ) {
		$erros  = (array) $erros;
		$vistos = array();
		foreach ( cortesias_eventos_dos_itens( $order ) as $item_id => $evento ) {
			$item   = $order->get_item( $item_id );
			$linhas = isset( $dados[ $item_id ] ) && is_array( $dados[ $item_id ] ) ? $dados[ $item_id ] : array();
			foreach ( $linhas as $pos => $linha ) {
				$cpf = cortesias_somente_digitos( isset( $linha['cpf'] ) ? $linha['cpf'] : '' );
				if ( '' === $cpf ) {
					continue;
				}
				$chave    = $evento->id . '|' . $cpf;
				$repetido = isset( $vistos[ $chave ] );
				$vistos[ $chave ] = true;
				// Item de evento encerrado não pode ser editado: não cobre correção dele.
				if ( 'ativo' !== $evento->status ) {
					continue;
				}
				$rotulo = ( $item ? $item->get_name() : 'Ingresso' ) . ', participante ' . ( (int) $pos + 1 ) . ': ';
				if ( $repetido ) {
					$erros[] = $rotulo . 'CPF repetido em outro ingresso do mesmo evento.';
				} elseif ( cortesias_cpf_ocupado( $evento->id, $cpf, $order->get_id() ) ) {
					$erros[] = $rotulo . 'este CPF já está inscrito neste evento.';
				}
			}
		}
		return $erros;
	},
	10,
	3
);

add_filter(
	'pi_edicao_permitida',
	function ( $permitida, $order, $item_id ) {
		$mapa = cortesias_eventos_dos_itens( $order );
		return isset( $mapa[ $item_id ] ) && 'ativo' !== $mapa[ $item_id ]->status ? false : $permitida;
	},
	10,
	3
);

add_action(
	'pi_participantes_salvos',
	function ( $order ) {
		cortesias_pedido_sincronizar( $order );
	}
);

/* ---------- Pedidos do WooCommerce ---------- */

add_action(
	'woocommerce_order_status_changed',
	function ( $order_id, $de, $para, $order ) {
		cortesias_pedido_sincronizar( $order );
	},
	20,
	4
);
add_action( 'woocommerce_trash_order', 'cortesias_pedido_cancelar' );
add_action( 'woocommerce_before_delete_order', 'cortesias_pedido_cancelar' );
add_action( 'woocommerce_untrash_order', 'cortesias_pedido_sincronizar', 20, 1 );

add_action(
	'woocommerce_order_partially_refunded',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order && cortesias_cupons_do_pedido( $order_id ) ) {
			$order->add_order_note( 'Cortesias: reembolso parcial. Os ingressos e vouchers deste pedido continuam válidos; confira se algum participante deve ser substituído.' );
		}
	}
);
