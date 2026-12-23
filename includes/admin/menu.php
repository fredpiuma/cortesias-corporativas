<?php
defined( 'ABSPATH' ) || exit;

require_once CORTESIAS_DIR . 'includes/admin/tela-empresas.php';
require_once CORTESIAS_DIR . 'includes/admin/tela-eventos.php';
require_once CORTESIAS_DIR . 'includes/admin/tela-gerar.php';
require_once CORTESIAS_DIR . 'includes/admin/tela-cupons.php';
require_once CORTESIAS_DIR . 'includes/admin/tela-configuracoes.php';
require_once CORTESIAS_DIR . 'includes/admin/tela-inscritos.php';

/* ---------- Menu ---------- */

add_action(
	'admin_menu',
	function () {
		$hook = add_menu_page( 'Cortesias Corporativas', 'Cortesias', CORTESIAS_CAP, 'cortesias', 'cortesias_tela_cupons', 'dashicons-tickets-alt', 30 );
		add_submenu_page( 'cortesias', 'Cupons', 'Cupons', CORTESIAS_CAP, 'cortesias', 'cortesias_tela_cupons' );
		add_submenu_page( 'cortesias', 'Inscritos', 'Inscritos', CORTESIAS_CAP, 'cortesias-inscritos', 'cortesias_tela_inscritos' );
		add_submenu_page( 'cortesias', 'Gerar cupons', 'Gerar cupons', CORTESIAS_CAP, 'cortesias-gerar', 'cortesias_tela_gerar' );
		add_submenu_page( 'cortesias', 'Empresas', 'Empresas', CORTESIAS_CAP, 'cortesias-empresas', 'cortesias_tela_empresas' );
		add_submenu_page( 'cortesias', 'Eventos', 'Eventos', CORTESIAS_CAP, 'cortesias-eventos', 'cortesias_tela_eventos' );
		add_submenu_page( 'cortesias', 'Configurações', 'Configurações', CORTESIAS_CAP, 'cortesias-config', 'cortesias_tela_configuracoes' );

		// Ações em massa da lista de cupons (POST para a própria tela).
		add_action( 'load-' . $hook, 'cortesias_processar_acao_em_massa' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $sufixo ) {
		if ( false !== strpos( (string) $sufixo, 'cortesias' ) ) {
			wp_enqueue_style( 'cortesias-admin', CORTESIAS_URL . 'assets/css/admin.css', array(), CORTESIAS_VERSION );
		}
	}
);

/* ---------- Avisos (exibidos uma vez) ---------- */

function cortesias_aviso( $mensagem, $tipo = 'success' ) {
	set_transient( 'cortesias_aviso_' . get_current_user_id(), array( $tipo, $mensagem ), 120 );
}

function cortesias_voltar( $url, $mensagem = '', $tipo = 'success' ) {
	if ( $mensagem ) {
		cortesias_aviso( $mensagem, $tipo );
	}
	wp_safe_redirect( $url );
	exit;
}

add_action(
	'admin_notices',
	function () {
		$chave = 'cortesias_aviso_' . get_current_user_id();
		$aviso = get_transient( $chave );
		if ( $aviso ) {
			delete_transient( $chave );
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $aviso[0] ), esc_html( $aviso[1] ) );
		}
		$tela = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		if ( 0 === strpos( $tela, 'cortesias' ) && ! cortesias_qr_disponivel() ) {
			echo '<div class="notice notice-error"><p><strong>Cortesias:</strong> o servidor não tem a extensão GD nem Imagick. Sem uma delas o QR Code não é gerado (o voucher sai só com o CPF).</p></div>';
		}
	}
);

/* ---------- Volta para a lista de cupons ---------- */

/**
 * URL da lista de cupons com filtros, ordem e página. As ações voltam por aqui e não pelo Referer:
 * com Referrer-Policy strict-origin o navegador manda só a home como Referer.
 */
function cortesias_url_lista( array $args = array() ) {
	$permitidos = array( 'evento_id', 'empresa_id', 'status', 's', 'lote', 'orderby', 'order', 'paged' );
	$q          = array( 'page' => 'cortesias' );
	foreach ( $permitidos as $k ) {
		if ( isset( $args[ $k ] ) && '' !== $args[ $k ] && 0 !== $args[ $k ] && '0' !== $args[ $k ] ) {
			$q[ $k ] = $args[ $k ];
		}
	}
	return add_query_arg( $q, admin_url( 'admin.php' ) );
}

/** Aceita a URL de volta só se ela for da lista de cupons deste admin; senão, a lista sem filtros. */
function cortesias_url_volta( $valor ) {
	$padrao = admin_url( 'admin.php?page=cortesias' );
	$valor  = is_string( $valor ) ? esc_url_raw( wp_unslash( $valor ) ) : '';
	if ( '' === $valor || 0 !== strpos( $valor, $padrao ) ) {
		return $padrao;
	}
	return wp_validate_redirect( $valor, $padrao );
}

/* ---------- Permissão + nonce ---------- */

function cortesias_autorizar( $nonce_action ) {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( $nonce_action );
}

/* ---------- Handlers: eventos ---------- */

add_action(
	'admin_post_cortesias_evento_salvar',
	function () {
		cortesias_autorizar( 'cortesias_evento_salvar' );
		$id    = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$dados = array();
		foreach ( array( 'nome', 'status', 'data_evento', 'hora_inicio', 'data_termino', 'hora_termino', 'local_nome', 'local_endereco' ) as $campo ) {
			$dados[ $campo ] = isset( $_POST[ $campo ] ) && is_string( $_POST[ $campo ] ) ? wp_unslash( $_POST[ $campo ] ) : '';
		}

		// Só mexe no vínculo se o formulário mostrou a lista de produtos.
		$produtos = isset( $_POST['produtos'] ) && is_array( $_POST['produtos'] ) ? array_map( 'intval', $_POST['produtos'] ) : array();
		$com_lista = ! empty( $_POST['com_produtos'] );

		$res   = cortesias_evento_salvar( $id, $dados );
		$volta = admin_url( 'admin.php?page=cortesias-eventos' );
		if ( is_wp_error( $res ) ) {
			// Guarda o que foi digitado para preencher o formulário de novo.
			set_transient( 'cortesias_form_evento_' . get_current_user_id(), array_merge( $dados, array( 'id' => $id ), $com_lista ? array( 'produtos' => $produtos ) : array() ), 5 * MINUTE_IN_SECONDS );
			cortesias_voltar( $id ? add_query_arg( 'editar', $id, $volta ) : $volta, $res->get_error_message(), 'error' );
		}
		if ( $com_lista ) {
			cortesias_evento_definir_produtos( $res, $produtos );
		}
		cortesias_voltar( $volta, $id ? 'Evento atualizado.' : 'Evento criado.' );
	}
);

add_action(
	'admin_post_cortesias_evento_acao',
	function () {
		$id   = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$acao = isset( $_GET['acao'] ) ? sanitize_key( wp_unslash( $_GET['acao'] ) ) : '';
		cortesias_autorizar( 'cortesias_evento_' . $acao . '_' . $id );
		$volta = admin_url( 'admin.php?page=cortesias-eventos' );

		if ( 'encerrar' === $acao ) {
			cortesias_evento_definir_status( $id, 'encerrado' );
			cortesias_voltar( $volta, 'Evento encerrado.' );
		}
		if ( 'reativar' === $acao ) {
			cortesias_evento_definir_status( $id, 'ativo' );
			cortesias_voltar( $volta, 'Evento reativado.' );
		}
		if ( 'excluir' === $acao ) {
			$r = cortesias_evento_excluir( $id );
			cortesias_voltar( $volta, is_wp_error( $r ) ? $r->get_error_message() : 'Evento excluído.', is_wp_error( $r ) ? 'error' : 'success' );
		}
		cortesias_voltar( $volta );
	}
);

add_action(
	'admin_post_cortesias_pedidos_antigos',
	function () {
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		cortesias_autorizar( 'cortesias_pedidos_antigos_' . $id );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}
		$cupons  = 0;
		$pedidos = cortesias_pedidos_sem_cupom( $id );
		foreach ( $pedidos['pedidos'] as $order_id ) {
			$cupons += cortesias_pedido_sincronizar( $order_id, $id );
		}
		cortesias_voltar( admin_url( 'admin.php?page=cortesias-eventos&editar=' . $id ), $cupons . ' cupom(ns) gerado(s) para ' . count( $pedidos['pedidos'] ) . ' pedido(s).' );
	}
);

/* ---------- Handlers: empresas ---------- */

add_action(
	'admin_post_cortesias_empresa_salvar',
	function () {
		cortesias_autorizar( 'cortesias_empresa_salvar' );
		$id  = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$res = cortesias_empresa_salvar(
			$id,
			isset( $_POST['nome'] ) ? wp_unslash( $_POST['nome'] ) : '',
			isset( $_POST['prefixo'] ) ? wp_unslash( $_POST['prefixo'] ) : ''
		);
		if ( is_wp_error( $res ) ) {
			cortesias_voltar( admin_url( 'admin.php?page=cortesias-empresas' . ( $id ? '&editar=' . $id : '' ) ), $res->get_error_message(), 'error' );
		}
		cortesias_voltar( admin_url( 'admin.php?page=cortesias-empresas' ), $id ? 'Empresa atualizada.' : 'Empresa criada.' );
	}
);

add_action(
	'admin_post_cortesias_empresa_acao',
	function () {
		$id   = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$acao = isset( $_GET['acao'] ) ? sanitize_key( wp_unslash( $_GET['acao'] ) ) : '';
		cortesias_autorizar( 'cortesias_empresa_' . $acao . '_' . $id );
		$volta = admin_url( 'admin.php?page=cortesias-empresas' );

		if ( 'excluir' === $acao ) {
			$r = cortesias_empresa_excluir( $id );
			cortesias_voltar( $volta, is_wp_error( $r ) ? $r->get_error_message() : 'Empresa excluída.', is_wp_error( $r ) ? 'error' : 'success' );
		}
		cortesias_voltar( $volta );
	}
);

/* ---------- Handler: gerar lote ---------- */

add_action(
	'admin_post_cortesias_gerar',
	function () {
		cortesias_autorizar( 'cortesias_gerar' );
		$r = cortesias_gerar_cupons(
			isset( $_POST['evento_id'] ) ? (int) $_POST['evento_id'] : 0,
			isset( $_POST['empresa_id'] ) ? (int) $_POST['empresa_id'] : 0,
			isset( $_POST['quantidade'] ) ? (int) $_POST['quantidade'] : 0
		);
		if ( is_wp_error( $r ) ) {
			cortesias_voltar( admin_url( 'admin.php?page=cortesias-gerar' ), $r->get_error_message(), 'error' );
		}
		cortesias_voltar( admin_url( 'admin.php?page=cortesias-gerar&lote=' . $r['lote'] ), count( $r['codigos'] ) . ' cupons gerados.' );
	}
);

/* ---------- Handler: ações de um cupom ---------- */

add_action(
	'admin_post_cortesias_cupom_acao',
	function () {
		$id   = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$acao = isset( $_GET['acao'] ) ? sanitize_key( wp_unslash( $_GET['acao'] ) ) : '';
		cortesias_autorizar( 'cortesias_cupom_' . $acao . '_' . $id );
		$volta = cortesias_url_volta( isset( $_GET['volta'] ) ? $_GET['volta'] : '' ); // phpcs:ignore

		switch ( $acao ) {
			case 'devolver':
				$r = cortesias_cupom_devolver( $id );
				cortesias_voltar( $volta, is_wp_error( $r ) ? $r->get_error_message() : 'Cupom devolvido: a inscrição foi cancelada e o código está disponível de novo.', is_wp_error( $r ) ? 'error' : 'success' );
				break;
			case 'desativar':
				cortesias_voltar( $volta, cortesias_cupons_definir_status( array( $id ), 'desativado' ) ? 'Cupom desativado.' : 'Só cupons de cortesia disponíveis podem ser desativados.', 'success' );
				break;
			case 'reativar':
				cortesias_voltar( $volta, cortesias_cupons_definir_status( array( $id ), 'disponivel' ) ? 'Cupom reativado.' : 'Só cupons de cortesia desativados podem ser reativados.', 'success' );
				break;
			case 'excluir':
				$ok = cortesias_cupons_excluir( array( $id ) );
				cortesias_voltar( $volta, $ok ? 'Cupom excluído.' : 'Cupons utilizados (com inscrição confirmada) e de ingresso pago não podem ser excluídos.', $ok ? 'success' : 'error' );
				break;
			case 'reenviar':
				$i = cortesias_inscricao_confirmada_do_cupom( $id );
				if ( ! $i ) {
					cortesias_voltar( $volta, 'Este cupom não tem inscrição confirmada.', 'error' );
				}
				$ok = cortesias_enviar_voucher( $i );
				cortesias_voltar( $volta, $ok ? 'Voucher reenviado para ' . $i->email . '.' : 'Falha ao enviar o e-mail. Confira o SMTP do site.', $ok ? 'success' : 'error' );
				break;
		}
		cortesias_voltar( $volta );
	}
);

/* ---------- Ações em massa (tela de cupons) ---------- */

function cortesias_processar_acao_em_massa() {
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['cupom'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'bulk-cupons' );

	$acao = isset( $_POST['action'] ) && '-1' !== $_POST['action'] ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ( isset( $_POST['action2'] ) ? sanitize_key( wp_unslash( $_POST['action2'] ) ) : '' );
	$ids  = array_map( 'intval', (array) wp_unslash( $_POST['cupom'] ) );
	$volta = cortesias_url_volta( isset( $_POST['volta'] ) ? $_POST['volta'] : '' ); // phpcs:ignore

	if ( 'desativar' === $acao ) {
		cortesias_voltar( $volta, cortesias_cupons_definir_status( $ids, 'desativado' ) . ' cupom(ns) desativado(s).' );
	} elseif ( 'reativar' === $acao ) {
		cortesias_voltar( $volta, cortesias_cupons_definir_status( $ids, 'disponivel' ) . ' cupom(ns) reativado(s).' );
	} elseif ( 'excluir' === $acao ) {
		cortesias_voltar( $volta, cortesias_cupons_excluir( $ids ) . ' cupom(ns) excluído(s). Cupons utilizados (com inscrição confirmada) não são excluídos: devolva-os antes.' );
	}
	cortesias_voltar( $volta );
}
