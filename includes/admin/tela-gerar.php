<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_gerar() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	$eventos  = cortesias_eventos( true );
	$empresas = cortesias_empresas();
	$sel_emp  = isset( $_GET['empresa_id'] ) ? (int) $_GET['empresa_id'] : 0; // phpcs:ignore
	$lote    = isset( $_GET['lote'] ) ? preg_replace( '/\D/', '', wp_unslash( $_GET['lote'] ) ) : ''; // phpcs:ignore
	?>
	<div class="wrap">
		<h1>Gerar cupons em lote</h1>

		<?php if ( ! $eventos ) : ?>
			<p>Cadastre um evento ativo primeiro: <a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos' ) ); ?>">Eventos</a>.</p>
		<?php elseif ( ! $empresas ) : ?>
			<p>Cadastre uma empresa primeiro: <a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-empresas' ) ); ?>">Empresas</a>.</p>
		<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'cortesias_gerar' ); ?>
			<input type="hidden" name="action" value="cortesias_gerar">
			<table class="form-table" role="presentation">
				<tr><th><label for="cortesias-g-evento">Evento</label></th><td>
					<select id="cortesias-g-evento" name="evento_id" required>
						<?php foreach ( $eventos as $e ) : ?>
							<option value="<?php echo (int) $e->id; ?>"><?php echo esc_html( $e->nome ); ?></option>
						<?php endforeach; ?>
					</select></td></tr>
				<tr><th><label for="cortesias-g-empresa">Empresa</label></th><td>
					<select id="cortesias-g-empresa" name="empresa_id" required>
						<?php foreach ( $empresas as $m ) : ?>
							<option value="<?php echo (int) $m->id; ?>" <?php selected( $sel_emp, (int) $m->id ); ?>><?php echo esc_html( $m->nome . ' (' . $m->prefixo . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Os cupons saem com o prefixo da empresa + 6 caracteres (sem 0, O, 1 e I), ex.: <code>BRAD2KLU9X</code>. <a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-empresas' ) ); ?>">Gerenciar empresas</a></p></td></tr>
				<tr><th><label for="cortesias-g-qtd">Quantidade</label></th><td>
					<input type="number" id="cortesias-g-qtd" name="quantidade" required min="1" max="1000" value="50"></td></tr>
			</table>
			<?php submit_button( 'Gerar cupons' ); ?>
		</form>
		<?php endif; ?>

		<?php
		if ( $lote ) :
			$cupons = cortesias_cupons_listar( array( 'lote' => $lote ) );
			if ( $cupons ) :
				$codigos = wp_list_pluck( $cupons, 'codigo' );
				?>
				<hr>
				<h2>Lote gerado: <?php echo count( $codigos ); ?> cupons de <?php echo esc_html( $cupons[0]->empresa_nome ); ?> (<?php echo esc_html( $cupons[0]->evento_nome ); ?>)</h2>
				<p><a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_cupons', array( 'lote' => $lote ) ) ); ?>">Baixar CSV deste lote</a></p>
				<textarea readonly rows="10" class="large-text code" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $codigos ) ); ?></textarea>
				<?php
			endif;
		endif;
		?>
	</div>
	<?php
}
