<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_empresas() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	$editar_id = isset( $_GET['editar'] ) ? (int) $_GET['editar'] : 0; // phpcs:ignore
	$editando  = $editar_id ? cortesias_empresa( $editar_id ) : null;
	$empresas  = cortesias_empresas_com_contagens();
	$base      = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1>Empresas</h1>

		<div class="cortesias-colunas">
			<div class="cortesias-col-lista">
				<table class="widefat striped">
					<thead><tr>
						<th>Empresa</th><th>Prefixo</th><th>Cupons</th><th>Disp.</th><th>Usados</th><th>Desat.</th><th>Ações</th>
					</tr></thead>
					<tbody>
					<?php if ( ! $empresas ) : ?>
						<tr><td colspan="7">Nenhuma empresa cadastrada.</td></tr>
					<?php endif; ?>
					<?php foreach ( $empresas as $m ) : ?>
						<?php $id = (int) $m->id; ?>
						<tr>
							<td><strong><?php echo esc_html( $m->nome ); ?></strong></td>
							<td><code><?php echo esc_html( $m->prefixo ); ?></code></td>
							<td><?php echo (int) $m->total; ?></td>
							<td><?php echo (int) $m->disponiveis; ?></td>
							<td><?php echo (int) $m->utilizados; ?></td>
							<td><?php echo (int) $m->desativados; ?></td>
							<td class="cortesias-acoes">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-empresas&editar=' . $id ) ); ?>">Editar</a> |
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias&empresa_id=' . $id ) ); ?>">Cupons</a> |
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-gerar&empresa_id=' . $id ) ); ?>">Gerar cupons</a>
								<?php if ( ! (int) $m->total ) : ?>
									| <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'cortesias_empresa_acao', 'acao' => 'excluir', 'id' => $id ), $base ), 'cortesias_empresa_excluir_' . $id ) ); ?>" onclick="return confirm('Excluir esta empresa?')">Excluir</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="cortesias-col-form">
				<h2><?php echo $editando ? 'Editar empresa' : 'Nova empresa'; ?></h2>
				<form method="post" action="<?php echo esc_url( $base ); ?>">
					<?php wp_nonce_field( 'cortesias_empresa_salvar' ); ?>
					<input type="hidden" name="action" value="cortesias_empresa_salvar">
					<input type="hidden" name="id" value="<?php echo (int) ( $editando ? $editando->id : 0 ); ?>">
					<p><label for="cortesias-em-nome"><strong>Nome</strong></label><br>
						<input type="text" class="regular-text" id="cortesias-em-nome" name="nome" required maxlength="190" value="<?php echo esc_attr( $editando ? $editando->nome : '' ); ?>" placeholder="Banco Bradesco"></p>
					<p><label for="cortesias-em-prefixo"><strong>Prefixo dos cupons</strong></label><br>
						<input type="text" id="cortesias-em-prefixo" name="prefixo" required minlength="2" maxlength="10" pattern="[A-Za-z0-9]{2,10}" style="text-transform:uppercase" value="<?php echo esc_attr( $editando ? $editando->prefixo : '' ); ?>" placeholder="BRAD">
						<span class="description" style="display:block">De 2 a 10 letras ou números. Os cupons saem como <code>BRAD</code> + 6 caracteres.<?php echo $editando ? ' Mudar o prefixo vale só para os próximos lotes: os cupons já gerados mantêm o código e continuam ligados a esta empresa.' : ''; ?></span></p>
					<?php submit_button( $editando ? 'Salvar empresa' : 'Criar empresa', 'primary', 'submit', false ); ?>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-empresas' ) ); ?>">Cancelar</a>
					<?php endif; ?>
				</form>
			</div>
		</div>
	</div>
	<?php
}
