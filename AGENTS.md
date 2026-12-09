# Cortesias Corporativas

Plugin WordPress para cortesias de eventos (Security Leaders): gera cupons de gratuidade em lote por empresa parceira, recebe inscrições pelo shortcode `[sl_validador_cupom]`, envia o voucher por e-mail com QR Code do CPF e exporta os inscritos para o totem da portaria. Arquivo principal: `cortesias-corporativas.php`; módulos em `includes/`.

## Estrutura

- Tabelas próprias `{prefix}sl_eventos`, `sl_empresas`, `sl_cupons`, `sl_inscricoes` (criadas com `dbDelta` em `includes/install.php`; `CORTESIAS_DB_VERSION` dispara o upgrade).
- `includes/dados.php`: regras de negócio. `cortesias_registrar_inscricao()` trava a linha do evento com `SELECT ... FOR UPDATE` e faz `UPDATE ... WHERE status='disponivel'` condicional; não mexa nisso sem repetir o teste de concorrência.
- Empresa: cadastro em `sl_empresas` (nome + prefixo único); o cupom guarda `empresa_id` (filtros, voucher e totem usam o nome atual do cadastro) e `empresa_nick` (prefixo usado na geração). `sl_inscricoes.empresa` é só cópia de reserva. O formulário público não envia empresa: a rota `POST cortesias/v1/cupom` (`cortesias_consultar_cupom()`) devolve a empresa e divide o limite de tentativas (`cortesias_rl_*`) com a inscrição.
- `cortesias_qr_conteudo()` é a única fonte do texto do QR Code (opção `conteudo_qr`: CPF, cupom ou cupom + CPF); `cortesias_cpf_para_totem()` formata a coluna CPF da exportação com a mesma máscara.
- O QR Code vai embutido no e-mail por CID (`phpmailer_init`), não em base64: Gmail e Outlook bloqueiam `data:`.
- QR Code: `chillerlan/php-qrcode` 5.x em `vendor/` (commitado; PHP 7.4+, por isso `config.platform.php = 7.4.33` no composer.json). Não use sintaxe PHP 8+ (match, argumentos nomeados, union types).
- Admin: `includes/admin/` (capability `gerenciar_cortesias`, dada ao administrator na ativação). Ações passam por `admin-post.php` com nonce.

## Versões e zip de instalação

Todo ajuste entregue vira versão nova e o zip de instalação é regenerado. Não termine a tarefa sem isso.

1. Escolha a versão (SemVer): correção → `X.Y.Z+1`; recurso novo ou melhoria → `X.Y+1.0`; quebra de compatibilidade → `X+1.0.0`.
2. Atualize a versão no cabeçalho `Version:` e na constante `CORTESIAS_VERSION` de `cortesias-corporativas.php`.
3. Acrescente `## [X.Y.Z] - AAAA-MM-DD` no topo do `CHANGELOG.md`, em português, dizendo o que mudou para quem usa o plugin.
4. `php -l` nos arquivos PHP alterados.
5. Commit local (não há repositório remoto).
6. Rode `tools/gerar-zip.sh`: gera `dist/cortesias-corporativas.zip` (e `dist/cortesias-corporativas-X.Y.Z.zip`) e confere o conteúdo com `unzip -Z1`. `dist/` não entra no git.
