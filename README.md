# Cortesias Corporativas

Cupons de gratuidade para eventos: gere lotes por empresa parceira, receba inscrições com o cupom, envie o voucher com QR Code do CPF e exporte a lista para o totem.

## Instalação

Envie `dist/cortesias-corporativas.zip` em **Plugins → Adicionar novo → Enviar plugin** e ative. Requer WordPress 6.3+, PHP 7.4+ e a extensão GD (ou Imagick) para o QR Code.

## Uso

1. **Cortesias → Eventos**: cadastre o evento.
2. **Cortesias → Empresas**: cadastre a empresa parceira com o nome e o prefixo dos cupons (ex.: `BRAD`).
3. **Cortesias → Gerar cupons**: escolha o evento, a empresa e a quantidade. Baixe o CSV do lote para enviar à empresa.
4. Coloque `[sl_validador_cupom]` numa página (widget Shortcode do Elementor).
   - `evento="ID"`: aceita só cupons desse evento.
   - `politica="URL"`: exibe o aceite obrigatório da política de privacidade (LGPD).
   - `?cupom=BRAD2KLU9X` na URL preenche o cupom.
   - O formulário não pede a empresa: ela vem do cupom.
5. **Cortesias → Cupons**: acompanhe o uso, devolva, desative, reenvie voucher e exporte os inscritos para o totem (escolha o evento no filtro).
6. **Cortesias → Configurações**: formato do CPF no QR/planilha, assunto, logo e instruções do e-mail.

O e-mail usa `wp_mail()`, ou seja, o SMTP já configurado no site. Para apagar as tabelas ao desinstalar, defina `CORTESIAS_REMOVER_DADOS` como `true` no `wp-config.php`.
