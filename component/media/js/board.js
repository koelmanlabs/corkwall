/**
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
const MAX = 1000;
const STEP = 20;
const clamp = (value) => Math.round(Math.min(MAX, Math.max(0, value)));

const place = (note, x, y) => {
  note.style.setProperty('--x', clamp(x));
  note.style.setProperty('--y', clamp(y));
};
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

const makeMovable = (root, wall, note) => {
  let drag = null;
  let timer;

  note.addEventListener('pointerdown', (event) => {
    const onPin = event.target.closest('[data-corkwall-move]');

    // With a finger only the pin moves the note, so the page can still scroll.
    if (event.button || root.classList.contains('is-list') || event.target.closest('form') || (event.pointerType !== 'mouse' && !onPin)) return;

    const [x, y] = position(note);
    drag = { x, y, left: event.clientX, top: event.clientY };
    note.setPointerCapture(event.pointerId);
  });

  note.addEventListener('pointermove', (event) => {
    if (!drag) return;

    note.classList.add('is-moving');
    place(
      note,
      drag.x + ((event.clientX - drag.left) / (wall.clientWidth - note.offsetWidth)) * MAX,
      drag.y + ((event.clientY - drag.top) / (wall.clientHeight - note.offsetHeight)) * MAX,
    );
  });

  const stop = (event) => {
    if (!drag) return;
    if (event.type === 'pointercancel') place(note, drag.x, drag.y);
    drag = null;
    note.classList.remove('is-moving');
    save(root, note);
  };
  note.addEventListener('pointerup', stop);
  note.addEventListener('pointercancel', stop);

  note.querySelector('[data-corkwall-move]').addEventListener('keydown', (event) => {
    const move = { ArrowLeft: [-STEP, 0], ArrowRight: [STEP, 0], ArrowUp: [0, -STEP], ArrowDown: [0, STEP] }[event.key];

    if (!move) return;

    event.preventDefault();
    const [x, y] = position(note);
    place(note, x + move[0], y + move[1]);
    clearTimeout(timer);
    timer = setTimeout(() => save(root, note), 600);
  });
};

document.querySelectorAll('[data-corkwall]').forEach((root) => {
  const wall = root.querySelector('.corkwall-wall');
  const toggle = root.querySelector('[data-corkwall-list]');

  root.querySelectorAll('[data-movable]').forEach((note) => makeMovable(root, wall, note));

  root.addEventListener('click', (event) => {
    const button = event.target.closest('[data-corkwall-confirm]');

    if (button && !window.confirm(button.dataset.corkwallConfirm)) event.preventDefault();
  });

  if (toggle) {
    const show = (list) => {
      root.classList.toggle('is-list', list);
      toggle.setAttribute('aria-pressed', String(list));
    };
    toggle.hidden = false;
    show(localStorage.getItem('corkwall.list') === '1');
    toggle.addEventListener('click', () => {
      const list = !root.classList.contains('is-list');
      show(list);
      localStorage.setItem('corkwall.list', list ? '1' : '0');
    });
  }
});
