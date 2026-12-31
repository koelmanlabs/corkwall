/**
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * The maps of CorkWall: OpenStreetMap on a board, the marker of a note, and the places in the settings of a board.
 */
/* global L */
const MAX = 1000;
const STEP = 10;
const MAX_NAME = 60;
const MAX_ZOOM = 19;
const ROUNDED_METRES = 100;
const ALLOWED = 'corkwall.map';
const clamp = (value) => Math.round(Math.min(MAX, Math.max(0, value)));
const wide = (value) => Number(value.toFixed(5));

const parse = (json, fallback) => {
  try {
    return JSON.parse(json) ?? fallback;
  } catch {
    return fallback;
  }
};

/** A pin with its point on the place, see board.css. */
const makePin = (tag, number, text) => {
  const pin = document.createElement(tag);
  const label = document.createElement('span');

  pin.className = 'corkwall-spot';
  if (number !== '') {
    const head = document.createElement('b');
    head.textContent = number;
    pin.append(head);
  } else {
    pin.classList.add('is-empty');
  }
  label.textContent = text;
  label.hidden = !text;
  pin.append(label);
  if (tag === 'button') pin.type = 'button';

  return pin;
};

/** The pin itself takes the focus, so the marker around it does not. */
const addMarker = (map, spot, pin, options = {}) => L.marker(spot, {
  icon: L.divIcon({ html: pin, className: '', iconSize: [0, 0] }), keyboard: false, ...options,
}).addTo(map);

const makeMap = (root, view) => {
  const [lat, lng, zoom] = view;
  const map = L.map(root.querySelector('[data-map]'), { scrollWheelZoom: false }).setView([lat, lng], zoom);

  map.attributionControl.setPrefix('<a href="https://leafletjs.com" target="_blank" rel="noopener">Leaflet</a>');
  // The server refuses pictures for a site that does not say who it is.
  L.tileLayer(root.dataset.tiles, { maxZoom: MAX_ZOOM, attribution: root.dataset.credit, referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(map);
  // The wheel scrolls the page until somebody uses the map.
  map.on('focus', () => map.scrollWheelZoom.enable());
  map.on('blur', () => map.scrollWheelZoom.disable());

  return map;
};

/** Runs start once the map is on the screen, and not before the visitor allowed it. Then nothing goes to the map server without need. */
const whenReady = (root, start) => {
  const ask = root.querySelector('[data-ask]');
  const box = root.querySelector('[data-map]');
  let map = null;

  const observer = new ResizeObserver(() => {
    if (!box.clientWidth) return;
    if (map) map.invalidateSize();
    else map = start();
  });
  const show = () => {
    if (ask) ask.hidden = true;
    root.querySelector('[data-area]')?.removeAttribute('hidden');
    observer.observe(box);
  };

  if (!ask || localStorage.getItem(ALLOWED) === '1') {
    show();
    return;
  }

  ask.hidden = false;
  root.querySelector('[data-area]').hidden = true;
  ask.querySelector('button').addEventListener('click', () => {
    localStorage.setItem(ALLOWED, '1');
    document.dispatchEvent(new Event(ALLOWED));
  });
  document.addEventListener(ALLOWED, show, { once: true });
};

const makePopup = (notes) => {
  const list = document.createElement('ul');

  notes.forEach(({ text, url }) => {
    const row = document.createElement('li');
    const link = document.createElement('a');
    link.href = url;
    link.textContent = text;
    row.append(link);
    list.append(row);
  });

  return list;
};

// The board.
document.querySelectorAll('[data-corkwall-map]').forEach((root) => {
  const found = new Map();
  const target = Number(root.dataset.target);
  let map = null;

  const open = (id) => {
    const marker = found.get(id);
    if (!marker) return;
    map.setView(marker.getLatLng(), Math.max(map.getZoom(), 15));
    marker.openPopup();
    marker.getElement().querySelector('button').focus({ preventScroll: true });
  };

  whenReady(root, () => {
    map = makeMap(root, parse(root.dataset.view));

    parse(root.dataset.pins, []).forEach(({ spot, name, number, text, url, isCurrent, isRounded, notes }) => {
      const pin = makePin(notes ? 'button' : url ? 'a' : 'div', notes || url ? number : '', name ?? '');

      if (notes || url) pin.setAttribute('aria-label', name ? `${name}: ${text}` : text);
      if (url) pin.href = url;
      if (isCurrent) pin.setAttribute('aria-current', 'true');

      const marker = addMarker(map, spot, pin);
      if (!notes) return;
      if (isRounded) L.circle(spot, { radius: ROUNDED_METRES, weight: 1, color: getComputedStyle(document.documentElement).getPropertyValue('--corkwall-accent') || '#a32a1d', interactive: false }).addTo(map);
      marker.bindPopup(makePopup(notes), { offset: [0, -30], maxHeight: 200 });
      notes.forEach(({ id }) => found.set(id, marker));
    });

    if (target && window.location.hash === '#corkwall-map') open(target);

    return map;
  });

  root.addEventListener('keydown', (event) => { if (event.key === 'Escape') map?.closePopup(); });

  // The link in a note opens its marker, without loading the page again.
  root.closest('[data-corkwall]').addEventListener('click', (event) => {
    const link = event.target.closest('.corkwall-place a');
    const id = Number(link?.closest('[id^="note-"]')?.id.slice(5));
    if (!map || !found.has(id)) return;
    event.preventDefault();
    root.scrollIntoView({ block: 'start' });
    open(id);
  });

  root.querySelector('[data-forget]')?.addEventListener('click', () => {
    localStorage.removeItem(ALLOWED);
    window.location.reload();
  });
});

// The marker of a note.
document.querySelectorAll('[data-corkwall-marker]').forEach((root) => {
  const input = root.querySelector('input[type=hidden]');
  const add = root.querySelector('[data-add]');
  const remove = root.querySelector('[data-remove]');
  const places = root.closest('form').querySelector('select[name="jform[place]"]');

  whenReady(root, () => {
    const spot = input.value ? input.value.split(',').map(Number) : null;
    const map = makeMap(root, spot ? [...spot, 16] : parse(root.dataset.view));
    let marker = null;

    const store = () => {
      const { lat, lng } = marker ? marker.getLatLng().wrap() : {};
      input.value = marker ? `${wide(lat)},${wide(lng)}` : '';
      add.hidden = Boolean(marker);
      remove.hidden = !marker;
    };
    const put = (latlng) => {
      if (marker) {
        marker.setLatLng(latlng);
      } else {
        const pin = makePin('button', '', '');
        pin.classList.remove('is-empty');
        pin.prepend(document.createElement('b'));
        pin.setAttribute('aria-label', root.dataset.name);
        marker = addMarker(map, latlng, pin, { draggable: true });
        marker.on('dragend', store);
        moveWithKeys(pin, map, marker, store);
      }
      store();
    };

    if (spot) put(spot);
    map.on('click', (event) => put(event.latlng));
    add.addEventListener('click', () => { put(map.getCenter()); marker.getElement().querySelector('button').focus(); });
    remove.addEventListener('click', () => { marker.remove(); marker = null; store(); add.focus(); });

    return map;
  });

  // A place of the administrator already has a marker.
  if (places) {
    const group = root.closest('.control-group') ?? root;
    const toggle = () => { group.hidden = places.value !== ''; };
    places.addEventListener('change', toggle);
    toggle();
  }
});

/** The arrow keys move a marker by a few pixels. The map would move itself. */
function moveWithKeys(pin, map, marker, done) {
  pin.addEventListener('keydown', (event) => {
    const move = { ArrowLeft: [-STEP, 0], ArrowRight: [STEP, 0], ArrowUp: [0, -STEP], ArrowDown: [0, STEP] }[event.key];
    if (!move) return;
    event.preventDefault();
    event.stopPropagation();
    marker.setLatLng(map.unproject(map.project(marker.getLatLng()).add(move)));
    done();
  });
}

/** The pins on a picture. The place has x and y from 0 to 1000. */
const onImage = (root, add, store) => {
  const editor = root.querySelector('[data-editor]');
  const image = editor.querySelector('img');
  const pins = editor.querySelector('ul');
  const source = document.getElementById(root.dataset.source);
  const at = (event, down = 0) => {
    const box = image.getBoundingClientRect();
    return { x: clamp(((event.clientX - box.left) / box.width) * MAX), y: clamp(((event.clientY + down - box.top) / box.height) * MAX) };
  };

  image.addEventListener('click', (event) => add(at(event)));
  // Otherwise the browser drags the picture or selected text instead of the pin.
  image.parentNode.addEventListener('dragstart', (event) => event.preventDefault());

  const show = () => {
    const [file] = source.value.split('#');
    editor.hidden = !file;
    root.querySelector('[data-empty]').hidden = Boolean(file);
    if (file) image.src = `${Joomla.getOptions('system.paths').rootFull}${file}`;
  };
  source.addEventListener('change', show);
  show();

  return {
    centre: () => ({ x: MAX / 2, y: MAX / 2 }),
    put(place, button) {
      const pin = document.createElement('li');
      let isDragging = false;

      const draw = () => {
        pin.style.left = `${place.x / 10}%`;
        pin.style.top = `${place.y / 10}%`;
        pin.className = place.x < 150 ? 'is-left' : place.x > 850 ? 'is-right' : '';
      };
      const move = (spot) => { Object.assign(place, spot); draw(); store(); };

      pin.append(button);
      pins.append(pin);
      draw();
      button.addEventListener('pointerdown', (event) => {
        if (event.button) return;
        isDragging = true;
        button.setPointerCapture(event.pointerId);
      });
      // The mouse holds the head of the pin; its point is 1.25rem lower.
      button.addEventListener('pointermove', (event) => { if (isDragging) move(at(event, 20)); });
      ['pointerup', 'pointercancel'].forEach((type) => button.addEventListener(type, () => { isDragging = false; }));
      button.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: [-STEP, 0], ArrowRight: [STEP, 0], ArrowUp: [0, -STEP], ArrowDown: [0, STEP] }[event.key];
        if (!step) return;
        event.preventDefault();
        move({ x: clamp(place.x + step[0]), y: clamp(place.y + step[1]) });
      });

      return () => pin.remove();
    },
  };
};

/** The pins on OpenStreetMap. The place has lat and lng. */
const onWorld = (root, view, add, store) => {
  const map = makeMap(root, view);
  const read = (latlng) => { const { lat, lng } = latlng.wrap(); return { lat: wide(lat), lng: wide(lng) }; };

  map.on('click', (event) => add(read(event.latlng)));
  map.on('moveend', () => {
    const { lat, lng } = read(map.getCenter());
    view.splice(0, 3, lat, lng, map.getZoom());
    store();
  });

  return {
    map,
    centre: () => read(map.getCenter()),
    put(place, button) {
      const marker = addMarker(map, [place.lat, place.lng], button, { draggable: true });
      const done = () => { Object.assign(place, read(marker.getLatLng())); store(); };
      marker.on('drag', done);
      moveWithKeys(button, map, marker, done);

      return () => marker.remove();
    },
  };
};

// The places in the settings of a board.
document.querySelectorAll('[data-corkwall-places]').forEach((root) => {
  const input = root.querySelector('input[type=hidden]');
  const list = root.querySelector('ol');
  const plus = root.querySelector('[data-add]');
  const texts = JSON.parse(root.dataset.texts);
  const isImage = 'source' in root.dataset;
  const data = parse(input.value, {});
  const view = Array.isArray(data.view) ? data.view : [52.2, 5.3, 7];
  const places = (isImage ? data : data.places) ?? [];
  const rows = Array.isArray(places) ? places : [];
  let surface = null;

  // A place without a name is not stored.
  const store = () => {
    const named = rows.filter((place) => place.name.trim());
    input.value = JSON.stringify(isImage ? named : { view, places: named });
  };
  // The same numbers on the map and in the list.
  const count = () => rows.forEach((place, index) => { place.head.textContent = index + 1; });

  const show = (place) => {
    const row = document.createElement('li');
    const name = document.createElement('input');
    const remove = document.createElement('button');
    const pin = makePin('button', 0, place.name);
    const label = pin.querySelector('span');

    const rename = () => {
      label.textContent = place.name;
      label.hidden = !place.name;
      pin.setAttribute('aria-label', `${texts.move}: ${place.name}`);
      remove.setAttribute('aria-label', `${texts.remove}: ${place.name}`);
    };
    const takeAway = surface.put(place, pin);
    // Not a part of the data: JSON leaves it out.
    Object.defineProperty(place, 'head', { value: pin.querySelector('b') });

    name.type = 'text';
    name.className = 'form-control';
    name.maxLength = MAX_NAME;
    name.value = place.name;
    name.placeholder = texts.name;
    name.setAttribute('aria-label', texts.name);
    name.addEventListener('input', () => { place.name = name.value; rename(); store(); });
    // Enter would send the whole form.
    name.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
    pin.addEventListener('click', () => name.focus());

    remove.type = 'button';
    remove.className = 'btn btn-danger btn-sm';
    remove.textContent = '\u00d7';
    remove.addEventListener('click', () => {
      rows.splice(rows.indexOf(place), 1);
      takeAway();
      row.remove();
      count();
      store();
      plus.focus();
    });

    row.append(name, remove);
    list.append(row);
    rename();

    return name;
  };

  const add = (spot) => {
    const place = { name: '', ...spot };
    rows.push(place);
    const name = show(place);
    count();
    name.focus();
  };
  const start = () => {
    surface = isImage ? onImage(root, add, store) : onWorld(root, view, add, store);
    rows.forEach(show);
    count();
    plus.addEventListener('click', () => add(surface.centre()));

    return surface.map;
  };

  if (isImage) start();
  else whenReady(root, start);
});
