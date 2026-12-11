<?php
/**
 * Course overview + booking card.
 *
 * @package ESP
 */

return array(
	'eyebrow'     => array( 'type' => 'text', 'width' => 40 ),
	'title'       => array( 'type' => 'textarea', 'rows' => 2, 'width' => 60 ),
	'text'        => array( 'type' => 'textarea', 'instructions' => 'Blank line = new paragraph.' ),
	'themes'      => array(
		'type'         => 'repeater',
		'label'        => 'Numbered themes',
		'button_label' => 'Add theme',
		'layout'       => 'table',
		'fields'       => array(
			'title' => array( 'type' => 'text', 'width' => 35 ),
			'text'  => array( 'type' => 'textarea', 'rows' => 2, 'width' => 65 ),
		),
	),
	'list_title'  => array( 'type' => 'text', 'label' => 'Checklist heading', 'width' => 40 ),
	'list'        => array( 'type' => 'textarea', 'label' => 'Checklist (one item per line)', 'rows' => 5, 'width' => 60 ),
	'chips_title' => array( 'type' => 'text', 'label' => 'Chips heading', 'width' => 40 ),
	'chips'       => array( 'type' => 'textarea', 'label' => 'Chips (one per line)', 'rows' => 4, 'width' => 60 ),
	'booking'     => array(
		'type'   => 'group',
		'label'  => 'Booking card',
		'fields' => array(
			'label'       => array( 'type' => 'text', 'label' => 'Small label', 'width' => 50 ),
			'day'         => array( 'type' => 'text', 'label' => 'Days (date block)', 'width' => 25, 'instructions' => 'e.g. 6–7' ),
			'month'       => array( 'type' => 'text', 'label' => 'Month (date block)', 'width' => 25, 'instructions' => 'e.g. MAR 2027' ),
			'date_text'   => array( 'type' => 'text', 'label' => 'Full date', 'width' => 50 ),
			'venue'       => array( 'type' => 'text', 'width' => 50 ),
			'price'       => array( 'type' => 'text', 'width' => 50 ),
			'price_label' => array( 'type' => 'text', 'label' => 'Price caption', 'width' => 50 ),
			'items'       => array( 'type' => 'textarea', 'label' => 'Included (one per line)', 'rows' => 4 ),
			'small'       => array( 'type' => 'textarea', 'label' => 'Small print', 'rows' => 2 ),
			'apply'       => array( 'type' => 'link', 'label' => 'Apply button', 'width' => 50 ),
			'secondary'   => array( 'type' => 'link', 'label' => 'Secondary button', 'width' => 50, 'instructions' => 'e.g. Download the programme (PDF)' ),
			'calendar'    => array( 'type' => 'text', 'label' => 'Calendar button label', 'width' => 50, 'instructions' => 'Leave empty to hide. Uses the dates below.' ),
			'start'       => array( 'type' => 'text', 'label' => 'Start (YYYY-MM-DD HH:MM)', 'width' => 25 ),
			'end'         => array( 'type' => 'text', 'label' => 'End (YYYY-MM-DD HH:MM)', 'width' => 25 ),
			'address'     => array( 'type' => 'text', 'label' => 'Calendar location', 'width' => 35 ),
			'timezone'    => array( 'type' => 'text', 'label' => 'Time zone', 'width' => 15, 'placeholder' => 'Europe/Rome', 'instructions' => 'e.g. Europe/Rome, Europe/London, America/New_York' ),
			'note'        => array( 'type' => 'textarea', 'label' => 'Note (with icon)', 'rows' => 2, 'width' => 70, 'instructions' => 'E-mail addresses become links.' ),
			'note_icon'   => array(
				'type'    => 'select',
				'label'   => 'Note icon',
				'width'   => 30,
				'choices' => array(
					'users' => 'People',
					'mail'  => 'E-mail',
				),
			),
		),
	),
);
