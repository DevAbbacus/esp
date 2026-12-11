<?php
/**
 * Key facts row.
 *
 * @package ESP
 */

return array(
	'facts' => array(
		'type'         => 'repeater',
		'button_label' => 'Add fact',
		'layout'       => 'table',
		'fields'       => array(
			'icon'   => array( 'type' => 'icon', 'width' => 20 ),
			'symbol' => array( 'type' => 'text', 'label' => 'Or symbol', 'width' => 10, 'instructions' => 'e.g. €' ),
			'label'  => array( 'type' => 'text', 'width' => 30 ),
			'value'  => array( 'type' => 'text', 'width' => 40 ),
		),
	),
);
