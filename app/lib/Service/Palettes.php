<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Service;

use OCP\ICacheFactory;

/**
 * Farbpaletten von Neutron Design (Theme-Engine). Die Liste erzeugt der Bau aus
 * palettes.json (data/palettes.json); je Palette gibt es css/neutron-palette-<id>.css.
 * Eine Palette gilt, wenn Nextclouds Hauptfarbe ihrem Akzent entspricht.
 */
class Palettes {
	/** @var list<array{id: string, name: array<string, string>, primary: string, swatch: list<string>}>|null */
	private ?array $list = null;

	public function __construct(
		private ICacheFactory $cacheFactory,
	) {
	}

	/** @return list<array{id: string, name: array<string, string>, primary: string, swatch: list<string>}> */
	public function all(): array {
		if ($this->list === null) {
			// Wird bei jedem Seitenaufruf gebraucht: im lokalen Zwischenspeicher (APCu) halten,
			// Schlüssel mit Änderungszeit der Datei, damit ein Update sofort gilt
			$file = dirname(__DIR__, 2) . '/data/palettes.json';
			$cache = $this->cacheFactory->isLocalCacheAvailable() ? $this->cacheFactory->createLocal('neutron_theme') : null;
			$key = 'palettes-' . (string)@filemtime($file);
			$data = $cache?->get($key);
			if (!is_array($data)) {
				$data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
				if (is_array($data)) {
					$cache?->set($key, $data, 86400);
				}
			}
			$this->list = is_array($data) ? $data : [];
		}
		return $this->list;
	}

	/** Palette zur Hauptfarbe (z. B. "#6d4aff"), oder null bei einer freien Farbe. */
	public function forColor(string $color): ?string {
		$color = strtolower(trim($color));
		foreach ($this->all() as $p) {
			if ($p['primary'] === $color) {
				return $p['id'];
			}
		}
		return null;
	}

	public function exists(string $id): bool {
		foreach ($this->all() as $p) {
			if ($p['id'] === $id) {
				return true;
			}
		}
		return false;
	}
}
