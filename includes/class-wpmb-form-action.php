<?php
/**
 * Elementor Pro Form "Actions After Submit" → WP Pro Member.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use ElementorPro\Modules\Forms\Classes\Action_Base;

class WPMB_Form_Action extends Action_Base {

	public function get_name() {
		return WPMB_ACTION;
	}

	public function get_label() {
		return esc_html__( 'WP Pro Member', 'wp-pro-member' );
	}

	public function register_settings_section( $widget ) {
		$condition = array( 'submit_actions' => $this->get_name() );

		$widget->start_controls_section(
			'section_wppm',
			array(
				'label'     => esc_html__( 'WP Pro Member', 'wp-pro-member' ),
				'condition' => $condition,
			)
		);

		$widget->add_control(
			'wppm_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					/* translators: %s: settings page link */
					esc_html__( 'Discount code, booking link, texts, email and member session length are set in %s.', 'wp-pro-member' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-member' ) ) . '" target="_blank">WP Pro Member → Settings</a>'
				),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$widget->add_control(
			'wppm_preview',
			array(
				'label'        => esc_html__( 'Preview in editor', 'wp-pro-member' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => '',
				'options'      => array(
					''       => esc_html__( 'Form', 'wp-pro-member' ),
					'thanks' => esc_html__( 'Thank you (no code)', 'wp-pro-member' ),
					'code'   => esc_html__( 'Thank you + member code', 'wp-pro-member' ),
				),
				'prefix_class' => 'wppm-preview-',
				'render_type'  => 'template',
				'description'  => esc_html__( 'Only changes what you see in the Elementor editor, so you can style the thank-you panel. Visitors always see the form first.', 'wp-pro-member' ),
			)
		);

		$widget->add_control(
			'wppm_email_field',
			array(
				'label'       => esc_html__( 'Email field ID', 'wp-pro-member' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'email',
				'description' => esc_html__( 'The field’s ID (Advanced tab of the field). If not found, the first Email field is used.', 'wp-pro-member' ),
			)
		);

		$widget->add_control(
			'wppm_name_field',
			array(
				'label'       => esc_html__( 'Name field ID (optional)', 'wp-pro-member' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'name',
				'description' => esc_html__( 'Used for “Dear {guest_name}” in the email and the Welcome text. If the form has no such field, the fallback names are used.', 'wp-pro-member' ),
			)
		);

		$widget->add_control(
			'wppm_hide_selector',
			array(
				'label'       => esc_html__( 'Also hide after success', 'wp-pro-member' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '.elementor-widget-heading, .elementor-widget-text-editor',
				'description' => esc_html__( 'CSS selector of other widgets in the same popup/section to hide when the thank-you panel shows (e.g. the “Stay in Touch” title). Leave empty to hide only the form.', 'wp-pro-member' ),
				'label_block' => true,
			)
		);

		$widget->add_control(
			'wppm_google',
			array(
				'label'        => esc_html__( 'Sign in with Google button', 'wp-pro-member' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'separator'    => 'before',
				'prefix_class' => 'wppm-google-',
				'render_type'  => 'template',
				'description'  => WPMB_Google::enabled()
					? esc_html__( 'Guests can subscribe with their Google account instead of typing the form.', 'wp-pro-member' )
					: sprintf(
						/* translators: %s: settings page link */
						esc_html__( 'Turn it on and add your Google Client ID in %s first.', 'wp-pro-member' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=wp-pro-member&tab=google' ) ) . '" target="_blank">WP Pro Member → Sign in with Google</a>'
					),
			)
		);
		$widget->add_control(
			'wppm_google_position',
			array(
				'label'        => esc_html__( 'Google button position', 'wp-pro-member' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'top',
				'options'      => array(
					'top'    => esc_html__( 'Above the form fields', 'wp-pro-member' ),
					'bottom' => esc_html__( 'Below the Subscribe button', 'wp-pro-member' ),
				),
				'prefix_class' => 'wppm-gpos-',
				'render_type'  => 'template',
				'condition'    => array( 'wppm_google' => 'yes' ),
			)
		);

		$widget->end_controls_section();

		/* ---------- Style: Google button area ---------- */

		$widget->start_controls_section(
			'section_wppm_google_style',
			array(
				'label'     => esc_html__( 'WP Pro Member – Google button', 'wp-pro-member' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'submit_actions' => $this->get_name(),
					'wppm_google'    => 'yes',
				),
			)
		);
		$widget->add_responsive_control(
			'wppm_google_align',
			array(
				'label'                => esc_html__( 'Alignment', 'wp-pro-member' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-member' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-member' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'wp-pro-member' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'align-items: flex-start; text-align: left;',
					'center' => 'align-items: center; text-align: center;',
					'right'  => 'align-items: flex-end; text-align: right;',
				),
				'selectors'            => array( '{{WRAPPER}} .wppm-google' => '{{VALUE}}' ),
			)
		);
		$widget->add_responsive_control(
			'wppm_google_space',
			array(
				'label'      => esc_html__( 'Space to the form', 'wp-pro-member' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .wppm-google--top'    => 'margin-bottom: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .wppm-google--bottom' => 'margin-top: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->text_style( $widget, 'wppm_gdiv', __( 'Divider text (“or”)', 'wp-pro-member' ), '{{WRAPPER}} .wppm-google__divider span' );
		$this->color( $widget, 'wppm_gdiv_line', __( 'Divider line color', 'wp-pro-member' ), '{{WRAPPER}} .wppm-google__divider::before, {{WRAPPER}} .wppm-google__divider::after', 'background-color' );
		$this->text_style( $widget, 'wppm_gconsent', __( 'Consent text', 'wp-pro-member' ), '{{WRAPPER}} .wppm-google__consent, {{WRAPPER}} .wppm-google__consent p, {{WRAPPER}} .wppm-google__consent a' );
		$widget->end_controls_section();

		/* ---------- Style: each text part gets color + typography (Global Colors / Global Fonts available) ---------- */

		$widget->start_controls_section(
			'section_wppm_style',
			array(
				'label'     => esc_html__( 'WP Pro Member Panel', 'wp-pro-member' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $condition,
			)
		);

		$widget->add_responsive_control(
			'wppm_gap',
			array(
				'label'      => esc_html__( 'Space between items', 'wp-pro-member' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppm-panel' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$widget->add_responsive_control(
			'wppm_align',
			array(
				'label'     => esc_html__( 'Alignment', 'wp-pro-member' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'wp-pro-member' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'wp-pro-member' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'wp-pro-member' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors_dictionary' => array(
					'left'   => 'align-items: flex-start; text-align: left;',
					'center' => 'align-items: center; text-align: center;',
					'right'  => 'align-items: flex-end; text-align: right;',
				),
				'selectors' => array( '{{WRAPPER}} .wppm-panel' => '{{VALUE}}' ),
			)
		);

		/* Check icon (thank-you only) */
		$this->style_heading( $widget, 'wppm_icon_h', __( 'Check icon (no code)', 'wp-pro-member' ) );
		$this->color( $widget, 'wppm_icon_color', __( 'Color', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel__icon', 'color' );
		$widget->add_responsive_control(
			'wppm_icon_size',
			array(
				'label'      => esc_html__( 'Size', 'wp-pro-member' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 20, 'max' => 160 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppm-panel__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->text_style( $widget, 'wppm_heading', __( 'Heading', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__heading' );
		$this->text_style( $widget, 'wppm_message', __( 'Message', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__message, {{WRAPPER}} .wppm-panel .wppm-panel__message p' );
		$this->text_style( $widget, 'wppm_codelabel', __( 'Code label', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__code-label' );

		/* Code box */
		$this->text_style( $widget, 'wppm_code', __( 'Code', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel button.wppm-panel__code' );
		$this->color( $widget, 'wppm_code_bg', __( 'Background', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel button.wppm-panel__code', 'background-color' );
		$this->color( $widget, 'wppm_code_border', __( 'Border color', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel button.wppm-panel__code', 'border-color' );
		$widget->add_control(
			'wppm_code_border_style',
			array(
				'label'     => esc_html__( 'Border style', 'wp-pro-member' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					''       => esc_html__( 'Default (dashed)', 'wp-pro-member' ),
					'solid'  => esc_html__( 'Solid', 'wp-pro-member' ),
					'dotted' => esc_html__( 'Dotted', 'wp-pro-member' ),
					'double' => esc_html__( 'Double', 'wp-pro-member' ),
					'none'   => esc_html__( 'None', 'wp-pro-member' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppm-panel button.wppm-panel__code' => 'border-style: {{VALUE}};' ),
			)
		);
		$widget->add_responsive_control(
			'wppm_code_padding',
			array(
				'label'      => esc_html__( 'Padding', 'wp-pro-member' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wppm-panel button.wppm-panel__code' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		/* Book button */
		$this->text_style( $widget, 'wppm_book', __( 'Book button – line 1', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__book .wppm-panel__book-text' );
		$this->text_style( $widget, 'wppm_booksub', __( 'Book button – line 2', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__book .wppm-panel__book-sub' );
		$this->style_heading( $widget, 'wppm_btn_h', __( 'Book button', 'wp-pro-member' ) );
		$this->color( $widget, 'wppm_button_bg', __( 'Background', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel a.wppm-panel__book', 'background-color' );
		$this->color( $widget, 'wppm_button_bg_hover', __( 'Background (hover)', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel a.wppm-panel__book:hover, {{WRAPPER}} .wppm-panel a.wppm-panel__book:focus', 'background-color' );
		$this->color( $widget, 'wppm_button_text_hover', __( 'Text color (hover)', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel a.wppm-panel__book:hover span, {{WRAPPER}} .wppm-panel a.wppm-panel__book:focus span', 'color' );
		$widget->add_responsive_control(
			'wppm_button_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'wp-pro-member' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .wppm-panel a.wppm-panel__book' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$widget->add_responsive_control(
			'wppm_button_padding',
			array(
				'label'      => esc_html__( 'Padding', 'wp-pro-member' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .wppm-panel a.wppm-panel__book' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->text_style( $widget, 'wppm_note', __( 'Note under the button', 'wp-pro-member' ), '{{WRAPPER}} .wppm-panel .wppm-panel__note, {{WRAPPER}} .wppm-panel .wppm-panel__note p' );

		$widget->end_controls_section();
	}

	/** Small heading row inside the style section. */
	private function style_heading( $widget, $id, $label ) {
		$widget->add_control(
			$id,
			array(
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
	}

	/** Color control that offers the site's Global Colors. */
	private function color( $widget, $id, $label, $selector, $property ) {
		$widget->add_control(
			$id,
			array(
				'label'     => esc_html( $label ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'active' => true ),
				'selectors' => array( $selector => $property . ': {{VALUE}};' ),
			)
		);
	}

	/** Heading + Color + Typography (Global Fonts, family, size, weight, style…) for one text part. */
	private function text_style( $widget, $prefix, $label, $selector ) {
		$this->style_heading( $widget, $prefix . '_h', $label );
		$this->color( $widget, $prefix . '_color', __( 'Color', 'wp-pro-member' ), $selector, 'color' );
		$widget->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $prefix . '_typo',
				'label'    => esc_html__( 'Typography', 'wp-pro-member' ),
				'selector' => $selector,
				'global'   => array( 'active' => true ),
			)
		);
	}

	public function run( $record, $ajax_handler ) {
		$settings = $record->get( 'form_settings' );
		$fields   = $record->get( 'fields' );

		$field_id = ! empty( $settings['wppm_email_field'] ) ? $settings['wppm_email_field'] : 'email';
		$email    = '';
		if ( isset( $fields[ $field_id ] ) ) {
			$email = $fields[ $field_id ]['value'];
		} else {
			foreach ( $fields as $id => $field ) {
				if ( isset( $field['type'] ) && 'email' === $field['type'] ) {
					$email    = $field['value'];
					$field_id = $id;
					break;
				}
			}
		}
		$email = sanitize_email( (string) $email );
		$name  = self::find_name( $fields, ! empty( $settings['wppm_name_field'] ) ? $settings['wppm_name_field'] : 'name' );
		if ( ! is_email( $email ) ) {
			$ajax_handler->add_error( $field_id, esc_html__( 'Please enter a valid email address.', 'wp-pro-member' ) );
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification -- Elementor Pro verifies the form request.
		$lang = isset( $_POST['wppm_lang'] ) ? sanitize_key( wp_unslash( $_POST['wppm_lang'] ) ) : '';
		if ( ! $lang && ! empty( $_POST['post_id'] ) ) {
			$post_id = absint( $_POST['post_id'] );
			$lang    = (string) apply_filters(
				'wpml_element_language_code',
				null,
				array(
					'element_id'   => $post_id,
					'element_type' => get_post_type( $post_id ),
				)
			);
		}
		$source = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : wp_get_referer();
		// phpcs:enable
		if ( ! $lang ) {
			$lang = WPMB_Settings::current_lang();
		}

		$response = WPMB_Subscribe::process( $email, $name, $lang, isset( $settings['form_name'] ) ? $settings['form_name'] : '', (string) $source, 'form', $record );

		$ajax_handler->add_response_data( 'wppm', $response );
	}

	/**
	 * Guest name from the form: the field with the given ID, else a text field whose
	 * ID or label looks like a name (Name, Full name, First name + Last name, ชื่อ).
	 */
	private static function find_name( $fields, $field_id ) {
		$clean = function ( $v ) {
			return trim( preg_replace( '/\s+/', ' ', sanitize_text_field( is_array( $v ) ? implode( ' ', $v ) : (string) $v ) ) );
		};
		if ( isset( $fields[ $field_id ] ) ) {
			return mb_substr( $clean( $fields[ $field_id ]['value'] ), 0, 60 );
		}
		$first = '';
		$last  = '';
		foreach ( $fields as $id => $field ) {
			$type = isset( $field['type'] ) ? $field['type'] : '';
			if ( ! in_array( $type, array( 'text', '' ), true ) ) {
				continue;
			}
			$key = strtolower( $id . ' ' . ( isset( $field['title'] ) ? $field['title'] : '' ) );
			if ( preg_match( '/first[\s_-]*name|given/', $key ) ) {
				$first = $clean( $field['value'] );
			} elseif ( preg_match( '/last[\s_-]*name|surname|family/', $key ) ) {
				$last = $clean( $field['value'] );
			} elseif ( '' === $first && ( preg_match( '/\bname\b|full[\s_-]*name|_name\b|ชื่อ/u', $key ) ) && ! preg_match( '/user|company|hotel/', $key ) ) {
				$first = $clean( $field['value'] );
			}
		}
		return mb_substr( trim( $first . ' ' . $last ), 0, 60 );
	}

	public function on_export( $element ) {
		return $element;
	}
}
