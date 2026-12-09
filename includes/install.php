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

	dbDelta( "CREATE TABLE {$ev} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(190) NOT NULL,
  data_evento DATE NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'ativo',
  criado_em DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) {$charset};" );

	dbDelta( "CREATE TABLE {$cu} (
  id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  evento_id BIGINT(20) UNSIGNED NOT NULL,
  empresa_nick VARCHAR(20) NOT NULL,
  codigo VARCHAR(40) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'disponivel',
  lote VARCHAR(20) NOT NULL DEFAULT '',
  criado_em DATETIME NOT NULL,
  utilizado_em DATETIME NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY codigo (codigo),
  KEY evento_status (evento_id,status),
  KEY empresa_nick (empresa_nick),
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

	update_option( 'cortesias_db_version', CORTESIAS_DB_VERSION );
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
