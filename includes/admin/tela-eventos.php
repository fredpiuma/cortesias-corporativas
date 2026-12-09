<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tela_eventos() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	$editar_id = isset( $_GET['editar'] ) ? (int) $_GET['editar'] : 0; // phpcs:ignore
	$editando  = $editar_id ? cortesias_evento( $editar_id ) : null;
	$eventos   = cortesias_eventos_com_contagens();
	$base      = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1>Eventos</h1>

		<div class="cortesias-colunas">
			<div class="cortesias-col-lista">
				<table class="widefat striped">
					<thead><tr>
						<th>Evento</th><th>Data</th><th>Status</th><th>Cupons</th><th>Disp.</th><th>Usados</th><th>Desat.</th><th>Ações</th>
					</tr></thead>
					<tbody>
					<?php if ( ! $eventos ) : ?>
						<tr><td colspan="8">Nenhum evento cadastrado.</td></tr>
					<?php endif; ?>
					<?php foreach ( $eventos as $e ) : ?>
						<?php
						$id = (int) $e->id;
						$link = function ( $acao, $rotulo, $confirma = '' ) use ( $id, $base ) {
							$url = wp_nonce_url( add_query_arg( array( 'action' => 'cortesias_evento_acao', 'acao' => $acao, 'id' => $id ), $base ), 'cortesias_evento_' . $acao . '_' . $id );
							return '<a href="' . esc_url( $url ) . '"' . ( $confirma ? ' onclick="return confirm(\'' . esc_js( $confirma ) . '\')"' : '' ) . '>' . esc_html( $rotulo ) . '</a>';
						};
						?>
						<tr>
							<td><strong><?php echo esc_html( $e->nome ); ?></strong></td>
							<td><?php echo esc_html( cortesias_data_br( $e->data_evento, false ) ); ?></td>
							<td><?php echo esc_html( cortesias_status_rotulo( $e->status ) ); ?></td>
							<td><?php echo (int) $e->total; ?></td>
							<td><?php echo (int) $e->disponiveis; ?></td>
							<td><?php echo (int) $e->utilizados; ?></td>
							<td><?php echo (int) $e->desativados; ?></td>
							<td class="cortesias-acoes">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos&editar=' . $id ) ); ?>">Editar</a> |
								<?php echo 'ativo' === $e->status ? $link( 'encerrar', 'Encerrar', 'Encerrar este evento? Novas inscrições serão recusadas.' ) : $link( 'reativar', 'Reativar' ); // phpcs:ignore ?> |
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias&evento_id=' . $id ) ); ?>">Cupons</a> |
								<a href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_totem', array( 'evento_id' => $id, 'formato' => 'csv' ) ) ); ?>">Totem CSV</a>
								<?php if ( class_exists( 'ZipArchive' ) ) : ?>
									| <a href="<?php echo esc_url( cortesias_url_exportar( 'cortesias_exportar_totem', array( 'evento_id' => $id, 'formato' => 'xlsx' ) ) ); ?>">Totem XLSX</a>
								<?php endif; ?>
								<?php if ( ! (int) $e->total ) : ?>
									| <?php echo $link( 'excluir', 'Excluir', 'Excluir este evento?' ); // phpcs:ignore ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="cortesias-col-form">
				<h2><?php echo $editando ? 'Editar evento' : 'Novo evento'; ?></h2>
				<form method="post" action="<?php echo esc_url( $base ); ?>">
					<?php wp_nonce_field( 'cortesias_evento_salvar' ); ?>
					<input type="hidden" name="action" value="cortesias_evento_salvar">
					<input type="hidden" name="id" value="<?php echo (int) ( $editando ? $editando->id : 0 ); ?>">
					<p><label for="cortesias-ev-nome"><strong>Nome do evento</strong></label><br>
						<input type="text" class="regular-text" id="cortesias-ev-nome" name="nome" required maxlength="190" value="<?php echo esc_attr( $editando ? $editando->nome : '' ); ?>" placeholder="Security Leaders Nacional"></p>
					<p><label for="cortesias-ev-data"><strong>Data</strong></label><br>
						<input type="date" id="cortesias-ev-data" name="data_evento" value="<?php echo esc_attr( $editando ? $editando->data_evento : '' ); ?>"></p>
					<p><label for="cortesias-ev-status"><strong>Status</strong></label><br>
						<select id="cortesias-ev-status" name="status">
							<option value="ativo" <?php selected( $editando ? $editando->status : 'ativo', 'ativo' ); ?>>Ativo</option>
							<option value="encerrado" <?php selected( $editando ? $editando->status : '', 'encerrado' ); ?>>Encerrado</option>
						</select></p>
					<?php submit_button( $editando ? 'Salvar evento' : 'Criar evento', 'primary', 'submit', false ); ?>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos' ) ); ?>">Cancelar</a>
					<?php endif; ?>
				</form>
			</div>
		</div>
	</div>
	<?php
}
