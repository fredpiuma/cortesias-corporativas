<?php
defined( 'ABSPATH' ) || exit;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;

/** Há GD ou Imagick para gerar o QR Code? */
function cortesias_qr_disponivel() {
	return extension_loaded( 'gd' ) || extension_loaded( 'imagick' );
}

/**
 * Gera o QR Code como PNG (binário). Retorna '' se não houver GD nem Imagick.
 */
function cortesias_qr_png( $texto ) {
	if ( ! cortesias_qr_disponivel() ) {
		return '';
	}
	require_once CORTESIAS_DIR . 'vendor/autoload.php';

	$saida = extension_loaded( 'gd' ) ? QROutputInterface::GDIMAGE_PNG : QROutputInterface::IMAGICK;

	$opcoes = new QROptions(
		array(
			'eccLevel'      => EccLevel::M,
			'outputType'    => $saida,
			'outputBase64'  => false,
			'scale'         => 8,
			'quietzoneSize' => 4,
			'imageTransparent' => false,
			'imagickFormat' => 'png',
		)
	);

	try {
		return (string) ( new QRCode( $opcoes ) )->render( (string) $texto );
	} catch ( \Throwable $e ) {
		return '';
	}
}

/** Data URI do QR Code (para a página web do voucher). */
function cortesias_qr_data_uri( $texto ) {
	$png = cortesias_qr_png( $texto );
	return $png ? 'data:image/png;base64,' . base64_encode( $png ) : '';
}
