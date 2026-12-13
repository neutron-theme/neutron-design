<?php
/** @var array $_ */
/** @var \OCP\IL10N $l */
$states = [
	'ansehen' => [$l->t('Please review'), 'neutron-badge--warn'],
	'keine' => [$l->t('No match – original kept'), 'neutron-badge--muted'],
	'sicher' => [$l->t('Automatic, certain'), 'neutron-badge--ok'],
	'bestaetigt' => [$l->t('Confirmed'), 'neutron-badge--ok'],
	'original' => [$l->t('Original kept'), 'neutron-badge--muted'],
];
$preview = static fn (string $name): string => str_replace('NAME', rawurlencode($name), $_['previewBase']);
?>
<div id="neutron-theme-settings" class="section" data-preview-base="<?php p($_['previewBase']); ?>">
	<h2><?php p($l->t('Neutron Design')); ?></h2>
	<p class="settings-hint">
		<?php p($l->t('Choose a colour palette for all users. Light or dark is each user\'s choice under Personal settings → Appearance and accessibility. Logo and name come from the settings above.')); ?>
	</p>
	<h3 id="neutron-palette-title"><?php p($l->t('Colour palette')); ?></h3>
	<div class="neutron-palette" id="neutron-palette"
		data-palettes="<?php p(json_encode($_['palettes'])); ?>"
		data-current="<?php p($_['currentPalette']); ?>"
		data-primary="<?php p($_['primary']); ?>">
		<div class="neutron-pal-previews" aria-hidden="true">
			<?php foreach (['light' => $l->t('Light'), 'dark' => $l->t('Dark')] as $mode => $label) { ?>
				<div class="neutron-pal-preview neutron-pal-preview--<?php p($mode); ?>">
					<div class="np-head"><span class="np-logo"></span><span class="np-line np-line--short"></span></div>
					<div class="np-body">
						<div class="np-side">
							<span class="np-nav np-nav--active"></span><span class="np-nav"></span><span class="np-nav"></span><span class="np-nav"></span>
						</div>
						<div class="np-main">
							<div class="np-bar"><span class="np-btn"></span><span class="np-chip"></span><span class="np-chip"></span></div>
							<?php for ($n = 0; $n < 3; $n++) { ?>
								<div class="np-row"><span class="np-folder"></span><span class="np-line"></span></div>
							<?php } ?>
						</div>
					</div>
					<span class="np-label"><?php p($label); ?></span>
				</div>
			<?php } ?>
		</div>

		<div class="neutron-pal-card">
			<div class="neutron-pal-tabs" role="tablist">
				<button type="button" role="tab" class="neutron-pal-tab" id="neutron-tab-palettes" aria-controls="neutron-panel-palettes"
					aria-selected="<?php p($_['currentPalette'] !== '' ? 'true' : 'false'); ?>"><?php p($l->t('Palettes')); ?></button>
				<button type="button" role="tab" class="neutron-pal-tab" id="neutron-tab-custom" aria-controls="neutron-panel-custom"
					aria-selected="<?php p($_['currentPalette'] === '' ? 'true' : 'false'); ?>"><?php p($l->t('Own colour')); ?></button>
			</div>
			<div class="neutron-pal-panel" id="neutron-panel-palettes" role="tabpanel" aria-labelledby="neutron-tab-palettes"
				<?php if ($_['currentPalette'] === '') { print_unescaped('hidden'); } ?>>
				<div class="neutron-pal-list" role="radiogroup" aria-labelledby="neutron-palette-title">
					<?php foreach ($_['palettes'] as $pal) {
						$name = $pal['name'][str_starts_with($l->getLanguageCode(), 'de') ? 'de' : 'en'] ?? $pal['id']; ?>
						<button type="button" role="radio" class="neutron-pal" data-id="<?php p($pal['id']); ?>"
							aria-checked="<?php p($pal['id'] === $_['currentPalette'] ? 'true' : 'false'); ?>"
							aria-label="<?php p($name); ?>">
							<span class="neutron-pal-strip">
								<?php foreach ($pal['swatch'] as $c) { ?><span style="background: <?php p($c); ?>"></span><?php } ?>
								<span class="neutron-pal-check" aria-hidden="true"></span>
							</span>
							<span class="neutron-pal-name"><?php p($name); ?></span>
						</button>
					<?php } ?>
				</div>
			</div>
			<div class="neutron-pal-panel" id="neutron-panel-custom" role="tabpanel" aria-labelledby="neutron-tab-custom"
				<?php if ($_['currentPalette'] !== '') { print_unescaped('hidden'); } ?>>
				<p class="neutron-pal-custom">
					<input type="color" id="neutron-custom-color" value="<?php p($_['primary'] !== '' ? $_['primary'] : '#6d4aff'); ?>"
						aria-label="<?php p($l->t('Own primary colour')); ?>">
					<span class="settings-hint"><?php p($l->t('Any colour you like. Nextcloud then calculates the shades itself, surfaces stay in the Neutron look.')); ?></span>
				</p>
			</div>
			<button type="button" class="button primary neutron-pal-apply" id="neutron-pal-apply" disabled><?php p($l->t('Apply colours')); ?></button>
		</div>
		<p class="settings-hint">
			<?php p($l->t('A palette also sets Nextcloud\'s primary and background colour for the whole instance. Users who picked their own colour under Appearance keep it.')); ?>
		</p>
	</div>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-enabled"
			data-key="enabled_design" <?php if ($_['enabled']) { print_unescaped('checked'); } ?>>
		<label for="neutron-enabled"><?php p($l->t('Use Neutron Design')); ?></label>
	</p>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-guest"
			data-key="guest_pages" <?php if ($_['guest']) { print_unescaped('checked'); } ?>>
		<label for="neutron-guest"><?php p($l->t('Also on the login page and public shares')); ?></label>
	</p>
	<p>
		<input type="checkbox" class="checkbox neutron-setting" id="neutron-heal"
			data-key="self_heal" data-reload="1" <?php if ($_['heal']) { print_unescaped('checked'); } ?>>
		<label for="neutron-heal"><?php p($l->t('Automatically add missing icons of new apps')); ?></label>
	</p>
	<p class="neutron-off-hint" id="neutron-off-hint" <?php if ($_['enabled']) { print_unescaped('hidden'); } ?>>
		<?php p($l->t('Neutron Design is off. Colour, logo and name belong to the theming settings above – reset them with ↺ for the standard Nextcloud look.')); ?>
	</p>
	<p class="settings-hint" id="neutron-status" aria-live="polite"></p>

	<h3 id="neutron-icons"><?php p($l->t('Automatically added icons')); ?></h3>
	<p class="settings-hint">
		<?php if ($_['checked'] !== '') { ?>
			<?php p($l->t('Last checked: %s.', [$_['checked']])); ?>
		<?php } ?>
		<?php p($l->t('Neutron Design checks by itself whenever an app is installed or updated.')); ?>
	</p>

	<?php if ($_['rows'] === []) { ?>
		<p class="neutron-empty"><?php p($l->t('✔ Every interface icon has a Neutron counterpart – nothing to do.')); ?></p>
	<?php } else { ?>
		<ul class="neutron-icon-list">
			<?php foreach ($_['rows'] as $row) {
				[$label, $badge] = $states[$row['state']]; ?>
				<li class="neutron-icon-row" data-mdi="<?php p($row['mdi']); ?>">
					<span class="neutron-icon-preview">
						<?php if ($row['icon'] !== null) { ?>
							<img src="<?php p($preview($row['icon'])); ?>" alt="">
						<?php } else { ?>
							<span class="neutron-icon-none" aria-hidden="true">–</span>
						<?php } ?>
					</span>
					<span class="neutron-icon-names">
						<?php if (!empty($row['app'])) { ?><span class="neutron-kind"><?php p($l->t('App')); ?></span><?php } ?>
						<code><?php p($row['mdi']); ?></code>
						<?php if ($row['icon'] !== null) { ?>
							<span class="neutron-arrow">→</span> <code><?php p($row['icon']); ?></code>
						<?php } ?>
					</span>
					<span class="neutron-badge <?php p($badge); ?>"><?php p($label); ?></span>
					<span class="neutron-icon-actions">
						<?php if ($row['state'] === 'ansehen') { ?>
							<button type="button" class="button primary neutron-act" data-value="<?php p($row['icon']); ?>"><?php p($l->t('Looks good')); ?></button>
						<?php } ?>
						<?php if (in_array($row['state'], ['ansehen', 'sicher'], true)) { ?>
							<button type="button" class="button neutron-act" data-value="original"><?php p($l->t('Keep original')); ?></button>
						<?php } ?>
						<?php if (in_array($row['state'], ['bestaetigt', 'original'], true)) { ?>
							<button type="button" class="button neutron-act" data-value=""><?php p($l->t('Reset')); ?></button>
						<?php } ?>
						<?php if ($row['report'] !== '') { ?>
							<a class="button neutron-report" href="<?php p($row['report']); ?>" target="_blank" rel="noopener noreferrer"
								title="<?php p($l->t('Opens a pre-filled issue on GitHub. Nothing is sent until you submit it there.')); ?>"><?php p($l->t('Report on GitHub')); ?></a>
						<?php } ?>
						<button type="button" class="button neutron-choose"><?php p($row['state'] === 'keine' ? $l->t('Choose icon …') : $l->t('Other …')); ?></button>
					</span>
					<span class="neutron-icon-chooser" hidden>
						<input type="text" list="neutron-lucide-names" placeholder="<?php p($l->t('Lucide icon, e.g. trash-2')); ?>"
							aria-label="<?php p($l->t('Lucide icon for %s', [$row['mdi']])); ?>">
						<img class="neutron-chooser-preview" alt="">
						<button type="button" class="button primary neutron-apply"><?php p($l->t('Apply')); ?></button>
					</span>
				</li>
			<?php } ?>
		</ul>
		<p class="settings-hint">
			<?php p($l->t('Missing or wrong icons can be reported to the Neutron Design project. The report opens on GitHub with the icon name and the versions of Nextcloud and Neutron Design – nothing else, and nothing is sent until you submit it there.')); ?>
		</p>
	<?php } ?>

	<?php if ($_['apps'] !== [] || $_['settingsIcons'] !== []) { ?>
		<p class="settings-hint">
			<?php p($l->t('Without a Neutron icon (they show their own single-colour icon):')); ?>
			<?php p(implode(', ', array_merge($_['apps'], $_['settingsIcons']))); ?>
		</p>
	<?php } ?>

	<?php if ($_['export'] !== '') { ?>
		<h3><?php p($l->t('Confirmed mappings')); ?></h3>
		<p class="settings-hint"><?php p($l->t('In the format of %s – to be added to the design\'s built-in list.', ['mdi-map.json'])); ?></p>
		<textarea id="neutron-export" class="neutron-export" readonly rows="4"><?php p($_['export']); ?></textarea>
		<button type="button" class="button" id="neutron-copy"><?php p($l->t('Copy as JSON')); ?></button>
		<a class="button neutron-report" href="<?php p($_['exportReport']); ?>" target="_blank" rel="noopener noreferrer"
			title="<?php p($l->t('Opens a pre-filled issue on GitHub. Nothing is sent until you submit it there.')); ?>"><?php p($l->t('Suggest on GitHub')); ?></a>
	<?php } ?>

	<datalist id="neutron-lucide-names">
		<?php foreach ($_['lucideNames'] as $name) { ?><option value="<?php p($name); ?>"><?php } ?>
	</datalist>
</div>
