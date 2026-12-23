# Changelog

## [1.3.0] - 2026-12-23

- Cada evento pode ter hora de início, data e hora de término, nome e endereço do local (**Cortesias → Eventos**). Todos são opcionais; data de término vazia vale como o mesmo dia do início. A data que os eventos já tinham passa a ser a data de início.
- Novo botão **Adicionar na Agenda** (Google Agenda) e link **Outlook ou Apple (.ics)** no voucher, no e-mail e na página. Aparecem quando o evento tem data, hora de início e hora de término.
- O voucher mostra o horário e o local do evento quando preenchidos.
- A lista de eventos mostra período e local e avisa o que falta para o botão de agenda aparecer.
- Ao salvar um evento com término antes do início (ou outro erro), o painel explica o problema e mantém o que foi digitado.
- Os horários seguem o fuso configurado no site. A agenda não recebe o CPF nem outros dados do participante.

## [1.2.2] - 2026-12-09

- O plugin agora é open source (GPL-2.0-or-later) e está publicado no GitHub, com o zip de instalação em cada release.
- Instruções de instalação (painel e WP-CLI) no README.
- O link do autor e o link do plugin no cabeçalho apontam para o site fredericodecastro.com.br.

## [1.2.1] - 2026-12-09

- Corrigido: ao clicar em Devolver, Desativar, Reativar ou Excluir na lista de cupons, o painel mandava para a página inicial do site em servidores que não enviam o endereço completo da página anterior (cabeçalho `Referrer-Policy`). Agora a ação volta para a própria lista, mantendo filtros, ordem e página, e mostra o aviso.
- Corrigido: um cupom devolvido não podia ser excluído. Agora ele pode, e a inscrição cancelada dele é apagada junto. Cupons com inscrição confirmada continuam protegidos (devolva antes de excluir) e a mensagem explica isso.

## [1.2.0] - 2026-12-09

- Novo cadastro de empresas (**Cortesias → Empresas**), com nome e prefixo dos cupons.
- Ao gerar cupons, você escolhe a empresa cadastrada em vez de digitar o prefixo.
- O filtro da lista de cupons usa o cadastro da empresa: se o prefixo mudar, os cupons antigos continuam aparecendo (links antigos com `?empresa=PREFIXO` seguem funcionando).
- O formulário de inscrição não pede mais a empresa: ela aparece sozinha, por consulta ao digitar o cupom (o aviso de cupom usado ou desativado também aparece na hora). A consulta de cupom inexistente conta no mesmo limite de tentativas da inscrição.
- O voucher e as exportações mostram sempre o nome atual da empresa: renomear no cadastro corrige tudo.
- Ao atualizar, as empresas são criadas sozinhas a partir dos prefixos já usados, com o nome igual ao prefixo. Renomeie em Cortesias → Empresas.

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
