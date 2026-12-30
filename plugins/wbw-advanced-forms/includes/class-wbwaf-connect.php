<?php
/**
 * Connections to other services: webhook, Google Sheets, HubSpot, Mailchimp and Brevo. Others can be added with the filter "wbwaf_connections".
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Connect {

	/**
	 * Key => name, is it ready for this form, what sends. 'send' gets ( $s, $c ) and returns a response of wp_remote_*, a text with an error, or true.
	 */
	public static function all() {
		$o = WBWAF_Options::get();
		return (array) apply_filters(
			'wbwaf_connections',
			array(
				'webhook'   => array( 'name' => __( 'Webhook', 'wbw-advanced-forms' ), 'ready' => true, 'send' => array( __CLASS__, 'webhook' ) ),
				'sheet'     => array( 'name' => 'Google Sheets', 'ready' => true, 'send' => array( __CLASS__, 'sheet' ) ),
				'hubspot'   => array( 'name' => 'HubSpot', 'ready' => '' !== $o['hubspot'], 'send' => array( __CLASS__, 'hubspot' ) ),
				'mailchimp' => array( 'name' => 'Mailchimp', 'ready' => '' !== $o['mailchimp'], 'send' => array( __CLASS__, 'mailchimp' ) ),
				'brevo'     => array( 'name' => 'Brevo', 'ready' => '' !== $o['brevo'], 'send' => array( __CLASS__, 'brevo' ) ),
			)
		);
	}

	public static function names() {
		return wp_list_pluck( self::all(), 'name' );
	}

	/** Sends a submission to every chosen service and returns lines for the log. */
	public static function run( $s, $c ) {
		$log = array();
		$all = self::all();
		foreach ( (array) ( $s['connect'] ?? array() ) as $k ) {
			if ( ! isset( $all[ $k ] ) ) {
				continue;
			}
			$need = strtolower( trim( (string) ( $s['consent'] ?? '' ) ) );
			if ( '' !== $need && ! in_array( $k, array( 'webhook', 'sheet' ), true ) && empty( self::by( $c )[ $need ] ) ) {
				$log[] = $all[ $k ]['name'] . ': ' . __( 'not sent, because the visitor did not agree', 'wbw-advanced-forms' );
				continue;
			}
			if ( ! $all[ $k ]['ready'] ) {
				$log[] = $all[ $k ]['name'] . ': ' . __( 'not sent, because the key is missing under Forms > Settings', 'wbw-advanced-forms' );
				continue;
			}
			try {
				$r = call_user_func( $all[ $k ]['send'], $s, $c );
			} catch ( \Throwable $e ) {
				$r = $e->getMessage();
			}
			$log[] = $all[ $k ]['name'] . ': ' . self::result( $r );
		}
		return $log;
	}

	private static function result( $r ) {
		if ( is_wp_error( $r ) ) {
			return $r->get_error_message();
		}
		if ( ! is_array( $r ) ) {
			return true === $r ? __( 'sent', 'wbw-advanced-forms' ) : (string) $r;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( $code >= 200 && $code < 300 ) {
			return __( 'sent', 'wbw-advanced-forms' );
		}
		/* translators: 1: number, 2: answer of the service */
		return sprintf( __( 'error %1$d: %2$s', 'wbw-advanced-forms' ), $code, mb_substr( wp_strip_all_tags( wp_remote_retrieve_body( $r ) ), 0, 200 ) );
	}

	/** Field => answer as text. For a checkbox: "1" or "". */
	private static function by( $c ) {
		$out = array();
		foreach ( $c['data'] as $d ) {
			$out[ $d['key'] ] = 'accept' === $d['type'] ? (string) $d['value'] : $d['text'];
		}
		return $out;
	}

	/** Lines "NAME = field" of the owner, filled with the answers. "mailchimp: NAME = field" counts only for that service. */
	private static function mapped( $s, $c, $for ) {
		$by  = self::by( $c );
		$out = array();
		foreach ( preg_split( '/\R/', (string) ( $s['map'] ?? '' ) ) as $l ) {
			if ( preg_match( '/^\s*(hubspot|mailchimp|brevo)\s*:(.*)$/i', $l, $m ) ) {
				if ( strtolower( $m[1] ) !== $for ) {
					continue;
				}
				$l = $m[2];
			}
			$p = array_map( 'trim', explode( '=', $l, 2 ) );
			$k = strtolower( trim( $p[1] ?? '', '{} ' ) );
			if ( 2 === count( $p ) && '' !== $p[0] && '' !== ( $by[ $k ] ?? '' ) ) {
				$out[ $p[0] ] = $by[ $k ];
			}
		}
		return $out;
	}

	private static function email( $c ) {
		return $c['email'] ? $c['email'] : null;
	}

	private static function json( $url, $body, $head = array(), $method = 'POST', $safe = false ) {
		$a = array( 'method' => $method, 'timeout' => 12, 'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ) + $head, 'body' => is_string( $body ) ? $body : wp_json_encode( $body ) );
		return $safe ? wp_safe_remote_request( $url, $a ) : wp_remote_request( $url, $a );
	}

	public static function webhook( $s, $c ) {
		$url = esc_url_raw( trim( (string) ( $s['hook_url'] ?? '' ) ), array( 'http', 'https' ) );
		if ( ! $url ) {
			return __( 'the address is missing', 'wbw-advanced-forms' );
		}
		$fields = array();
		foreach ( $c['data'] as $d ) {
			$fields[ $d['key'] ] = array( 'label' => $d['label'], 'type' => $d['type'], 'value' => 'file' === $d['type'] ? $d['text'] : $d['value'], 'text' => $d['text'] );
		}
		$body = wp_json_encode( array( 'form' => $c['form'], 'number' => $c['id'], 'date' => gmdate( 'c' ), 'page' => $c['url'], 'title' => $c['title'], 'values' => self::by( $c ), 'fields' => $fields ) );
		$key  = trim( (string) ( $s['hook_key'] ?? '' ) );
		return self::json( $url, $body, '' !== $key ? array( 'X-WBW-Signature' => 'sha256=' . hash_hmac( 'sha256', $body, $key ) ) : array(), 'POST', true );
	}

	/** To the small script that the owner has put into the spreadsheet. It answers with "ok". */
	public static function sheet( $s, $c ) {
		$url = trim( (string) ( $s['sheet_url'] ?? '' ) );
		if ( ! preg_match( '~^https://script\.google\.com/macros/s/[\w-]+/exec$~', $url ) ) {
			return __( 'the address of the script must look like https://script.google.com/macros/s/…/exec', 'wbw-advanced-forms' );
		}
		$row = array( __( 'Date', 'wbw-advanced-forms' ) => wp_date( 'Y-m-d H:i:s' ) );
		foreach ( $c['data'] as $d ) {
			$row[ $d['label'] ? $d['label'] : $d['key'] ] = WBWAF_Store::cell( $d['text'] );
		}
		$r = self::json( $url, array( 'sheet' => $c['form'], 'row' => $row ) );
		return is_array( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) && 'ok' !== trim( wp_remote_retrieve_body( $r ) ) ? __( 'the script did not answer. Deploy it again as a web app with access for “Anyone”.', 'wbw-advanced-forms' ) : $r;
	}

	public static function sheet_script() {
		return "function doPost(e) {\n  var d = JSON.parse(e.postData.contents);\n  var lock = LockService.getScriptLock();\n  lock.waitLock(20000);\n  var file = SpreadsheetApp.getActiveSpreadsheet();\n  var sheet = file.getSheetByName(d.sheet) || file.insertSheet(d.sheet);\n  var head = sheet.getLastColumn() ? sheet.getRange(1, 1, 1, sheet.getLastColumn()).getValues()[0] : [];\n  Object.keys(d.row).forEach(function (k) { if (head.indexOf(k) < 0) { head.push(k); } });\n  sheet.getRange(1, 1, 1, head.length).setValues([head]);\n  sheet.appendRow(head.map(function (k) { return k in d.row ? d.row[k] : ''; }));\n  lock.releaseLock();\n  return ContentService.createTextOutput('ok');\n}";
	}

	public static function hubspot( $s, $c ) {
		if ( ! self::email( $c ) ) {
			return __( 'no e-mail address in this submission', 'wbw-advanced-forms' );
		}
		$head = array( 'Authorization' => 'Bearer ' . WBWAF_Options::get( 'hubspot' ) );
		$body = array( 'properties' => array( 'email' => $c['email'] ) + self::mapped( $s, $c, 'hubspot' ) );
		$r    = self::json( 'https://api.hubapi.com/crm/v3/objects/contacts', $body, $head );
		if ( ! is_wp_error( $r ) && 409 === (int) wp_remote_retrieve_response_code( $r ) ) {
			$r = self::json( 'https://api.hubapi.com/crm/v3/objects/contacts/' . rawurlencode( $c['email'] ) . '?idProperty=email', $body, $head, 'PATCH' );
		}
		return $r;
	}

	public static function mailchimp( $s, $c ) {
		$key  = (string) WBWAF_Options::get( 'mailchimp' );
		$list = preg_replace( '/\W/', '', (string) ( $s['mc_list'] ?? '' ) );
		if ( ! preg_match( '/-([a-z]{2,4}\d{1,3})$/', $key, $m ) ) {
			return __( 'the key must end like -us12', 'wbw-advanced-forms' );
		}
		if ( ! $list || ! self::email( $c ) ) {
			return __( 'the audience number or the e-mail address is missing', 'wbw-advanced-forms' );
		}
		$body = array( 'email_address' => $c['email'], 'status_if_new' => 'no' === ( $s['mc_confirm'] ?? '' ) ? 'subscribed' : 'pending' );
		$map  = self::mapped( $s, $c, 'mailchimp' );
		if ( $map ) {
			$body['merge_fields'] = $map;
		}
		return self::json( 'https://' . $m[1] . '.api.mailchimp.com/3.0/lists/' . $list . '/members/' . md5( strtolower( $c['email'] ) ), $body, array( 'Authorization' => 'Basic ' . base64_encode( 'wbw:' . $key ) ), 'PUT' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	public static function brevo( $s, $c ) {
		if ( ! self::email( $c ) ) {
			return __( 'no e-mail address in this submission', 'wbw-advanced-forms' );
		}
		$body  = array( 'email' => $c['email'], 'updateEnabled' => true );
		$lists = array_values( array_filter( array_map( 'absint', explode( ',', (string) ( $s['brevo_list'] ?? '' ) ) ) ) );
		$map   = self::mapped( $s, $c, 'brevo' );
		if ( $lists ) {
			$body['listIds'] = $lists;
		}
		if ( $map ) {
			$body['attributes'] = $map;
		}
		return self::json( 'https://api.brevo.com/v3/contacts', $body, array( 'api-key' => WBWAF_Options::get( 'brevo' ), 'Accept' => 'application/json' ) );
	}
}
