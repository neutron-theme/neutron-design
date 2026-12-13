// Neutron Design: Schalter und Durchsicht der automatisch ergänzten Icons
// unter Verwaltung → Design.
(function () {
	'use strict'

	// Übersetzung über Nextcloud (Texte in l10n/<sprache>.js)
	function tr(text, vars) {
		return window.t ? window.t('neutron_theme', text, vars) : text.replace(/\{(\w+)\}/g, function (m, k) { return vars && k in vars ? vars[k] : m })
	}

	function post(path, data) {
		return fetch(OC.generateUrl('/apps/neutron_theme' + path), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', requesttoken: OC.requestToken },
			body: JSON.stringify(data),
		}).then(function (r) {
			if (!r.ok) {
				return r.json().catch(function () { return {} }).then(function (j) {
					throw new Error(j.error || tr('Error {status}', { status: r.status }))
				})
			}
			return r.json()
		})
	}

	// Nach dem Speichern zur Durchsicht zurückkehren (die Liste wird neu berechnet)
	function reloadToList() {
		location.hash = 'neutron-icons'
		location.reload()
	}

	function init() {
		const root = document.getElementById('neutron-theme-settings')
		if (!root) {
			return
		}
		const status = document.getElementById('neutron-status')
		const previewBase = root.dataset.previewBase
		const names = new Set(Array.from(root.querySelectorAll('#neutron-lucide-names option')).map(function (o) { return o.value }))

		// --- Schalter ---
		root.querySelectorAll('.neutron-setting').forEach(function (box) {
			box.addEventListener('change', function () {
				// gesperrt bis zur Antwort: schnelles Umschalten schickt sonst sich überholende Anfragen
				const wanted = box.checked
				box.disabled = true
				status.textContent = tr('Saving …')
				post('/settings', { key: box.dataset.key, value: wanted }).then(function () {
					box.disabled = false
					// Hinweis: Farbe, Logo und Name gehören zu den Design-Einstellungen von Nextcloud
					const hint = document.getElementById('neutron-off-hint')
					if (hint && box.dataset.key === 'enabled_design') {
						hint.hidden = box.checked
					}
					if (box.dataset.reload) {
						reloadToList()
						return
					}
					status.textContent = tr('Saved. Reload the page to see the change.')
				}).catch(function () {
					box.checked = !wanted                   // auf den gespeicherten Stand zurück
					box.disabled = false
					status.textContent = tr('Saving failed.')
				})
			})
		})

		// --- Farbpalette (wie die Android-Farbpalette): wählen, Vorschau, anwenden ---
		const pal = document.getElementById('neutron-palette')
		if (pal) {
			const palettes = JSON.parse(pal.dataset.palettes || '[]')
			const byId = {}
			palettes.forEach(function (p) { byId[p.id] = p })
			const apply = document.getElementById('neutron-pal-apply')
			const custom = document.getElementById('neutron-custom-color')
			const tabs = pal.querySelectorAll('.neutron-pal-tab')
			const initial = { tab: pal.dataset.current ? 'palettes' : 'custom', id: pal.dataset.current, color: pal.dataset.primary }
			let choice = { tab: initial.tab, id: initial.id, color: initial.color }

			// Vorschau: Rollenfarben der Palette auf die Mini-Ansichten (Hell/Dunkel)
			const ROLES = ['shell', 'panel', 'border', 'text', 'text-weak', 'element', 'on-accent', 'soft', 'soft-text', 'primary']
			function preview() {
				pal.querySelectorAll('.neutron-pal-preview').forEach(function (box) {
					const mode = box.classList.contains('neutron-pal-preview--dark') ? 'dark' : 'light'
					const p = choice.tab === 'palettes' ? byId[choice.id] : null
					ROLES.forEach(function (r) {
						if (p) {
							box.style.setProperty('--np-' + r, p[mode][r])
						} else {
							box.style.removeProperty('--np-' + r)       // Neutron-Flächen (CSS-Standard)
						}
					})
					if (!p) {                                         // eigene Farbe als Akzent
						box.style.setProperty('--np-element', choice.color)
						box.style.setProperty('--np-primary', choice.color)
						box.style.setProperty('--np-soft', 'color-mix(in srgb, ' + choice.color + ' 18%, var(--np-panel))')
						box.style.setProperty('--np-soft-text', choice.color)
					}
				})
			}
			function changed() {
				return choice.tab === 'palettes'
					? !!choice.id && choice.id !== initial.id
					: !!choice.color && (initial.tab !== 'custom' || choice.color !== initial.color)
			}
			function update() {
				pal.querySelectorAll('.neutron-pal').forEach(function (b) {
					b.setAttribute('aria-checked', String(choice.tab === 'palettes' && b.dataset.id === choice.id))
				})
				tabs.forEach(function (t) {
					const on = t.id === 'neutron-tab-' + choice.tab
					t.setAttribute('aria-selected', String(on))
					document.getElementById(t.getAttribute('aria-controls')).hidden = !on
				})
				apply.disabled = !changed()
				preview()
			}
			tabs.forEach(function (t) {
				t.addEventListener('click', function () {
					choice.tab = t.id === 'neutron-tab-palettes' ? 'palettes' : 'custom'
					update()
				})
			})
			pal.querySelectorAll('.neutron-pal').forEach(function (b) {
				b.addEventListener('click', function () {
					choice.id = b.dataset.id
					update()
				})
			})
			// Pfeiltasten in der Palettenreihe (radiogroup)
			pal.querySelector('.neutron-pal-list').addEventListener('keydown', function (e) {
				const items = Array.from(pal.querySelectorAll('.neutron-pal'))
				const k = items.indexOf(document.activeElement)
				const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key]
				if (k === -1 || !step) {
					return
				}
				e.preventDefault()
				const next = items[(k + step + items.length) % items.length]
				next.focus()
				next.click()
			})
			if (custom) {
				custom.addEventListener('input', function () {
					choice.color = custom.value.toLowerCase()
					update()
				})
			}
			apply.addEventListener('click', function () {
				apply.disabled = true
				apply.textContent = tr('Applying …')
				const req = choice.tab === 'palettes'
					? post('/settings/palette', { id: choice.id })
					: post('/settings/color', { color: choice.color })
				req.then(function () { location.reload() }).catch(function (e) {
					apply.textContent = tr('Apply colours')
					apply.disabled = false
					status.textContent = tr('Failed: {error}', { error: e.message })
				})
			})
			if (!choice.id && palettes.length) {
				choice.id = ''                                    // nichts vorausgewählt
			}
			update()
		}

		// --- Durchsicht: Passt / Original behalten / Zurücksetzen ---
		function save(row, value, button) {
			if (row.dataset.busy) {                       // Doppelklick: nur eine Anfrage
				return
			}
			row.dataset.busy = '1'
			row.querySelectorAll('button').forEach(function (b) { b.disabled = true })
			const label = button ? button.textContent : ''
			if (button) {
				button.textContent = tr('Saving …')
			}
			post('/icons/override', { mdi: row.dataset.mdi, value: value }).then(reloadToList).catch(function (e) {
				delete row.dataset.busy
				if (button) {
					button.textContent = label
				}
				row.querySelectorAll('button').forEach(function (b) { b.disabled = false })
				OC.Notification ? OC.Notification.showTemporary(tr('Could not save the choice.')) : alert(tr('Could not save the choice.'))
			})
		}
		root.querySelectorAll('.neutron-act').forEach(function (b) {
			b.addEventListener('click', function () {
				save(b.closest('.neutron-icon-row'), b.dataset.value, b)
			})
		})

		// --- Durchsicht: anderes Lucide-Icon wählen, mit Vorschau ---
		root.querySelectorAll('.neutron-choose').forEach(function (b) {
			b.addEventListener('click', function () {
				const chooser = b.closest('.neutron-icon-row').querySelector('.neutron-icon-chooser')
				chooser.hidden = !chooser.hidden
				if (!chooser.hidden) {
					chooser.querySelector('input').focus()
				}
			})
		})
		root.querySelectorAll('.neutron-icon-chooser').forEach(function (chooser) {
			const input = chooser.querySelector('input')
			const img = chooser.querySelector('img')
			const apply = chooser.querySelector('.neutron-apply')
			function update() {
				const v = input.value.trim()
				if (names.has(v)) {
					img.src = previewBase.replace('NAME', encodeURIComponent(v))
					apply.disabled = false
				} else {
					img.removeAttribute('src')
					apply.disabled = true
				}
			}
			input.addEventListener('input', update)
			input.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' && !apply.disabled) {
					apply.click()
				}
			})
			apply.addEventListener('click', function () {
				save(chooser.closest('.neutron-icon-row'), input.value.trim(), apply)
			})
			update()
		})

		// --- Bestätigte Zuordnungen kopieren ---
		const copy = document.getElementById('neutron-copy')
		if (copy) {
			copy.addEventListener('click', function () {
				const text = document.getElementById('neutron-export').value
				const done = function () {
					copy.textContent = tr('Copied ✓')
					setTimeout(function () { copy.textContent = tr('Copy as JSON') }, 2000)
				}
				// Zwischenablage gibt es nur über HTTPS: sonst den Text markieren
				const area = document.getElementById('neutron-export')
				const fallback = function () { area.hidden = false; area.focus(); area.select() }
				if (navigator.clipboard) {
					navigator.clipboard.writeText(text).then(done).catch(fallback)
				} else {
					fallback()
				}
			})
		}

		// Nach dem Speichern zur Liste springen – erst wenn die übrigen
		// Design-Einstellungen (Vue) fertig aufgebaut sind, sonst verrutscht es
		if (location.hash === '#neutron-icons') {
			const jump = function () { document.getElementById('neutron-icons').scrollIntoView({ block: 'start' }) }
			if (document.readyState === 'complete') {
				setTimeout(jump, 400)
			} else {
				window.addEventListener('load', function () { setTimeout(jump, 400) })
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init)
	} else {
		init()
	}
})()
