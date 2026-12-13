<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Service;

use OCA\NeutronTheme\AppInfo\Application;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IAppConfig;

/**
 * Selbstheilung: Bedien-Icons, die das Neutron-Design noch nicht kennt, werden
 * über die mitgelieferte, vorausberechnete Tabelle (data/mdi-lucide.json) einem
 * Lucide-Icon zugeordnet. Daraus entsteht neutron-icons-auto.css im Datenbereich
 * der App – offline, ohne Verbindung nach außen.
 */
class IconHealer {
	public const KEY_VERSION = 'auto_css_version';
	public const KEY_OVERRIDES = 'icon_overrides';
	public const KEY_APP_OVERRIDES = 'app_icon_overrides';
	/** App-Symbol-Schlüssel wie in der Prüfung: <app>/<datei>.svg */
	public const APP_KEY = '/^[a-z0-9_]+\/[A-Za-z0-9_.-]+\.svg$/';
	/**
	 * Vorschläge für App-Symbole verbreiteter Apps ohne Neutron-Symbol (App-ID => Lucide).
	 * Werden wie unsichere Bedien-Icons sofort verwendet und zur Durchsicht angezeigt.
	 */
	private const APP_HINTS = [
		'passwords' => 'key-round', 'passman' => 'key-round', 'keeweb' => 'key-round', 'keepass' => 'key-round', 'bookmarks' => 'bookmark',
		'news' => 'newspaper', 'cookbook' => 'chef-hat', 'music' => 'music', 'audioplayer' => 'music',
		'maps' => 'map', 'forms' => 'clipboard-list', 'polls' => 'vote', 'tables' => 'table',
		'whiteboard' => 'presentation', 'collectives' => 'library', 'cospend' => 'wallet',
		'memories' => 'images', 'phonetrack' => 'map-pin', 'gpoddersync' => 'podcast',
		'analytics' => 'chart-line', 'timemanager' => 'timer', 'health' => 'heart-pulse',
		'recognize' => 'scan-face', 'groupfolders' => 'folder-tree', 'guests' => 'user-round',
		'radio' => 'radio', 'approval' => 'badge-check', 'libresign' => 'signature',
		'external' => 'external-link', 'drawio' => 'shapes', 'onlyoffice' => 'file-text',
		'files_markdown' => 'file-text', 'jitsi' => 'video', 'bbb' => 'video', 'impersonate' => 'user-cog',
	];
	private const FOLDER = 'css';
	private const FILE = 'neutron-icons-auto.css';
	/** Gefüllte Zustands-Icons (wie FILLED in build.py) */
	private const FILLED = ['star', 'favorite', 'heart', 'circle', 'pin', 'bookmark', 'flag'];

	public function __construct(
		private IAppDataFactory $appDataFactory,
		private IAppConfig $appConfig,
		private Settings $settings,
	) {
	}

	/**
	 * @param list<string> $missing MDI-Namen ohne Neutron-Gegenstück
	 * @param list<string> $missingApps App-Symbole ohne Neutron-Gegenstück (<app>/<datei>.svg)
	 * @return array<string, mixed> sicher, wahrscheinlich, keine – und dasselbe für Apps mit apps_-Präfix
	 */
	public function heal(array $missing, array $missingApps = []): array {
		$dir = dirname(__DIR__, 2) . '/data';
		$table = json_decode((string)@file_get_contents("$dir/mdi-lucide.json"), true) ?: [];
		$lucide = json_decode((string)@file_get_contents("$dir/lucide.json"), true) ?: [];
		$overrides = $this->overrides();

		$out = ['sicher' => [], 'wahrscheinlich' => [], 'keine' => [],
			'apps_sicher' => [], 'apps_wahrscheinlich' => [], 'apps_keine' => []];
		if (!$this->settings->isHealEnabled()) {          // Selbstheilung abgeschaltet
			$out['keine'] = array_values($missing);
			$out['apps_keine'] = array_values($missingApps);
			$this->writeCss([], $lucide, []);
			return $out;
		}
		// App-Symbole: eigene Wahl, sonst Vorschlag für bekannte Apps bzw. gleichnamiges Lucide-Icon
		$appOverrides = $this->appOverrides();
		foreach ($missingApps as $key) {
			if (!preg_match(self::APP_KEY, (string)$key)) {
				continue;                                   // zweite Absicherung: nur saubere Schlüssel ins CSS
			}
			$choice = $appOverrides[$key] ?? null;
			if ($choice === 'original') {
				continue;
			}
			if (is_string($choice) && isset($lucide[$choice])) {
				$out['apps_sicher'][$key] = $choice;
				continue;
			}
			// (ist $choice hier noch gesetzt, gibt es das gewählte Icon nicht mehr: Vorschlag ansehen)
			$app = explode('/', $key)[0];
			$hint = self::APP_HINTS[$app] ?? $app;
			if (isset($lucide[$hint])) {
				$out['apps_wahrscheinlich'][$key] = $hint;
			} else {
				$out['apps_keine'][] = $key;
			}
		}
		foreach ($missing as $mdi) {
			$choice = $overrides[$mdi] ?? null;
			if ($choice === 'original') {
				continue;                                   // bewusst Original behalten
			}
			if (is_string($choice) && isset($lucide[$choice])) {
				$out['sicher'][$mdi] = $choice;             // von Hand bestätigt / gewählt
				continue;
			}
			[$icon, $level] = $table[$mdi] ?? [null, 'keine'];
			if ($icon === null || !isset($lucide[$icon]) || !in_array($level, ['kuratiert', 'sicher', 'wahrscheinlich'], true)) {
				$out['keine'][] = $mdi;
				continue;
			}
			// Eigene Wahl zeigt auf ein Lucide-Icon, das es nicht mehr gibt: Vorschlag erneut ansehen
			$stale = is_string($choice);
			$out[$level === 'wahrscheinlich' || $stale ? 'wahrscheinlich' : 'sicher'][$mdi] = $icon;
		}

		$this->writeCss($out['sicher'] + $out['wahrscheinlich'], $lucide, $out['apps_sicher'] + $out['apps_wahrscheinlich']);
		return $out;
	}

	/**
	 * Entscheidung aus der Durchsicht speichern.
	 * $value: Lucide-Name (bestätigt oder selbst gewählt), 'original' oder '' (zurücksetzen).
	 */
	public function setOverride(string $mdi, string $value): void {
		$isApp = (bool)preg_match(self::APP_KEY, $mdi);
		if (!$isApp && !preg_match('/^[a-z0-9-]+$/', $mdi)) {
			throw new \InvalidArgumentException('ungültiger Name');
		}
		$overrides = $isApp ? $this->appOverrides() : $this->overrides();
		if ($value === '') {
			unset($overrides[$mdi]);
		} elseif ($value === 'original' || $this->lucideSvg($value) !== null) {
			$overrides[$mdi] = $value;
		} else {
			throw new \InvalidArgumentException('unbekanntes Lucide-Icon');
		}
		ksort($overrides);
		$this->appConfig->setValueString(Application::APP_ID, $isApp ? self::KEY_APP_OVERRIDES : self::KEY_OVERRIDES, json_encode($overrides));
	}

	/** Vollständiges Lucide-SVG (für Vorschauen), oder null wenn unbekannt. */
	public function lucideSvg(string $name): ?string {
		$inner = $this->lucide()[$name] ?? null;
		if (!is_string($inner)) {
			return null;
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" '
			. 'stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
	}

	/** @return list<string> */
	public function lucideNames(): array {
		return array_keys($this->lucide());
	}

	/** @return array<string,string> */
	private function lucide(): array {
		static $cache = null;
		if ($cache === null) {
			$cache = json_decode((string)@file_get_contents(dirname(__DIR__, 2) . '/data/lucide.json'), true) ?: [];
		}
		return $cache;
	}

	/** @return array<string,string> mdi => 'original' | Lucide-Name */
	public function overrides(): array {
		$v = json_decode($this->appConfig->getValueString(Application::APP_ID, self::KEY_OVERRIDES, '{}'), true);
		return is_array($v) ? $v : [];
	}

	/** @return array<string,string> <app>/<datei>.svg => 'original' | Lucide-Name */
	public function appOverrides(): array {
		$v = json_decode($this->appConfig->getValueString(Application::APP_ID, self::KEY_APP_OVERRIDES, '{}'), true);
		return is_array($v) ? $v : [];
	}

	public function version(): string {
		return $this->appConfig->getValueString(Application::APP_ID, self::KEY_VERSION, '');
	}

	public function css(): ?string {
		try {
			return $this->folder()->getFile(self::FILE)->getContent();
		} catch (\Throwable) {
			return null;
		}
	}

	/**
	 * @param array<string,string> $map mdi => lucide
	 * @param array<string,string> $apps <app>/<datei>.svg => lucide
	 */
	private function writeCss(array $map, array $lucide, array $apps): void {
		ksort($map);
		ksort($apps);
		if ($map === [] && $apps === []) {
			try {
				$this->folder()->getFile(self::FILE)->delete();
			} catch (\Throwable) {
			}
			$this->appConfig->setValueString(Application::APP_ID, self::KEY_VERSION, '');
			return;
		}

		$css = "/* Neutron-Design: automatisch ergänzte Bedien-Icons (Selbstheilung) */\n";
		$svg = $path = $byUrl = [];
		foreach ($map as $mdi => $icon) {
			$svg[] = ".material-design-icon.$mdi-icon > svg";
			$path[] = ".material-design-icon.$mdi-icon > svg > path";
			// Maske direkt als mask-image (keine var(): die müsste je Icon-Element neu aufgelöst werden)
			$byUrl[$this->mask($lucide[$icon], in_array($mdi, self::FILLED, true))][] = ".material-design-icon.$mdi-icon > svg";
		}
		if ($map !== []) {
			$css .= implode(', ', $svg) . ' { background-color: currentColor; mask-position: center !important; '
				. "mask-size: 100% 100% !important; mask-repeat: no-repeat !important; }\n"
				. implode(', ', $path) . " { fill: transparent !important; }\n";
			foreach ($byUrl as $url => $sels) {
				$css .= implode(', ', $sels) . " { mask-image: $url !important; }\n";
			}
		}
		$css .= $this->appCss($apps, $lucide);

		$version = substr(sha1($css), 0, 12);
		if ($version === $this->version() && $this->css() !== null) {
			return;
		}
		$folder = $this->folder();
		try {
			$folder->getFile(self::FILE)->putContent($css);
		} catch (NotFoundException) {
			$folder->newFile(self::FILE, $css);
		}
		$this->appConfig->setValueString(Application::APP_ID, self::KEY_VERSION, $version);
	}

	/**
	 * App-Symbole ersetzen wie build-app.py: <img src>, --app-icon-url (App-Menü) und
	 * <svg><image>. Datei ohne -dark = weiß (Kopfzeile), mit -dark = dunkel.
	 *
	 * @param array<string,string> $apps
	 */
	private function appCss(array $apps, array $lucide): string {
		$out = '';
		foreach ($apps as $key => $icon) {
			[$app, $file] = explode('/', $key, 2);
			$base = preg_replace('/(-dark)?\.svg$/', '', $file);
			foreach (['.svg' => '#fff', '-dark.svg' => '#222'] as $suffix => $color) {
				$nc = "apps/$app/img/$base$suffix";
				$url = $this->line($lucide[$icon], $color);
				$out .= "img[src*=\"$nc\"] { content: $url; }\n"
					. ".app-icon__img[style*='$nc\"'], .app-icon__img[style*='$nc?'], "
					. ".app-menu__current-app-glyph[style*='$nc\"'], .app-menu__current-app-glyph[style*='$nc?'] { --app-icon-url: $url !important; }\n"
					. "li.order-selector-element > svg > image[*|href*=\"$nc\"] { visibility: hidden; }\n"
					. "li.order-selector-element > svg:has(> image[*|href*=\"$nc\"]) { background-color: currentColor; "
					. "mask: $url center / contain no-repeat; }\n";
			}
		}
		return $out === '' ? '' : "/* App-Symbole (Selbstheilung / eigene Wahl) */\n" . $out;
	}

	/** Linien-Icon wie line_icon() in build.py, als data-URL. */
	private function line(string $inner, string $color): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="'
			. $color . '" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
		return 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
	}

	/** Gleiche Maske wie mask_url() in build.py: Linienstärke 1,75, optional gefüllt. */
	private function mask(string $inner, bool $filled): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="' . ($filled ? '#000' : 'none')
			. '" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
		return 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
	}

	private function folder(): ISimpleFolder {
		$appData = $this->appDataFactory->get(Application::APP_ID);
		try {
			return $appData->getFolder(self::FOLDER);
		} catch (NotFoundException) {
			return $appData->newFolder(self::FOLDER);
		}
	}
}
