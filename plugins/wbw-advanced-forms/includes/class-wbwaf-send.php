<?php
/**
 * What happens when a visitor sends a form, and the numbers of the analytics.
 *
 * The addresses below are open to everybody, because visitors who are not logged in send forms. They change nothing but add a submission.
 * There is no nonce: pages with forms are often kept by cache plugins for longer than a nonce lives. Instead the form carries a signed time.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Send {

	public static function init() {
		foreach ( array( 'send', 'stat' ) as $a ) {
			add_action( 'wp_ajax_wbwaf_' . $a, array( __CLASS__, $a ) );
			add_action( 'wp_ajax_nopriv_wbwaf_' . $a, array( __CLASS__, $a ) );
		}
	}

	/* ------------------------------------------------------------ the form in the Elementor data */

	private static function search( $list, $id ) {
		foreach ( is_array( $list ) ? $list : array() as $e ) {
			if ( ( $e['id'] ?? '' ) === $id && in_array( $e['widgetType'] ?? '', array( 'wbwaf_form', 'wbwaf_window' ), true ) ) {
				return $e;
			}
			$in = self::search( $e['elements'] ?? array(), $id );
			if ( $in ) {
				return $in;
			}
		}
		return null;
	}

	/** Settings of a form that this visitor may see, or null. */
	public static function form( $post, $id ) {
		$p = get_post( $post );
		if ( ! $p || ! preg_match( '/^[a-z0-9]{1,20}$/', $id ) || ( 'publish' !== $p->post_status && ! current_user_can( 'read_post', $p->ID ) ) || post_password_required( $p ) ) {
			return null;
		}
		$doc = \Elementor\Plugin::$instance->documents->get( $p->ID );
		$e   = $doc ? self::search( $doc->get_elements_data(), $id ) : null;
		$w   = $e ? \Elementor\Plugin::$instance->elements_manager->create_element_instance( $e ) : null;
		return $w ? $w->get_settings_for_display() : null;
	}

	/** '' or the reason why nobody can send this form now. */
	public static function closed( $s, $form ) {
		$say = static function ( $t ) use ( $s ) {
			return ! empty( $s['closed_text'] ) ? $s['closed_text'] : $t;
		};
		$now = wp_date( 'Y-m-d H:i' );
		if ( 'yes' === ( $s['members'] ?? '' ) && ! is_user_logged_in() ) {
			return $say( __( 'Please log in to use this form.', 'wbw-advanced-forms' ) );
		}
		if ( ! empty( $s['open_from'] ) && $now < $s['open_from'] ) {
			return $say( __( 'This form is not open yet.', 'wbw-advanced-forms' ) );
		}
		if ( ( ! empty( $s['open_to'] ) && $now > $s['open_to'] ) || ( (int) ( $s['max_all'] ?? 0 ) && 'yes' === ( $s['save'] ?? 'yes' ) && WBWAF_Store::count( array( 'form' => $form ) ) >= (int) $s['max_all'] ) ) {
			return $say( __( 'This form is closed.', 'wbw-advanced-forms' ) );
		}
		return '';
	}

	/* ------------------------------------------------------------ sending */

	private static function answer( $a, $js ) {
		if ( $js ) {
			status_header( 200 );
			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			echo wp_json_encode( $a );
			return;
		}
		if ( ! empty( $a['go'] ) ) {
			wp_redirect( $a['go'] ); // phpcs:ignore WordPress.Security.SafeRedirect -- the owner chose the address.
			return;
		}
		$h = '<p>' . esc_html( $a['msg'] ) . '</p>';
		foreach ( $a['errors'] ?? array() as $k => $e ) {
			$h .= '<p>' . esc_html( ( $a['labels'][ $k ] ?? '' ) . ' ' . $e ) . '</p>';
		}
		wp_die( wp_kses_post( $h ), esc_html__( 'Form', 'wbw-advanced-forms' ), array( 'response' => empty( $a['ok'] ) ? 400 : 200, 'back_link' => true ) );
	}

	/** Lets the visitor go on while the slow part runs. */
	private static function release() {
		ignore_user_abort( true );
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}
	}

	public static function send() {
		$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security -- every value is cleaned below; see the note at the top.
		$js   = ! empty( $p['js'] );
		$post = is_scalar( $p['post'] ?? null ) ? absint( $p['post'] ) : 0;
		$id   = is_string( $p['form'] ?? null ) ? $p['form'] : '';
		$t    = WBWAF_Fields::texts();
		$bad  = static function ( $msg, $errors = array(), $labels = array() ) use ( $js ) {
			self::answer( array( 'ok' => 0, 'msg' => $msg, 'errors' => $errors, 'labels' => $labels ), $js );
			exit;
		};
		$s = $post ? self::form( $post, $id ) : null;
		if ( ! $s ) {
			$bad( empty( $_POST ) && ! empty( $_SERVER['CONTENT_LENGTH'] ) ? $t['upload'] : __( 'This form no longer exists. Please load the page again.', 'wbw-advanced-forms' ) );
		}
		$shut = self::closed( $s, $id );
		if ( $shut ) {
			$bad( $shut );
		}

		$fields = WBWAF_Fields::all( $s );
		$raw    = is_array( $p['f'] ?? null ) ? $p['f'] : array();
		$values = array();
		foreach ( $fields as $f ) {
			if ( WBWAF_Fields::has_value( $f ) && 'file' !== $f['type'] ) {
				$values[ $f['key'] ] = WBWAF_Fields::read( $f, $raw[ $f['key'] ] ?? '' );
			}
		}
		foreach ( $fields as $f ) { // Conditions may ask whether a file was chosen.
			if ( 'file' === $f['type'] ) {
				$values[ $f['key'] ] = implode( ', ', array_map( 'sanitize_file_name', array_filter( (array) ( $_FILES['u']['name'][ $f['key'] ] ?? array() ), 'is_string' ) ) ); // phpcs:ignore WordPress.Security
			}
		}
		$on     = WBWAF_Fields::shown( $fields, $values );
		$errors = array();
		$labels = array();
		$found  = array();
		foreach ( $fields as $f ) {
			$k = $f['key'];
			if ( ! isset( $on[ $k ] ) || ! WBWAF_Fields::has_value( $f ) ) {
				continue;
			}
			$labels[ $k ] = WBWAF_Fields::label( $f );
			if ( 'file' === $f['type'] ) {
				$one = array();
				foreach ( array( 'name', 'tmp_name', 'error' ) as $x ) {
					$one[ $x ] = array_values( (array) ( $_FILES['u'][ $x ][ $k ] ?? array() ) ); // phpcs:ignore WordPress.Security
				}
				$r = WBWAF_Store::look( $f, $one );
				if ( is_string( $r ) ) {
					$errors[ $k ] = $r;
				} else {
					$found[ $k ] = $r;
				}
				continue;
			}
			$e = WBWAF_Fields::check( $f, $values[ $k ] );
			if ( '' !== $e ) {
				$errors[ $k ] = $e;
			}
		}
		$errors = (array) apply_filters( 'wbwaf_errors', $errors, $values, $s, $id );
		if ( $errors ) {
			WBWAF_Store::bump( $id, 'error' );
			$bad( ! empty( $s['msg_check'] ) ? $s['msg_check'] : $t['check'], $errors, $labels );
		}
		$stop = WBWAF_Spam::stop( $id, $s, $p );
		if ( $stop ) {
			$bad( $stop[1], $stop[0] ? array( $stop[0] => $stop[1] ) : array() );
		}

		$data  = array();
		$files = array();
		$email = '';
		foreach ( $fields as $f ) {
			$k = $f['key'];
			if ( ! isset( $on[ $k ] ) || ! WBWAF_Fields::has_value( $f ) ) {
				continue;
			}
			$v = $values[ $k ];
			if ( 'file' === $f['type'] ) {
				$v = $found[ $k ];
			} elseif ( 'email' === $f['type'] && ! $email ) {
				$email = $v;
			}
			$data[] = array( 'key' => $k, 'label' => $labels[ $k ] ? $labels[ $k ] : $k, 'type' => $f['type'], 'value' => $v, 'text' => WBWAF_Fields::show( $f, $v ) );
		}
		$name = trim( (string) ( $s['form_name'] ?? '' ) );
		$name = '' !== $name ? sanitize_text_field( $name ) : __( 'Form', 'wbw-advanced-forms' );
		$page = is_scalar( $p['page'] ?? null ) ? absint( $p['page'] ) : 0;
		$page = $page && is_post_publicly_viewable( $page ) ? $page : $post;
		$spam = WBWAF_Spam::smells( $id, $s, $p, $data, $email );
		$save = 'yes' === ( $s['save'] ?? 'yes' );
		foreach ( $data as $i => $d ) {
			if ( 'file' === $d['type'] ) {
				$kept                = $spam ? array() : WBWAF_Store::keep( $d['value'] );
				$data[ $i ]['value'] = $kept;
				if ( ! $spam && count( $kept ) < count( $d['value'] ) ) {
					WBWAF_Store::drop_files( array_merge( $files, $kept ) );
					$bad( $t['upload'], array( $d['key'] => $t['upload'] ) );
				}
				$files = array_merge( $files, $kept );
			}
		}
		$c = array( 'data' => $data, 'email' => $email, 'form' => $name, 'title' => wp_specialchars_decode( wp_strip_all_tags( get_the_title( $page ) ), ENT_QUOTES ), 'url' => (string) get_permalink( $page ), 'site' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'id' => 0, 'keys' => array_column( $fields, 'key' ) );
		if ( $save ) {
			$info    = array_filter( array( 'url' => $c['url'], 'post' => $post, 'ip' => WBWAF_Spam::ip_to_keep(), 'why' => $spam ) );
			$c['id'] = WBWAF_Store::add( $id, $name, $email, $data, $info, $spam ? 'spam' : 'new' );
		}
		$log  = array();
		$sent = 0;
		if ( ! $spam ) {
			foreach ( is_array( $s['mails'] ?? null ) ? $s['mails'] : array() as $m ) {
				if ( ! $save ) {
					$m['attach'] = 'yes'; // Else the files would be lost.
				}
				$r     = WBWAF_Mail::send( $m, $c, $files );
				$sent += $r ? 1 : 0;
				if ( null !== $r ) {
					/* translators: %s: receiver of an e-mail */
					$log[] = sprintf( $r ? __( 'E-mail to %s: handed over for sending', 'wbw-advanced-forms' ) : __( 'E-mail to %s: could not be sent. Check the e-mail settings of your website, for example with an SMTP plugin.', 'wbw-advanced-forms' ), empty( $m['to'] ) ? get_option( 'admin_email' ) : $m['to'] );
				}
			}
			$others = array_diff( (array) ( $s['connect'] ?? array() ), array( '' ) );
			if ( ! $c['id'] && ! $sent && ! $others ) { // Nobody would ever read it, so the visitor must know.
				WBWAF_Store::drop_files( $files );
				$bad( ! empty( $s['msg_failed'] ) ? $s['msg_failed'] : $t['failed'] );
			}
			WBWAF_Store::bump( $id, 'send' );
		}
		$go = 'go' === ( $s['after'] ?? '' ) && ! empty( $s['go']['url'] ) ? esc_url_raw( WBWAF_Mail::fill( $s['go']['url'], $c, 'url' ), array( 'http', 'https' ) ) : '';
		$rest = static function () use ( $spam, $log, $s, $c, $id, $save, $files ) {
			if ( ! $spam ) {
				$log = array_merge( $log, WBWAF_Connect::run( $s, $c ) );
				do_action( 'wbwaf_sent', $c, $s, $id );
			}
			WBWAF_Store::note( $c['id'], $log );
			if ( ! $save ) {
				WBWAF_Store::drop_files( $files );
			}
		};
		if ( ! $js ) { // The answer page ends the request.
			$rest();
		}
		self::answer( array( 'ok' => 1, 'msg' => WBWAF_Mail::fill( ! empty( $s['msg_ok'] ) ? $s['msg_ok'] : __( 'Thank you. Your message has been sent.', 'wbw-advanced-forms' ), $c ), 'go' => $go ), $js );
		if ( $js ) {
			self::release();
			$rest();
		}
		exit;
	}

	/* ------------------------------------------------------------ analytics */

	/** Counts "seen", "started" and the field where somebody stopped. No address, no cookie, no answers. */
	public static function stat() {
		$get  = static function ( $k ) {
			return isset( $_POST[ $k ] ) && is_scalar( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		};
		$what = $get( 'what' );
		if ( in_array( $what, array( 'view', 'start', 'left' ), true ) ) {
			$s = self::form( absint( $get( 'post' ) ), $get( 'form' ) );
			if ( $s && 'yes' === ( $s['stats'] ?? 'yes' ) ) {
				if ( 'left' !== $what ) {
					WBWAF_Store::bump( $get( 'form' ), $what );
				} elseif ( in_array( $get( 'field' ), array_column( WBWAF_Fields::all( $s ), 'key' ), true ) ) {
					WBWAF_Store::bump( $get( 'form' ), 'left:' . substr( $get( 'field' ), 0, 50 ) );
				}
			}
		}
		status_header( 204 );
		exit;
	}
}
