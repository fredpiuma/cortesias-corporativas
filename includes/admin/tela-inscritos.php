<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_inscritos() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	require_once CORTESIAS_DIR . 'includes/admin/class-inscritos-table.php';

	$filtros = cortesias_inscritos_filtros( $_GET ); // phpcs:ignore
	$tabela  = new Cortesias_Inscritos_Table( $filtros );
	$tabela->prepare_items();

	$args = array_filter(
		array(
			'evento_id' => $filtros['evento_id'],
			'tipo'      => $filtros['tipo'],
			'situacao'  => $filtros['situacao'],
			'empresa'   => $filtros['empresa'],
			's'         => $filtros['busca'],
		)
	);
	// add_query_arg não codifica os valores ("&" e "+" quebrariam o filtro da exportação).
	$args_exp = array_map( 'rawurlencode', $args );
	$ocultos  = cortesias_inscritos_pagos_ocultos( $filtros['evento_id'] );
	$antigos  = $filtros['evento_id'] ? cortesias_pedidos_sem_cupom( $filtros['evento_id'] ) : array( 'pedidos' => array() );
	?>
	<div class="wrap">
		<h1>Inscritos</h1>

		<?php if ( $antigos['pedidos'] ) : ?>
			<div class="notice notice-warning inline"><p>
				<strong><?php echo (int) count( $antigos['pedidos'] ); ?></strong> pedido(s) pago(s) deste evento ainda sem cupom (<?php echo (int) $antigos['cupons']; ?> vaga(s)). Eles não aparecem nesta lista nem na exportação.
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos&antigos=1&editar=' . $filtros['evento_id'] ) ); ?>">Conferir no evento</a>
			</p></div>
		<?php endif; ?>
		<?php if ( $ocultos ) : ?>
			<div class="notice notice-warning inline"><p>O WooCommerce está desativado: <strong><?php echo (int) $ocultos; ?></strong> vaga(s) de ingresso pago não aparecem nesta lista nem na exportação.</p></div>
		<?php endif; ?>

		<form method="get" class="cortesias-filtros">
			<input type="hidden" name="page" value="cortesias-inscritos">
			<select name="evento_id">
				<option value="">Todos os eventos</option>
				<?php foreach ( cortesias_eventos() as $e ) : ?>
					<option value="<?php echo (int) $e->id; ?>" <?php selected( $filtros['evento_id'], (int) $e->id ); ?>><?php echo esc_html( $e->nome ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="tipo">
				<option value="">Cortesias e pagantes</option>
				<?php foreach ( array( 'cortesia', 'pagante' ) as $t ) : ?>
					<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $filtros['tipo'], $t ); ?>><?php echo esc_html( cortesias_inscrito_tipo_rotulo( $t ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="situacao">
				<option value="">Todas as situações</option>
				<?php foreach ( array( 'confirmado', 'pendente' ) as $s ) : ?>
					<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $filtros['situacao'], $s ); ?>><?php echo esc_html( cortesias_inscrito_situacao_rotulo( $s ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="empresa" list="cortesias-empresas" value="<?php echo esc_attr( $filtros['empresa'] ); ?>" placeholder="Empresa">
			<datalist id="cortesias-empresas">
				<?php foreach ( cortesias_inscritos_empresas() as $nome ) : ?>
					<option value="<?php echo esc_attr( $nome ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
			<input type="search" name="s" class="regular-text" value="<?php echo esc_attr( $filtros['busca'] ); ?>" placeholder="Nome, CPF, e-mail, cupom ou pedido">
			<button class="button">Filtrar</button>
			<?php if ( $args ) : ?>
				<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-inscritos' ) ); ?>">Limpar</a>
			<?php endif; ?>
		</form>

		<p class="cortesias-exportar">
			<a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_inscritos', $args_exp + array( 'formato' => 'csv' ) ) ); ?>">Exportar (CSV)</a>
			<?php if ( class_exists( 'ZipArchive' ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_inscritos', $args_exp + array( 'formato' => 'xlsx' ) ) ); ?>">Exportar (Excel)</a>
			<?php endif; ?>
			<span class="description">
				<?php echo (int) $tabela->totais['confirmado']; ?> confirmada(s) e <?php echo (int) $tabela->totais['pendente']; ?> pendente(s). A exportação leva todas as páginas do filtro.
			</span>
		</p>

		<form method="get">
			<input type="hidden" name="page" value="cortesias-inscritos">
			<?php foreach ( $args as $chave => $valor ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $chave ); ?>" value="<?php echo esc_attr( $valor ); ?>">
			<?php endforeach; ?>
			<div class="cortesias-rolagem">
				<?php $tabela->display(); ?>
			</div>
		</form>
	</div>
	<?php
}
