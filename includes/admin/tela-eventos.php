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

	// Valores do formulário: os do evento em edição ou, após um erro, o que foi digitado.
	$form  = array(
		'nome'           => '',
		'status'         => 'ativo',
		'data_evento'    => '',
		'hora_inicio'    => '',
		'data_termino'   => '',
		'hora_termino'   => '',
		'local_nome'     => '',
		'local_endereco' => '',
	);
	if ( $editando ) {
		$form = array_merge( $form, array_intersect_key( array_map( 'strval', (array) $editando ), $form ) );
		$form['hora_inicio']  = substr( $form['hora_inicio'], 0, 5 );
		$form['hora_termino'] = substr( $form['hora_termino'], 0, 5 );
	}
	$chave    = 'cortesias_form_evento_' . get_current_user_id();
	$digitado = get_transient( $chave );
	if ( is_array( $digitado ) && (int) $digitado['id'] === ( $editando ? (int) $editando->id : 0 ) ) {
		delete_transient( $chave );
		$form = array_merge( $form, array_intersect_key( $digitado, $form ) );
	} else {
		$digitado = array();
	}

	// Produtos de ingresso (só com WooCommerce e Participantes Ingresso).
	$produtos = array();
	$marcados = array();
	$vinculos = cortesias_vinculos();
	if ( function_exists( 'wc_get_product' ) && function_exists( 'pi_is_ticket' ) ) {
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'private', 'draft' ), 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
		foreach ( $ids as $pid ) {
			if ( pi_is_ticket( $pid ) || isset( $vinculos[ $pid ] ) ) {
				$produtos[ $pid ] = get_the_title( $pid );
			}
		}
		$marcados = isset( $digitado['produtos'] ) ? $digitado['produtos'] : array_keys( $editando ? cortesias_vinculos( $editando->id ) : array() );
	}
	$nomes_eventos = wp_list_pluck( $eventos, 'nome', 'id' );
	?>
	<div class="wrap">
		<h1>Eventos</h1>

		<div class="cortesias-colunas">
			<div class="cortesias-col-lista">
				<table class="widefat striped">
					<thead><tr>
						<th>Evento</th><th>Período</th><th>Local</th><th>Status</th><th>Cupons</th><th>Disp.</th><th>Usados</th><th>Desat.</th><th>Ações</th>
					</tr></thead>
					<tbody>
					<?php if ( ! $eventos ) : ?>
						<tr><td colspan="9">Nenhum evento cadastrado.</td></tr>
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
							<td>
								<?php echo esc_html( cortesias_evento_quando( $e ) ); ?>
								<?php $faltam = cortesias_evento_faltando( $e ); ?>
								<?php if ( $faltam ) : ?>
									<div class="cortesias-alerta">Falta <?php echo esc_html( 1 === count( $faltam ) ? $faltam[0] : implode( ', ', array_slice( $faltam, 0, -1 ) ) . ' e ' . end( $faltam ) ); ?>: sem isso o botão de agenda não aparece no voucher.</div>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( cortesias_evento_local( $e ) ); ?></td>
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
						<input type="text" id="cortesias-ev-nome" name="nome" class="regular-text" required maxlength="190" placeholder="Security Leaders Nacional" value="<?php echo esc_attr( $form['nome'] ); ?>"></p>
					<p><label for="cortesias-ev-data"><strong>Data de início</strong></label><br>
						<input type="date" id="cortesias-ev-data" name="data_evento" value="<?php echo esc_attr( $form['data_evento'] ); ?>"></p>
					<p><label for="cortesias-ev-hora"><strong>Hora de início</strong></label><br>
						<input type="time" id="cortesias-ev-hora" name="hora_inicio" value="<?php echo esc_attr( $form['hora_inicio'] ); ?>"></p>
					<p><label for="cortesias-ev-data-fim"><strong>Data de término</strong></label><br>
						<input type="date" id="cortesias-ev-data-fim" name="data_termino" value="<?php echo esc_attr( $form['data_termino'] ); ?>"><br>
						<span class="description">Vazia = mesmo dia do início.</span></p>
					<p><label for="cortesias-ev-hora-fim"><strong>Hora de término</strong></label><br>
						<input type="time" id="cortesias-ev-hora-fim" name="hora_termino" value="<?php echo esc_attr( $form['hora_termino'] ); ?>"></p>
					<p><label for="cortesias-ev-local"><strong>Nome do local</strong></label><br>
						<input type="text" id="cortesias-ev-local" name="local_nome" class="regular-text" maxlength="190" value="<?php echo esc_attr( $form['local_nome'] ); ?>"></p>
					<p><label for="cortesias-ev-endereco"><strong>Endereço do local</strong></label><br>
						<input type="text" id="cortesias-ev-endereco" name="local_endereco" class="regular-text" maxlength="255" value="<?php echo esc_attr( $form['local_endereco'] ); ?>"></p>
					<p><label for="cortesias-ev-status"><strong>Status</strong></label><br>
						<select id="cortesias-ev-status" name="status">
							<option value="ativo" <?php selected( $form['status'], 'ativo' ); ?>>Ativo</option>
							<option value="encerrado" <?php selected( $form['status'], 'encerrado' ); ?>>Encerrado</option>
						</select></p>
					<?php if ( $produtos ) : ?>
						<fieldset><legend><strong>Produtos de ingresso que dão acesso</strong></legend>
							<input type="hidden" name="com_produtos" value="1">
							<div class="cortesias-produtos">
							<?php foreach ( $produtos as $pid => $titulo ) : ?>
								<?php $outro = isset( $vinculos[ $pid ] ) && ( ! $editando || (int) $vinculos[ $pid ]->evento_id !== (int) $editando->id ) ? (int) $vinculos[ $pid ]->evento_id : 0; ?>
								<label><input type="checkbox" name="produtos[]" value="<?php echo (int) $pid; ?>" <?php checked( in_array( $pid, $marcados, true ) ); ?> <?php disabled( (bool) $outro ); ?>>
									<?php echo esc_html( $titulo ); ?>
									<?php if ( $outro ) : ?><em>(já vinculado a <?php echo esc_html( isset( $nomes_eventos[ $outro ] ) ? $nomes_eventos[ $outro ] : '#' . $outro ); ?>)</em><?php endif; ?>
								</label><br>
							<?php endforeach; ?>
							</div>
						</fieldset>
						<p class="description">Só pedidos pagos depois do vínculo geram cupons sozinhos.</p>
					<?php elseif ( function_exists( 'wc_get_product' ) ) : ?>
						<p class="description">Para vender ingressos, ative o plugin Participantes Ingresso e tenha ao menos um produto de ingresso.</p>
					<?php endif; ?>
					<p class="description">Os horários valem no fuso do site (Configurações → Geral). O botão de agenda do voucher precisa de data, hora de início e hora de término.</p>
					<?php submit_button( $editando ? 'Salvar evento' : 'Criar evento', 'primary', 'submit', false ); ?>
					<?php if ( $editando ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos' ) ); ?>">Cancelar</a>
					<?php endif; ?>
				</form>

				<?php if ( $editando && function_exists( 'wc_get_order' ) && cortesias_vinculos( $editando->id ) ) : ?>
					<hr>
					<h3>Pedidos antigos</h3>
					<?php if ( empty( $_GET['antigos'] ) ) : // phpcs:ignore ?>
						<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cortesias-eventos&editar=' . (int) $editando->id . '&antigos=1' ) ); ?>">Verificar pedidos pagos sem cupom</a></p>
					<?php else : ?>
						<?php $antigos = cortesias_pedidos_sem_cupom( $editando->id ); ?>
						<?php if ( ! $antigos['pedidos'] ) : ?>
							<p>Nenhum pedido pago sem cupom.</p>
						<?php else : ?>
							<?php $resumo = sprintf( 'Gerar %d cupom(ns) para %d pedido(s) pago(s) e enviar %d voucher(s) por e-mail agora?', $antigos['cupons'], count( $antigos['pedidos'] ), $antigos['vouchers'] ); ?>
							<p><strong><?php echo (int) count( $antigos['pedidos'] ); ?></strong> pedido(s) pago(s) sem cupom: <strong><?php echo (int) $antigos['cupons']; ?></strong> cupom(ns), dos quais <strong><?php echo (int) $antigos['vouchers']; ?></strong> já têm participante preenchido e receberão o voucher.</p>
							<form method="post" action="<?php echo esc_url( $base ); ?>" onsubmit="return confirm('<?php echo esc_js( $resumo ); ?>')">
								<?php wp_nonce_field( 'cortesias_pedidos_antigos_' . (int) $editando->id ); ?>
								<input type="hidden" name="action" value="cortesias_pedidos_antigos">
								<input type="hidden" name="id" value="<?php echo (int) $editando->id; ?>">
								<?php submit_button( 'Gerar cupons dos pedidos antigos', 'secondary', 'submit', false ); ?>
							</form>
						<?php endif; ?>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
