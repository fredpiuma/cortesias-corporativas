<?php
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function () {
		register_setting(
			'cortesias_opcoes_grupo',
			'cortesias_opcoes',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'cortesias_sanear_opcoes',
				'default'           => cortesias_opcoes_padrao(),
			)
		);
	}
);

// Quem tem a capability do plugin pode salvar as opções (padrão do WP exige manage_options).
add_filter(
	'option_page_capability_cortesias_opcoes_grupo',
	function () {
		return CORTESIAS_CAP;
	}
);

function cortesias_sanear_opcoes( $in ) {
	$in = is_array( $in ) ? $in : array();
	$p  = cortesias_opcoes_padrao();
	return array(
		'conteudo_qr'  => isset( $in['conteudo_qr'] ) && isset( cortesias_conteudos_qr()[ $in['conteudo_qr'] ] ) ? $in['conteudo_qr'] : $p['conteudo_qr'],
		'separador_qr' => isset( $in['separador_qr'] ) && '' !== trim( $in['separador_qr'] ) ? mb_substr( preg_replace( '/[\r\n\s]/', '', wp_unslash( $in['separador_qr'] ) ), 0, 3 ) : $p['separador_qr'],
		'assunto'     => isset( $in['assunto'] ) && '' !== trim( $in['assunto'] ) ? sanitize_text_field( $in['assunto'] ) : $p['assunto'],
		'assunto_ingresso' => isset( $in['assunto_ingresso'] ) && '' !== trim( $in['assunto_ingresso'] ) ? sanitize_text_field( $in['assunto_ingresso'] ) : $p['assunto_ingresso'],
		'logo_url'    => isset( $in['logo_url'] ) ? esc_url_raw( $in['logo_url'] ) : '',
		'instrucoes'  => isset( $in['instrucoes'] ) ? sanitize_textarea_field( $in['instrucoes'] ) : $p['instrucoes'],
	);
}

function cortesias_tela_configuracoes() {
	if ( ! current_user_can( CORTESIAS_CAP ) ) {
		return;
	}
	$o = cortesias_opcoes();
	?>
	<div class="wrap">
		<h1>Configurações</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'cortesias_opcoes_grupo' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>Conteúdo do QR Code</th><td>
					<?php foreach ( cortesias_conteudos_qr() as $valor => $rotulo ) : ?>
						<label><input type="radio" name="cortesias_opcoes[conteudo_qr]" value="<?php echo esc_attr( $valor ); ?>" <?php checked( $o['conteudo_qr'], $valor ); ?>> <?php echo esc_html( $rotulo ); ?></label><br>
					<?php endforeach; ?>
					<p class="description">A coluna CPF da planilha do totem segue a máscara escolhida (nas opções só com o cupom, sai sem máscara) e a coluna Código do Cupom sempre acompanha. Se mudar depois de enviar vouchers, os QR Codes já enviados continuam com o conteúdo antigo.</p></td></tr>
				<tr><th><label for="cortesias-sep">Separador cupom + CPF</label></th><td>
					<input type="text" id="cortesias-sep" name="cortesias_opcoes[separador_qr]" value="<?php echo esc_attr( $o['separador_qr'] ); ?>" size="3" maxlength="3">
					<p class="description">Usado só nas opções "cupom + CPF". Ex.: <code>BRAD2KLU9X|12345678900</code>.</p></td></tr>
				<tr><th><label for="cortesias-assunto">Assunto do e-mail</label></th><td>
					<input type="text" class="large-text" id="cortesias-assunto" name="cortesias_opcoes[assunto]" value="<?php echo esc_attr( $o['assunto'] ); ?>">
					<p class="description">Use <code>{evento}</code> para o nome do evento.</p></td></tr>
				<tr><th><label for="cortesias-assunto-ingresso">Assunto do e-mail de ingresso pago</label></th><td>
					<input type="text" class="large-text" id="cortesias-assunto-ingresso" name="cortesias_opcoes[assunto_ingresso]" value="<?php echo esc_attr( $o['assunto_ingresso'] ); ?>">
					<p class="description">Voucher dos pedidos do WooCommerce. Use <code>{evento}</code> para o nome do evento.</p></td></tr>
				<tr><th><label for="cortesias-logo">URL do logo do e-mail</label></th><td>
					<input type="url" class="large-text" id="cortesias-logo" name="cortesias_opcoes[logo_url]" value="<?php echo esc_attr( $o['logo_url'] ); ?>" placeholder="https://...">
					<p class="description">Opcional. Use uma imagem PNG/JPG pública (preferência por logo claro, o cabeçalho é azul-escuro).</p></td></tr>
				<tr><th><label for="cortesias-instr">Instruções do voucher</label></th><td>
					<textarea class="large-text" rows="4" id="cortesias-instr" name="cortesias_opcoes[instrucoes]"><?php echo esc_textarea( $o['instrucoes'] ); ?></textarea></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr>
		<h2>Como usar</h2>
		<p>Insira o shortcode <code>[sl_validador_cupom]</code> numa página do Elementor (widget Shortcode). Atributos opcionais:
			<code>evento="ID"</code> aceita só cupons desse evento; <code>politica="https://.../privacidade"</code> mostra o aceite LGPD obrigatório.
			Um link como <code>/pagina/?cupom=BRAD2KLU9X</code> já preenche o cupom.</p>
	</div>
	<?php
}
