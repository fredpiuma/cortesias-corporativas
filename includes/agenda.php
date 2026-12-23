<?php
/**
 * Período e local do evento, link do Google Agenda e arquivo .ics.
 * Nada daqui leva CPF: a agenda só recebe nome, horários e local do evento.
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Período e local ---------- */

/** Rótulos do que falta no evento para o botão de agenda aparecer. */
function cortesias_evento_faltando( $evento ) {
	$faltam = array();
	$campos = array(
		'data_evento'  => 'a data',
		'hora_inicio'  => 'a hora de início',
		'hora_termino' => 'a hora de término',
	);
	foreach ( $campos as $campo => $rotulo ) {
		if ( empty( $evento->$campo ) ) {
			$faltam[] = $rotulo;
		}
	}
	return $faltam;
}

/**
 * Início e término no fuso do site, ou null se faltar data, hora de início ou hora de término.
 * Data de término vazia = mesmo dia do início.
 *
 * @return DateTimeImmutable[]|null array( início, término ).
 */
function cortesias_evento_periodo( $evento ) {
	if ( ! $evento || cortesias_evento_faltando( $evento ) ) {
		return null;
	}
	$fuso   = wp_timezone();
	$inicio = new DateTimeImmutable( $evento->data_evento . ' ' . $evento->hora_inicio, $fuso );
	$fim    = new DateTimeImmutable( ( $evento->data_termino ? $evento->data_termino : $evento->data_evento ) . ' ' . $evento->hora_termino, $fuso );
	return $fim > $inicio ? array( $inicio, $fim ) : null;
}

/** Data(s) e horário(s) para leitura. Vazio se o evento não tem data. */
function cortesias_evento_quando( $evento ) {
	if ( empty( $evento->data_evento ) ) {
		return '';
	}
	$data = cortesias_data_br( $evento->data_evento, false );
	$de   = $evento->hora_inicio ? substr( $evento->hora_inicio, 0, 5 ) : '';
	$ate  = $evento->hora_termino ? substr( $evento->hora_termino, 0, 5 ) : '';

	if ( $evento->data_termino && $evento->data_termino !== $evento->data_evento ) {
		return $data . ( $de ? ', ' . $de : '' ) . ' a ' . cortesias_data_br( $evento->data_termino, false ) . ( $ate ? ', ' . $ate : '' );
	}
	if ( $de && $ate ) {
		return $data . ', ' . $de . ' às ' . $ate;
	}
	if ( $de ) {
		return $data . ', a partir das ' . $de;
	}
	return $ate ? $data . ', até ' . $ate : $data;
}

/** "Nome do local, endereço" (o que houver). */
function cortesias_evento_local( $evento ) {
	return implode( ', ', array_filter( array( (string) $evento->local_nome, (string) $evento->local_endereco ), 'strlen' ) );
}

/* ---------- Links ---------- */

function cortesias_data_utc( DateTimeImmutable $d ) {
	return $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
}

/** Links do voucher, ou null se o evento não tem o período completo. */
function cortesias_agenda_links( $evento, $inscricao ) {
	$periodo = cortesias_evento_periodo( $evento );
	if ( ! $periodo ) {
		return null;
	}
	$args = array(
		'action' => 'TEMPLATE',
		'text'   => $evento->nome,
		'dates'  => cortesias_data_utc( $periodo[0] ) . '/' . cortesias_data_utc( $periodo[1] ),
	);
	if ( '' !== cortesias_evento_local( $evento ) ) {
		$args['location'] = cortesias_evento_local( $evento );
	}
	return array(
		'google' => 'https://calendar.google.com/calendar/render?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 ),
		'ics'    => add_query_arg( 'cortesias_ics', $inscricao->token, home_url( '/' ) ),
	);
}

/* ---------- Arquivo .ics (RFC 5545) ---------- */

/** Escapa um valor de texto: barra, ponto e vírgula, vírgula e quebra de linha. */
function cortesias_ics_texto( $v ) {
	$v = str_replace( array( "\r\n", "\r" ), "\n", (string) $v );
	$v = preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]/', '', $v );
	return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $v );
}

/** Dobra a linha em até 75 octetos, sem partir um caractere UTF-8. */
function cortesias_ics_dobrar( $linha ) {
	$saida = '';
	$atual = '';
	foreach ( preg_split( '//u', wp_check_invalid_utf8( $linha, true ), -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
		if ( strlen( $atual ) + strlen( $c ) > 75 ) {
			$saida .= $atual . "\r\n";
			$atual  = ' '; // O espaço da continuação conta nos 75.
		}
		$atual .= $c;
	}
	return $saida . $atual;
}

/** Conteúdo do .ics da inscrição, ou null se o evento não tem o período completo. */
function cortesias_ics_conteudo( $evento, $inscricao ) {
	$periodo = cortesias_evento_periodo( $evento );
	if ( ! $periodo ) {
		return null;
	}
	$host   = wp_parse_url( home_url(), PHP_URL_HOST );
	$linhas = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Cortesias Corporativas//PT-BR',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		// UID estável por inscrição: importar de novo atualiza em vez de duplicar.
		'UID:cortesias-inscricao-' . (int) $inscricao->id . '@' . $host,
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . cortesias_data_utc( $periodo[0] ),
		'DTEND:' . cortesias_data_utc( $periodo[1] ),
		'SUMMARY:' . cortesias_ics_texto( $evento->nome ),
	);
	if ( '' !== cortesias_evento_local( $evento ) ) {
		$linhas[] = 'LOCATION:' . cortesias_ics_texto( cortesias_evento_local( $evento ) );
	}
	$linhas[] = 'END:VEVENT';
	$linhas[] = 'END:VCALENDAR';

	return implode( "\r\n", array_map( 'cortesias_ics_dobrar', $linhas ) ) . "\r\n";
}

/** Envia o .ics como download e encerra. A inscrição já vem conferida pelo token. */
function cortesias_enviar_ics( $inscricao ) {
	$evento = cortesias_evento( $inscricao->evento_id );
	$ics    = cortesias_ics_conteudo( $evento, $inscricao );
	if ( null === $ics ) {
		wp_die( 'Este evento ainda não tem data e horários definidos.', 'Agenda', array( 'response' => 404 ) );
	}
	$nome = sanitize_title( $evento->nome );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( ( $nome ? $nome : 'evento' ) . '.ics' ) . '"' );
	echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
