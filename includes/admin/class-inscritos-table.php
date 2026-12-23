<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Cortesias_Inscritos_Table extends WP_List_Table {

	/** @var array */
	private $filtros;

	/** @var array Total de vagas confirmadas e pendentes no filtro. */
	public $totais = array( 'confirmado' => 0, 'pendente' => 0 );

	public function __construct( array $filtros ) {
		parent::__construct( array( 'singular' => 'inscrito', 'plural' => 'inscritos', 'ajax' => false ) );
		$this->filtros = $filtros;
	}

	public function get_columns() {
		return array(
			'situacao'        => 'Situação',
			'tipo'            => 'Tipo',
			'evento'          => 'Evento',
			'nome'            => 'Nome',
			'cpf'             => 'CPF',
			'email'           => 'E-mail',
			'cargo'           => 'Cargo',
			'empresa'         => 'Empresa',
			'telefone'        => 'Telefone',
			'codigo'          => 'Cupom',
			'pedido'          => 'Pedido',
			'comprador'       => 'Comprador',
			'comprador_email' => 'E-mail do comprador',
			'data'            => 'Data',
		);
	}

	public function prepare_items() {
		$por_pagina = 50;
		$linhas     = cortesias_inscritos_listar( $this->filtros );
		$total      = count( $linhas );
		foreach ( $linhas as $l ) {
			++$this->totais[ $l->situacao ];
		}
		$pagina      = min( $this->get_pagenum(), max( 1, (int) ceil( $total / $por_pagina ) ) );
		$this->items = cortesias_inscritos_completar( array_slice( $linhas, ( $pagina - 1 ) * $por_pagina, $por_pagina ) );

		$this->_column_headers = array( $this->get_columns(), array(), array(), 'nome' );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $por_pagina ) );
	}

	protected function column_default( $item, $coluna ) {
		switch ( $coluna ) {
			case 'situacao':
				$classe = 'pendente' === $item->situacao ? 'pendente' : 'disponivel';
				return '<span class="cortesias-status cortesias-status-' . $classe . '">' . esc_html( cortesias_inscrito_situacao_rotulo( $item->situacao ) ) . '</span>';
			case 'tipo':
				return esc_html( cortesias_inscrito_tipo_rotulo( $item->tipo ) );
			case 'cpf':
				$valor = cortesias_cpf_para_totem( $item->cpf );
				break;
			case 'telefone':
				$valor = cortesias_telefone_formatar( $item->telefone );
				break;
			case 'data':
				$valor = cortesias_data_br( $item->data );
				break;
			case 'codigo':
				return '<code>' . esc_html( $item->codigo ) . '</code>';
			case 'pedido':
				if ( $item->pedido_url ) {
					return '<a href="' . esc_url( $item->pedido_url ) . '">#' . esc_html( $item->pedido_numero ) . '</a>';
				}
				$valor = $item->pedido_numero ? '#' . $item->pedido_numero : '';
				break;
			default:
				$valor = isset( $item->$coluna ) ? $item->$coluna : '';
		}
		return '' === (string) $valor ? '&mdash;' : esc_html( $valor );
	}

	public function no_items() {
		echo 'Nenhuma vaga encontrada.';
	}
}
