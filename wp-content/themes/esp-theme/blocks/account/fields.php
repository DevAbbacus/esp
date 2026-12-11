<?php
/**
 * Account panels (log in / create account).
 *
 * @package ESP
 */

return array(
	'login_title'    => array( 'type' => 'text', 'label' => 'Log in title', 'width' => 50 ),
	'login_text'     => array( 'type' => 'text', 'label' => 'Log in text', 'width' => 50 ),
	'register_title' => array( 'type' => 'text', 'label' => 'Create account title', 'width' => 50 ),
	'register_text'  => array( 'type' => 'text', 'label' => 'Create account text', 'width' => 50 ),
	'terms'          => array( 'type' => 'text', 'label' => 'Terms note', 'instructions' => '{terms} and {privacy} become links.' ),
	'redirect'       => array( 'type' => 'link', 'label' => 'After logging in, go to', 'instructions' => 'Leave empty to stay on this page.' ),
);
