/**
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Pins on the map of a board, in the settings of the board.
 */
const MAX = 1000;
const STEP = 10;
const MAX_NAME = 60;
const clamp = (value) => Math.round(Math.min(MAX, Math.max(0, value)));

const read = (json) => {
  try {
    const places = JSON.parse(json);
    return Array.isArray(places) ? places : [];
  } catch {
    return [];
  }
};

document.querySelectorAll('[data-corkwall-places]').forEach((root) => {
  const input = root.querySelector('input[type=hidden]');
  const source = document.getElementById(root.dataset.map);
  const editor = root.querySelector('[data-editor]');
  const image = editor.querySelector('img');
  const pins = editor.querySelector('ul');
  const list = editor.querySelector('ol');
  const texts = JSON.parse(root.dataset.texts);
  const places = read(input.value).map(({ name, x, y }) => ({ name: String(name), x: clamp(x), y: clamp(y) }));

  // A place without a name is not stored.
  const store = () => { input.value = JSON.stringify(places.filter((place) => place.name.trim())); };

  const add = (place) => {
    const pin = document.createElement('li');
    const button = document.createElement('button');
    const number = document.createElement('b');
    const label = document.createElement('span');
    const row = document.createElement('li');
    const name = document.createElement('input');
    const remove = document.createElement('button');

    const draw = () => {
      pin.style.left = `${place.x / 10}%`;
      pin.style.top = `${place.y / 10}%`;
      pin.className = place.x < 150 ? 'is-left' : place.x > 850 ? 'is-right' : '';
      label.textContent = place.name;
      label.hidden = !place.name;
      button.setAttribute('aria-label', `${texts.move}: ${place.name}`);
      remove.setAttribute('aria-label', `${texts.remove}: ${place.name}`);
      store();
    };

    button.type = 'button';
    button.className = 'corkwall-spot';
    button.append(number, label);
    pin.append(button);
    pins.append(pin);

    name.type = 'text';
    name.className = 'form-control';
    name.maxLength = MAX_NAME;
    name.value = place.name;
    name.placeholder = texts.name;
    name.setAttribute('aria-label', texts.name);
    name.addEventListener('input', () => { place.name = name.value; draw(); });
    // Enter would send the whole form.
    name.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });

    remove.type = 'button';
    remove.className = 'btn btn-danger btn-sm';
    remove.textContent = '\u00d7';
    remove.addEventListener('click', () => {
      places.splice(places.indexOf(place), 1);
      pin.remove();
      row.remove();
      count();
      store();
      editor.querySelector('[data-add]').focus();
    });
    row.append(name, remove);
    list.append(row);

    let isDragging = false;
    button.addEventListener('pointerdown', (event) => {
      if (event.button) return;
      isDragging = true;
      button.setPointerCapture(event.pointerId);
    });
    button.addEventListener('pointermove', (event) => {
      if (!isDragging) return;
      const box = image.getBoundingClientRect();
      place.x = clamp(((event.clientX - box.left) / box.width) * MAX);
      // The mouse holds the head of the pin; its point is 1.25rem lower.
      place.y = clamp(((event.clientY + 20 - box.top) / box.height) * MAX);
      draw();
    });
    ['pointerup', 'pointercancel'].forEach((type) => button.addEventListener(type, () => { isDragging = false; }));
    button.addEventListener('click', () => name.focus());
    button.addEventListener('keydown', (event) => {
      const move = { ArrowLeft: [-STEP, 0], ArrowRight: [STEP, 0], ArrowUp: [0, -STEP], ArrowDown: [0, STEP] }[event.key];
      if (!move) return;
      event.preventDefault();
      place.x = clamp(place.x + move[0]);
      place.y = clamp(place.y + move[1]);
      draw();
    });

    draw();
    count();
    return name;
  };

  // The same numbers on the map and in the list.
  const count = () => pins.querySelectorAll('b').forEach((number, index) => { number.textContent = index + 1; });

  const addNew = (x, y) => {
    const place = { name: '', x: clamp(x), y: clamp(y) };
    places.push(place);
    add(place).focus();
  };

  image.addEventListener('click', (event) => {
    const box = image.getBoundingClientRect();
    addNew(((event.clientX - box.left) / box.width) * MAX, ((event.clientY - box.top) / box.height) * MAX);
  });
  // Otherwise the browser drags the picture or selected text instead of the pin.
  image.parentNode.addEventListener('dragstart', (event) => event.preventDefault());
  editor.querySelector('[data-add]').addEventListener('click', () => addNew(MAX / 2, MAX / 2));

  const show = () => {
    const [file] = source.value.split('#');
    editor.hidden = !file;
    root.querySelector('[data-empty]').hidden = Boolean(file);
    if (file) image.src = `${Joomla.getOptions('system.paths').rootFull}${file}`;
  };

  source.addEventListener('change', show);
  places.forEach(add);
  show();
});
