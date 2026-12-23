# Cortesias Corporativas

Plugin **open source** (licença [GPL-2.0-or-later](LICENSE)) para WordPress. Cupons de gratuidade para eventos: gere lotes por empresa parceira, receba inscrições com o cupom, envie o voucher com QR Code do CPF e exporte a lista para o totem.

## Instalação

**[Baixar o plugin (zip da última versão)](https://github.com/fredpiuma/cortesias-corporativas/releases/latest/download/cortesias-corporativas.zip)**

Esse zip tem só os arquivos do plugin. Não use o "Source code (zip)" do GitHub para instalar: ele traz arquivos de desenvolvimento e a pasta fica com o nome errado.

### Pelo painel do WordPress

1. Baixe o zip pelo link acima.
2. Em **Plugins → Adicionar novo → Enviar plugin**, escolha o arquivo e clique em **Instalar agora**.
3. Ative o **Cortesias Corporativas**.

Para atualizar, envie o zip da versão nova da mesma forma e confirme a substituição da versão instalada.

### Pelo WP-CLI

```bash
wp plugin install https://github.com/fredpiuma/cortesias-corporativas/releases/latest/download/cortesias-corporativas.zip --force --activate
```

O mesmo comando instala e atualiza: o `--force` substitui a versão instalada pela última, já que o plugin não tem atualização automática pelo painel.

Requer WordPress 6.3+, PHP 7.4+ e a extensão GD (ou Imagick) para o QR Code.

## Uso

1. **Cortesias → Eventos**: cadastre o evento. Data, horários e local são opcionais, mas o voucher só mostra o botão **Adicionar na Agenda** (e o link `.ics` para Outlook ou Apple) com data de início, hora de início e hora de término preenchidas. Os horários valem no fuso do site (**Configurações → Geral**).
2. **Cortesias → Empresas**: cadastre a empresa parceira com o nome e o prefixo dos cupons (ex.: `BRAD`).
3. **Cortesias → Gerar cupons**: escolha o evento, a empresa e a quantidade. Baixe o CSV do lote para enviar à empresa.
4. Coloque `[sl_validador_cupom]` numa página (widget Shortcode do Elementor).
   - `evento="ID"`: aceita só cupons desse evento.
   - `politica="URL"`: exibe o aceite obrigatório da política de privacidade (LGPD).
   - `?cupom=BRAD2KLU9X` na URL preenche o cupom.
   - O formulário não pede a empresa: ela vem do cupom.
5. **Cortesias → Cupons**: acompanhe o uso, devolva, desative, reenvie voucher e exporte os inscritos para o totem (escolha o evento no filtro).
6. **Cortesias → Configurações**: formato do CPF no QR/planilha, assunto, logo e instruções do e-mail.
7. **Cortesias → Inscritos**: veja quem vai ao evento, somando cortesias e ingressos pagos.
   - Uma linha por vaga: **Confirmado** (com participante) ou **Pendente** (cupom ainda disponível ou ingresso pago sem participante).
   - Filtre por evento, tipo, situação, empresa (parte do nome) e busque por nome, CPF, e-mail, cupom ou número do pedido (`#123` procura só o pedido).
   - **Exportar (CSV)** e **Exportar (Excel)** levam o que está filtrado, com todas as páginas.
   - Pedidos pagos antes do vínculo do produto só aparecem depois de gerados os cupons; a tela avisa quando houver. Sem o WooCommerce ativo, a lista mostra só as cortesias.

A lista de inscritos não substitui a exportação para o totem, que continua na tela **Cupons**.

### Ingressos pagos (WooCommerce, opcional)

Precisa do WooCommerce e do plugin Participantes Ingresso, que coleta nome, CPF e e-mail de cada participante.

1. Em **Cortesias → Eventos**, edite o evento e marque os produtos de ingresso que dão acesso a ele. Cada produto pertence a um evento só.
2. Pedidos pagos a partir daí geram um cupom `PAGOXXXXXX` por participante. Quando os nomes são preenchidos, cada um recebe o voucher de ingresso.
3. Para pedidos pagos antes do vínculo, use **Verificar pedidos pagos sem cupom** na edição do evento. O painel mostra a quantidade e pede confirmação.

A gestão desses cupons é pelo pedido: cancelar ou reembolsar invalida os vouchers. Reembolso parcial só gera uma nota.

O e-mail usa `wp_mail()`, ou seja, o SMTP já configurado no site. Para apagar as tabelas ao desinstalar, defina `CORTESIAS_REMOVER_DADOS` como `true` no `wp-config.php`.

## Contribuição

Sugestões e correções são bem-vindas por issues e pull requests. Para lançar uma versão, siga a seção "Versões e releases" do [AGENTS.md](AGENTS.md). As mudanças de cada versão estão no [CHANGELOG](CHANGELOG.md).

## Licença

Software livre, distribuído sob a [GPL-2.0-or-later](LICENSE). Site do plugin: <https://www.fredericodecastro.com.br/plugins/cortesias-corporativas/>.

---

### Precisa de uma solução sob medida para a sua loja?

Desenvolvo plugins, integrações e melhorias para WordPress e WooCommerce, do checkout ao pós-venda. Me conte o que você precisa e vamos encontrar o melhor caminho para o seu projeto.

**Frederico de Castro** · Senior Web Developer & Software Architect

[![Fale comigo no WhatsApp](https://img.shields.io/badge/Fale_comigo_no_WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/5511914636944)
[![E-mail](https://img.shields.io/badge/E--mail-D14836?style=for-the-badge&logo=gmail&logoColor=white)](mailto:contato@fredericodecastro.com.br)
[![Site](https://img.shields.io/badge/Site-1F2937?style=for-the-badge&logo=googlechrome&logoColor=white)](https://www.fredericodecastro.com.br/links/)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge)](https://www.linkedin.com/in/fredericodecastro/)
[![Telegram](https://img.shields.io/badge/Telegram-2CA5E0?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/fredericomdecastro)
