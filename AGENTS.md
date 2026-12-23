# Cortesias Corporativas

Plugin WordPress para cortesias de eventos (Security Leaders): gera cupons de gratuidade em lote por empresa parceira, recebe inscrições pelo shortcode `[sl_validador_cupom]`, envia o voucher por e-mail com QR Code do CPF e exporta os inscritos para o totem da portaria. Arquivo principal: `cortesias-corporativas.php`; módulos em `includes/`.

## Estrutura

- Tabelas próprias `{prefix}sl_eventos`, `sl_evento_produtos`, `sl_empresas`, `sl_cupons`, `sl_inscricoes` (criadas com `dbDelta` em `includes/install.php`; `CORTESIAS_DB_VERSION` dispara o upgrade).
- `includes/dados.php`: regras de negócio. `cortesias_registrar_inscricao()` trava a linha do evento com `SELECT ... FOR UPDATE` e faz `UPDATE ... WHERE status='disponivel'` condicional; não mexa nisso sem repetir o teste de concorrência.
- Empresa: cadastro em `sl_empresas` (nome + prefixo único); o cupom guarda `empresa_id` (filtros, voucher e totem usam o nome atual do cadastro) e `empresa_nick` (prefixo usado na geração). `sl_inscricoes.empresa` é só cópia de reserva. O formulário público não envia empresa: a rota `POST cortesias/v1/cupom` (`cortesias_consultar_cupom()`) devolve a empresa e divide o limite de tentativas (`cortesias_rl_*`) com a inscrição.
- Evento: `data_evento` é a data de início; `hora_inicio`, `data_termino` (vazia = mesmo dia), `hora_termino`, `local_nome` e `local_endereco` são opcionais. `includes/agenda.php` é a única fonte do período, do local, do link do Google Agenda e do `.ics` (URL pública `?cortesias_ics={token}`, com as mesmas respostas 404/410 do voucher via `cortesias_inscricao_publica()`). Nunca inclua CPF nem o token no conteúdo da agenda.
- Ingressos pagos (`includes/pedidos.php`, WooCommerce opcional, HPOS): `cortesias_pedido_sincronizar()` é idempotente e é o único caminho que cria cupons `PAGO` (`origem = 'pagante'`, índice único pedido+item+posição) e inscrições deles, sob a mesma trava do evento da inscrição de cortesia. Pedido só entra sozinho se `date_paid` for posterior ao `vinculado_em` de `sl_evento_produtos`; não afrouxe isso. Contrato com o Participantes Ingresso: meta `_pi_participant_data`, `pi_is_ticket()`, `pi_get_ticket_count()`, `pi_get_filling_url()` (sempre com `function_exists`), filtros `pi_validar_participantes` e `pi_edicao_permitida`, ação `pi_participantes_salvos`. Pedidos só pela API do WooCommerce. Ações manuais de cupom filtram `origem = 'cortesia'`.
- Inscritos (`includes/inscritos.php`, tela em `includes/admin/`): só leitura, uma linha por vaga. `cortesias_inscritos_listar()` faz uma consulta para todas as vagas; os filtros de empresa e busca rodam em PHP porque dependem do pedido, e a paginação é feita depois. Os pedidos são lidos em lote (`cortesias_pedidos_pagos()` só IDs; `cortesias_inscritos_completar()` só para a página, a exportação ou quando o filtro precisa). Nada de consulta por linha. Ingresso pago pendente só entra com o pedido pago; sem WooCommerce, só cortesias (com aviso).
- `cortesias_qr_conteudo()` é a única fonte do texto do QR Code (opção `conteudo_qr`: CPF, cupom ou cupom + CPF); `cortesias_cpf_para_totem()` formata a coluna CPF da exportação com a mesma máscara.
- O QR Code vai embutido no e-mail por CID (`phpmailer_init`), não em base64: Gmail e Outlook bloqueiam `data:`.
- QR Code: `chillerlan/php-qrcode` 5.x em `vendor/` (commitado; PHP 7.4+, por isso `config.platform.php = 7.4.33` no composer.json). Não use sintaxe PHP 8+ (match, argumentos nomeados, union types).
- Admin: `includes/admin/` (capability `gerenciar_cortesias`, dada ao administrator na ativação). Ações passam por `admin-post.php` com nonce.

## Versões e releases

Toda melhoria ou correção entregue vira uma versão nova publicada no GitHub (`fredpiuma/cortesias-corporativas`). Não termine a tarefa sem o release.

1. Escolha a versão (SemVer): correção → `X.Y.Z+1`; recurso novo ou melhoria → `X.Y+1.0`; quebra de compatibilidade → `X+1.0.0`.
2. Atualize a versão em dois lugares de `cortesias-corporativas.php`: o cabeçalho `Version:` e a constante `CORTESIAS_VERSION`.
3. Acrescente a entrada `## [X.Y.Z] - AAAA-MM-DD` no topo do `CHANGELOG.md`, em português, dizendo o que mudou para quem usa o plugin.
4. Confira `php -l` nos arquivos PHP alterados.
5. Commit, push da `main`, e crie o release com as notas tiradas do CHANGELOG:
   `gh release create vX.Y.Z --title "Cortesias Corporativas X.Y.Z" --notes-file <notas.md> --latest`
   (não anexe arquivos: o workflow `.github/workflows/release.yml` gera e anexa `cortesias-corporativas.zip`).
6. Acompanhe o workflow: `gh run list --workflow release.yml -L 1` e `gh run watch <id> --exit-status`.
7. Confirme: `gh release view vX.Y.Z --json assets -q '.assets[].name'` lista o zip, e
   `curl -sIL -o /dev/null -w "%{http_code}" https://github.com/fredpiuma/cortesias-corporativas/releases/latest/download/cortesias-corporativas.zip` responde `200`.
8. Se o workflow falhar por erro no próprio workflow: corrija na `main` e recrie release e tag
   (`gh release delete vX.Y.Z --yes --cleanup-tag` + `gh release create`), porque o workflow usa o código da tag.

O zip só existe no GitHub (não há script de build nem `dist/`). Plugin open source, licença GPL-2.0-or-later (arquivo `LICENSE`).
