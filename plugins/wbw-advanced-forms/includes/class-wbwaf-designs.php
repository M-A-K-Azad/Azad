<?php
/**
 * Ready-made forms and pages.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Designs extends WBWAF_Kit {

	/** Key => kind, name. */
	public static function all() {
		return array(
			'page-contact' => array( 'page', __( 'Contact page', 'wbw-advanced-forms' ) ),
			'page-quote'   => array( 'page', __( 'Page for a free offer', 'wbw-advanced-forms' ) ),
			'contact'      => array( 'form', __( 'Contact form', 'wbw-advanced-forms' ) ),
			'quote'        => array( 'form', __( 'Offer in three steps', 'wbw-advanced-forms' ) ),
			'booking'      => array( 'form', __( 'Appointment', 'wbw-advanced-forms' ) ),
			'job'          => array( 'form', __( 'Job application with files', 'wbw-advanced-forms' ) ),
			'feedback'     => array( 'form', __( 'Feedback with stars', 'wbw-advanced-forms' ) ),
			'event'        => array( 'form', __( 'Event registration', 'wbw-advanced-forms' ) ),
			'news'         => array( 'form', __( 'Newsletter in one row', 'wbw-advanced-forms' ) ),
			'callback'     => array( 'form', __( 'Call-back in a window', 'wbw-advanced-forms' ) ),
		);
	}

	/** Fields as short rows: type, short name, label, required, width, more. */
	private static function fields( $rows ) {
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = array( '_id' => self::id(), 'type' => $r[0], 'key' => $r[1], 'label' => $r[2], 'need' => empty( $r[3] ) ? '' : 'yes', 'w' => (string) ( $r[4] ?? 100 ), 'w_mobile' => '100' ) + ( $r[5] ?? array() );
		}
		return $out;
	}

	private static function when( $field, $value, $op = 'is' ) {
		return array( 'cond' => 'yes', 'cond_do' => 'show', 'cond_all' => 'all', 'if1' => $field, 'op1' => $op, 'val1' => $value );
	}

	private static function consent() {
		$url = get_privacy_policy_url();
		return array( 'accept', 'consent', __( 'Privacy', 'wbw-advanced-forms' ), 1, 100, array( 'text' => $url ? sprintf( /* translators: %s: link */ __( 'I agree that my details are stored to answer me. See the %s.', 'wbw-advanced-forms' ), '<a href="' . esc_url( $url ) . '">' . esc_html__( 'privacy policy', 'wbw-advanced-forms' ) . '</a>' ) : __( 'I agree that my details are stored to answer me.', 'wbw-advanced-forms' ) ) );
	}

	private static function mail( $title, $more = array() ) {
		return $more + array( '_id' => self::id(), 'title' => $title, 'to' => '', 'subject' => __( 'New message from {site}', 'wbw-advanced-forms' ), 'text' => '{all}', 'reply' => '{email}' );
	}

	private static function form( $name, $rows, $more = array(), $widget = 'form' ) {
		return self::w( $widget, $more + array( 'form_name' => $name, 'fields' => self::fields( $rows ), 'mails' => array( self::mail( __( 'To us', 'wbw-advanced-forms' ) ) ) ) );
	}

	private static function one( $key ) {
		$name  = array( 'text', 'name', __( 'Name', 'wbw-advanced-forms' ), 1, 50 );
		$mail  = array( 'email', 'email', __( 'E-mail', 'wbw-advanced-forms' ), 1, 50 );
		$thank = self::mail( __( 'To the visitor', 'wbw-advanced-forms' ), array( 'to' => '{email}', 'subject' => __( 'We have your message', 'wbw-advanced-forms' ), 'text' => __( 'Hello {name},', 'wbw-advanced-forms' ) . "\n\n" . __( 'thank you for your message. We will answer you soon.', 'wbw-advanced-forms' ) . "\n\n{all}", 'reply' => '' ) );
		$both  = array( 'mails' => array( self::mail( __( 'To us', 'wbw-advanced-forms' ) ), $thank ) );
		switch ( $key ) {
			case 'quote':
				return self::form(
					__( 'Offer', 'wbw-advanced-forms' ),
					array(
						array( 'step', 'what', __( 'Your project', 'wbw-advanced-forms' ) ),
						array( 'radio', 'topic', __( 'What do you need?', 'wbw-advanced-forms' ), 1, 100, array( 'options' => implode( "\n", array( __( 'Website', 'wbw-advanced-forms' ), __( 'Online shop', 'wbw-advanced-forms' ), __( 'Something else', 'wbw-advanced-forms' ) ) ), 'shape' => 'cards' ) ),
						array( 'number', 'products', __( 'About how many products?', 'wbw-advanced-forms' ), 0, 50, array( 'min' => 1 ) + self::when( 'topic', __( 'Online shop', 'wbw-advanced-forms' ) ) ),
						array( 'text', 'other', __( 'What is it about?', 'wbw-advanced-forms' ), 1, 100, self::when( 'topic', __( 'Something else', 'wbw-advanced-forms' ) ) ),
						array( 'step', 'details', __( 'Details', 'wbw-advanced-forms' ) ),
						array( 'range', 'budget', __( 'Your budget', 'wbw-advanced-forms' ), 0, 100, array( 'min' => 500, 'max' => 10000, 'step' => 500, 'unit' => get_option( 'woocommerce_currency', 'USD' ), 'std' => '2000' ) ),
						array( 'date', 'start', __( 'When should it start?', 'wbw-advanced-forms' ), 0, 50, array( 'day_from' => 'today' ) ),
						array( 'file', 'files', __( 'Drafts or examples', 'wbw-advanced-forms' ), 0, 100, array( 'files' => array( 'images', 'documents' ), 'max' => 3 ) ),
						array( 'step', 'you', __( 'About you', 'wbw-advanced-forms' ) ),
						$name,
						$mail,
						array( 'tel', 'phone', __( 'Phone', 'wbw-advanced-forms' ), 0, 50 ),
						array( 'textarea', 'message', __( 'Anything else?', 'wbw-advanced-forms' ), 0, 100, array( 'rows' => 4 ) ),
						self::consent(),
					),
					array( 'send' => __( 'Ask for an offer', 'wbw-advanced-forms' ), 'btn' => 'end' ) + $both
				);
			case 'booking':
				return self::form(
					__( 'Appointment', 'wbw-advanced-forms' ),
					array(
						array( 'select', 'service', __( 'Service', 'wbw-advanced-forms' ), 1, 100, array( 'options' => implode( "\n", array( __( 'First consultation', 'wbw-advanced-forms' ), __( 'Haircut', 'wbw-advanced-forms' ), __( 'Massage', 'wbw-advanced-forms' ) ) ) ) ),
						array( 'date', 'date', __( 'Date', 'wbw-advanced-forms' ), 1, 50, array( 'day_from' => '+1', 'day_to' => '+60', 'days_off' => array( '0' ), 'help' => __( 'Closed on Sundays.', 'wbw-advanced-forms' ) ) ),
						array( 'time', 'time', __( 'Time', 'wbw-advanced-forms' ), 1, 50, array( 'time_from' => '09:00', 'time_to' => '18:00', 'help' => __( 'Between 9:00 and 18:00.', 'wbw-advanced-forms' ) ) ),
						$name,
						array( 'tel', 'phone', __( 'Phone', 'wbw-advanced-forms' ), 1, 50 ),
						array( 'email', 'email', __( 'E-mail', 'wbw-advanced-forms' ), 1, 100 ),
						self::consent(),
					),
					array( 'send' => __( 'Ask for this appointment', 'wbw-advanced-forms' ), 'btn' => 'full', 'msg_ok' => __( 'Thank you, {name}. We will confirm your appointment by e-mail.', 'wbw-advanced-forms' ) ) + $both
				);
			case 'job':
				return self::form(
					__( 'Job application', 'wbw-advanced-forms' ),
					array(
						array( 'text', 'first_name', __( 'First name', 'wbw-advanced-forms' ), 1, 50 ),
						array( 'text', 'last_name', __( 'Last name', 'wbw-advanced-forms' ), 1, 50 ),
						$mail,
						array( 'tel', 'phone', __( 'Phone', 'wbw-advanced-forms' ), 0, 50 ),
						array( 'select', 'job', __( 'Job', 'wbw-advanced-forms' ), 1, 100, array( 'options' => implode( "\n", array( __( 'Sales assistant', 'wbw-advanced-forms' ), __( 'Designer', 'wbw-advanced-forms' ), __( 'Apprentice', 'wbw-advanced-forms' ) ) ) ) ),
						array( 'file', 'cv', __( 'CV', 'wbw-advanced-forms' ), 1, 50, array( 'files' => array( 'documents' ), 'max' => 1 ) ),
						array( 'file', 'more', __( 'Other documents', 'wbw-advanced-forms' ), 0, 50, array( 'files' => array( 'documents', 'images' ), 'max' => 5 ) ),
						array( 'textarea', 'why', __( 'Why would you like to work with us?', 'wbw-advanced-forms' ), 0, 100, array( 'max' => 2000 ) ),
						self::consent(),
					),
					array( 'send' => __( 'Send application', 'wbw-advanced-forms' ), 'look' => 'soft', 'mails' => array( self::mail( __( 'To us', 'wbw-advanced-forms' ), array( 'attach' => 'yes', 'subject' => __( 'Application: {first_name} {last_name}', 'wbw-advanced-forms' ) ) ) ) )
				);
			case 'feedback':
				return self::form(
					__( 'Feedback', 'wbw-advanced-forms' ),
					array(
						array( 'rating', 'stars', __( 'How did you like it?', 'wbw-advanced-forms' ), 1 ),
						array( 'checks', 'good', __( 'What was good?', 'wbw-advanced-forms' ), 0, 100, array( 'options' => implode( "\n", array( __( 'Advice', 'wbw-advanced-forms' ), __( 'Quality', 'wbw-advanced-forms' ), __( 'Price', 'wbw-advanced-forms' ), __( 'Speed', 'wbw-advanced-forms' ) ) ), 'shape' => 'pills' ) + self::when( 'stars', '3', 'more' ) ),
						array( 'textarea', 'better', __( 'What can we do better?', 'wbw-advanced-forms' ), 1, 100, self::when( 'stars', '4', 'less' ) ),
						array( 'email', 'email', __( 'E-mail, if you would like an answer', 'wbw-advanced-forms' ) ),
					),
					array( 'send' => __( 'Send feedback', 'wbw-advanced-forms' ), 'after' => 'swap', 'msg_ok' => __( 'Thank you for your time.', 'wbw-advanced-forms' ) )
				);
			case 'event':
				return self::form(
					__( 'Event registration', 'wbw-advanced-forms' ),
					array(
						$name,
						$mail,
						array( 'radio', 'ticket', __( 'Ticket', 'wbw-advanced-forms' ), 1, 100, array( 'options' => implode( "\n", array( __( 'Whole day', 'wbw-advanced-forms' ), __( 'Only the evening', 'wbw-advanced-forms' ) ) ), 'shape' => 'cards' ) ),
						array( 'number', 'people', __( 'How many people?', 'wbw-advanced-forms' ), 1, 50, array( 'min' => 1, 'max' => 8, 'step' => 1, 'std' => '1' ) ),
						array( 'select', 'food', __( 'Food', 'wbw-advanced-forms' ), 0, 50, array( 'options' => implode( "\n", array( __( 'Everything', 'wbw-advanced-forms' ), __( 'Vegetarian', 'wbw-advanced-forms' ), __( 'Vegan', 'wbw-advanced-forms' ) ) ) ) + self::when( 'ticket', __( 'Whole day', 'wbw-advanced-forms' ) ) ),
						array( 'textarea', 'note', __( 'Anything we should know?', 'wbw-advanced-forms' ), 0, 100, array( 'rows' => 3 ) ),
						self::consent(),
					),
					array( 'send' => __( 'Sign up', 'wbw-advanced-forms' ), 'labels' => 'in', 'max_all' => 200 ) + $both
				);
			case 'news':
				return self::form( __( 'Newsletter', 'wbw-advanced-forms' ), array( array( 'email', 'email', __( 'E-mail', 'wbw-advanced-forms' ), 1, 100, array( 'hint' => __( 'Your e-mail address', 'wbw-advanced-forms' ) ) ) ), array( 'send' => __( 'Subscribe', 'wbw-advanced-forms' ), 'btn_line' => 'yes', 'labels' => 'none', 'look' => 'round', 'msg_ok' => __( 'Thank you for subscribing.', 'wbw-advanced-forms' ), 'after' => 'swap' ) );
			case 'callback':
				return self::form(
					__( 'Call-back', 'wbw-advanced-forms' ),
					array(
						array( 'text', 'name', __( 'Name', 'wbw-advanced-forms' ), 1 ),
						array( 'tel', 'phone', __( 'Phone', 'wbw-advanced-forms' ), 1 ),
						array( 'radio', 'when', __( 'When shall we call?', 'wbw-advanced-forms' ), 1, 100, array( 'options' => implode( "\n", array( __( 'Morning', 'wbw-advanced-forms' ), __( 'Afternoon', 'wbw-advanced-forms' ), __( 'Evening', 'wbw-advanced-forms' ) ) ), 'shape' => 'pills' ) ),
					),
					array( 'win_btn' => __( 'Ask for a call', 'wbw-advanced-forms' ), 'win_icon' => array( 'value' => 'fas fa-phone', 'library' => 'fa-solid' ), 'win_h' => __( 'We call you back', 'wbw-advanced-forms' ), 'win_t' => __( 'Leave your number and we will call you on the next working day.', 'wbw-advanced-forms' ), 'send' => __( 'Please call me', 'wbw-advanced-forms' ), 'btn' => 'full' ),
					'window'
				);
		}
		return self::form( __( 'Contact form', 'wbw-advanced-forms' ), array( $name, $mail, array( 'text', 'subject', __( 'Subject', 'wbw-advanced-forms' ) ), array( 'textarea', 'message', __( 'Message', 'wbw-advanced-forms' ), 1 ), self::consent() ), array( 'send' => __( 'Send message', 'wbw-advanced-forms' ) ) + $both );
	}

	private static function text( $html ) {
		return self::w( '-text-editor', array( 'editor' => $html ) );
	}

	private static function info( $icon, $title, $text ) {
		return self::w( '-icon-box', array( 'selected_icon' => array( 'value' => 'fas fa-' . $icon, 'library' => 'fa-solid' ), 'title_text' => $title, 'description_text' => $text, 'position' => 'left', 'position_mobile' => 'left', 'primary_color' => WBWAF_Options::get( 'main' ), 'icon_size' => array( 'unit' => 'px', 'size' => 24 ), 'title_size' => 'h3', 'title_typography_typography' => 'custom', 'title_typography_font_size' => array( 'unit' => 'px', 'size' => 18 ) ) );
	}

	public static function elements( $key ) {
		$page = array( 'padding' => self::pad( 70, 20 ), 'padding_mobile' => self::pad( 40, 16 ) );
		$card = array( 'background_background' => 'classic', 'background_color' => '#ffffff', 'padding' => self::pad( 36 ), 'padding_mobile' => self::pad( 22, 18 ), 'border_radius' => self::pad( 16 ), 'box_shadow_box_shadow_type' => 'yes', 'box_shadow_box_shadow' => array( 'horizontal' => 0, 'vertical' => 10, 'blur' => 34, 'spread' => 0, 'color' => 'rgba(15,23,42,0.10)' ) );
		if ( 'page-contact' === $key ) {
			return array(
				self::row(
					array(
						self::col( 40, array( self::heading( __( 'Talk to us', 'wbw-advanced-forms' ), 'h1' ), self::text( '<p>' . esc_html__( 'Do you have a question or an idea? Write to us. We answer within one working day.', 'wbw-advanced-forms' ) . '</p>' ), self::info( 'phone', __( 'Phone', 'wbw-advanced-forms' ), __( 'Your phone number', 'wbw-advanced-forms' ) ), self::info( 'envelope', __( 'E-mail', 'wbw-advanced-forms' ), __( 'Your e-mail address', 'wbw-advanced-forms' ) ), self::info( 'map-marker-alt', __( 'Address', 'wbw-advanced-forms' ), __( 'Your street and town', 'wbw-advanced-forms' ) ) ) ),
						self::col( 60, array( self::one( 'contact' ) ), $card ),
					),
					50,
					false,
					$page + array( 'background_background' => 'classic', 'background_color' => '#f3f6fb' )
				),
			);
		}
		if ( 'page-quote' === $key ) {
			return array(
				self::c(
					$page + array( 'flex_align_items' => 'center', 'flex_gap' => self::gap( 14 ), 'background_background' => 'classic', 'background_color' => '#10204a' ),
					array(
						self::w( '-heading', array( 'title' => __( 'Your free offer', 'wbw-advanced-forms' ), 'header_size' => 'h1', 'align' => 'center', 'title_color' => '#ffffff' ) ),
						self::w( '-text-editor', array( 'editor' => '<p style="text-align:center">' . esc_html__( 'Three short steps. You get our offer within two working days.', 'wbw-advanced-forms' ) . '</p>', 'text_color' => '#dbe4ff' ) ),
						self::c( array( 'width' => array( 'unit' => 'px', 'size' => 760 ), 'width_mobile' => self::pc( 100 ) ) + $card, array( self::one( 'quote' ) ) ),
					),
					false
				),
			);
		}
		return array( self::c( array( 'padding' => self::pad( 20 ) ), array( self::one( $key ) ), false ) );
	}
}
