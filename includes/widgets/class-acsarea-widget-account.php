<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Elementor widget: user account page (personal details and password).
 */
class ACSAREA_Widget_Account extends \Elementor\Widget_Base {

	public function get_name() {
		return 'acsarea_account';
	}

	public function get_title() {
		return __( 'User account', 'acreative-private-document-area' );
	}

	public function get_icon() {
		return 'eicon-person';
	}

	public function get_categories() {
		return array( 'acsarea' );
	}

	public function get_keywords() {
		return array( 'account', 'profile', 'password', 'user' );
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
				'default' => __( 'My account', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'subtitle',
			array(
				'label'   => __( 'Subtitle', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Manage your personal details and password.', 'acreative-private-document-area' ),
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
				'selectors' => array( '{{WRAPPER}} .arp-account .arp-btn:not(.arp-btn-ghost)' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-account .arp-btn:not(.arp-btn-ghost)' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => __( 'Background on hover', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-account .arp-btn:not(.arp-btn-ghost):hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-account .arp-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$html = ACSAREA_Frontend::sc_account(
			array(
				'title'    => isset( $s['title'] ) ? $s['title'] : '',
				'subtitle' => isset( $s['subtitle'] ) ? $s['subtitle'] : '',
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shortcode function escapes all output.
	}
}
