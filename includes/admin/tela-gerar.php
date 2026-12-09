<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_gerar() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	$eventos = cortesias_eventos( true );
	$lote    = isset( $_GET['lote'] ) ? preg_replace( '/\D/', '', wp_unslash( $_GET['lote'] ) ) : ''; // phpcs:ignore
	?>
	<div class="wrap">
		<h1>Gerar cupons em lote</h1>

		<?php if ( ! $eventos ) : ?>
			<p>Cadastre um evento ativo primeiro: <a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos' ) ); ?>">Eventos</a>.</p>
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
				<tr><th><label for="cortesias-g-nick">Prefixo da empresa</label></th><td>
					<input type="text" id="cortesias-g-nick" name="nick" required minlength="2" maxlength="10" pattern="[A-Za-z0-9]{2,10}" style="text-transform:uppercase" placeholder="BRAD">
					<p class="description">De 2 a 10 letras ou números. Os cupons saem como <code>BRAD</code> + 6 caracteres (sem 0, O, 1 e I), ex.: <code>BRAD2KLU9X</code>.</p></td></tr>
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
				<h2>Lote gerado: <?php echo count( $codigos ); ?> cupons de <?php echo esc_html( $cupons[0]->empresa_nick ); ?> (<?php echo esc_html( $cupons[0]->evento_nome ); ?>)</h2>
				<p><a class="button button-primary" href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_cupons', array( 'lote' => $lote ) ) ); ?>">Baixar CSV deste lote</a></p>
				<textarea readonly rows="10" class="large-text code" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $codigos ) ); ?></textarea>
				<?php
			endif;
		endif;
		?>
	</div>
	<?php
}
