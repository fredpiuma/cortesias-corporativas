<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cortesias_opcoes' );
delete_option( 'cortesias_db_version' );

$role = get_role( 'administrator' );
if ( $role ) {
	$role->remove_cap( 'gerenciar_cortesias' );
}

// As tabelas (eventos, empresas, cupons e inscrições) só são apagadas se o wp-config.php definir CORTESIAS_REMOVER_DADOS.
if ( defined( 'CORTESIAS_REMOVER_DADOS' ) && CORTESIAS_REMOVER_DADOS ) {
	global $wpdb;
	foreach ( array( 'inscricoes', 'cupons', 'eventos', 'empresas', 'evento_produtos' ) as $t ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sl_{$t}" ); // phpcs:ignore
	}
}
