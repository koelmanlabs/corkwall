/**
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
const MAX = 1000;
const STEP = 20;
const NARROW = 760;
const JITTER = 4;
const HOVER = 250;
const clamp = (value) => Math.round(Math.min(MAX, Math.max(0, value)));

const place = (note, x, y) => {
  note.style.setProperty('--x', clamp(x));
  note.style.setProperty('--y', clamp(y));
};
// The wall is cut off below the last note; positions are for its full height.
const rem = () => parseFloat(getComputedStyle(document.documentElement).fontSize);
// Notes keep 1rem away from the frame on every side, see --edge in cork.css.
const fullHeight = (wall) => (parseFloat(getComputedStyle(wall).getPropertyValue('--corkwall-full')) - 2) * rem();
const lowest = (wall, note) => Math.min(MAX, ((wall.clientHeight - 2 * rem() - note.offsetHeight) / (fullHeight(wall) - note.offsetHeight)) * MAX);
const position = (note) => ['--x', '--y'].map((name) => Number(note.style.getPropertyValue(name)));

const save = async (root, note) => {
  const [x, y] = position(note);
  const status = root.querySelector('[data-corkwall-status]');

  if (x === Number(note.dataset.x) && y === Number(note.dataset.y)) return;

  const body = new URLSearchParams({ id: note.dataset.id, x, y, [Joomla.getOptions('csrf.token')]: 1 });

  try {
    const response = await fetch(Joomla.getOptions('com_corkwall').move, { method: 'POST', body });
    const result = await response.json();

    if (!response.ok || !result.success) throw new Error(result.message);

    note.dataset.x = result.data.x;
    note.dataset.y = result.data.y;
    status.textContent = status.dataset.saved;
  } catch {
    // Back to the place that the server knows.
    place(note, note.dataset.x, note.dataset.y);
    status.textContent = status.dataset.failed;
    Joomla.renderMessages({ warning: [status.dataset.failed] });
  }
};

// The heart changes without a new page, so the visitor does not lose the place on the board.
const makeFavourite = (root, form) => form.addEventListener('submit', async (event) => {
  event.preventDefault();
  const button = form.querySelector('button');
  if (button.getAttribute('aria-disabled')) return;
  button.setAttribute('aria-disabled', 'true');

  try {
    const body = new URLSearchParams(new FormData(form));
    body.set('format', 'json');
    const response = await fetch(form.action, { method: 'POST', body });
    const result = await response.json();

    if (!response.ok || !result.success) throw new Error(result.message);

    button.setAttribute('aria-pressed', String(result.data.favourite));
    form.elements.task.value = result.data.favourite ? 'note.unfavourite' : 'note.favourite';
    root.querySelector('.corkwall-search')?.removeAttribute('hidden');
  } catch {
    // Without the script, the server tells what is wrong.
    form.submit();
  }

  button.removeAttribute('aria-disabled');
});

const makeMovable = (root, wall, note) => {
  let drag = null;
  let timer;

  note.addEventListener('pointerdown', (event) => {
    const onPin = event.target.closest('[data-corkwall-move]');

    // With a finger only the pin moves the note, so the page can still scroll.
    if (event.button || root.classList.contains('is-columns') || note.classList.contains('is-open') || event.target.closest('form, a, details') || (event.pointerType !== 'mouse' && !onPin)) return;

    const [x, y] = position(note);
    drag = { x, y, left: event.clientX, top: event.clientY };
    note.setPointerCapture(event.pointerId);
  });

  note.addEventListener('pointermove', (event) => {
    // A click with a trembling hand is not a move.
    if (!drag || (!note.classList.contains('is-moving') && Math.hypot(event.clientX - drag.left, event.clientY - drag.top) < JITTER)) return;

    note.classList.add('is-moving');
    place(
      note,
      drag.x + ((event.clientX - drag.left) / (wall.clientWidth - 2 * rem() - note.offsetWidth)) * MAX,
      Math.min(lowest(wall, note), drag.y + ((event.clientY - drag.top) / (fullHeight(wall) - note.offsetHeight)) * MAX),
    );
  });

  const stop = (event) => {
    if (!drag) return;
    if (event.type === 'pointercancel') place(note, drag.x, drag.y);
    drag = null;
    if (!note.classList.contains('is-moving')) return;
    note.classList.remove('is-moving');
    // The click that ends a move does not open the note.
    note.dataset.moved = '';
    setTimeout(() => delete note.dataset.moved);
    save(root, note);
  };
  note.addEventListener('pointerup', stop);
  note.addEventListener('pointercancel', stop);
  // Or the browser drags the photo under the mouse instead, and the note jumps back.
  note.addEventListener('dragstart', (event) => event.preventDefault());

  note.querySelector('[data-corkwall-move]').addEventListener('keydown', (event) => {
    const move = { ArrowLeft: [-STEP, 0], ArrowRight: [STEP, 0], ArrowUp: [0, -STEP], ArrowDown: [0, STEP] }[event.key];

    if (!move) return;

    event.preventDefault();
    const [x, y] = position(note);
    place(note, x + move[0], Math.min(lowest(wall, note), y + move[1]));
    clearTimeout(timer);
    timer = setTimeout(() => save(root, note), 600);
  });
};

// A note on the wall shows its start. Opened, it hangs straight and shows everything, on top of the notes around it.
const makeOpenable = (root, wall) => {
  let current = null;
  // A note that opened under the mouse closes when the mouse leaves, until somebody clicks in it.
  let isHovered = false;
  let timer;

  const show = (note, open, hovered = false) => {
    clearTimeout(timer);
    isHovered = open && hovered;
    const button = note.querySelector('[data-corkwall-open]');
    const label = button.firstElementChild;

    if (open === note.classList.contains('is-open')) return;
    if (open && current) show(current, false);

    current = open ? note : null;
    note.classList.toggle('is-open', open);
    button.setAttribute('aria-expanded', String(open));
    [label.textContent, button.dataset.corkwallOpen] = [button.dataset.corkwallOpen, label.textContent];
    if (open && !hovered) note.scrollIntoView({ block: 'nearest' });
  };

  root.classList.add('can-open');
  wall.querySelectorAll('[data-corkwall-open]').forEach((button) => { button.hidden = false; });

  document.addEventListener('click', (event) => {
    const note = event.target.closest('.corkwall-note');
    const button = event.target.closest('[data-corkwall-open]');

    if (root.classList.contains('is-columns')) return;
    if (button && wall.contains(note)) show(note, note !== current);
    else if (note && note === current) isHovered = false;
    else if (current && note !== current) show(current, false);
    else if (!current && note && wall.contains(note) && !('moved' in note.dataset) && !event.target.closest('a, button, form, details') && window.getSelection().isCollapsed) show(note, true);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !current) return;

    const button = current.querySelector('[data-corkwall-open]');
    if (current.contains(document.activeElement)) button.focus();
    show(current, false);
  });

  if ('corkwallHover' in wall.dataset) {
    wall.querySelectorAll('.corkwall-note').forEach((note) => {
      note.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'mouse' || event.buttons || root.classList.contains('is-columns') || (current && !isHovered)) return;
        clearTimeout(timer);
        timer = setTimeout(() => show(note, true, true), HOVER);
      });
      note.addEventListener('pointerleave', () => {
        clearTimeout(timer);
        if (note === current && isHovered) show(note, false);
      });
    });
    // Before makeMovable looks: whoever wants to move a note that opened by itself can do so at once.
    wall.addEventListener('pointerdown', (event) => {
      clearTimeout(timer);
      if (isHovered && current.contains(event.target) && 'movable' in current.dataset && !event.target.closest('a, button:not([data-corkwall-move]), form, details')) show(current, false);
    }, true);
  }

  return { show, close: () => current && show(current, false) };
};

// A photo of a phone is often larger than the server accepts, so make it smaller first.
const PHOTO = 1600;
const shrink = async (input) => {
  const [file] = input.files;
  const button = input.form.querySelector('[type=submit]');

  if (!file) return;

  button.disabled = true;

  try {
    const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, PHOTO / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(image.width * scale));
    canvas.height = Math.max(1, Math.round(image.height * scale));
    const context = canvas.getContext('2d');
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((done) => { canvas.toBlob(done, 'image/jpeg', 0.85); });
    const data = new DataTransfer();
    data.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
    input.files = data.files;
  } catch {
    // The server checks the file, and tells what is wrong with it.
  } finally {
    button.disabled = false;
  }
};

document.querySelectorAll('[data-corkwall]').forEach((root) => {
  const wall = root.querySelector('.corkwall-wall');
  const toggle = root.querySelector('[data-corkwall-columns]');
  const form = root.querySelector('details#corkwall-form');

  // Links to the form open it, also after logging in.
  const openForm = () => { if (form && window.location.hash === '#corkwall-form') form.open = true; };
  openForm();
  window.addEventListener('hashchange', openForm);

  root.querySelectorAll('[data-movable]').forEach((note) => makeMovable(root, wall, note));
  root.querySelectorAll('[data-corkwall-favourite]').forEach((form) => makeFavourite(root, form));
  const notes = wall?.querySelector('[data-corkwall-open]') ? makeOpenable(root, wall) : null;

  root.addEventListener('click', (event) => {
    const button = event.target.closest('[data-corkwall-confirm]');

    if (button && !window.confirm(button.dataset.corkwallConfirm)) event.preventDefault();
  });

  // A second click must not send the form again. After the back button of the browser, the form works again.
  const sent = new Set();
  root.addEventListener('submit', (event) => {
    if (event.defaultPrevented || event.target.method !== 'post') return;
    if (sent.has(event.target)) event.preventDefault();
    sent.add(event.target);
  });
  window.addEventListener('pageshow', () => sent.clear());

  root.querySelector('.corkwall-new input[type=file]')?.addEventListener('change', (event) => shrink(event.target));

  if (toggle) {
    const show = (columns) => {
      notes?.close();
      root.querySelectorAll('button.corkwall-pin').forEach((pin) => { pin.disabled = columns; });
      root.classList.toggle('is-columns', columns);
      toggle.setAttribute('aria-pressed', String(columns));
    };
    const saved = localStorage.getItem('corkwall.columns');
    toggle.hidden = false;
    // On a small screen notes would overlap, so start with columns there.
    show(saved ? saved === '1' : root.clientWidth < NARROW);
    toggle.addEventListener('click', () => {
      const columns = !root.classList.contains('is-columns');
      show(columns);
      localStorage.setItem('corkwall.columns', columns ? '1' : '0');
    });
  }

  // The share menu of a phone, or else the address goes to the clipboard. Browsers only allow both on https.
  const share = root.querySelector('[data-corkwall-share]');
  if (share && (navigator.share || navigator.clipboard)) {
    share.hidden = false;
    share.addEventListener('click', async () => {
      const { corkwallShare: url, title, done } = share.dataset;

      try {
        if (navigator.share) {
          await navigator.share({ title, url });
        } else {
          await navigator.clipboard.writeText(url);
          root.querySelector('[data-corkwall-shared]').textContent = done;
        }
      } catch {
        // The visitor closed the menu.
      }
    });
  }

  const print = root.querySelector('[data-corkwall-print]');
  if (print) {
    print.hidden = false;
    print.addEventListener('click', () => window.print());
  }

  // Back to the board with the filter that the visitor came with. The server only knows the page of the note without one.
  const back = root.querySelector('.corkwall-back a');
  if (back && document.referrer) {
    const from = new URL(document.referrer);
    const to = new URL(back.href);
    // Without search engine friendly addresses, all pages have the same path.
    const isBoard = from.origin === to.origin && from.pathname === to.pathname && ['view', 'id'].every((name) => !to.searchParams.has(name) || from.searchParams.get(name) === to.searchParams.get(name));

    if (isBoard && ['search', 'topic', 'region', 'place', 'when', 'mine', 'favourites'].some((name) => from.searchParams.get(name))) back.href = from.href.split('#')[0] + to.hash;
  }

  // Somebody who follows a link to a note wants to read it.
  const target = wall?.querySelector('.is-target');
  if (target && notes && !root.classList.contains('is-columns')) notes.show(target, true);
});

// On a phone the filters would push the notes off the screen. Without this script they stay open.
const narrow = matchMedia('(max-width: 40rem)');
document.querySelectorAll('[data-corkwall-filters]').forEach((filters) => {
  const fit = () => { filters.open = !narrow.matches || filters.dataset.corkwallFilters === 'used'; };
  narrow.addEventListener('change', fit);
  fit();
});
