# Changelog

## [1.5.1] - 2026-12-23

- **LGPD:** o voucher (e-mail e página de impressão) não mostra mais o CPF.
- Quando não há QR Code, o voucher pede para apresentar o código do cupom na portaria.
- O conteúdo do QR Code não mudou: ele segue a opção escolhida em **Cortesias → Configurações** e, nas opções com CPF, o número continua codificado na imagem.

## [1.5.0] - 2026-12-23

- Nova tela **Cortesias → Inscritos**: cortesias e ingressos pagos juntos, uma linha por vaga, com as confirmadas e as pendentes (cupom ainda disponível ou ingresso pago sem participante). Cupons desativados e inscrições canceladas não aparecem.
- Filtros por evento, tipo, situação e empresa (para pagantes, a empresa de cobrança do pedido) e busca por nome, CPF, e-mail, cupom ou número do pedido.
- Cada linha de ingresso pago traz o link do pedido e o nome e e-mail do comprador, para cobrar o preenchimento das vagas pendentes.
- Exportação CSV e Excel do que está filtrado, com todas as páginas.
- A tela avisa quando o evento filtrado tem pedidos pagos antigos ainda sem cupons. Nada é gerado nem enviado sozinho.
- A verificação de pedidos pagos sem cupom ficou mais rápida: pedidos já processados não são mais carregados.

## [1.4.0] - 2026-12-23

- **Ingressos pagos do WooCommerce** (opcional; precisa do plugin Participantes Ingresso). Em **Cortesias → Eventos**, escolha os produtos de ingresso de cada evento. Cada pedido pago depois do vínculo gera um cupom `PAGOXXXXXX` por participante.
- Com o pedido pago e os nomes preenchidos, em qualquer ordem, o participante recebe o **voucher de ingresso** com QR Code, com assunto próprio nas configurações.
- Trocar participante mantém o cupom e reenvia o voucher só para quem mudou; se mudar CPF ou e-mail, o link antigo deixa de valer.
- Um CPF só entra uma vez por evento, somando cortesias e ingressos pagos. Conflito descoberto no pagamento deixa o cupom pendente e gera uma nota no pedido.
- Pedido cancelado, reembolsado, malsucedido ou excluído cancela os vouchers; se voltar a pago, eles voltam a valer. Reembolso parcial só gera nota no pedido.
- Pedidos pagos antes do vínculo não geram nada sozinhos: há um botão no evento que mostra a quantidade e pede confirmação.
- Cupons de ingresso pago não são aceitos no formulário público nem podem ser devolvidos, desativados, reativados ou excluídos (a gestão é pelo pedido). A lista mostra o link do pedido.
- A exportação do totem inclui os ingressos pagos confirmados.
- Evento encerrado bloqueia a troca de participantes.
- O prefixo `PAGO` passa a ser reservado no cadastro de empresas.
- Compatível com o armazenamento de pedidos de alto desempenho (HPOS) do WooCommerce.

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
