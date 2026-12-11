<?php
/**
 * Two info panels.
 *
 * @package ESP
 */

$panel = array(
	'eyebrow' => array( 'type' => 'text', 'width' => 40 ),
	'title'   => array( 'type' => 'textarea', 'rows' => 2, 'width' => 60 ),
	'text'    => 'textarea',
	'note'    => array( 'type' => 'textarea', 'label' => 'Highlighted note (with icon)', 'rows' => 2 ),
	'chips'   => array( 'type' => 'textarea', 'label' => 'Numbered chips (one per line)', 'rows' => 4 ),
	'link'    => 'link',
);

return array(
	'background' => array(
		'type'    => 'select',
		'choices' => array(
			'tint'  => 'Light blue',
			'white' => 'White',
		),
	),
	'left'       => array(
		'type'   => 'group',
		'label'  => 'Left panel',
		'fields' => $panel,
	),
	'right'      => array(
		'type'   => 'group',
		'label'  => 'Right panel',
		'fields' => $panel,
	),
);
