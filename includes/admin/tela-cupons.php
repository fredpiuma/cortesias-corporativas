<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_cupons() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	require_once CORTESIAS_DIR . 'includes/admin/class-cupons-table.php';

	$filtros = cortesias_filtros_da_requisicao( $_GET ); // phpcs:ignore
	$tabela  = new Cortesias_Cupons_Table( $filtros );
	$tabela->prepare_items();

	$eventos  = cortesias_eventos();
	$empresas = cortesias_empresas();
	$args_exp = array_filter( array( 'evento_id' => $filtros['evento_id'], 'empresa_id' => $filtros['empresa_id'], 'status' => $filtros['status'], 's' => $filtros['busca'] ) );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline">Cupons</h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-gerar' ) ); ?>" class="page-title-action">Gerar cupons</a>
		<hr class="wp-header-end">

		<form method="get" class="cortesias-filtros">
			<input type="hidden" name="page" value="cortesias">
			<select name="evento_id">
				<option value="">Todos os eventos</option>
				<?php foreach ( $eventos as $e ) : ?>
					<option value="<?php echo (int) $e->id; ?>" <?php selected( $filtros['evento_id'], (int) $e->id ); ?>><?php echo esc_html( $e->nome ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="empresa_id">
				<option value="">Todas as empresas</option>
				<?php foreach ( $empresas as $m ) : ?>
					<option value="<?php echo (int) $m->id; ?>" <?php selected( $filtros['empresa_id'], (int) $m->id ); ?>><?php echo esc_html( $m->nome ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="status">
				<option value="">Todos os status</option>
				<?php foreach ( array( 'disponivel', 'utilizado', 'desativado' ) as $s ) : ?>
					<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $filtros['status'], $s ); ?>><?php echo esc_html( cortesias_status_rotulo( $s ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $filtros['busca'] ); ?>" placeholder="Código, nome, CPF ou e-mail">
			<button class="button">Filtrar</button>
			<?php if ( $args_exp ) : ?>
				<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias' ) ); ?>">Limpar</a>
			<?php endif; ?>
		</form>

		<p class="cortesias-exportar">
			<a class="button" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_cupons', $args_exp ) ); ?>">Exportar cupons (CSV)</a>
			<?php if ( $filtros['evento_id'] ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_totem', array( 'evento_id' => $filtros['evento_id'], 'formato' => 'csv' ) ) ); ?>">Inscritos p/ totem (CSV)</a>
				<?php if ( class_exists( 'ZipArchive' ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_totem', array( 'evento_id' => $filtros['evento_id'], 'formato' => 'xlsx' ) ) ); ?>">Inscritos p/ totem (Excel)</a>
				<?php endif; ?>
			<?php else : ?>
				<span class="description">Escolha um evento no filtro para exportar os inscritos para o totem.</span>
			<?php endif; ?>
		</p>

		<form method="post" action="">
			<input type="hidden" name="volta" value="<?php echo esc_attr( cortesias_url_lista( array( 'evento_id' => $filtros['evento_id'], 'empresa_id' => $filtros['empresa_id'], 'status' => $filtros['status'], 's' => $filtros['busca'], 'lote' => $filtros['lote'], 'orderby' => isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '', 'order' => isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : '', 'paged' => $tabela->get_pagenum() > 1 ? $tabela->get_pagenum() : '' ) ) ); // phpcs:ignore ?>">
			<?php $tabela->display(); ?>
		</form>
	</div>
	<?php
}
