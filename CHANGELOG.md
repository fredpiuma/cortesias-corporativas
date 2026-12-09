# Changelog

## [1.1.0] - 2026-12-09

- Novas opções para o conteúdo do QR Code, além do CPF com e sem máscara: só o código do cupom, cupom + CPF com máscara e cupom + CPF sem máscara. Nas opções com cupom e CPF o separador é configurável (padrão `|`).
- A opção antiga de formato do CPF é migrada sozinha para o novo campo.

## [1.0.0] - 2026-12-09

- Primeira versão.
- Eventos, gerador de cupons em lote por empresa (código = prefixo + 6 caracteres sem 0/O/1/I) e tela de cupons com filtros, busca, devolução, desativação, reativação e exclusão.
- Shortcode `[sl_validador_cupom]` com 7 campos, máscaras de CPF e telefone, validação dos dígitos do CPF e inscrição protegida contra uso simultâneo do mesmo cupom. Bloqueia CPF repetido no mesmo evento.
- Voucher por e-mail com QR Code do CPF (formato configurável), página de voucher para imprimir e reenvio pelo painel.
- Exportação dos inscritos para o totem (CSV e Excel) e dos cupons de cada empresa (CSV).
- Aceite LGPD opcional (`politica="URL"` no shortcode).
