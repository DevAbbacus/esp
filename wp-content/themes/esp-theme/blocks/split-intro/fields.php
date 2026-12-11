<?php
/**
 * Split heading + text.
 *
 * @package ESP
 */

return array(
	'eyebrow'    => 'text',
	'title'      => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'lead'       => array( 'type' => 'textarea', 'label' => 'Lead paragraph' ),
	'body'       => array( 'type' => 'textarea', 'label' => 'Body text', 'rows' => 6, 'instructions' => 'Separate paragraphs with an empty line.' ),
	'background' => array(
		'type'    => 'select',
		'choices' => array(
			'white' => 'White',
			'tint'  => 'Light blue',
		),
	),
);
