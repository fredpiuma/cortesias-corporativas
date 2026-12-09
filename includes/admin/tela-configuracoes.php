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
		'formato_cpf' => isset( $in['formato_cpf'] ) && 'formatado' === $in['formato_cpf'] ? 'formatado' : 'numeros',
		'assunto'     => isset( $in['assunto'] ) && '' !== trim( $in['assunto'] ) ? sanitize_text_field( $in['assunto'] ) : $p['assunto'],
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
				<tr><th>Formato do CPF no QR Code e na exportação</th><td>
					<label><input type="radio" name="cortesias_opcoes[formato_cpf]" value="numeros" <?php checked( $o['formato_cpf'], 'numeros' ); ?>> Só números (12345678900)</label><br>
					<label><input type="radio" name="cortesias_opcoes[formato_cpf]" value="formatado" <?php checked( $o['formato_cpf'], 'formatado' ); ?>> Formatado (123.456.789-00)</label>
					<p class="description">O mesmo formato vale para o QR do voucher e para a coluna CPF da planilha do totem. Se mudar depois de enviar vouchers, os QR Codes já enviados continuam no formato antigo.</p></td></tr>
				<tr><th><label for="cortesias-assunto">Assunto do e-mail</label></th><td>
					<input type="text" class="large-text" id="cortesias-assunto" name="cortesias_opcoes[assunto]" value="<?php echo esc_attr( $o['assunto'] ); ?>">
					<p class="description">Use <code>{evento}</code> para o nome do evento.</p></td></tr>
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
