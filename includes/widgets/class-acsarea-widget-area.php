<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Elementor widget: documents area of the logged-in user.
 */
class ACSAREA_Widget_Area extends \Elementor\Widget_Base {

	public function get_name() {
		return 'acsarea_area';
	}

	public function get_title() {
		return __( 'Documents area', 'acreative-private-document-area' );
	}

	public function get_icon() {
		return 'eicon-document-file';
	}

	public function get_categories() {
		return array( 'acsarea' );
	}

	public function get_keywords() {
		return array( 'documents', 'private area', 'files' );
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
				'default' => __( 'My documents', 'acreative-private-document-area' ),
			)
		);

		$this->add_control(
			'view',
			array(
				'label'   => __( 'Initial view', 'acreative-private-document-area' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid' => __( 'Grid', 'acreative-private-document-area' ),
					'list' => __( 'List', 'acreative-private-document-area' ),
				),
			)
		);

		$this->add_control(
			'search',
			array(
				'label'        => __( 'Show search', 'acreative-private-document-area' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'acreative-private-document-area' ),
				'label_off'    => __( 'No', 'acreative-private-document-area' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'account',
			array(
				'label'        => __( 'Show the “My account” button', 'acreative-private-document-area' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'acreative-private-document-area' ),
				'label_off'    => __( 'No', 'acreative-private-document-area' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'logout',
			array(
				'label'        => __( 'Show the “Log out” button', 'acreative-private-document-area' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'acreative-private-document-area' ),
				'label_off'    => __( 'No', 'acreative-private-document-area' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();

		/* ---------- Style: items ---------- */

		$this->start_controls_section(
			'acsarea_style_items',
			array(
				'label' => __( 'Documents', 'acreative-private-document-area' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-item' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_name_color',
			array(
				'label'     => __( 'Name color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-name' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'item_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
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
				'selectors' => array( '{{WRAPPER}} .arp-area .arp-btn:not(.arp-btn-ghost)' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background color', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-area .arp-btn:not(.arp-btn-ghost)' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_bg_hover',
			array(
				'label'     => __( 'Background on hover', 'acreative-private-document-area' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .arp-area .arp-btn:not(.arp-btn-ghost):hover' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Rounded corners', 'acreative-private-document-area' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .arp-area .arp-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$html = ACSAREA_Frontend::sc_area(
			array(
				'title'   => isset( $s['title'] ) ? $s['title'] : '',
				'view'    => ( isset( $s['view'] ) && 'list' === $s['view'] ) ? 'list' : 'grid',
				'search'  => ( isset( $s['search'] ) && 'yes' === $s['search'] ) ? 'yes' : 'no',
				'account' => ( isset( $s['account'] ) && 'yes' === $s['account'] ) ? 'yes' : 'no',
				'logout'  => ( isset( $s['logout'] ) && 'yes' === $s['logout'] ) ? 'yes' : 'no',
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shortcode function escapes all output.
	}
}
