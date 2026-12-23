<?php
/**
 * Voucher: e-mail (CID) e página web.
 * Variáveis: $ctx (inscricao, evento, cupom, empresa, logo_url, instrucoes, link, agenda, qr_src, modo, pagante).
 */
// LGPD: o voucher não mostra o CPF em nenhum texto.
defined( 'ABSPATH' ) || exit;

$i    = $ctx['inscricao'];
$ev   = $ctx['evento'];
$web  = 'web' === $ctx['modo'];
$esc  = 'esc_html';
$data = $ev ? cortesias_evento_quando( $ev ) : '';
$local = $ev ? cortesias_evento_local( $ev ) : '';
$cor  = '#0b2447';

$linhas = array(
	'Participante'   => $i->nome,
	'Empresa'        => $ctx['empresa'],
	'Cargo'          => $i->cargo,
	'Cupom'          => $ctx['cupom'] ? $ctx['cupom']->codigo : '',
	'Data da inscrição' => cortesias_data_br( $i->cadastrado_em ),
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ( $web ) : ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<title>Voucher - <?php echo esc_html( $ev ? $ev->nome : '' ); ?></title>
<style>
	body { margin:0; padding:0; background:#f3f4f6; }
	@media print {
		body { background:#fff !important; }
		.nao-imprimir { display:none !important; }
		.cartao { border:1px solid #ccc !important; }
	}
	@media only screen and (max-width: 480px) {
		.cartao { width:100% !important; }
		.col-dado { display:block !important; width:100% !important; }
	}
</style>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;">
<tr><td align="center" style="padding:24px 12px;">
	<table role="presentation" class="cartao" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:100%;background:#ffffff;border-radius:8px;border:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;color:#111827;">
		<tr><td align="center" style="background:<?php echo esc_attr( $cor ); ?>;border-radius:8px 8px 0 0;padding:24px 20px;">
			<?php if ( $ctx['logo_url'] ) : ?>
				<img src="<?php echo esc_url( $ctx['logo_url'] ); ?>" alt="" height="40" style="display:block;margin:0 auto 12px;height:40px;width:auto;border:0;">
			<?php endif; ?>
			<div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#cbd5e1;"><?php echo $ctx['pagante'] ? 'Voucher de ingresso' : 'Voucher de cortesia'; ?></div>
			<div style="font-size:24px;line-height:30px;font-weight:bold;color:#ffffff;margin-top:6px;"><?php echo esc_html( $ev ? $ev->nome : '' ); ?></div>
			<?php if ( $data ) : ?><div style="font-size:15px;color:#e2e8f0;margin-top:6px;"><?php echo esc_html( $data ); ?></div><?php endif; ?>
			<?php if ( $local ) : ?><div style="font-size:14px;line-height:20px;color:#cbd5e1;margin-top:4px;"><?php echo esc_html( $local ); ?></div><?php endif; ?>
		</td></tr>

		<tr><td style="padding:24px 28px 8px;">
			<p style="margin:0 0 16px;font-size:16px;line-height:24px;">Olá, <strong><?php echo esc_html( strtok( $i->nome, ' ' ) ); ?></strong>! Sua inscrição está confirmada.</p>
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
				<?php foreach ( $linhas as $rotulo => $valor ) : ?>
					<?php if ( '' === (string) $valor ) { continue; } ?>
					<tr>
						<td class="col-dado" width="38%" style="padding:8px 0;border-bottom:1px solid #e5e7eb;font-size:13px;color:#6b7280;vertical-align:top;"><?php echo esc_html( $rotulo ); ?></td>
						<td class="col-dado" style="padding:8px 0;border-bottom:1px solid #e5e7eb;font-size:15px;font-weight:bold;vertical-align:top;"><?php echo esc_html( $valor ); ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
		</td></tr>

		<tr><td align="center" style="padding:20px 28px 8px;">
			<?php if ( $ctx['qr_src'] && 'email-sem-qr' !== $ctx['modo'] ) : ?>
				<img src="<?php echo 'email' === $ctx['modo'] ? 'cid:cortesias-qrcode' : esc_attr( $ctx['qr_src'] ); ?>" alt="QR Code de acesso" width="220" height="220" style="display:block;margin:0 auto;width:220px;height:220px;border:0;">
				<div style="font-size:12px;color:#6b7280;margin-top:8px;">QR Code de acesso</div>
			<?php else : ?>
				<div style="font-size:15px;color:#111827;border:2px dashed #9ca3af;border-radius:6px;padding:16px;">Apresente o código do cupom<?php if ( $ctx['cupom'] ) : ?> <strong><?php echo esc_html( $ctx['cupom']->codigo ); ?></strong><?php endif; ?> na portaria.</div>
			<?php endif; ?>
		</td></tr>

		<?php if ( $ctx['agenda'] ) : ?>
		<tr class="nao-imprimir"><td align="center" class="nao-imprimir" style="padding:16px 28px 0;">
			<a href="<?php echo esc_url( $ctx['agenda']['google'] ); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-block;border:2px solid <?php echo esc_attr( $cor ); ?>;color:<?php echo esc_attr( $cor ); ?>;text-decoration:none;font-size:15px;font-weight:bold;padding:10px 22px;border-radius:6px;margin:4px 8px;">Adicionar na Agenda</a>
			<a href="<?php echo esc_url( $ctx['agenda']['ics'] ); ?>" style="display:inline-block;color:<?php echo esc_attr( $cor ); ?>;font-size:14px;text-decoration:underline;margin:4px 8px;">Outlook ou Apple (.ics)</a>
		</td></tr>
		<?php endif; ?>

		<?php if ( $ctx['instrucoes'] ) : ?>
		<tr><td style="padding:16px 28px 8px;font-size:14px;line-height:21px;color:#374151;"><?php echo nl2br( esc_html( $ctx['instrucoes'] ) ); ?></td></tr>
		<?php endif; ?>

		<tr><td align="center" class="nao-imprimir" style="padding:16px 28px 28px;">
			<?php if ( $web ) : ?>
				<a href="#" onclick="window.print();return false;" style="display:inline-block;background:<?php echo esc_attr( $cor ); ?>;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;padding:12px 24px;border-radius:6px;">Imprimir voucher</a>
			<?php else : ?>
				<a href="<?php echo esc_url( $ctx['link'] ); ?>" style="display:inline-block;background:<?php echo esc_attr( $cor ); ?>;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;padding:12px 24px;border-radius:6px;">Abrir e imprimir voucher</a>
			<?php endif; ?>
		</td></tr>
	</table>
</td></tr>
</table>
</body>
</html>
