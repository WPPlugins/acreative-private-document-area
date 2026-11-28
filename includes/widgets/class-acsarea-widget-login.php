<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Elementor widget: login form for the private area.
 */
class ACSAREA_Widget_Login extends \Elementor\Widget_Base {

	public function get_name() {
		return 'acsarea_login';
	}

	public function get_title() {
		return __( 'Login', 'acreative-private-document-area' );
	}

	public function get_icon() {
		return 'eicon-lock-user';
	}

	public function get_categories() {
		return array( 'acsarea' );
	}

	public function get_keywords() {
		return array( 'login', 'log in', 'sign in', 'private area' );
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
				'default' => __( 'Log in', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'subtitle',
			array(
				'label'   => __( 'Subtitle', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Enter your credentials to access your private area.', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'button',
			array(
				'label'   => __( 'Button text', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Log in', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'redirect',
			array(
				'label'       => __( 'After login go to (URL, optional)', 'acreative-private-document-area' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://',
				'label_block' => true,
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
				'selectors' => array( '{{WRAPPER}} .arp-login .arp-btn:not(.arp-btn-ghost)' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-login .arp-btn:not(.arp-btn-ghost)' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => __( 'Background on hover', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-login .arp-btn:not(.arp-btn-ghost):hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-login .arp-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$html = ACSAREA_Frontend::sc_login(
			array(
				'title'    => isset( $s['title'] ) ? $s['title'] : '',
				'subtitle' => isset( $s['subtitle'] ) ? $s['subtitle'] : '',
				'button'   => isset( $s['button'] ) ? $s['button'] : '',
				'redirect' => isset( $s['redirect'] ) ? $s['redirect'] : '',
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shortcode function escapes all output.
	}
}
