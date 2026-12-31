/**
 * The button for light and dark, tiles that turn, the menu and the photo viewer.
 * Everything else works without a script.
 */
(() => {
	const root = document.documentElement;
	const calm = matchMedia('(prefers-reduced-motion: reduce)');

	// Light and dark
	const buttons = document.querySelectorAll('button.scheme');
	const darkQuery = matchMedia('(prefers-color-scheme: dark)');
	const swapped = () => {
		const info = window.tessellaChrome || { scheme: 'light', mode: 'look' };
		if (root.dataset.scheme === 'other') return true;
		if (root.dataset.scheme === 'own') return false;
		if (info.mode === 'other') return true;
		if (info.mode === 'auto') return darkQuery.matches === (info.scheme === 'light');
		return false;
	};
	const syncChrome = () => {
		const meta = document.querySelector('meta[name="theme-color"]');
		const cs = document.querySelector('meta[name="color-scheme"]');
		const info = window.tessellaChrome;
		if (!info) return;
		const isOther = swapped();
		if (meta) meta.content = isOther ? info.other : info.own;
		if (cs) cs.content = isOther ? (info.scheme === 'light' ? 'dark' : 'light') : info.scheme;
	};
	const show = () => {
		buttons.forEach((button) => {
			button.hidden = false;
			button.setAttribute('aria-pressed', String(swapped()));
		});
		syncChrome();
	};
	const change = () => {
		const info = window.tessellaChrome || { scheme: 'light', mode: 'look' };
		const nextOther = !swapped();
		const nextState = nextOther ? 'other' : 'own';
		const defaultOther = info.mode === 'other' || (info.mode === 'auto' && darkQuery.matches === (info.scheme === 'light'));
		root.dataset.scheme = nextState;
		try {
			if (nextOther === defaultOther) localStorage.removeItem('tessella-scheme');
			else localStorage.setItem('tessella-scheme', nextState);
		} catch {
			// Storage is blocked: the choice lasts for this page
		}
		show();
	};
	darkQuery.addEventListener('change', show);
	buttons.forEach((button) => button.addEventListener('click', () => {
		if (document.startViewTransition && !calm.matches) {
			document.startViewTransition(change);
		} else {
			change();
		}
	}));
	show();

	// A tile turns when the mouse comes by, or when it is touched
	const area = ':is(.art, .strip, .steps) .t';
	const turn = (tile) => {
		if (tile && !calm.matches) {
			tile.style.setProperty('--r', Number(tile.style.getPropertyValue('--r')) + 1);
		}
	};
	let last = null;
	document.addEventListener('pointerover', (event) => {
		const tile = event.pointerType === 'mouse' ? event.target.closest?.(area) : null;
		if (tile !== last) {
			last = tile;
			turn(tile);
		}
	});
	document.addEventListener('click', (event) => turn(event.target.closest?.(area)));

	// Dialogs close with their button, the key Escape or a click next to them
	document.querySelectorAll('dialog.all-pages, dialog.viewer').forEach((dialog) => {
		dialog.addEventListener('click', (event) => {
			if (event.target === dialog || event.target.closest('.close')) {
				dialog.close();
			}
		});
	});
	const menu = document.querySelector('dialog.all-pages');
	document.querySelector('.open-menu')?.addEventListener('click', () => menu.showModal());

	// The list of languages closes with a click next to it or with Escape
	const languages = document.querySelector('.languages');
	if (languages) {
		document.addEventListener('click', (event) => {
			if (!languages.contains(event.target)) languages.open = false;
		});
		languages.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && languages.open) {
				languages.open = false;
				languages.querySelector('summary').focus();
			}
		});
	}

	// Albums with topics: what does not belong to the chosen one goes, and mosaics fill the last row
	document.querySelectorAll('.filter').forEach((filter) => {
		const album = filter.nextElementSibling;
		const photos = [...album.querySelectorAll('a')];
		const fillers = [...album.querySelectorAll('.filler')];
		const lay = () => {
			const shown = photos.filter((photo) => !photo.hidden);
			shown.forEach((photo, i) => {
				const big = i % 9 === 0 && shown.length - i > 4;
				photo.classList.toggle('is-big', big);
				photo.classList.toggle('is-small', !big);
			});
			const columns = getComputedStyle(album).gridTemplateColumns.split(' ').length;
			const cells = shown.length + 3 * shown.filter((photo) => photo.matches('.is-big')).length;
			// On phones a big photo is two wide and two high as well
			const missing = (columns - (cells % columns)) % columns;
			fillers.forEach((filler, i) => { filler.hidden = i >= missing; });
		};
		filter.hidden = false;
		filter.addEventListener('click', (event) => {
			const button = event.target.closest('button');
			if (!button) return;
			const choose = () => {
				filter.querySelectorAll('button').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
				photos.forEach((photo) => { photo.hidden = Boolean(button.dataset.topic) && photo.dataset.topic !== button.dataset.topic; });
				lay();
			};
			if (document.startViewTransition && !calm.matches) document.startViewTransition(choose);
			else choose();
		});
		lay();
		matchMedia('(min-width: 900px)').addEventListener('change', lay);
	});

	// Rows to swipe
	document.querySelectorAll('.album.is-row').forEach((album) => {
		const bar = album.nextElementSibling;
		const rtl = root.dir === 'rtl' ? -1 : 1;
		const place = () => {
			const rest = album.scrollWidth - album.clientWidth;
			bar.hidden = rest < 5;
			bar.style.setProperty('--part', `${(100 * album.clientWidth) / album.scrollWidth}%`);
			bar.style.setProperty('--at', rest ? Math.abs(album.scrollLeft) / rest : 0);
		};
		const move = (way) => {
			const rest = album.scrollWidth - album.clientWidth;
			const at = Math.abs(album.scrollLeft);
			const to = way > 0 && at > rest - 5 ? 0 : (way < 0 && at < 5 ? rest : at + way * album.firstElementChild.offsetWidth);
			album.scrollTo({ left: to * rtl, behavior: calm.matches ? 'auto' : 'smooth' });
		};
		bar.querySelector('.before').addEventListener('click', () => move(-1));
		bar.querySelector('.after').addEventListener('click', () => move(1));
		album.addEventListener('scroll', place, { passive: true });
		new ResizeObserver(place).observe(album);
	});

	// The large view: the photos of each album, and the ones in the text
	const viewer = document.querySelector('dialog.viewer');
	if (viewer) {
		const image = viewer.querySelector('img');
		const caption = viewer.querySelector('figcaption');
		let photos = [];
		let now = 0;
		const go = (to) => {
			now = (to + photos.length) % photos.length;
			const photo = photos[now];
			image.src = photo.href;
			image.alt = photo.querySelector('img').alt;
			caption.textContent = photo.dataset.caption || '';
			if (photo.dataset.credit) {
				const credit = document.createElement(photo.dataset.creditUrl ? 'a' : 'small');
				if (photo.dataset.creditUrl) credit.href = photo.dataset.creditUrl;
				credit.textContent = photo.dataset.credit;
				caption.append(credit);
			}
			new Image().src = photos[(now + 1) % photos.length].href;
			viewer.querySelectorAll('.before, .after').forEach((button) => { button.hidden = photos.length < 2; });
		};
		document.addEventListener('click', (event) => {
			const photo = event.target.closest?.('.album a:not(.leads), .text a.photo');
			if (photo && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
				event.preventDefault();
				const group = photo.closest('.album');
				photos = [...(group || document).querySelectorAll(group ? 'a:not(.leads)' : '.text a.photo')].filter((other) => !other.hidden);
				go(photos.indexOf(photo));
				viewer.showModal();
			}
		});
		viewer.querySelector('.before').addEventListener('click', () => go(now - 1));
		viewer.querySelector('.after').addEventListener('click', () => go(now + 1));
		viewer.addEventListener('close', () => photos[now].focus());
		viewer.addEventListener('keydown', (event) => {
			const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
			if (step) {
				event.preventDefault();
				go(now + (root.dir === 'rtl' ? -step : step));
			}
		});
		let from = null;
		viewer.addEventListener('touchstart', (event) => {
			from = event.touches.length === 1 ? event.touches[0].clientX : null;
		}, { passive: true });
		viewer.addEventListener('touchend', (event) => {
			const way = from === null ? 0 : event.changedTouches[0].clientX - from;
			if (Math.abs(way) > 50) {
				go(now + (way < 0 ? 1 : -1) * (root.dir === 'rtl' ? -1 : 1));
			}
		});
	}
})();
