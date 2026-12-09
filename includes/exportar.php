<?php
defined( 'ABSPATH' ) || exit;

/* ---------- Geradores ---------- */

/** Neutraliza injeção de fórmula em planilhas. */
function cortesias_csv_seguro( $v ) {
	$v = (string) $v;
	if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		return "'" . $v;
	}
	return $v;
}

function cortesias_enviar_csv( $arquivo, array $cabecalho, array $linhas ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $arquivo ) . '"' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM: o Excel reconhece UTF-8.
	fputcsv( $out, array_map( 'cortesias_csv_seguro', $cabecalho ), ';' );
	foreach ( $linhas as $linha ) {
		fputcsv( $out, array_map( 'cortesias_csv_seguro', $linha ), ';' );
	}
	fclose( $out );
	exit;
}

function cortesias_xlsx_coluna( $n ) {
	$s = '';
	for ( ++$n; $n > 0; $n = intdiv( $n - 1, 26 ) ) {
		$s = chr( 65 + ( $n - 1 ) % 26 ) . $s;
	}
	return $s;
}

function cortesias_xlsx_texto( $v ) {
	$v = preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $v );
	return htmlspecialchars( (string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
}

/** XLSX mínimo: células de texto (preserva o zero à esquerda do CPF). */
function cortesias_enviar_xlsx( $arquivo, array $cabecalho, array $linhas ) {
	$tmp = wp_tempnam( 'cortesias-xlsx' );
	$zip = new ZipArchive();
	if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
		wp_die( 'Não foi possível gerar o XLSX.' );
	}

	$zip->addFromString( '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' );
	$zip->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' );
	$zip->addFromString( 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Inscritos" sheetId="1" r:id="rId1"/></sheets></workbook>' );
	$zip->addFromString( 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' );
	$zip->addFromString( 'xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="49" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/></cellXfs></styleSheet>' );

	$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
	$todas = array_merge( array( $cabecalho ), $linhas );
	foreach ( $todas as $r => $linha ) {
		$estilo = 0 === $r ? 1 : 0;
		$xml   .= '<row r="' . ( $r + 1 ) . '">';
		foreach ( array_values( $linha ) as $c => $valor ) {
			$xml .= '<c r="' . cortesias_xlsx_coluna( $c ) . ( $r + 1 ) . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">' . cortesias_xlsx_texto( $valor ) . '</t></is></c>';
		}
		$xml .= '</row>';
	}
	$xml .= '</sheetData></worksheet>';
	$zip->addFromString( 'xl/worksheets/sheet1.xml', $xml );
	$zip->close();

	nocache_headers();
	header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $arquivo ) . '"' );
	header( 'Content-Length: ' . filesize( $tmp ) );
	readfile( $tmp ); // phpcs:ignore
	unlink( $tmp );
	exit;
}

/* ---------- Dados ---------- */

function cortesias_linhas_totem( $evento_id ) {
	$linhas = array();
	foreach ( cortesias_inscricoes_confirmadas( $evento_id ) as $r ) {
		$linhas[] = array(
			$r->nome,
			cortesias_cpf_para_totem( $r->cpf ),
			$r->email,
			$r->cargo,
			$r->empresa,
			cortesias_telefone_formatar( $r->telefone ),
			$r->codigo,
			cortesias_data_br( $r->cadastrado_em ),
		);
	}
	return $linhas;
}

function cortesias_cabecalho_totem() {
	return array( 'Nome', 'CPF', 'E-mail', 'Cargo', 'Empresa', 'Telefone', 'Código do Cupom', 'Data de Inscrição' );
}

/* ---------- Handlers (admin-post) ---------- */

add_action(
	'admin_post_cortesias_exportar_totem',
	function () {
		if ( ! current_user_can( CORTESIAS_CAP ) ) {
			wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cortesias_exportar' );

		$evento_id = isset( $_GET['evento_id'] ) ? (int) $_GET['evento_id'] : 0;
		$evento    = $evento_id ? cortesias_evento( $evento_id ) : null;
		if ( ! $evento ) {
			wp_die( 'Escolha um evento para exportar.' );
		}
		$formato = isset( $_GET['formato'] ) && 'xlsx' === $_GET['formato'] ? 'xlsx' : 'csv';
		$nome    = 'totem-' . sanitize_title( $evento->nome ) . '-' . gmdate( 'Ymd' ) . '.' . $formato;
		$linhas  = cortesias_linhas_totem( $evento_id );

		if ( 'xlsx' === $formato && class_exists( 'ZipArchive' ) ) {
			cortesias_enviar_xlsx( $nome, cortesias_cabecalho_totem(), $linhas );
		}
		cortesias_enviar_csv( preg_replace( '/\.xlsx$/', '.csv', $nome ), cortesias_cabecalho_totem(), $linhas );
	}
);

add_action(
	'admin_post_cortesias_exportar_cupons',
	function () {
		if ( ! current_user_can( CORTESIAS_CAP ) ) {
			wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'cortesias_exportar' );

		$filtros = cortesias_filtros_da_requisicao( $_GET ); // phpcs:ignore
		$linhas  = array();
		foreach ( cortesias_cupons_listar( $filtros ) as $c ) {
			$linhas[] = array( $c->codigo, $c->empresa_nome, $c->evento_nome, cortesias_status_rotulo( $c->status ), cortesias_data_br( $c->criado_em ) );
		}
		cortesias_enviar_csv( 'cupons-' . gmdate( 'Ymd-His' ) . '.csv', array( 'Código', 'Empresa', 'Evento', 'Status', 'Criado em' ), $linhas );
	}
);

/** Lê e saneia os filtros (evento_id, empresa_id, status, lote, s). */
function cortesias_filtros_da_requisicao( $src ) {
	$empresa_id = isset( $src['empresa_id'] ) ? (int) $src['empresa_id'] : 0;
	// Links antigos (versão 1.1.x) filtravam pelo prefixo: ?empresa=BRAD.
	if ( ! $empresa_id && ! empty( $src['empresa'] ) ) {
		global $wpdb;
		$nick       = cortesias_normalizar_nick( wp_unslash( $src['empresa'] ) );
		$empresa_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT empresa_id FROM ' . cortesias_tabela( 'cupons' ) . ' WHERE empresa_nick = %s AND empresa_id > 0 LIMIT 1', $nick ) ); // phpcs:ignore
	}
	return array(
		'evento_id'  => isset( $src['evento_id'] ) ? (int) $src['evento_id'] : 0,
		'empresa_id' => $empresa_id,
		'status'    => isset( $src['status'] ) ? sanitize_key( wp_unslash( $src['status'] ) ) : '',
		'lote'      => isset( $src['lote'] ) ? preg_replace( '/[^0-9]/', '', wp_unslash( $src['lote'] ) ) : '',
		'busca'     => isset( $src['s'] ) ? trim( sanitize_text_field( wp_unslash( $src['s'] ) ) ) : '',
	);
}

function cortesias_url_exportar( $acao, array $args = array() ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $acao ), $args ), admin_url( 'admin-post.php' ) ), 'cortesias_exportar' );
}
