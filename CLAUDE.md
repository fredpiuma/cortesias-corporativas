@AGENTS.md

## Notas para o Claude

- Responda em português (Brasil), com acentuação correta. Comentários e textos do plugin também em português.
- Versão atual: 1.1.0. Todo ajuste segue o fluxo de "Versões e zip de instalação" do AGENTS.md: versão, CHANGELOG, `php -l`, commit local e `tools/gerar-zip.sh` (o zip em `dist/` precisa estar sempre atualizado).
- Compatível com PHP 7.4: nada de `match`, argumentos nomeados, union types nem `str_contains`.
- Conteúdo do QR Code: só pelo `cortesias_qr_conteudo()` (opção `conteudo_qr`, 5 formatos). A coluna CPF da exportação usa `cortesias_cpf_para_totem()`. Não monte o texto do QR em outro lugar.

## Como testar

Não há suíte automatizada; o teste é um WordPress descartável em Docker (imagens `mariadb:11`, `wordpress:6.8-php8.3-apache`, `wordpress:cli-php8.3`), com a pasta do plugin montada em `wp-content/plugins/cortesias-corporativas` e `WP_DEBUG_LOG` ligado. Crie o ambiente no scratchpad da sessão e derrube os containers no fim.

- Rode o `wp-cli` com `--user 33:33`. O `wp db query` falha por TLS; use `docker exec <db> mariadb`.
- Roteiro que vale repetir ao mexer em inscrição, cupom ou exportação: inscrição válida; cupom repetido; CPF repetido com outro cupom; CPF inválido; 11 cupons inexistentes (429); **concorrência** (10 `curl` paralelos com o mesmo cupom e outros 8 com o mesmo CPF: só 1 pode dar 200); devolver (voucher antigo responde 410); exportações CSV e XLSX; todas as telas do admin sem entrada no `debug.log`.
- Para o e-mail, use um mu-plugin só do ambiente de teste, fora do plugin. Decodifique o PNG do `.eml` com o leitor do chillerlan para conferir o conteúdo do QR.
- E-mails reais de teste só para endereços `@fredericodecastro.com.br`. Credenciais SMTP nunca entram no plugin, no git nem em arquivos do projeto.
- O limite de tentativas inválidas é um transient por IP: apague `cortesias_rl_*` entre rodadas de teste.
