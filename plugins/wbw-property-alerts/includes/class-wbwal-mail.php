<?php
/**
 * The emails: new matching homes, confirm your alert, and price drop / sold for saved homes.
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Mail {

	public static function link( $do, $s ) {
		return add_query_arg( array( 'wbwal' => $do, 't' => $s['token'] ), home_url( '/' ) );
	}

	/** One property as an email card (tables, so every mail app shows it right). */
	public static function card( $id, $note = '' ) {
		$d = class_exists( 'WBWPM_Data' ) ? WBWPM_Data::get( $id ) : null;
		if ( ! $d ) {
			return '';
		}
		$a     = WBWAL_Core::options()['accent'];
		$img   = $d['image_id'] ? wp_get_attachment_image_url( $d['image_id'], 'medium_large' ) : '';
		$facts = array();
		if ( $d['bedrooms'] ) {
			/* translators: %s: number */
			$facts[] = sprintf( __( '%s beds', 'wbw-property-alerts' ), $d['bedrooms'] );
		}
		if ( $d['bathrooms'] ) {
			/* translators: %s: number */
			$facts[] = sprintf( __( '%s baths', 'wbw-property-alerts' ), $d['bathrooms'] );
		}
		if ( $d['size'] ) {
			$facts[] = number_format_i18n( (float) $d['size'] ) . ' ' . $d['size_unit'];
		}
		$h  = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;background:#fff"><tr>';
		$h .= $img ? '<td width="200" style="width:200px;vertical-align:top"><a href="' . esc_url( $d['url'] ) . '"><img src="' . esc_url( $img ) . '" width="200" alt="" style="display:block;width:200px;height:150px;object-fit:cover;border:0"></a></td>' : '';
		$h .= '<td style="padding:14px 16px;vertical-align:top;font-family:Arial,Helvetica,sans-serif">';
		$h .= $note ? '<div style="display:inline-block;margin:0 0 6px;padding:3px 9px;border-radius:99px;background:' . esc_attr( $a ) . ';color:#fff;font-size:12px;font-weight:bold">' . esc_html( $note ) . '</div>' : '';
		$h .= '<div style="font-size:19px;font-weight:bold;color:' . esc_attr( $a ) . '">' . esc_html( trim( wp_strip_all_tags( $d['price_html'] ) ) ) . '</div>';
		$h .= '<a href="' . esc_url( $d['url'] ) . '" style="display:block;margin:4px 0;color:#0f172a;font-size:16px;font-weight:bold;text-decoration:none">' . esc_html( $d['title'] ) . '</a>';
		$h .= $d['location'] ? '<div style="color:#64748b;font-size:14px">' . esc_html( $d['location'] ) . '</div>' : '';
		$h .= $facts ? '<div style="margin-top:6px;color:#334155;font-size:14px">' . esc_html( implode( ' · ', $facts ) ) . '</div>' : '';
		$h .= '</td></tr></table>';
		return $h;
	}

	public static function wrap( $title, $inner, $foot = '' ) {
		$a    = WBWAL_Core::options()['accent'];
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$h    = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head><body style="margin:0;padding:0;background:#f1f5f9">';
		$h   .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9"><tr><td align="center" style="padding:24px 12px">';
		$h   .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;font-family:Arial,Helvetica,sans-serif;color:#0f172a">';
		$h   .= '<tr><td style="padding:22px 24px;border-radius:16px 16px 0 0;background:' . esc_attr( $a ) . ';color:#fff"><div style="font-size:14px;opacity:.85">' . esc_html( $site ) . '</div><div style="margin-top:4px;font-size:22px;font-weight:bold;line-height:1.3">' . esc_html( $title ) . '</div></td></tr>';
		$h   .= '<tr><td style="padding:22px 24px;background:#f8fafc;border-radius:0 0 16px 16px">' . $inner . '</td></tr>';
		$h   .= '<tr><td style="padding:16px 8px;color:#64748b;font-size:12px;line-height:1.6;text-align:center">' . $foot . '</td></tr>';
		return $h . '</table></td></tr></table></body></html>';
	}

	private static function button( $url, $label ) {
		return '<p style="margin:8px 0 0"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:13px 24px;border-radius:10px;background:' . esc_attr( WBWAL_Core::options()['accent'] ) . ';color:#fff;font-weight:bold;font-size:15px;text-decoration:none">' . esc_html( $label ) . '</a></p>';
	}

	private static function foot( $s, $why ) {
		$f  = esc_html( $why ) . '<br>';
		$f .= '<a href="' . esc_url( WBWAL_Front::manage_url( $s ) ) . '" style="color:#475569">' . esc_html__( 'Manage my alerts', 'wbw-property-alerts' ) . '</a> · ';
		$f .= '<a href="' . esc_url( self::link( 'stop', $s ) ) . '" style="color:#475569">' . esc_html__( 'Stop this alert', 'wbw-property-alerts' ) . '</a> · ';
		$f .= '<a href="' . esc_url( self::link( 'stopall', $s ) ) . '" style="color:#475569">' . esc_html__( 'Stop all emails like this', 'wbw-property-alerts' ) . '</a>';
		return $f;
	}

	public static function send( $to, $subject, $html, $unsub = '' ) {
		$o       = WBWAL_Core::options();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $o['from_name'] ) {
			$headers[] = 'From: ' . str_replace( array( "\r", "\n", '"' ), '', $o['from_name'] ) . ' <' . get_option( 'admin_email' ) . '>';
		}
		if ( $unsub ) {
			$headers[] = 'List-Unsubscribe: <' . esc_url_raw( $unsub ) . '>';
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}
		return wp_mail( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $html, $headers );
	}

	/** Body of the "new matches" email (also used for the preview in the settings). */
	public static function matches_html( $s, $ids, $total ) {
		$o     = WBWAL_Core::options();
		$inner = '<p style="margin:0 0 6px;font-size:16px">' . esc_html( $o['intro'] ) . '</p>';
		$inner .= '<p style="margin:0 0 18px;font-size:14px;color:#475569"><strong style="color:#0f172a">' . esc_html( $s['name'] ) . '</strong></p>';
		foreach ( $ids as $id ) {
			$inner .= self::card( $id, __( 'New', 'wbw-property-alerts' ) );
		}
		/* translators: %d: number of homes */
		$label = $total > count( $ids ) ? sprintf( _n( 'See all %d new home', 'See all %d new homes', $total, 'wbw-property-alerts' ), $total ) : __( 'See the search', 'wbw-property-alerts' );
		$inner .= self::button( WBWAL_Core::search_url( $s ), $label );
		$freq   = WBWAL_Core::frequencies()[ $s['frequency'] ] ?? '';
		/* translators: 1: alert name, 2: how often */
		return self::wrap( self::subject( $s, $total ), $inner, self::foot( $s, sprintf( __( 'You get this email because you saved the search "%1$s" (%2$s).', 'wbw-property-alerts' ), $s['name'], mb_strtolower( $freq ) ) ) );
	}

	public static function subject( $s, $total ) {
		$sub = str_replace( array( '{count}', '{search}', '{site}' ), array( number_format_i18n( $total ), $s['name'], wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), WBWAL_Core::options()['subject'] );
		return 1 === (int) $total ? str_replace( __( 'new homes', 'wbw-property-alerts' ), __( 'new home', 'wbw-property-alerts' ), $sub ) : $sub;
	}

	public static function matches( $s, $ids, $total ) {
		return self::send( $s['email'], self::subject( $s, $total ), self::matches_html( $s, $ids, $total ), self::link( 'stop', $s ) );
	}

	public static function confirm( $s ) {
		$inner  = '<p style="margin:0 0 12px;font-size:16px">' . esc_html__( 'Please confirm that you want emails about new homes for this search:', 'wbw-property-alerts' ) . '</p>';
		$inner .= '<p style="margin:0 0 18px;padding:12px 14px;border-radius:10px;background:#fff;border:1px solid #e2e8f0;font-size:15px"><strong>' . esc_html( $s['name'] ) . '</strong><br><span style="color:#64748b">' . esc_html( WBWAL_Core::frequencies()[ $s['frequency'] ] ?? '' ) . '</span></p>';
		$inner .= self::button( self::link( 'confirm', $s ), __( 'Yes, start my alert', 'wbw-property-alerts' ) );
		$inner .= '<p style="margin:18px 0 0;color:#64748b;font-size:13px">' . esc_html__( 'Did not ask for this? Just ignore this email. Nothing will be sent and the request is deleted after 7 days.', 'wbw-property-alerts' ) . '</p>';
		return self::send( $s['email'], __( 'Please confirm your property alert', 'wbw-property-alerts' ), self::wrap( __( 'Confirm your property alert', 'wbw-property-alerts' ), $inner ) );
	}

	/** Price drops and sold / rented / removed homes the user saved. */
	public static function changes( $user, $items ) {
		if ( ! $user || ! $items ) {
			return false;
		}
		// A token for the links: the newest alert of this person, or a fresh hidden one.
		$mine = WBWAL_Store::mine( $user->ID, $user->user_email );
		$s    = $mine ? $mine[0] : null;
		if ( ! $s ) {
			$id = WBWAL_Store::create( array( 'user_id' => $user->ID, 'email' => $user->user_email, 'name' => __( 'Saved homes', 'wbw-property-alerts' ), 'filters' => array( 'ids_only' => 1 ), 'frequency' => 'off', 'confirmed' => 1 ) );
			$s  = WBWAL_Store::get( $id );
		}
		$drops = 0;
		$inner = '<p style="margin:0 0 16px;font-size:16px">' . esc_html( sprintf( /* translators: %s: name */ __( 'Hello %s, news about homes you saved:', 'wbw-property-alerts' ), $user->first_name ? $user->first_name : $user->display_name ) ) . '</p>';
		foreach ( $items as $id => $c ) {
			if ( 'drop' === $c['kind'] ) {
				++$drops;
				$pct   = $c['old'] > 0 ? round( ( $c['old'] - $c['new'] ) / $c['old'] * 100 ) : 0;
				$cur   = function_exists( 'wbw_pm_options' ) ? wbw_pm_options()['currency'] : '';
				/* translators: 1: percent, 2: old price */
				$inner .= self::card( $id, sprintf( __( 'Price down %1$s%% (was %2$s)', 'wbw-property-alerts' ), $pct, trim( $cur . ' ' . number_format_i18n( $c['old'] ) ) ) );
			} elseif ( 'gone' === $c['kind'] ) {
				$inner .= '<p style="margin:0 0 12px;padding:12px 14px;border-radius:10px;background:#fff;border:1px solid #e2e8f0">' . esc_html( sprintf( /* translators: %s: title */ __( '"%s" is no longer listed.', 'wbw-property-alerts' ), get_the_title( $id ) ) ) . '</p>';
			} else {
				$inner .= self::card( $id, 'rented' === $c['kind'] ? __( 'Rented', 'wbw-property-alerts' ) : __( 'Sold', 'wbw-property-alerts' ) );
			}
		}
		$fav    = class_exists( 'WBWFAV_Core' ) && (int) WBWFAV_Core::options()['page'] ? get_permalink( (int) WBWFAV_Core::options()['page'] ) : home_url( '/' );
		$inner .= self::button( $fav, __( 'See my saved homes', 'wbw-property-alerts' ) );
		$foot   = esc_html__( 'You get this email because you saved these homes.', 'wbw-property-alerts' ) . '<br><a href="' . esc_url( self::link( 'favoff', $s ) ) . '" style="color:#475569">' . esc_html__( 'No more emails about saved homes', 'wbw-property-alerts' ) . '</a>';
		$sub    = $drops ? __( 'Price drop on a home you saved', 'wbw-property-alerts' ) : __( 'News about a home you saved', 'wbw-property-alerts' );
		return self::send( $user->user_email, $sub, self::wrap( $sub, $inner, $foot ), self::link( 'favoff', $s ) );
	}
}
