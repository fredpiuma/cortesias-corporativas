<?php
/** Formulário de inscrição. Variáveis: $evento_id, $politica, $cupom, $sig, $url, $url_cupom. */
defined( 'ABSPATH' ) || exit;
?>
<div class="cortesias-wrap">
	<form class="cortesias-form" method="post" novalidate data-url="<?php echo esc_url( $url ); ?>" data-url-cupom="<?php echo esc_url( $url_cupom ); ?>" data-evento="<?php echo (int) $evento_id; ?>" data-sig="<?php echo esc_attr( $sig ); ?>" data-lgpd="<?php echo $politica ? '1' : '0'; ?>">
		<div class="cortesias-campo" data-campo="cupom">
			<label for="cortesias-cupom">Cupom de gratuidade</label>
			<input type="text" id="cortesias-cupom" name="cupom" value="<?php echo esc_attr( $cupom ); ?>" autocomplete="off" autocapitalize="characters" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="nome">
			<label for="cortesias-nome">Nome completo</label>
			<input type="text" id="cortesias-nome" name="nome" autocomplete="name" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="cpf">
			<label for="cortesias-cpf">CPF</label>
			<input type="text" id="cortesias-cpf" name="cpf" inputmode="numeric" placeholder="000.000.000-00" maxlength="14" autocomplete="off" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="email">
			<label for="cortesias-email">E-mail corporativo</label>
			<input type="email" id="cortesias-email" name="email" autocomplete="email" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="cargo">
			<label for="cortesias-cargo">Cargo</label>
			<input type="text" id="cortesias-cargo" name="cargo" autocomplete="organization-title" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="empresa">
			<label for="cortesias-empresa">Empresa</label>
			<input type="text" id="cortesias-empresa" name="empresa" placeholder="Preenchida ao informar o cupom" readonly tabindex="-1">
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<div class="cortesias-campo" data-campo="telefone">
			<label for="cortesias-telefone">Telefone / WhatsApp</label>
			<input type="tel" id="cortesias-telefone" name="telefone" inputmode="numeric" placeholder="(00) 00000-0000" maxlength="15" autocomplete="tel" required>
			<span class="cortesias-erro" role="alert"></span>
		</div>

		<?php if ( $politica ) : ?>
		<div class="cortesias-campo cortesias-lgpd" data-campo="lgpd">
			<label><input type="checkbox" name="lgpd" value="1"> Li e aceito a <a href="<?php echo esc_url( $politica ); ?>" target="_blank" rel="noopener">política de privacidade</a>.</label>
			<span class="cortesias-erro" role="alert"></span>
		</div>
		<?php endif; ?>

		<div class="cortesias-hp" aria-hidden="true"><label>Não preencha <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

		<div class="cortesias-geral cortesias-erro" role="alert"></div>
		<button type="submit" class="cortesias-botao">Validar cupom e confirmar inscrição</button>
	</form>

	<div class="cortesias-sucesso" hidden>
		<div class="cortesias-sucesso-icone" aria-hidden="true">&#10003;</div>
		<h3>Inscrição confirmada!</h3>
		<p class="cortesias-sucesso-texto"></p>
		<p><a class="cortesias-botao cortesias-voucher-link" href="#" target="_blank" rel="noopener">Abrir voucher</a></p>
	</div>
</div>
