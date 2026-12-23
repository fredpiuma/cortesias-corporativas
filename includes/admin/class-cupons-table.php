<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Cortesias_Cupons_Table extends WP_List_Table {

	/** @var array */
	private $filtros;

	public function __construct( array $filtros ) {
		parent::__construct( array( 'singular' => 'cupom', 'plural' => 'cupons', 'ajax' => false ) );
		$this->filtros = $filtros;
	}

	public function get_columns() {
		return array(
			'cb'            => '<input type="checkbox">',
			'codigo'        => 'Cupom',
			'empresa_nome'  => 'Empresa',
			'evento_nome'   => 'Evento',
			'status'        => 'Status',
			'participante'  => 'Participante',
			'utilizado_em'  => 'Data de uso',
		);
	}

	protected function get_sortable_columns() {
		return array(
			'codigo'       => array( 'c.codigo', false ),
			'empresa_nome' => array( 'emp.nome', false ),
			'evento_nome'  => array( 'e.nome', false ),
			'status'       => array( 'c.status', false ),
			'participante' => array( 'i.nome', false ),
			'utilizado_em' => array( 'c.utilizado_em', false ),
		);
	}

	protected function get_bulk_actions() {
		return array(
			'desativar' => 'Desativar',
			'reativar'  => 'Reativar',
			'excluir'   => 'Excluir (somente nunca utilizados)',
		);
	}

	public function prepare_items() {
		$por_pagina = 50;
		$pagina     = $this->get_pagenum();
		$ordem      = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'c.id'; // phpcs:ignore
		$dir        = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'DESC'; // phpcs:ignore

		$total = cortesias_cupons_contar( $this->filtros );
		$this->items = cortesias_cupons_listar( $this->filtros, $por_pagina, ( $pagina - 1 ) * $por_pagina, $ordem, $dir );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'codigo' );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $por_pagina ) );
	}

	protected function column_cb( $item ) {
		if ( 'pagante' === $item->origem ) {
			return ''; // Gerido pelo pedido.
		}
		return '<input type="checkbox" name="cupom[]" value="' . (int) $item->id . '">';
	}

	/** Lista atual (filtros, ordem e página), para a ação voltar para ela. */
	private function url_lista() {
		$q = array(
			'evento_id'  => $this->filtros['evento_id'],
			'empresa_id' => $this->filtros['empresa_id'],
			'status'     => $this->filtros['status'],
			's'          => $this->filtros['busca'],
			'lote'       => $this->filtros['lote'],
			'orderby'    => isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '', // phpcs:ignore
			'order'      => isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : '', // phpcs:ignore
			'paged'      => $this->get_pagenum() > 1 ? $this->get_pagenum() : '',
		);
		return cortesias_url_lista( $q );
	}

	private function url_acao( $acao, $item ) {
		return wp_nonce_url(
			add_query_arg( array( 'action' => 'cortesias_cupom_acao', 'acao' => $acao, 'id' => (int) $item->id, 'volta' => rawurlencode( $this->url_lista() ) ), admin_url( 'admin-post.php' ) ),
			'cortesias_cupom_' . $acao . '_' . (int) $item->id
		);
	}

	protected function column_codigo( $item ) {
		$acoes = array();
		$pagante = 'pagante' === $item->origem;
		if ( $pagante ) {
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $item->pedido_id ) : null;
			if ( $order ) {
				$acoes['pedido'] = '<a href="' . esc_url( $order->get_edit_order_url() ) . '">Ver pedido</a>';
			}
		}
		if ( 'utilizado' === $item->status ) {
			$acoes['devolver'] = '<a href="' . esc_url( $this->url_acao( 'devolver', $item ) ) . '" onclick="return confirm(\'Devolver este cupom? A inscrição de ' . esc_js( $item->participante ) . ' será cancelada e o voucher deixará de valer.\')">Devolver</a>';
			if ( $item->token ) {
				$acoes['voucher'] = '<a href="' . esc_url( add_query_arg( 'cortesias_voucher', $item->token, home_url( '/' ) ) ) . '" target="_blank" rel="noopener">Ver voucher</a>';
			}
			$acoes['reenviar'] = '<a href="' . esc_url( $this->url_acao( 'reenviar', $item ) ) . '">Reenviar voucher</a>';
		} elseif ( 'disponivel' === $item->status ) {
			$acoes['desativar'] = '<a href="' . esc_url( $this->url_acao( 'desativar', $item ) ) . '">Desativar</a>';
			$acoes['excluir']   = '<a href="' . esc_url( $this->url_acao( 'excluir', $item ) ) . '" onclick="return confirm(\'Excluir este cupom? Se ele foi devolvido, a inscrição cancelada também será apagada.\')">Excluir</a>';
		} elseif ( 'desativado' === $item->status ) {
			$acoes['reativar'] = '<a href="' . esc_url( $this->url_acao( 'reativar', $item ) ) . '">Reativar</a>';
			$acoes['excluir']  = '<a href="' . esc_url( $this->url_acao( 'excluir', $item ) ) . '" onclick="return confirm(\'Excluir este cupom? Se ele foi devolvido, a inscrição cancelada também será apagada.\')">Excluir</a>';
		}
		$origem = '';
		if ( $pagante ) {
			unset( $acoes['devolver'], $acoes['desativar'], $acoes['reativar'], $acoes['excluir'] );
			$origem = '<br><small>Ingresso pago, pedido #' . (int) $item->pedido_id . ( 'disponivel' === $item->status ? ' (aguardando participante)' : '' ) . '</small>';
		}
		return '<strong><code>' . esc_html( $item->codigo ) . '</code></strong>' . $origem . $this->row_actions( $acoes );
	}

	protected function column_status( $item ) {
		return '<span class="cortesias-status cortesias-status-' . esc_attr( $item->status ) . '">' . esc_html( cortesias_status_rotulo( $item->status ) ) . '</span>';
	}

	protected function column_participante( $item ) {
		if ( ! $item->participante ) {
			return '&mdash;';
		}
		return esc_html( $item->participante ) . '<br><small>' . esc_html( $item->participante_email ) . '</small>';
	}

	protected function column_utilizado_em( $item ) {
		return $item->utilizado_em ? esc_html( cortesias_data_br( $item->utilizado_em ) ) : '&mdash;';
	}

	protected function column_default( $item, $coluna ) {
		return isset( $item->$coluna ) ? esc_html( $item->$coluna ) : '';
	}

	public function no_items() {
		echo 'Nenhum cupom encontrado.';
	}
}
