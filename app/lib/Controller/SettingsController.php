<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Controller;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\Coverage;
use OCA\NeutronTheme\Service\Palettes;
use OCA\NeutronTheme\Service\Settings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Speichert die Schalter. Nur für Administratoren (Standard ohne NoAdminRequired). */
class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private Settings $settings,
		private Coverage $coverage,
		private Palettes $palettes,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	public function set(string $key, bool $value): JSONResponse {
		try {
			$this->settings->set($key, $value);
		} catch (\InvalidArgumentException) {
			return new JSONResponse(['ok' => false], Http::STATUS_BAD_REQUEST);
		}
		if ($key === Settings::KEY_HEAL) {
			$this->coverage->run(true);          // Zusatz-CSS sofort erzeugen bzw. entfernen
		}
		return new JSONResponse(['ok' => true]);
	}

	/**
	 * Farbpalette anwenden: setzt Nextclouds Hauptfarbe auf den Akzent der Palette, damit
	 * Nextcloud und Neutron zusammenpassen. Nur auf ausdrücklichen Klick des Admins
	 * (Verwaltung → Design). Über die Theming-App, damit deren Zwischenspeicher erneuert wird.
	 */
	public function palette(string $id): JSONResponse {
		$color = null;
		foreach ($this->palettes->all() as $p) {
			if ($p['id'] === $id) {
				$color = $p['primary'];
			}
		}
		if ($color === null) {
			return new JSONResponse(['ok' => false], Http::STATUS_BAD_REQUEST);
		}
		return $this->setPrimary($color);
	}

	/** Eigene Hauptfarbe (#rrggbb): keine Neutron-Palette, Nextcloud berechnet die Töne. */
	public function color(string $color): JSONResponse {
		if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
			return new JSONResponse(['ok' => false], Http::STATUS_BAD_REQUEST);
		}
		return $this->setPrimary(strtolower($color));
	}

	private function setPrimary(string $color): JSONResponse {
		try {
			$theming = \OCP\Server::get(\OCA\Theming\ThemingDefaults::class);
			$theming->set('primary_color', $color);
			// Hintergrundfarbe passend dazu (sichtbar in den Desktop-/Handy-Apps und ohne Neutron);
			// Nextcloud macht es mit seinem Blau genauso.
			$theming->set('background_color', $color);
		} catch (\Throwable $e) {
			return new JSONResponse(['ok' => false, 'error' => $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
		return new JSONResponse(['ok' => true]);
	}
}
