<?php
/**
 * Comparison table.
 *
 * @package ESP
 */

return array(
	'title'   => 'text',
	'col_a'   => array(
		'type'   => 'group',
		'label'  => 'Column A heading',
		'fields' => array(
			'icon'  => array( 'type' => 'icon', 'width' => 30 ),
			'title' => array( 'type' => 'text', 'width' => 70 ),
		),
	),
	'col_b'   => array(
		'type'   => 'group',
		'label'  => 'Column B heading (highlighted)',
		'fields' => array(
			'icon'  => array( 'type' => 'icon', 'width' => 30 ),
			'title' => array( 'type' => 'text', 'width' => 70 ),
		),
	),
	'rows'    => array(
		'type'         => 'repeater',
		'button_label' => 'Add row',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 20 ),
			'label' => array( 'type' => 'text', 'width' => 20 ),
			'a'     => array( 'type' => 'textarea', 'label' => 'Column A', 'width' => 30, 'rows' => 2 ),
			'b'     => array( 'type' => 'textarea', 'label' => 'Column B', 'width' => 30, 'rows' => 2 ),
		),
	),
	'note'    => 'textarea',
);
