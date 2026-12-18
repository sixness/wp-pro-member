<?php
/**
 * Elementor widget: "Member Welcome" – shows "Welcome, {guest_name}" to members only.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Widget_Base;

class WPMB_Welcome_Widget extends Widget_Base {

	public function get_name() {
		return 'wppm-welcome';
	}

	public function get_title() {
		return esc_html__( 'Member Welcome', 'wp-pro-member' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'member', 'welcome', 'guest', 'wp pro member' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Member Welcome', 'wp-pro-member' ) ) );

		$this->add_control(
			'text',
			array(
				'label'       => esc_html__( 'Text', 'wp-pro-member' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => WPMB_Settings::get( 'welcome_text' ),
				'label_block' => true,
				'description' => esc_html__( '{guest_name} = the Name entered in the subscribe form. Empty = text from WP Pro Member settings (translatable with WPML).', 'wp-pro-member' ),
			)
		);
		$this->add_control(
			'fallback',
			array(
				'label'       => esc_html__( 'Name when the form has no Name', 'wp-pro-member' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => WPMB_Settings::get( 'welcome_fallback' ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'   => esc_html__( 'Icon', 'wp-pro-member' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'far fa-user-circle',
					'library' => 'fa-regular',
				),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => esc_html__( 'Link', 'wp-pro-member' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'description' => esc_html__( 'Optional. Tip: use the Popup dynamic tag to open the member popup (shows the member code).', 'wp-pro-member' ),
			)
		);
		$this->add_control(
			'editor_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Visible only to members on the live site. Shown here so you can style it.', 'wp-pro-member' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Member Welcome', 'wp-pro-member' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'wp-pro-member' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array( 'title' => esc_html__( 'Left', 'wp-pro-member' ), 'icon' => 'eicon-text-align-left' ),
					'center'     => array( 'title' => esc_html__( 'Center', 'wp-pro-member' ), 'icon' => 'eicon-text-align-center' ),
					'flex-end'   => array( 'title' => esc_html__( 'Right', 'wp-pro-member' ), 'icon' => 'eicon-text-align-right' ),
				),
				'selectors' => array( '{{WRAPPER}} .wppm-welcome-wrap' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => esc_html__( 'Text color', 'wp-pro-member' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'active' => true ),
				'selectors' => array( '{{WRAPPER}} .wppm-welcome, {{WRAPPER}} .wppm-welcome .wppm-welcome__text' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color_hover',
			array(
				'label'     => esc_html__( 'Text color (hover, with link)', 'wp-pro-member' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'active' => true ),
				'selectors' => array( '{{WRAPPER}} a.wppm-welcome:hover, {{WRAPPER}} a.wppm-welcome:hover .wppm-welcome__text' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => '{{WRAPPER}} .wppm-welcome__text',
				'global'   => array( 'active' => true ),
			)
		);
		$this->add_control(
			'icon_heading',
			array(
				'label'     => esc_html__( 'Icon', 'wp-pro-member' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Icon color', 'wp-pro-member' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'active' => true ),
				'selectors' => array(
					'{{WRAPPER}} .wppm-welcome__icon'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .wppm-welcome__icon svg' => 'fill: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Icon size', 'wp-pro-member' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 80 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .wppm-welcome__icon'     => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .wppm-welcome__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => esc_html__( 'Space between icon and text', 'wp-pro-member' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wppm-welcome' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_position',
			array(
				'label'        => esc_html__( 'Icon position', 'wp-pro-member' ),
				'type'         => Controls_Manager::CHOOSE,
				'options'      => array(
					'before' => array( 'title' => esc_html__( 'Before', 'wp-pro-member' ), 'icon' => 'eicon-h-align-left' ),
					'after'  => array( 'title' => esc_html__( 'After', 'wp-pro-member' ), 'icon' => 'eicon-h-align-right' ),
				),
				'default'      => 'before',
				'prefix_class' => 'wppm-welcome-icon-',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s        = $this->get_settings_for_display();
		$text     = '' !== trim( (string) $s['text'] ) ? $s['text'] : WPMB_Settings::get( 'welcome_text' );
		$fallback = '' !== trim( (string) $s['fallback'] ) ? $s['fallback'] : WPMB_Settings::get( 'welcome_fallback' );
		$icon     = '';
		if ( ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			$icon = '<span class="wppm-welcome__icon">' . ob_get_clean() . '</span>';
		}
		$link    = ! empty( $s['link']['url'] ) ? $s['link']['url'] : '';
		$editing = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
		echo '<div class="wppm-welcome-wrap">';
		echo WPMB_Frontend::welcome_markup( $text, $fallback, $icon, $link, '', $editing ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		echo '</div>';
	}
}
