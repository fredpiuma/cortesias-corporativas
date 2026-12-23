<?php
defined( 'ABSPATH' ) || exit;

function cortesias_tabela( $nome ) {
	global $wpdb;
	return $wpdb->prefix . 'sl_' . $nome;
}

function cortesias_create_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$ev      = cortesias_tabela( 'eventos' );
	$cu      = cortesias_tabela( 'cupons' );
	$in      = cortesias_tabela( 'inscricoes' );
	$em      = cortesias_tabela( 'empresas' );
	$ep      = cortesias_tabela( 'evento_produtos' );

	// Um produto pertence a no máximo um evento (chave primária).
	dbDelta( "CREATE TABLE {$ep} (
  produto_id BIGINT(20) UNSIGNED NOT NULL,
  evento_id BIGINT(20) UNSIGNED NOT NULL,
  vinculado_em DATETIME NOT NULL,
  PRIMARY KEY  (produto_id),
  KEY evento_id (evento_id)
) {$charset};" );

	dbDelta( "CREATE TABLE {$em} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(190) NOT NULL,
  prefixo VARCHAR(10) NOT NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY prefixo (prefixo)
) {$charset};" );

	dbDelta( "CREATE TABLE {$ev} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(190) NOT NULL,
  data_evento DATE NULL,
  hora_inicio TIME NULL,
  data_termino DATE NULL,
  hora_termino TIME NULL,
  local_nome VARCHAR(190) NOT NULL DEFAULT '',
  local_endereco VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'ativo',
  criado_em DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) {$charset};" );

	dbDelta( "CREATE TABLE {$cu} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  evento_id BIGINT(20) UNSIGNED NOT NULL,
  empresa_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
  empresa_nick VARCHAR(20) NOT NULL,
  codigo VARCHAR(40) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'disponivel',
  lote VARCHAR(20) NOT NULL DEFAULT '',
  criado_em DATETIME NOT NULL,
  utilizado_em DATETIME NULL,
  origem VARCHAR(10) NOT NULL DEFAULT 'cortesia',
  pedido_id BIGINT(20) UNSIGNED NULL,
  item_id BIGINT(20) UNSIGNED NULL,
  posicao INT(10) UNSIGNED NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY codigo (codigo),
  UNIQUE KEY pedido_item_posicao (pedido_id,item_id,posicao),
  KEY evento_status (evento_id,status),
  KEY empresa_nick (empresa_nick),
  KEY empresa_id (empresa_id),
  KEY lote (lote)
) {$charset};" );

	dbDelta( "CREATE TABLE {$in} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  cupom_id BIGINT(20) UNSIGNED NOT NULL,
  evento_id BIGINT(20) UNSIGNED NOT NULL,
  nome VARCHAR(190) NOT NULL,
  cpf CHAR(11) NOT NULL,
  email VARCHAR(190) NOT NULL,
  cargo VARCHAR(190) NOT NULL,
  empresa VARCHAR(190) NOT NULL,
  telefone VARCHAR(20) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'confirmado',
  token CHAR(32) NOT NULL,
  cadastrado_em DATETIME NOT NULL,
  cancelado_em DATETIME NULL,
  email_enviado_em DATETIME NULL,
  lgpd_aceite_em DATETIME NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY cupom_id (cupom_id),
  KEY evento_status (evento_id,status),
  KEY evento_cpf (evento_id,cpf)
) {$charset};" );

	cortesias_migrar_empresas();

	update_option( 'cortesias_db_version', CORTESIAS_DB_VERSION );
}

/**
 * Cria o cadastro de empresas a partir dos prefixos já usados nos cupons (versão 1.2.0).
 * Idempotente: só mexe em cupons sem empresa_id. O nome começa igual ao prefixo; o admin renomeia depois.
 */
function cortesias_migrar_empresas() {
	global $wpdb;
	$em = cortesias_tabela( 'empresas' );
	$cu = cortesias_tabela( 'cupons' );

	$nicks = $wpdb->get_col( "SELECT DISTINCT empresa_nick FROM {$cu} WHERE empresa_id = 0 AND empresa_nick <> '' AND origem = 'cortesia'" ); // phpcs:ignore
	foreach ( $nicks as $nick ) {
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$em} WHERE prefixo = %s", $nick ) );
		if ( ! $id ) {
			$wpdb->insert( $em, array( 'nome' => $nick, 'prefixo' => $nick, 'criado_em' => current_time( 'mysql' ) ) );
			$id = (int) $wpdb->insert_id;
		}
		if ( $id ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$cu} SET empresa_id = %d WHERE empresa_id = 0 AND origem = 'cortesia' AND empresa_nick = %s", $id, $nick ) ); // phpcs:ignore
		}
	}
}

function cortesias_add_cap() {
	$role = get_role( 'administrator' );
	if ( $role && ! $role->has_cap( CORTESIAS_CAP ) ) {
		$role->add_cap( CORTESIAS_CAP );
	}
}

function cortesias_activate() {
	cortesias_create_tables();
	cortesias_add_cap();
}

function cortesias_maybe_upgrade() {
	if ( get_option( 'cortesias_db_version' ) !== CORTESIAS_DB_VERSION ) {
		cortesias_create_tables();
	}
	if ( is_admin() ) {
		cortesias_add_cap();
	}
}
