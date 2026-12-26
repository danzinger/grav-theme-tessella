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
	const area = ':is(.art, .strip) .t';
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

	// Photos
	document.querySelectorAll('.album').forEach((album) => {
		const viewer = album.nextElementSibling;
		const photos = [...album.querySelectorAll('a')];
		const image = viewer.querySelector('img');
		let now = 0;
		const go = (to) => {
			now = (to + photos.length) % photos.length;
			const photo = photos[now];
			image.src = photo.href;
			image.alt = photo.querySelector('img').alt;
			viewer.querySelector('figcaption').textContent = photo.dataset.caption;
			new Image().src = photos[(now + 1) % photos.length].href;
		};
		album.addEventListener('click', (event) => {
			const photo = event.target.closest('a');
			if (photo && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
				event.preventDefault();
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
	});
})();
