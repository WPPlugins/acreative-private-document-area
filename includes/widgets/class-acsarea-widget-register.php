<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Elementor widget: user registration form.
 */
class ACSAREA_Widget_Register extends \Elementor\Widget_Base {

	public function get_name() {
		return 'acsarea_register';
	}

	public function get_title() {
		return __( 'User registration', 'acreative-private-document-area' );
	}

	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	public function get_categories() {
		return array( 'acsarea' );
	}

	public function get_keywords() {
		return array( 'registration', 'register', 'sign up', 'account', 'user' );
	}

	protected function register_controls() {

		/* ---------- Content ---------- */

		$this->start_controls_section(
			'acsarea_content',
			array(
				'label' => __( 'Content', 'acreative-private-document-area' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'title',
			array(
				'label'   => __( 'Title', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Create your account', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'subtitle',
			array(
				'label'   => __( 'Subtitle', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Fill in the fields to sign up and access your private area.', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'button',
			array(
				'label'   => __( 'Button text', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Sign up', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'names',
			array(
				'label'        => __( 'Ask for first and last name', 'acreative-private-document-area' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'acreative-private-document-area' ),
				'label_off'    => __( 'No', 'acreative-private-document-area' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'privacy',
			array(
				'label'        => __( 'Privacy policy checkbox', 'acreative-private-document-area' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'acreative-private-document-area' ),
				'label_off'    => __( 'No', 'acreative-private-document-area' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => wp_kses( __( 'Registration is turned on from <strong>Private Documents → Settings → Registration</strong>.', 'acreative-private-document-area' ), array( 'strong' => array() ) ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->end_controls_section();

		/* ---------- Style: box ---------- */

		$this->start_controls_section(
			'acsarea_style_card',
			array(
				'label' => __( 'Box', 'acreative-private-document-area' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();

		/* ---------- Style: texts ---------- */

		$this->start_controls_section(
			'acsarea_style_text',
			array(
				'label' => __( 'Texts', 'acreative-private-document-area' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'label'    => __( 'Title', 'acreative-private-document-area' ),
				'selector' => '{{WRAPPER}} .arp-title',
			)
		);

		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Subtitle color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-sub' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-field label, {{WRAPPER}} .arp-check' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'label'    => __( 'Labels', 'acreative-private-document-area' ),
				'selector' => '{{WRAPPER}} .arp-field label',
			)
		);

		$this->end_controls_section();

		/* ---------- Style: buttons ---------- */

		$this->start_controls_section(
			'acsarea_style_button',
			array(
				'label' => __( 'Buttons', 'acreative-private-document-area' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Text color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-register .arp-btn:not(.arp-btn-ghost)' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-register .arp-btn:not(.arp-btn-ghost)' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => __( 'Background on hover', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-register .arp-btn:not(.arp-btn-ghost):hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-register .arp-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$html = ACSAREA_Frontend::sc_register(
			array(
				'title'    => isset( $s['title'] ) ? $s['title'] : '',
				'subtitle' => isset( $s['subtitle'] ) ? $s['subtitle'] : '',
				'button'   => isset( $s['button'] ) ? $s['button'] : '',
				'names'    => ( isset( $s['names'] ) && 'yes' === $s['names'] ) ? 'yes' : 'no',
				'privacy'  => ( isset( $s['privacy'] ) && 'yes' === $s['privacy'] ) ? 'yes' : 'no',
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shortcode function escapes all output.
	}
}
