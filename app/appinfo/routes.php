<?php

declare(strict_types=1);

return [
	'routes' => [
		['name' => 'settings#set', 'url' => '/settings', 'verb' => 'POST'],
		['name' => 'settings#palette', 'url' => '/settings/palette', 'verb' => 'POST'],
		['name' => 'settings#color', 'url' => '/settings/color', 'verb' => 'POST'],
		['name' => 'images_css#get', 'url' => '/css/{name}.css', 'verb' => 'GET',
			'requirements' => ['name' => 'images|palette-[a-z0-9]+(?:-[a-z0-9]+)*']],
		['name' => 'manifest#get', 'url' => '/manifest', 'verb' => 'GET'],
		['name' => 'auto_css#get', 'url' => '/icons-auto.css', 'verb' => 'GET'],
		['name' => 'icons#override', 'url' => '/icons/override', 'verb' => 'POST'],
		['name' => 'icons#lucide', 'url' => '/icons/lucide/{name}', 'verb' => 'GET',
			'requirements' => ['name' => '[a-z0-9-]+']],
	],
];
