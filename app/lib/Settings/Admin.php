<?php

declare(strict_types=1);

namespace OCA\NeutronTheme\Settings;

use OCA\NeutronTheme\AppInfo\Application;
use OCA\NeutronTheme\Service\Coverage;
use OCA\NeutronTheme\Service\IconHealer;
use OCA\NeutronTheme\Service\Palettes;
use OCA\NeutronTheme\Service\Settings;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IDateTimeFormatter;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;
use OCP\Util;

/** Schalter und Durchsicht der automatisch ergänzten Icons unter Verwaltung → Design. */
class Admin implements ISettings {
	/** Neues Issue im Projekt; die Vorlage icon-gap.yml nimmt die Felder per URL entgegen. */
	private const ISSUE_URL = 'https://github.com/neutron-theme/neutron-design/issues/new';
	/** GitHub kürzt sehr lange Adressen; darüber hinaus wird der Text abgeschnitten. */
	private const MAX_FIELD = 4000;

	public function __construct(
		private Settings $settings,
		private Coverage $coverage,
		private IconHealer $healer,
		private IURLGenerator $urlGenerator,
		private IDateTimeFormatter $dateTimeFormatter,
		private IAppManager $appManager,
		private Palettes $palettes,
	) {
	}

	public function getForm(): TemplateResponse {
		Util::addScript(Application::APP_ID, 'admin');
		Util::addTranslations(Application::APP_ID);
		Util::addStyle(Application::APP_ID, 'admin');

		// Haben sich Apps geändert und die Hintergrundprüfung lief noch nicht (z. B. ohne Cron),
		// jetzt prüfen – sonst fehlen gerade installierte Apps in der Durchsicht. Ohne Änderung kostet das nichts.
		try {
			$this->coverage->run();
		} catch (\Throwable) {
		}
		$result = $this->coverage->lastResult();
		$overrides = $this->healer->overrides();
		$missingNow = $this->coverage->currentlyMissing();
		$rows = [];
		// Reihenfolge: zuerst, was angesehen werden sollte
		foreach ($result['auto_wahrscheinlich'] ?? [] as $mdi => $icon) {
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => $icon, 'state' => 'ansehen'];
		}
		foreach ($result['icons'] ?? [] as $mdi) {
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => null, 'state' => 'keine'];
		}
		foreach ($result['auto_sicher'] ?? [] as $mdi => $icon) {
			// „bestätigt“ nur, wenn die eigene Wahl auch wirklich verwendet wird
			$state = ($overrides[$mdi] ?? null) === $icon ? 'bestaetigt' : 'sicher';
			$rows[$mdi] = ['mdi' => $mdi, 'icon' => $icon, 'state' => $state];
		}
		foreach ($overrides as $mdi => $value) {
			if ($value === 'original' && isset($missingNow[$mdi])) {
				$rows[$mdi] = ['mdi' => $mdi, 'icon' => null, 'state' => 'original'];
			}
		}
		// App-Symbole (Schlüssel <app>/<datei>.svg), gleiche Zustände wie die Bedien-Icons
		$appOverrides = $this->healer->appOverrides();
		foreach ($result['auto_apps_wahrscheinlich'] ?? [] as $key => $icon) {
			$rows[$key] = ['mdi' => $key, 'icon' => $icon, 'state' => 'ansehen', 'app' => true];
		}
		foreach ($result['apps'] ?? [] as $key) {
			$rows[$key] = ['mdi' => $key, 'icon' => null, 'state' => 'keine', 'app' => true];
		}
		foreach ($result['auto_apps_sicher'] ?? [] as $key => $icon) {
			$rows[$key] = ['mdi' => $key, 'icon' => $icon, 'state' => ($appOverrides[$key] ?? null) === $icon ? 'bestaetigt' : 'sicher', 'app' => true];
		}
		foreach ($appOverrides as $key => $value) {
			if ($value === 'original' && isset($missingNow[$key])) {
				$rows[$key] = ['mdi' => $key, 'icon' => null, 'state' => 'original', 'app' => true];
			}
		}

		// Bestätigte/gewählte Zuordnungen im Format von mdi-map.json – nur solche, die noch
		// gebraucht werden: ist ein Icon inzwischen eingebaut, gilt die eingebaute Zuordnung
		$export = [];
		foreach ($overrides as $mdi => $value) {
			if ($value !== 'original' && isset($missingNow[$mdi])) {
				$export[$mdi] = $value;
			}
		}

		// „Auf GitHub melden“: nur Icon-Namen und Versionen, keine Adresse der Instanz.
		// Gesendet wird erst, wenn der Admin das Issue auf GitHub selbst abschickt.
		$versions = $this->versions();
		foreach ($rows as &$row) {
			$row['report'] = in_array($row['state'], ['ansehen', 'keine', 'bestaetigt'], true)
				? $this->issueUrl([
					'title' => (empty($row['app']) ? 'Icon gap: ' : 'App icon: ') . $row['mdi'],
					'mdi' => $row['mdi'],
					'current' => $row['state'] === 'bestaetigt' ? '' : (string)$row['icon'],
					'suggestion' => $row['state'] === 'bestaetigt' ? (string)$row['icon'] : '',
					'versions' => $versions,
				])
				: '';
		}
		unset($row);

		$primary = $this->adminPrimary();
		return new TemplateResponse(Application::APP_ID, 'admin', [
			'enabled' => $this->settings->isEnabled(),
			'guest' => $this->settings->isGuestEnabled(),
			'heal' => $this->settings->isHealEnabled(),
			'palettes' => $this->palettes->all(),
			'primary' => $primary,
			'currentPalette' => $this->palettes->forColor($primary) ?? '',
			'rows' => array_values($rows),
			'apps' => [],                       // App-Symbole stehen jetzt in der Durchsicht
			'settingsIcons' => $result['settings'] ?? [],
			// in der Zeitzone des angemeldeten Benutzers
			'checked' => $this->coverage->lastChecked() > 0
				? $this->dateTimeFormatter->formatDateTime($this->coverage->lastChecked(), 'short', 'short')
				: '',
			'export' => $export === [] ? '' : json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
			'exportReport' => $export === [] ? '' : $this->issueUrl([
				'title' => 'Icon mappings: ' . count($export) . ' confirmed',
				'mdi' => implode(', ', array_keys($export)),
				'where' => "Confirmed in the review list (mdi-map.json format):\n\n```json\n"
					. json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n```",
				'versions' => $versions,
			]),
			'lucideNames' => $this->healer->lucideNames(),
			'previewBase' => $this->urlGenerator->linkToRoute('neutron_theme.icons.lucide', ['name' => 'NAME']),
		], '');
	}

	/** @param array<string,string> $fields Titel und Felder der Vorlage icon-gap.yml */
	private function issueUrl(array $fields): string {
		$query = ['template' => 'icon-gap.yml'];
		foreach ($fields as $key => $value) {
			if ($value !== '') {
				$query[$key] = mb_substr($value, 0, self::MAX_FIELD);
			}
		}
		return self::ISSUE_URL . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
	}

	private function versions(): string {
		try {
			$nc = \OCP\Server::get(\OCP\ServerVersion::class)->getVersionString();
		} catch (\Throwable) {
			$nc = implode('.', \OCP\Util::getVersion());
		}
		return 'Nextcloud ' . $nc . ', Neutron Design ' . $this->appManager->getAppVersion(Application::APP_ID);
	}

	/** Primärfarbe der Instanz (Admin-Einstellung, nicht die eines Benutzers) */
	/** Hauptfarbe der Instanz (nicht die eines einzelnen Benutzers). */
	private function adminPrimary(): string {
		try {
			return strtolower(\OCP\Server::get(\OCA\Theming\ThemingDefaults::class)->getDefaultColorPrimary());
		} catch (\Throwable) {
			return '';
		}
	}

	public function getSection(): string {
		return 'theming';
	}

	public function getPriority(): int {
		return 5;
	}
}
