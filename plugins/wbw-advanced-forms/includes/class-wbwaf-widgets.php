<?php
/**
 * The widgets: the form, the form in a window and the counter.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWAF_W_form extends WBWAF_Widget {

	const KEY = 'form';

	protected function register_controls() {
		$this->fields();
		$this->steps();
		$this->after();
		$this->mails();
		$this->connections();
		$this->guard();
		$this->looks();
	}

	private function fields() {
		$this->open( 'fields', __( 'Fields', 'wbw-advanced-forms' ) );
		$this->text( 'form_name', __( 'Name of the form', 'wbw-advanced-forms' ), __( 'Contact form', 'wbw-advanced-forms' ), array(), __( 'For your list of submissions. Visitors do not see it.', 'wbw-advanced-forms' ) );
		$t = WBWAF_Fields::types();
		$r = new \Elementor\Repeater();
		$a = static function ( $id, $label, $type, $more = array() ) use ( $r ) {
			$r->add_control( $id, $more + array( 'label' => $label, 'type' => $type ) );
		};
		$not  = array( 'type!' => array( 'info', 'step', 'hidden' ) );
		$tabs = array( 'main' => __( 'Field', 'wbw-advanced-forms' ), 'rules' => __( 'Rules', 'wbw-advanced-forms' ), 'cond' => __( 'When', 'wbw-advanced-forms' ) );
		$r->start_controls_tabs( 'tabs' );

		$r->start_controls_tab( 'tab_main', array( 'label' => $tabs['main'] ) );
		$a( 'type', __( 'Type', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => $t, 'default' => 'text' ) );
		$a( 'label', __( 'Label', 'wbw-advanced-forms' ), C::TEXT, array( 'default' => __( 'My field', 'wbw-advanced-forms' ), 'label_block' => true ) );
		$a( 'key', __( 'Short name', 'wbw-advanced-forms' ), C::TEXT, array( 'description' => __( 'For e-mails and conditions, such as email or your_name. Letters, digits and _ only.', 'wbw-advanced-forms' ) ) );
		$a( 'hint', __( 'Example in the empty field', 'wbw-advanced-forms' ), C::TEXT, array( 'label_block' => true, 'condition' => array( 'type' => array( 'text', 'email', 'tel', 'textarea', 'number', 'url', 'select' ) ) ) );
		$a( 'help', __( 'Help below the field', 'wbw-advanced-forms' ), C::TEXT, array( 'label_block' => true, 'condition' => $not ) );
		$a( 'options', __( 'Answers, one per line', 'wbw-advanced-forms' ), C::TEXTAREA, array( 'rows' => 6, 'default' => __( 'First answer', 'wbw-advanced-forms' ) . "\n" . __( 'Second answer', 'wbw-advanced-forms' ), 'description' => __( 'You can write value | Text to send something shorter than the visitor reads.', 'wbw-advanced-forms' ), 'condition' => array( 'type' => array( 'select', 'radio', 'checks' ) ) ) );
		$a( 'multi', __( 'Several answers', 'wbw-advanced-forms' ), C::SWITCHER, array( 'condition' => array( 'type' => 'select' ) ) );
		$a( 'shape', __( 'Look of the answers', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( 'list' => __( 'One below the other', 'wbw-advanced-forms' ), 'line' => __( 'In one row', 'wbw-advanced-forms' ), 'cards' => __( 'Boxes', 'wbw-advanced-forms' ), 'pills' => __( 'Buttons', 'wbw-advanced-forms' ) ), 'default' => 'list', 'condition' => array( 'type' => array( 'radio', 'checks' ) ) ) );
		$a( 'text', __( 'Text', 'wbw-advanced-forms' ), C::WYSIWYG, array( 'default' => '', 'condition' => array( 'type' => array( 'info', 'accept' ) ), 'description' => __( 'For a consent checkbox: the text next to the box, for example with a link to your privacy policy.', 'wbw-advanced-forms' ) ) );
		$a( 'rows', __( 'Lines', 'wbw-advanced-forms' ), C::NUMBER, array( 'default' => 5, 'min' => 2, 'max' => 30, 'condition' => array( 'type' => 'textarea' ) ) );
		$r->add_responsive_control( 'w', array( 'label' => __( 'Width', 'wbw-advanced-forms' ), 'type' => C::SELECT, 'options' => array( '100' => '100%', '75' => '75%', '66.66' => '66%', '50' => '50%', '33.33' => '33%', '25' => '25%' ), 'default' => '100', 'mobile_default' => '100', 'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--wbwaf-w: {{VALUE}}%;' ), 'condition' => array( 'type!' => array( 'step', 'hidden' ) ) ) );
		$a( 'fill', __( 'Value at the beginning', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( '' => __( 'My own text', 'wbw-advanced-forms' ), 'url' => __( 'From the address of the page (?name=…)', 'wbw-advanced-forms' ), 'title' => __( 'Title of the page', 'wbw-advanced-forms' ), 'page' => __( 'Address of the page', 'wbw-advanced-forms' ), 'name' => __( 'Name of the logged-in user', 'wbw-advanced-forms' ), 'mail' => __( 'E-mail of the logged-in user', 'wbw-advanced-forms' ), 'today' => __( 'Date of today', 'wbw-advanced-forms' ) ), 'default' => '', 'condition' => array( 'type!' => array( 'info', 'step', 'file', 'accept', 'checks' ) ) ) );
		$a( 'std', __( 'Text or value', 'wbw-advanced-forms' ), C::TEXT, array( 'dynamic' => array( 'active' => true ), 'label_block' => true, 'condition' => array( 'type!' => array( 'info', 'step', 'file' ) ), 'description' => __( 'For checkboxes: write 1 to tick a consent box, or the answers separated by commas.', 'wbw-advanced-forms' ) ) );
		$a( 'param', __( 'Name in the address', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => 'utm_source', 'condition' => array( 'fill' => 'url' ) ) );
		$r->end_controls_tab();

		$r->start_controls_tab( 'tab_rules', array( 'label' => $tabs['rules'] ) );
		$a( 'need', __( 'Must be filled in', 'wbw-advanced-forms' ), C::SWITCHER, array( 'condition' => $not ) );
		$a( 'min', __( 'Smallest value or number', 'wbw-advanced-forms' ), C::NUMBER, array( 'condition' => array( 'type' => array( 'number', 'range', 'text', 'textarea', 'tel', 'checks' ) ), 'description' => __( 'Numbers: the value. Texts: characters. Checkboxes: answers.', 'wbw-advanced-forms' ) ) );
		$a( 'max', __( 'Largest value or number', 'wbw-advanced-forms' ), C::NUMBER, array( 'condition' => array( 'type' => array( 'number', 'range', 'text', 'textarea', 'tel', 'checks', 'rating', 'file' ) ), 'description' => __( 'Star rating: how many stars. Files: how many files.', 'wbw-advanced-forms' ) ) );
		$a( 'step', __( 'Step of the value', 'wbw-advanced-forms' ), C::NUMBER, array( 'min' => 0, 'condition' => array( 'type' => array( 'number', 'range' ) ) ) );
		$a( 'unit', __( 'Unit', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => 'kg', 'condition' => array( 'type' => 'range' ) ) );
		$a( 'pattern', __( 'Pattern (regular expression)', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '[A-Z]{2}[0-9]{4}', 'label_block' => true, 'condition' => array( 'type' => array( 'text', 'tel' ) ), 'description' => __( 'For example [0-9]{5} for five digits. Write below what is expected.', 'wbw-advanced-forms' ) ) );
		$a( 'day_from', __( 'First date', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => 'today', 'description' => __( 'A date like 2027-01-31, today or +3 (days from today).', 'wbw-advanced-forms' ), 'condition' => array( 'type' => 'date' ) ) );
		$a( 'day_to', __( 'Last date', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '+60', 'condition' => array( 'type' => 'date' ) ) );
		$a( 'days_off', __( 'Days that are not possible', 'wbw-advanced-forms' ), C::SELECT2, array( 'multiple' => true, 'label_block' => true, 'options' => self::weekdays(), 'condition' => array( 'type' => 'date' ) ) );
		$a( 'time_from', __( 'First time', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '09:00', 'condition' => array( 'type' => 'time' ) ) );
		$a( 'time_to', __( 'Last time', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '17:00', 'condition' => array( 'type' => 'time' ) ) );
		$a( 'files', __( 'Files that are accepted', 'wbw-advanced-forms' ), C::SELECT2, array( 'multiple' => true, 'label_block' => true, 'default' => array( 'images', 'documents' ), 'options' => array( 'images' => __( 'Pictures', 'wbw-advanced-forms' ), 'documents' => __( 'Documents (PDF, Word)', 'wbw-advanced-forms' ), 'sheets' => __( 'Spreadsheets', 'wbw-advanced-forms' ), 'slides' => __( 'Presentations', 'wbw-advanced-forms' ), 'audio' => __( 'Sound', 'wbw-advanced-forms' ), 'video' => __( 'Video', 'wbw-advanced-forms' ), 'archives' => 'ZIP' ), 'condition' => array( 'type' => 'file' ) ) );
		$a( 'mb', __( 'Largest file in MB', 'wbw-advanced-forms' ), C::NUMBER, array( 'default' => 5, 'min' => 0.1, 'step' => 0.1, /* translators: %s: size in MB */ 'description' => sprintf( __( 'Your server accepts up to %s MB.', 'wbw-advanced-forms' ), floor( wp_max_upload_size() / 1048576 ) ), 'condition' => array( 'type' => 'file' ) ) );
		$a( 'error', __( 'My own error message', 'wbw-advanced-forms' ), C::TEXT, array( 'label_block' => true, 'condition' => $not ) );
		$a( 'auto', __( 'Let the browser fill it in', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( '' => __( 'Automatic', 'wbw-advanced-forms' ), 'off' => __( 'No', 'wbw-advanced-forms' ), 'name' => __( 'Name', 'wbw-advanced-forms' ), 'given-name' => __( 'First name', 'wbw-advanced-forms' ), 'family-name' => __( 'Last name', 'wbw-advanced-forms' ), 'organization' => __( 'Company', 'wbw-advanced-forms' ), 'street-address' => __( 'Address', 'wbw-advanced-forms' ), 'postal-code' => __( 'Postcode', 'wbw-advanced-forms' ), 'address-level2' => __( 'Town', 'wbw-advanced-forms' ), 'country-name' => __( 'Country', 'wbw-advanced-forms' ) ), 'default' => '', 'condition' => array( 'type' => array( 'text', 'email', 'tel', 'textarea' ) ) ) );
		$r->end_controls_tab();

		$r->start_controls_tab( 'tab_cond', array( 'label' => $tabs['cond'] ) );
		$a( 'cond', __( 'Only under conditions', 'wbw-advanced-forms' ), C::SWITCHER, array( 'description' => __( 'Works for fields, texts and whole steps.', 'wbw-advanced-forms' ) ) );
		$c = array( 'cond' => 'yes' );
		$a( 'cond_do', __( 'Then', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( 'show' => __( 'show it', 'wbw-advanced-forms' ), 'hide' => __( 'hide it', 'wbw-advanced-forms' ) ), 'default' => 'show', 'condition' => $c ) );
		$a( 'cond_all', __( 'When', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( 'all' => __( 'all conditions are met', 'wbw-advanced-forms' ), 'any' => __( 'one of them is met', 'wbw-advanced-forms' ) ), 'default' => 'all', 'condition' => $c ) );
		foreach ( array( 1, 2, 3 ) as $n ) {
			/* translators: %d: number of a condition */
			$a( 'if' . $n, sprintf( __( '%d. Short name of the field', 'wbw-advanced-forms' ), $n ), C::TEXT, array( 'condition' => $c, 'separator' => 'before' ) );
			$a( 'op' . $n, __( 'Comparison', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( 'is' => __( 'is', 'wbw-advanced-forms' ), 'not' => __( 'is not', 'wbw-advanced-forms' ), 'has' => __( 'contains', 'wbw-advanced-forms' ), 'filled' => __( 'is filled in', 'wbw-advanced-forms' ), 'empty' => __( 'is empty', 'wbw-advanced-forms' ), 'more' => __( 'is more than', 'wbw-advanced-forms' ), 'less' => __( 'is less than', 'wbw-advanced-forms' ) ), 'default' => 'is', 'condition' => $c ) );
			$a( 'val' . $n, __( 'Value', 'wbw-advanced-forms' ), C::TEXT, array( 'condition' => $c + array( 'op' . $n . '!' => array( 'filled', 'empty' ) ) ) );
		}
		$r->end_controls_tab();
		$r->end_controls_tabs();

		$this->add_control(
			'fields',
			array(
				'type'        => C::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ type === "step" ? "— " : "" }}}{{{ label }}}{{{ need ? " *" : "" }}}{{{ cond ? " ?" : "" }}}',
				'default'     => array(
					array( 'type' => 'text', 'label' => __( 'Name', 'wbw-advanced-forms' ), 'key' => 'name', 'need' => 'yes', 'w' => '50' ),
					array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-advanced-forms' ), 'key' => 'email', 'need' => 'yes', 'w' => '50' ),
					array( 'type' => 'textarea', 'label' => __( 'Message', 'wbw-advanced-forms' ), 'key' => 'message', 'need' => 'yes' ),
				),
			)
		);
		$this->pick( 'labels', __( 'Labels', 'wbw-advanced-forms' ), array( 'top' => __( 'Above the field', 'wbw-advanced-forms' ), 'side' => __( 'Beside the field', 'wbw-advanced-forms' ), 'in' => __( 'Inside the field, moving up', 'wbw-advanced-forms' ), 'none' => __( 'Only for screen readers', 'wbw-advanced-forms' ) ), 'top' );
		$this->yes( 'star', __( 'Mark required fields with *', 'wbw-advanced-forms' ) );
		$this->end_controls_section();

		$this->open( 'button', __( 'Button', 'wbw-advanced-forms' ) );
		$this->text( 'send', __( 'Text', 'wbw-advanced-forms' ), __( 'Send', 'wbw-advanced-forms' ) );
		$this->text( 'sending', __( 'Text while sending', 'wbw-advanced-forms' ), __( 'Sending…', 'wbw-advanced-forms' ) );
		$this->add_control( 'icon', array( 'label' => __( 'Icon', 'wbw-advanced-forms' ), 'type' => C::ICONS, 'skin' => 'inline', 'label_block' => false ) );
		$this->pick( 'btn', __( 'Position', 'wbw-advanced-forms' ), array( 'start' => __( 'Start', 'wbw-advanced-forms' ), 'center' => __( 'Centre', 'wbw-advanced-forms' ), 'end' => __( 'End', 'wbw-advanced-forms' ), 'full' => __( 'Full width', 'wbw-advanced-forms' ) ), 'start' );
		$this->yes( 'btn_line', __( 'In one row with the last field', 'wbw-advanced-forms' ), '', array(), __( 'For short forms such as a newsletter.', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
	}

	private static function weekdays() {
		global $wp_locale;
		$out = array();
		for ( $i = 1; $i < 8; $i++ ) {
			$out[ (string) ( $i % 7 ) ] = $wp_locale->get_weekday( $i % 7 );
		}
		return $out;
	}

	private function steps() {
		$this->open( 'steps', __( 'Steps', 'wbw-advanced-forms' ) );
		$this->add_control( 'steps_note', array( 'type' => C::RAW_HTML, 'raw' => esc_html__( 'Add a field of the type “New step” before the first field of each step. In the editor you see all steps at once.', 'wbw-advanced-forms' ), 'content_classes' => 'elementor-descriptor' ) );
		$this->pick( 'progress', __( 'Progress', 'wbw-advanced-forms' ), array( 'bar' => __( 'Bar', 'wbw-advanced-forms' ), 'names' => __( 'Numbers and names', 'wbw-advanced-forms' ), 'dots' => __( 'Dots', 'wbw-advanced-forms' ), 'text' => __( 'Only “Step 1 of 3”', 'wbw-advanced-forms' ), 'none' => __( 'None', 'wbw-advanced-forms' ) ), 'names' );
		$this->text( 'next', __( 'Next button', 'wbw-advanced-forms' ), __( 'Next', 'wbw-advanced-forms' ) );
		$this->text( 'back', __( 'Back button', 'wbw-advanced-forms' ), __( 'Back', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
	}

	private function after() {
		$this->open( 'after', __( 'After sending', 'wbw-advanced-forms' ) );
		$this->pick( 'after', __( 'Then', 'wbw-advanced-forms' ), array( 'swap' => __( 'Show the message instead of the form', 'wbw-advanced-forms' ), 'stay' => __( 'Show the message and empty the form', 'wbw-advanced-forms' ), 'go' => __( 'Go to another page', 'wbw-advanced-forms' ) ), 'swap' );
		$this->add_control( 'msg_ok', array( 'label' => __( 'Message', 'wbw-advanced-forms' ), 'type' => C::TEXTAREA, 'default' => __( 'Thank you. Your message has been sent. We will answer you soon.', 'wbw-advanced-forms' ), 'description' => __( 'You can use {name} and the short names of your other fields.', 'wbw-advanced-forms' ), 'dynamic' => array( 'active' => true ) ) );
		$this->add_control( 'go', array( 'label' => __( 'Page', 'wbw-advanced-forms' ), 'type' => C::URL, 'options' => false, 'condition' => array( 'after' => 'go' ), 'dynamic' => array( 'active' => true ), 'description' => __( 'You can add answers, such as ?name={name}.', 'wbw-advanced-forms' ) ) );
		$this->text( 'msg_check', __( 'Message when something is missing', 'wbw-advanced-forms' ) );
		$this->text( 'msg_failed', __( 'Message when sending fails', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
	}

	private function mails() {
		$this->open( 'mails', __( 'E-mails', 'wbw-advanced-forms' ) );
		$r = new \Elementor\Repeater();
		$a = static function ( $id, $label, $type = C::TEXT, $more = array() ) use ( $r ) {
			$r->add_control( $id, $more + array( 'label' => $label, 'type' => $type, 'label_block' => true ) );
		};
		$a( 'title', __( 'Name of this e-mail', 'wbw-advanced-forms' ), C::TEXT, array( 'default' => __( 'To us', 'wbw-advanced-forms' ) ) );
		$a( 'to', __( 'To', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => get_option( 'admin_email' ), 'description' => __( 'One or more addresses with commas. {email} sends it to the visitor. Empty: the administrator of this website.', 'wbw-advanced-forms' ) ) );
		$a( 'subject', __( 'Subject', 'wbw-advanced-forms' ), C::TEXT, array( 'default' => __( 'New message from {site}', 'wbw-advanced-forms' ) ) );
		$a( 'text', __( 'Text', 'wbw-advanced-forms' ), C::WYSIWYG, array( 'default' => '{all}', 'description' => __( '{all} = all answers, {name} = the field with this short name. Also {form}, {site}, {title}, {url}, {date}, {time} and {number}.', 'wbw-advanced-forms' ) ) );
		$a( 'reply', __( 'Answers go to', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '{email}' ) );
		$a( 'from', __( 'Name of the sender', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => '{site}' ) );
		$a( 'from_mail', __( 'Address of the sender', 'wbw-advanced-forms' ), C::TEXT, array( 'description' => __( 'Use an address of your own domain, else e-mails end up in spam.', 'wbw-advanced-forms' ) ) );
		$a( 'cc', __( 'Copy to (CC)', 'wbw-advanced-forms' ) );
		$a( 'bcc', __( 'Hidden copy to (BCC)', 'wbw-advanced-forms' ) );
		$a( 'attach', __( 'Attach the files', 'wbw-advanced-forms' ), C::SWITCHER, array( 'label_block' => false ) );
		$a( 'plain', __( 'Only text, without design', 'wbw-advanced-forms' ), C::SWITCHER, array( 'label_block' => false ) );
		$a( 'if', __( 'Only if this field', 'wbw-advanced-forms' ), C::TEXT, array( 'placeholder' => 'topic', 'separator' => 'before', 'description' => __( 'Short name of a field. Empty: always.', 'wbw-advanced-forms' ) ) );
		$a( 'is', __( 'has this value', 'wbw-advanced-forms' ), C::TEXT, array( 'description' => __( 'Empty: when it is filled in.', 'wbw-advanced-forms' ) ) );
		$this->add_control( 'mails', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}', 'default' => array( array( 'title' => __( 'To us', 'wbw-advanced-forms' ), 'reply' => '{email}', 'subject' => __( 'New message from {site}', 'wbw-advanced-forms' ), 'text' => '{all}' ) ) ) );
		$this->end_controls_section();
	}

	private function connections() {
		$this->open( 'connect', __( 'Saving and connections', 'wbw-advanced-forms' ) );
		$this->yes( 'save', __( 'Save submissions in the dashboard', 'wbw-advanced-forms' ), 'yes', array(), __( 'You find them under Forms. If you turn this off, the e-mail is the only copy.', 'wbw-advanced-forms' ) );
		$this->many( 'connect', __( 'Also send to', 'wbw-advanced-forms' ), WBWAF_Connect::names(), array(), array(), __( 'The keys of HubSpot, Mailchimp and Brevo are entered under Forms > Settings.', 'wbw-advanced-forms' ) );
		$has = static function ( $k ) {
			return array( 'terms' => array( array( 'name' => 'connect', 'operator' => 'contains', 'value' => $k ) ) );
		};
		$t = function ( $id, $label, $k, $help, $type = C::TEXT, $more = array() ) use ( $has ) {
			$this->add_control( $id, $more + array( 'label' => $label, 'type' => $type, 'label_block' => true, 'description' => $help, 'conditions' => $has( $k ) ) );
		};
		$t( 'hook_url', __( 'Address of the webhook', 'wbw-advanced-forms' ), 'webhook', __( 'Every submission is sent there as JSON, for example to Zapier or Make.', 'wbw-advanced-forms' ) );
		$t( 'hook_key', __( 'Secret word (optional)', 'wbw-advanced-forms' ), 'webhook', __( 'With it, the header X-WBW-Signature proves that the data comes from your website.', 'wbw-advanced-forms' ) );
		$t( 'sheet_url', __( 'Address of the Google script', 'wbw-advanced-forms' ), 'sheet', __( 'How to get it is explained under Forms > How to use.', 'wbw-advanced-forms' ) );
		$t( 'mc_list', __( 'Mailchimp: audience number', 'wbw-advanced-forms' ), 'mailchimp', __( 'In Mailchimp under Audience > Settings.', 'wbw-advanced-forms' ) );
		$t( 'mc_confirm', __( 'Mailchimp: ask for confirmation', 'wbw-advanced-forms' ), 'mailchimp', __( 'The visitor gets an e-mail and confirms the subscription.', 'wbw-advanced-forms' ), C::SELECT, array( 'options' => array( 'yes' => __( 'Yes', 'wbw-advanced-forms' ), 'no' => __( 'No', 'wbw-advanced-forms' ) ), 'default' => 'yes' ) );
		$t( 'brevo_list', __( 'Brevo: numbers of the lists', 'wbw-advanced-forms' ), 'brevo', __( 'With commas, such as 2, 5.', 'wbw-advanced-forms' ) );
		$this->add_control( 'map', array( 'label' => __( 'Which answer goes where', 'wbw-advanced-forms' ), 'type' => C::TEXTAREA, 'rows' => 4, 'placeholder' => "firstname = name\nphone = phone", 'description' => __( 'One per line: name in the service = short name of your field. The e-mail address is always sent. Examples: firstname (HubSpot), FNAME (Mailchimp), FIRSTNAME (Brevo). With several services, write the service in front: mailchimp: FNAME = name', 'wbw-advanced-forms' ), 'condition' => array( 'connect!' => array() ) ) );
		$this->text( 'consent', __( 'Only with consent', 'wbw-advanced-forms' ), '', array( 'connect!' => array() ), __( 'Short name of a consent checkbox. HubSpot, Mailchimp and Brevo get the answers only when it is ticked.', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
	}

	private function guard() {
		$this->open( 'guard', __( 'Spam and limits', 'wbw-advanced-forms' ) );
		$this->yes( 'trap', __( 'Hidden trap for robots', 'wbw-advanced-forms' ) );
		$this->yes( 'speed', __( 'Sort out forms sent in less than 2 seconds', 'wbw-advanced-forms' ) );
		$this->yes( 'ask', __( 'Ask a question', 'wbw-advanced-forms' ), '' );
		$this->text( 'ask_q', __( 'My question', 'wbw-advanced-forms' ), '', array( 'ask' => 'yes' ), __( 'Empty: a small sum such as 3 plus 4.', 'wbw-advanced-forms' ) );
		$this->text( 'ask_a', __( 'Right answers', 'wbw-advanced-forms' ), '', array( 'ask' => 'yes', 'ask_q!' => '' ), __( 'With commas, such as blue, light blue.', 'wbw-advanced-forms' ) );
		$this->yes( 'captcha', 'CAPTCHA', '', array(), __( 'Turnstile, hCaptcha or reCAPTCHA. Choose it under Forms > Settings.', 'wbw-advanced-forms' ) );
		$this->yes( 'stats', __( 'Count views and stops', 'wbw-advanced-forms' ), 'yes', array(), __( 'Without cookies, addresses or answers.', 'wbw-advanced-forms' ) );
		$this->yes( 'members', __( 'Only for logged-in users', 'wbw-advanced-forms' ), '' );
		$this->add_control( 'open_from', array( 'label' => __( 'Open from', 'wbw-advanced-forms' ), 'type' => C::DATE_TIME, 'separator' => 'before' ) );
		$this->add_control( 'open_to', array( 'label' => __( 'Open until', 'wbw-advanced-forms' ), 'type' => C::DATE_TIME ) );
		$this->num( 'max_all', __( 'Close after so many submissions', 'wbw-advanced-forms' ), '', 0, 999999, array( 'save' => 'yes' ) );
		$this->text( 'closed_text', __( 'Text when the form is closed', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
	}

	private function looks() {
		$this->open( 's_form', __( 'Form', 'wbw-advanced-forms' ), true );
		$this->pick( 'look', __( 'Style', 'wbw-advanced-forms' ), array( 'box' => __( 'Boxes', 'wbw-advanced-forms' ), 'soft' => __( 'Grey boxes', 'wbw-advanced-forms' ), 'line' => __( 'Lines', 'wbw-advanced-forms' ), 'round' => __( 'Round', 'wbw-advanced-forms' ), 'dark' => __( 'For dark backgrounds', 'wbw-advanced-forms' ) ), 'box' );
		$this->color( 'main', __( 'Main colour', 'wbw-advanced-forms' ), '.wbwaf', '--wbwaf-main' );
		$this->size( 'gap_y', __( 'Space between the rows', 'wbw-advanced-forms' ), '.wbwaf', '--wbwaf-gy', 60 );
		$this->size( 'gap_x', __( 'Space between the columns', 'wbw-advanced-forms' ), '.wbwaf', '--wbwaf-gx', 60 );
		$this->size( 'width', __( 'Largest width', 'wbw-advanced-forms' ), '.wbwaf', 'max-width', 1200, array(), array( 'px', '%' ) );
		$this->back( 'form_b', '.wbwaf' );
		$this->box( 'form_p', __( 'Space inside', 'wbw-advanced-forms' ), '.wbwaf' );
		$this->border( 'form_o', '.wbwaf' );
		$this->size( 'form_r', __( 'Round corners', 'wbw-advanced-forms' ), '.wbwaf', 'border-radius', 60 );
		$this->shadow( 'form_s', '.wbwaf' );
		$this->end_controls_section();

		$this->text_style( 'label', __( 'Labels', 'wbw-advanced-forms' ), '.wbwaf-l' );

		$this->open( 's_field', __( 'Fields', 'wbw-advanced-forms' ), true );
		$sel = '.wbwaf-in';
		$this->typo( 'field_t', $sel );
		$this->start_controls_tabs( 'field_tabs' );
		$this->start_controls_tab( 'field_n', array( 'label' => __( 'Normal', 'wbw-advanced-forms' ) ) );
		$this->color( 'field_c', __( 'Text', 'wbw-advanced-forms' ), $sel );
		$this->color( 'field_h', __( 'Example text', 'wbw-advanced-forms' ), $sel . '::placeholder' );
		$this->color( 'field_b', __( 'Background', 'wbw-advanced-forms' ), $sel, 'background-color' );
		$this->color( 'field_bc', __( 'Border', 'wbw-advanced-forms' ), $sel, 'border-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'field_f', array( 'label' => __( 'While writing', 'wbw-advanced-forms' ) ) );
		$this->color( 'field_fb', __( 'Background', 'wbw-advanced-forms' ), $sel . ':focus', 'background-color' );
		$this->color( 'field_fbc', __( 'Border', 'wbw-advanced-forms' ), $sel . ':focus', 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->size( 'field_bw', __( 'Width of the border', 'wbw-advanced-forms' ), '.wbwaf', '--wbwaf-bw', 6 );
		$this->size( 'field_r', __( 'Round corners', 'wbw-advanced-forms' ), '.wbwaf', '--wbwaf-r', 40 );
		$this->box( 'field_p', __( 'Space inside', 'wbw-advanced-forms' ), $sel );
		$this->shadow( 'field_s', $sel );
		$this->end_controls_section();

		$this->text_style( 'help', __( 'Help texts', 'wbw-advanced-forms' ), '.wbwaf-help' );
		$this->text_style( 'choice', __( 'Answers of checkboxes', 'wbw-advanced-forms' ), '.wbwaf-ch' );
		$this->button_style( 'btn', __( 'Button', 'wbw-advanced-forms' ), '.wbwaf .wbwaf-go' );
		$this->button_style( 'bk', __( 'Back button', 'wbw-advanced-forms' ), '.wbwaf .wbwaf-back' );

		$this->open( 's_prog', __( 'Progress', 'wbw-advanced-forms' ), true );
		$this->color( 'prog_on', __( 'Done and current', 'wbw-advanced-forms' ), '.wbwaf-prog', '--wbwaf-main' );
		$this->color( 'prog_off', __( 'Still to come', 'wbw-advanced-forms' ), '.wbwaf-prog', '--wbwaf-off' );
		$this->color( 'prog_c', __( 'Text', 'wbw-advanced-forms' ), '.wbwaf-prog' );
		$this->typo( 'prog_t', '.wbwaf-prog' );
		$this->end_controls_section();

		$this->open( 's_msg', __( 'Messages', 'wbw-advanced-forms' ), true );
		$this->color( 'ok_c', __( 'Success: text', 'wbw-advanced-forms' ), '.wbwaf-msg.is-ok' );
		$this->color( 'ok_b', __( 'Success: background', 'wbw-advanced-forms' ), '.wbwaf-msg.is-ok', 'background' );
		$this->color( 'bad_c', __( 'Error: text', 'wbw-advanced-forms' ), '.wbwaf-msg.is-bad|.wbwaf-err' );
		$this->color( 'bad_b', __( 'Error: background', 'wbw-advanced-forms' ), '.wbwaf-msg.is-bad', 'background' );
		$this->typo( 'msg_t', '.wbwaf-msg' );
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------ output */

	protected function render() {
		$s = $this->get_settings_for_display();
		$this->form( $s );
	}

	/** Elementor keeps a copy of all texts in the page for the time without Elementor. A form would do nothing there. */
	public function render_plain_content() {}

	protected function form( $s, $extra = '' ) {
		$id     = $this->get_id();
		$fields = WBWAF_Fields::all( $s );
		$edit   = self::editing();
		$closed = WBWAF_Send::closed( $s, $id );
		if ( $closed && ! $edit ) {
			echo '<div class="wbwaf"><p class="wbwaf-msg is-info">' . esc_html( $closed ) . '</p></div>';
			return;
		}
		if ( ! array_filter( $fields, array( 'WBWAF_Fields', 'has_value' ) ) ) {
			self::note( __( 'Add a field on the left, under “Fields”.', 'wbw-advanced-forms' ) );
			return;
		}
		$rules = array();
		$steps = array();
		foreach ( $fields as $i => $f ) {
			$r = WBWAF_Fields::rules( $f );
			if ( $r ) {
				$rules[ $f['key'] ] = $r;
			}
			if ( 'step' === $f['type'] ) {
				$steps[] = $f;
			} elseif ( ! $steps && $i === 0 && in_array( 'step', array_column( $fields, 'type' ), true ) ) {
				$steps[] = array( 'type' => 'step', 'key' => '_first', 'label' => '' );
			}
		}
		$cap  = 'yes' === ( $s['captcha'] ?? '' ) ? WBWAF_Spam::script() : null;
		$doc  = \Elementor\Plugin::$instance->documents->get_current();
		$post = $doc ? $doc->get_main_id() : get_the_ID();
		$conf = array( 'rules' => (object) $rules, 'after' => $s['after'] ?? 'swap', 'stats' => 'yes' === ( $s['stats'] ?? 'yes' ) ? 1 : 0, 'check' => (string) ( $s['msg_check'] ?? '' ), 'failed' => (string) ( $s['msg_failed'] ?? '' ), 'sending' => (string) ( $s['sending'] ?? '' ) );
		$cls  = 'wbwaf is-' . sanitize_html_class( $s['look'] ? $s['look'] : 'box' ) . ' lab-' . sanitize_html_class( $s['labels'] ? $s['labels'] : 'top' ) . ( 'yes' === ( $s['btn_line'] ?? '' ) && ! $steps ? ' is-row' : '' ) . ( 'yes' !== ( $s['star'] ?? '' ) ? ' no-star' : '' );
		$file = in_array( 'file', array_column( $fields, 'type' ), true );
		echo '<form class="' . esc_attr( $cls ) . '" method="post" action="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '"' . ( $file ? ' enctype="multipart/form-data"' : '' ) . ' aria-label="' . esc_attr( $s['form_name'] ? $s['form_name'] : __( 'Form', 'wbw-advanced-forms' ) ) . '" data-wbwaf="' . esc_attr( wp_json_encode( $conf ) ) . '">';
		echo '<input type="hidden" name="action" value="wbwaf_send"><input type="hidden" name="form" value="' . esc_attr( $id ) . '"><input type="hidden" name="post" value="' . (int) $post . '"><input type="hidden" name="page" value="' . (int) get_queried_object_id() . '">';
		echo WBWAF_Spam::fields( $id, $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped there.
		if ( $steps ) {
			$this->progress( $s, $steps );
		}
		if ( $edit ) {
			if ( ! $cap && 'yes' === ( $s['captcha'] ?? '' ) ) {
				self::note( __( 'The CAPTCHA is not shown yet: enter its keys first.', 'wbw-advanced-forms' ), admin_url( 'admin.php?page=wbwaf#settings' ), __( 'Settings', 'wbw-advanced-forms' ) );
			}
			if ( $closed ) {
				/* translators: %s: text for visitors */
				self::note( sprintf( __( 'Visitors do not see this form now, but: %s', 'wbw-advanced-forms' ), $closed ) );
			}
		}
		$open = false;
		$n    = 0;
		if ( ! $steps ) {
			echo '<div class="wbwaf-fs">';
		}
		foreach ( $fields as $i => $f ) {
			if ( $steps && ( 'step' === $f['type'] || ! $i ) ) {
				$label = 'step' === $f['type'] ? (string) $f['label'] : '';
				echo $open ? '</fieldset>' : '';
				echo '<fieldset class="wbwaf-step wbwaf-fs" data-step="' . esc_attr( 'step' === $f['type'] ? $f['key'] : '_first' ) . '"' . ( $n && ! $edit ? ' data-later' : '' ) . '><legend class="' . ( '' === $label ? 'wbwaf-sr' : 'wbwaf-h' ) . '" tabindex="-1">' . esc_html( '' !== $label ? $label : sprintf( WBWAF_Fields::texts()['step'], $n + 1, count( $steps ) ) ) . '</legend>';
				$open = true;
				++$n;
				if ( 'step' === $f['type'] ) {
					continue;
				}
			}
			$this->field( $f, $id );
		}
		if ( ! $steps ) {
			$this->question( $s, $cap, $id );
			$this->buttons( $s, false );
			echo '</div>';
		} else {
			$this->question( $s, $cap, $id );
			echo '</fieldset>';
			$this->buttons( $s, true );
		}
		echo '<div class="wbwaf-msg" role="status" tabindex="-1" hidden></div>' . ( $steps ? '<noscript><style>.wbwaf-step[data-later]{display:flex!important}</style></noscript>' : '' ) . '</form>';
	}

	private function progress( $s, $steps ) {
		$how = $s['progress'] ? $s['progress'] : 'names';
		if ( 'none' === $how ) {
			return;
		}
		$n = count( $steps );
		echo '<div class="wbwaf-prog is-' . esc_attr( $how ) . '"><p class="wbwaf-stept' . ( 'names' === $how || 'dots' === $how ? ' wbwaf-sr' : '' ) . '">' . esc_html( sprintf( WBWAF_Fields::texts()['step'], 1, $n ) ) . '</p>';
		if ( 'bar' === $how ) {
			echo '<div class="wbwaf-bar"><i style="width:' . esc_attr( round( 100 / $n ) ) . '%"></i></div>';
		} elseif ( 'text' !== $how ) {
			echo '<ol aria-hidden="true">';
			foreach ( $steps as $i => $f ) {
				echo '<li data-for="' . esc_attr( $f['key'] ) . '"' . ( $i ? '' : ' class="is-on"' ) . '><b>' . ( 'names' === $how ? (int) $i + 1 : '' ) . '</b>' . ( 'names' === $how ? '<span>' . esc_html( $f['label'] ) . '</span>' : '' ) . '</li>';
			}
			echo '</ol>';
		}
		echo '</div>';
	}

	private function question( $s, $cap, $form ) {
		if ( 'yes' === ( $s['ask'] ?? '' ) ) {
			$q  = WBWAF_Spam::question( $form, $s );
			$id = 'wbwaf-' . $form . '-q';
			echo '<div class="wbwaf-f" data-key="_q" data-type="text"><label class="wbwaf-l" for="' . esc_attr( $id ) . '">' . esc_html( $q[0] ) . '<i aria-hidden="true">*</i></label><div class="wbwaf-c"><input class="wbwaf-in" type="text" id="' . esc_attr( $id ) . '" name="q" autocomplete="off" required aria-describedby="' . esc_attr( $id ) . '-e"' . ( $q[1] ? ' inputmode="numeric"' : '' ) . '>' . $q[1] . '<p class="wbwaf-err" id="' . esc_attr( $id ) . '-e" hidden></p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- numbers and a signature.
		}
		if ( $cap ) {
			echo '<div class="wbwaf-f" data-key="_cap" data-type="cap"><div class="wbwaf-c"><div class="wbwaf-cap"></div><p class="wbwaf-err" hidden></p></div></div>';
		}
	}

	private function buttons( $s, $steps ) {
		echo '<div class="wbwaf-btns is-' . esc_attr( $s['btn'] ? $s['btn'] : 'start' ) . '">';
		if ( $steps ) {
			echo '<button type="button" class="wbwaf-back" hidden>' . esc_html( $s['back'] ? $s['back'] : __( 'Back', 'wbw-advanced-forms' ) ) . '</button><button type="button" class="wbwaf-go wbwaf-next" hidden>' . esc_html( $s['next'] ? $s['next'] : __( 'Next', 'wbw-advanced-forms' ) ) . '</button>';
		}
		echo '<button type="submit" class="wbwaf-go wbwaf-send"><span>' . esc_html( $s['send'] ? $s['send'] : __( 'Send', 'wbw-advanced-forms' ) ) . '</span>';
		if ( ! empty( $s['icon']['value'] ) ) {
			\Elementor\Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
		}
		echo '</button></div>';
	}

	private static function attrs( $a ) {
		$h = '';
		foreach ( $a as $k => $v ) {
			if ( null !== $v && false !== $v && '' !== $v ) {
				$h .= ' ' . $k . ( true === $v ? '' : '="' . esc_attr( $v ) . '"' );
			}
		}
		return $h;
	}

	/** One field. Everything that comes from the settings is escaped here. */
	private function field( $f, $form ) {
		$t    = $f['type'];
		$k    = $f['key'];
		$id   = 'wbwaf-' . $form . '-' . $k;
		$name = 'f[' . $k . ']';
		$need = 'yes' === ( $f['need'] ?? '' );
		$cls  = 'wbwaf-f is-' . $t . ' elementor-repeater-item-' . sanitize_html_class( $f['_id'] ?? '' );
		$v    = WBWAF_Fields::has_value( $f ) && 'file' !== $t ? WBWAF_Fields::start( $f ) : '';
		if ( 'hidden' === $t ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '" data-key="' . esc_attr( $k ) . '">';
			return;
		}
		if ( 'info' === $t ) {
			echo '<div class="' . esc_attr( $cls ) . '" data-key="' . esc_attr( $k ) . '" data-type="info">' . wp_kses_post( ! empty( $f['text'] ) ? $f['text'] : '<p>' . esc_html( $f['label'] ) . '</p>' ) . '</div>';
			return;
		}
		$label = (string) ( $f['label'] ?? '' );
		$star  = $need ? '<i aria-hidden="true">*</i>' : '';
		$help  = trim( (string) ( $f['help'] ?? '' ) );
		$desc  = trim( ( '' !== $help ? $id . '-h ' : '' ) . $id . '-e' );
		$group = in_array( $t, array( 'radio', 'checks', 'rating' ), true );
		$min   = $f['min'] ?? '';
		$max   = $f['max'] ?? '';
		$must  = $need && 'yes' !== ( $f['cond'] ?? '' ); // Without scripts, a field that may be hidden must not stop the browser.
		$base  = array( 'id' => $id, 'name' => $name, 'required' => $must, 'aria-required' => $need ? 'true' : null, 'aria-describedby' => $desc, 'class' => 'wbwaf-in' );
		$hint  = (string) ( $f['hint'] ?? '' );
		$conf  = array_filter( array( 'data-error' => $f['error'] ?? '', 'data-min' => in_array( $t, array( 'text', 'textarea', 'tel', 'checks' ), true ) ? $min : '', 'data-max' => in_array( $t, array( 'text', 'textarea', 'tel', 'checks', 'file' ), true ) ? $max : '', 'data-pattern' => in_array( $t, array( 'text', 'tel' ), true ) ? ( $f['pattern'] ?? '' ) : '' ), 'strlen' );
		$multi = 'select' === $t && 'yes' === ( $f['multi'] ?? '' );
		if ( $multi && $max ) {
			$conf['data-max'] = $max;
		}
		if ( 'date' === $t && ! empty( $f['days_off'] ) ) {
			$conf['data-off'] = implode( ',', (array) $f['days_off'] );
		}
		if ( 'file' === $t ) {
			$conf['data-mb']  = WBWAF_Fields::mb( $f );
			$conf['data-max'] = max( 1, (int) $max );
			$conf['data-ext'] = implode( ',', WBWAF_Fields::endings( $f ) );
		}
		echo '<div class="' . esc_attr( $cls . ( '' !== $v ? ' has-v' : '' ) ) . '" data-key="' . esc_attr( $k ) . '" data-type="' . esc_attr( $t ) . '"' . self::attrs( $conf ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in attrs().
		if ( $group ) {
			echo '<div role="' . ( 'checks' === $t ? 'group' : 'radiogroup' ) . '" class="wbwaf-g" aria-labelledby="' . esc_attr( $id ) . '-l" aria-describedby="' . esc_attr( $desc ) . '"' . ( $need && 'checks' !== $t ? ' aria-required="true"' : '' ) . '>';
		}
		if ( 'accept' !== $t && '' !== $label ) {
			echo $group ? '<span class="wbwaf-l" id="' . esc_attr( $id ) . '-l">' : '<label class="wbwaf-l" for="' . esc_attr( $id ) . '">';
			echo esc_html( $label ) . $star . ( $need && $group ? '<span class="wbwaf-sr"> ' . esc_html__( 'required', 'wbw-advanced-forms' ) . '</span>' : '' ) . ( $group ? '</span>' : '</label>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed HTML.
		} elseif ( 'accept' !== $t ) {
			$base['aria-label'] = $hint ? $hint : $k;
		}
		echo '<div class="wbwaf-c">';
		switch ( $t ) {
			case 'textarea':
				echo '<textarea' . self::attrs( $base + array( 'rows' => max( 2, (int) ( $f['rows'] ?? 5 ) ), 'placeholder' => $hint ? $hint : ' ', 'autocomplete' => $f['auto'] ?? '' ) ) . '>' . esc_textarea( $v ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'select':
				$have = $multi ? array_map( 'trim', explode( ',', $v ) ) : array( $v );
				$at   = $base;
				if ( $multi ) {
					$at['name'] = $name . '[]';
				}
				echo '<select' . self::attrs( $at + array( 'multiple' => $multi, 'size' => $multi ? min( 6, count( WBWAF_Fields::options( $f ) ) ) : null ) ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
				if ( ! $multi ) {
					echo '<option value="">' . esc_html( $hint ? $hint : __( 'Please choose', 'wbw-advanced-forms' ) ) . '</option>';
				}
				foreach ( WBWAF_Fields::options( $f ) as $o => $l ) {
					echo '<option value="' . esc_attr( $o ) . '"' . selected( in_array( (string) $o, $have, true ), true, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			case 'radio':
			case 'checks':
				$have = 'checks' === $t ? array_map( 'trim', explode( ',', $v ) ) : array( $v );
				echo '<div class="wbwaf-chs is-' . esc_attr( ! empty( $f['shape'] ) ? $f['shape'] : 'list' ) . '">';
				foreach ( WBWAF_Fields::options( $f ) as $o => $l ) {
					echo '<label class="wbwaf-ch"><input type="' . ( 'checks' === $t ? 'checkbox' : 'radio' ) . '" name="' . esc_attr( $name . ( 'checks' === $t ? '[]' : '' ) ) . '" value="' . esc_attr( $o ) . '"' . checked( in_array( (string) $o, $have, true ), true, false ) . ( $must && 'radio' === $t ? ' required' : '' ) . '><span>' . esc_html( $l ) . '</span></label>';
				}
				echo '</div>';
				break;
			case 'accept':
				echo '<label class="wbwaf-ch"><input type="checkbox" value="1"' . self::attrs( array( 'class' => null ) + $base ) . checked( '1', $v, false ) . '><span>' . wp_kses( ! empty( $f['text'] ) ? preg_replace( '~^\s*<p>|</p>\s*$~', '', $f['text'] ) : esc_html( $label ), array( 'a' => array( 'href' => 1, 'target' => 1, 'rel' => 1 ), 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'br' => array() ) ) . $star . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'rating':
				echo '<div class="wbwaf-stars">';
				$n = WBWAF_Fields::stars( $f );
				for ( $i = 1; $i <= $n; $i++ ) {
					/* translators: 1: chosen stars, 2: all stars */
					echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . (int) $i . '"' . checked( (string) $i, $v, false ) . ( $must ? ' required' : '' ) . '><span class="wbwaf-sr">' . esc_html( sprintf( __( '%1$d of %2$d stars', 'wbw-advanced-forms' ), $i, $n ) ) . '</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2.6 2.9 6 6.5.9-4.7 4.6 1.1 6.5L12 17.5l-5.8 3.1 1.1-6.5L2.6 9.5l6.5-.9z"/></svg></label>';
				}
				echo '</div>';
				break;
			case 'range':
				$lo  = is_numeric( $min ) ? $min : 0;
				$hi  = is_numeric( $max ) ? $max : 100;
				$val = is_numeric( $v ) ? $v : $lo;
				echo '<div class="wbwaf-range"><input type="range"' . self::attrs( array( 'class' => null, 'required' => null, 'min' => $lo, 'max' => $hi, 'step' => ! empty( $f['step'] ) ? $f['step'] : 1, 'value' => $val, 'data-unit' => $f['unit'] ?? '' ) + $base ) . '><output for="' . esc_attr( $id ) . '">' . esc_html( trim( $val . ' ' . ( $f['unit'] ?? '' ) ) ) . '</output></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'file':
				$many = (int) $max > 1;
				$ends = WBWAF_Fields::endings( $f );
				/* translators: 1: list of file types, 2: size in MB */
				$info = sprintf( __( '%1$s, up to %2$s MB', 'wbw-advanced-forms' ), strtoupper( implode( ', ', array_slice( $ends, 0, 6 ) ) . ( count( $ends ) > 6 ? '…' : '' ) ), WBWAF_Fields::mb( $f ) );
				echo '<div class="wbwaf-drop"><input type="file"' . self::attrs( array( 'class' => null, 'name' => 'u[' . $k . '][]', 'multiple' => $many, 'accept' => '.' . implode( ',.', $ends ) ) + $base ) . '><p><strong>' . esc_html( $many ? __( 'Choose files or drop them here', 'wbw-advanced-forms' ) : __( 'Choose a file or drop it here', 'wbw-advanced-forms' ) ) . '</strong><span>' . esc_html( $info ) . '</span></p><ul class="wbwaf-files"></ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			default:
				$at = $base + array( 'type' => $t, 'value' => $v, 'placeholder' => $hint ? $hint : ' ' );
				if ( 'number' === $t ) {
					$at += array( 'min' => $min, 'max' => $max, 'step' => ! empty( $f['step'] ) ? $f['step'] : 'any', 'inputmode' => 'decimal' );
				} elseif ( 'date' === $t ) {
					$at = array( 'placeholder' => null ) + $at + array( 'min' => WBWAF_Fields::day( $f['day_from'] ?? '' ), 'max' => WBWAF_Fields::day( $f['day_to'] ?? '' ) );
				} elseif ( 'time' === $t ) {
					$at = array( 'placeholder' => null ) + $at + array( 'min' => WBWAF_Fields::clock( $f['time_from'] ?? '' ), 'max' => WBWAF_Fields::clock( $f['time_to'] ?? '' ) );
				}
				$auto = array( 'email' => 'email', 'tel' => 'tel', 'url' => 'url' );
				if ( in_array( $t, array( 'text', 'email', 'tel', 'url' ), true ) ) {
					$at['autocomplete'] = ! empty( $f['auto'] ) ? $f['auto'] : ( $auto[ $t ] ?? ( array( 'name' => 'name', 'your_name' => 'name', 'first_name' => 'given-name', 'last_name' => 'family-name', 'company' => 'organization' )[ $k ] ?? null ) );
				}
				echo '<input' . self::attrs( $at ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( '' !== $help ) {
			echo '<p class="wbwaf-help" id="' . esc_attr( $id ) . '-h">' . esc_html( $help ) . '</p>';
		}
		echo '<p class="wbwaf-err" id="' . esc_attr( $id ) . '-e" hidden></p></div>' . ( $group ? '</div>' : '' ) . '</div>';
	}
}

/** The same form behind a button. */
class WBWAF_W_window extends WBWAF_W_form {

	const KEY = 'window';

	protected function register_controls() {
		$this->open( 'win', __( 'Window', 'wbw-advanced-forms' ) );
		$this->text( 'win_btn', __( 'Button on the page', 'wbw-advanced-forms' ), __( 'Write to us', 'wbw-advanced-forms' ) );
		$this->add_control( 'win_icon', array( 'label' => __( 'Icon', 'wbw-advanced-forms' ), 'type' => C::ICONS, 'skin' => 'inline', 'label_block' => false ) );
		$this->text( 'win_h', __( 'Heading', 'wbw-advanced-forms' ), __( 'How can we help?', 'wbw-advanced-forms' ) );
		$this->add_control( 'win_t', array( 'label' => __( 'Text', 'wbw-advanced-forms' ), 'type' => C::TEXTAREA, 'rows' => 3 ) );
		$this->pick( 'win_pos', __( 'Position', 'wbw-advanced-forms' ), array( 'mid' => __( 'Middle', 'wbw-advanced-forms' ), 'side' => __( 'From the side', 'wbw-advanced-forms' ), 'corner' => __( 'Corner below', 'wbw-advanced-forms' ) ), 'mid' );
		$this->yes( 'win_fix', __( 'Button stays in the corner of the screen', 'wbw-advanced-forms' ), '' );
		$this->pick( 'win_open', __( 'Also open by itself', 'wbw-advanced-forms' ), array( '' => __( 'No', 'wbw-advanced-forms' ), 'time' => __( 'After some seconds', 'wbw-advanced-forms' ), 'scroll' => __( 'After half of the page', 'wbw-advanced-forms' ), 'exit' => __( 'When the mouse leaves the page', 'wbw-advanced-forms' ) ), '' );
		$this->num( 'win_sec', __( 'Seconds', 'wbw-advanced-forms' ), 10, 1, 600, array( 'win_open' => 'time' ) );
		$this->num( 'win_days', __( 'Again after so many days', 'wbw-advanced-forms' ), 7, 0, 365, array( 'win_open!' => '' ), __( '0: on every page. The browser of the visitor remembers it, without a cookie.', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
		parent::register_controls();
		$this->button_style( 'wb', __( 'Button on the page', 'wbw-advanced-forms' ), '.wbwaf-open' );
		$this->open( 's_win', __( 'Window', 'wbw-advanced-forms' ), true );
		$this->size( 'win_w', __( 'Width', 'wbw-advanced-forms' ), '.wbwaf-win', '--wbwaf-ww', 1200 );
		$this->color( 'win_b', __( 'Background', 'wbw-advanced-forms' ), '.wbwaf-win', 'background' );
		$this->color( 'win_v', __( 'Colour over the page', 'wbw-advanced-forms' ), '.wbwaf-win::backdrop', 'background' );
		$this->color( 'win_hc', __( 'Heading', 'wbw-advanced-forms' ), '.wbwaf-wh' );
		$this->typo( 'win_ht', '.wbwaf-wh' );
		$this->color( 'win_tc', __( 'Text', 'wbw-advanced-forms' ), '.wbwaf-wt' );
		$this->size( 'win_r', __( 'Round corners', 'wbw-advanced-forms' ), '.wbwaf-win', 'border-radius', 60 );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$id   = 'wbwaf-win-' . $this->get_id();
		$auto = $s['win_open'] ? array( 'how' => $s['win_open'], 'sec' => (int) ( $s['win_sec'] ?? 10 ), 'days' => (int) ( $s['win_days'] ?? 7 ) ) : null;
		$edit = self::editing();
		if ( '' !== (string) $s['win_btn'] || ! empty( $s['win_icon']['value'] ) ) {
			echo '<button type="button" class="wbwaf-open' . ( 'yes' === ( $s['win_fix'] ?? '' ) && ! $edit ? ' is-fix' : '' ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $id ) . '"' . ( '' === (string) $s['win_btn'] ? ' aria-label="' . esc_attr( $s['win_h'] ? $s['win_h'] : __( 'Open the form', 'wbw-advanced-forms' ) ) . '"' : '' ) . '>';
			if ( ! empty( $s['win_icon']['value'] ) ) {
				\Elementor\Icons_Manager::render_icon( $s['win_icon'], array( 'aria-hidden' => 'true' ) );
			}
			echo esc_html( $s['win_btn'] ) . '</button>';
		}
		echo ( $edit ? '<div' : '<dialog' ) . ' class="wbwaf-win is-' . esc_attr( $s['win_pos'] ? $s['win_pos'] : 'mid' ) . '" id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $s['win_h'] ? $s['win_h'] : __( 'Form', 'wbw-advanced-forms' ) ) . '"' . ( $auto ? ' data-auto="' . esc_attr( wp_json_encode( $auto ) ) . '"' : '' ) . '>';
		echo '<button type="button" class="wbwaf-x" aria-label="' . esc_attr__( 'Close', 'wbw-advanced-forms' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
		echo $s['win_h'] ? '<h2 class="wbwaf-wh">' . esc_html( $s['win_h'] ) . '</h2>' : '';
		echo $s['win_t'] ? '<p class="wbwaf-wt">' . nl2br( esc_html( $s['win_t'] ) ) . '</p>' : '';
		$this->form( $s );
		echo $edit ? '</div>' : '</dialog>';
	}
}

/** How many have sent a form. */
class WBWAF_W_count extends WBWAF_Widget {

	const KEY = 'count';

	protected function register_controls() {
		$this->open( 'main', __( 'Counter', 'wbw-advanced-forms' ) );
		$this->pick( 'form', __( 'Form', 'wbw-advanced-forms' ), array( '' => __( 'Choose…', 'wbw-advanced-forms' ) ) + WBWAF_Store::names(), '', array(), __( 'A form is in this list as soon as it has a saved submission.', 'wbw-advanced-forms' ) );
		$this->num( 'plus', __( 'Add to the number', 'wbw-advanced-forms' ), 0, 0, 9999999 );
		$this->text( 'text', __( 'Text', 'wbw-advanced-forms' ), __( '{number} people have already signed up', 'wbw-advanced-forms' ), array(), __( '{number} is the number, {goal} the goal.', 'wbw-advanced-forms' ) );
		$this->num( 'goal', __( 'Goal', 'wbw-advanced-forms' ), '', 0, 9999999, array(), __( 'With a goal, a bar is shown.', 'wbw-advanced-forms' ) );
		$this->end_controls_section();
		$this->open( 's_main', __( 'Look', 'wbw-advanced-forms' ), true );
		$this->side();
		$this->color( 'c', __( 'Text', 'wbw-advanced-forms' ), '.wbwaf-count' );
		$this->typo( 't', '.wbwaf-count' );
		$this->color( 'nc', __( 'Number', 'wbw-advanced-forms' ), '.wbwaf-count b' );
		$this->typo( 'nt', '.wbwaf-count b', array(), __( 'Number', 'wbw-advanced-forms' ) );
		$this->color( 'bar', __( 'Bar', 'wbw-advanced-forms' ), '.wbwaf-cbar', '--wbwaf-main' );
		$this->color( 'bar2', __( 'Bar: background', 'wbw-advanced-forms' ), '.wbwaf-cbar', 'background' );
		$this->size( 'bar_h', __( 'Height of the bar', 'wbw-advanced-forms' ), '.wbwaf-cbar', 'height', 40 );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! $s['form'] ) {
			self::note( __( 'Choose a form on the left. It must have been sent at least once.', 'wbw-advanced-forms' ) );
			return;
		}
		$n    = WBWAF_Store::count( array( 'form' => $s['form'] ) ) + (int) $s['plus'];
		$goal = (int) $s['goal'];
		echo '<div class="wbwaf-count"><p>' . strtr( esc_html( $s['text'] ), array( '{number}' => '<b>' . esc_html( number_format_i18n( $n ) ) . '</b>', '{goal}' => esc_html( number_format_i18n( $goal ) ) ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $goal ) {
			$p = min( 100, round( 100 * $n / $goal ) );
			echo '<div class="wbwaf-cbar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( $p ) . '" aria-label="' . esc_attr__( 'Goal', 'wbw-advanced-forms' ) . '"><i style="width:' . esc_attr( $p ) . '%"></i></div>';
		}
		echo '</div>';
	}
}
