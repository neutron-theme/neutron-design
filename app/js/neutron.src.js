// Neutron-Design: Dinge, die CSS allein nicht kann.
// Aus js/neutron.src.js erzeugt (build-app.py setzt die Dateityp-Liste ein).
(function () {
	'use strict'

	if (!window.OC || typeof OC.linkTo !== 'function') {
		return
	}
	const app = function (path) { return OC.linkTo('neutron_theme', path) }

	// 1) Manifest der installierbaren App: Geltungsbereich "/" statt nur der
	//    jeweiligen App, damit Chrome beim App-Wechsel keine Leiste einblendet.
	document.querySelectorAll('link[rel="manifest"]').forEach(function (link) {
		link.setAttribute('href', OC.generateUrl('/apps/neutron_theme/manifest'))
	})

	// Name der Instanz neben dem Logo in der Kopfzeile (CSS: #nextcloud::after).
	// Als JSON-Zeichenkette, damit Anführungszeichen im Namen das CSS nicht brechen.
	// Nur am Logo-Link selbst gesetzt: eine Variable auf :root ließe alle Stile neu berechnen.
	const logoLink = document.getElementById('nextcloud')
	if (logoLink && OC.theme && OC.theme.name) {
		logoLink.style.setProperty('--pn-instance-name', JSON.stringify(String(OC.theme.name)))
	}

	// 2) Dateityp-Icons in der Dateiliste. Hat eine Datei keine Vorschau, leitet
	//    Nextcloud das Vorschaubild auf ein Kern-Icon um (/core/img/filetypes/…).
	//    Diese Kern-Icons sind 24×24 groß, echte Vorschaubilder nie. Nur dann
	//    wird nachgesehen, welches Icon es war, und das Neutron-Icon gesetzt.
	const FILETYPES = new Set(__FILETYPES__)
	const done = new WeakSet()

	function check(img) {
		if (done.has(img) || img.naturalWidth !== 24 || img.naturalHeight !== 24) {
			return
		}
		done.add(img)
		fetch(img.currentSrc || img.src, { credentials: 'same-origin' }).then(function (res) {
			const m = new URL(res.url).pathname.match(/\/core\/img\/filetypes\/([a-z0-9-]+)\.svg$/)
			if (m && FILETYPES.has(m[1])) {
				img.src = app('img/core/filetypes/' + m[1] + '.svg')
			}
		}).catch(function () {})
	}

	// 3) Profilseite (/u/<name>): Nextcloud zeigt Telefon, Webseite usw. nur als
	//    Symbol, der Wert steht erst im Tooltip. Hier wird er als Text daneben
	//    geschrieben. Vue kann die Knöpfe neu zeichnen, daher per Beobachter.
	function label(a) {
		const text = a.querySelector('.button-vue__text')
		if (!text || text.textContent.trim()) {
			return
		}
		const href = a.getAttribute('href') || ''
		let value = ''
		if (href.indexOf('tel:') === 0) {
			value = decodeURIComponent(href.slice(4))
		} else if (/^https?:\/\//.test(href)) {
			value = href.replace(/^https?:\/\//, '').replace(/\/$/, '')
		}
		if (value) {
			text.textContent = value
			a.classList.add('neutron-labeled')
		}
	}
	if (/\/u\/[^/]+\/?$/.test(location.pathname)) {
		const run = function () {
			document.querySelectorAll('.user-actions a[href]').forEach(label)
		}
		new MutationObserver(run).observe(document.documentElement, { childList: true, subtree: true })
		run()
	}

	// 4) Talk: Avatare von Unterhaltungen ohne eigenes Bild. Talk erzeugt sie auf
	//    dem Server (blaues Talk-Logo, Emoji auf blauem oder grauem Grund), die
	//    Adresse verrät nicht, welches Bild es ist. Daher einmal die Liste der
	//    Unterhaltungen holen und je nach Art ein Lucide-Symbol im Neutron-Stil
	//    setzen. Personen und selbst gewählte Bilder bleiben unverändert.
	if (OC.appswebroots && OC.appswebroots.spreed) {
		(function () {
			const LU = __TALK_LUCIDE__
			const RE = /\/apps\/spreed\/api\/v1\/room\/([a-z0-9]+)\/avatar/i
			const tried = new Set()
			const cache = {}
			let rooms = null
			let loading = null
			let failed = false
			const kind = function (r) {
				if (r.objectType === 'note_to_self') return 'notebook-pen'
				if (r.objectType === 'sample') return 'lightbulb'
				if (r.type === 4) return 'sparkles'                               // Talk-Aktualisierungen
				if (r.type === 1 || r.isCustomAvatar) return null                 // Person / eigenes Bild
				if (/^\p{Extended_Pictographic}/u.test(r.name || '')) return null // Emoji im Namen
				const o = r.objectType || ''
				if (o === 'file') return 'file-text'
				if (o === 'share:password') return 'lock'
				if (o === 'emails') return 'mail'
				if (o.indexOf('phone') === 0) return 'phone'
				if (o === 'event') return 'calendar'
				if (r.remoteServer) return 'globe'
				if (r.type === 3) return 'link'
				if (r.type === 5) return 'user'
				return 'users'
			}
			const load = function () {
				if (!loading) {
					loading = fetch(OC.linkToOCS('apps/spreed/api/v4', 2) + 'room?format=json', {
						credentials: 'same-origin',
						headers: { 'OCS-APIRequest': 'true', requesttoken: OC.requestToken },
					}).then(function (res) { return res.json() }).then(function (j) {
						rooms = {}
						j.ocs.data.forEach(function (r) { rooms[r.token] = kind(r) })
						loading = null
					}).catch(function () {
						loading = null
						failed = true
					})
				}
				return loading
			}
			let colors = null                         // je Durchlauf einmal gelesen (siehe scan)
			const svg = function (icon) {
				if (!colors) {
					const cs = getComputedStyle(document.body)
					colors = [cs.getPropertyValue('--color-primary-element-light').trim() || '#ece7ff',
						cs.getPropertyValue('--color-primary-element-light-text').trim() || '#4b2fc4']
				}
				const bg = colors[0]
				const fg = colors[1]
				const key = icon + bg + fg
				if (!cache[key]) {
					cache[key] = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">'
						+ '<rect width="48" height="48" fill="' + bg + '"/><g transform="translate(13 13) scale(.9167)" fill="none" stroke="' + fg
						+ '" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' + LU[icon] + '</g></svg>')
				}
				return cache[key]
			}
			const fix = function (img) {
				const m = (img.getAttribute('src') || '').match(RE)
				if (!m) return
				if (!rooms) {                       // Liste noch nicht geladen
					if (!failed) load().then(function () { if (rooms) fix(img) })
					return
				}
				if (!(m[1] in rooms)) {             // neue Unterhaltung: Liste einmal neu laden
					if (tried.has(m[1])) return
					tried.add(m[1])
					load().then(function () { if (rooms && m[1] in rooms) fix(img) })
					return
				}
				const icon = rooms[m[1]]
				if (icon && LU[icon]) {
					img.setAttribute('src', svg(icon))
				}
			}
			// Talk-Avatare erscheinen auch außerhalb von Talk (Dashboard, Seitenleiste, Suche).
			// Statt bei jeder Änderung die neuen Knoten zu durchsuchen (teuer bei großen Listen),
			// höchstens einmal pro Bild eine einzige Suche über das Dokument.
			const scan = function () {
				queued = false
				colors = null                           // Farben können sich geändert haben (Theme)
				document.querySelectorAll('img[src*="/apps/spreed/api/v1/room/"]').forEach(fix)
			}
			let queued = false
			new MutationObserver(function () {
				if (!queued) {
					queued = true
					requestAnimationFrame(scan)
				}
			}).observe(document.documentElement, { subtree: true, childList: true, attributes: true, attributeFilter: ['src'] })
			scan()
		})()
	}

	// 5) Standard-Logo von Nextcloud (weiß, für farbige Kopfzeilen gedacht): Auf der hellen
	//    Neutron-Kopfzeile wäre es unsichtbar. Nur dieses Logo wird markiert und per CSS in
	//    der Textfarbe gezeichnet; eigene Logos bleiben unverändert.
	document.querySelectorAll('#header .logo, body#body-login .logo').forEach(function (logo) {
		const bg = getComputedStyle(logo).backgroundImage
		if (bg.indexOf('/core/img/logo/logo.svg') !== -1) {
			logo.style.setProperty('--pn-logo', bg)
			logo.classList.add('neutron-default-logo')
		}
	})

	document.addEventListener('load', function (e) {
		const img = e.target
		if (img instanceof HTMLImageElement && img.classList.contains('files-list__row-icon-preview')) {
			check(img)
		}
	}, true)
})()
