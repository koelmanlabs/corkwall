/**
 * CorkWall: the page with the texts of the mails. Shows the example while somebody types.
 *
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
const form = document.querySelector('[data-corkwall-mail]');
const show = {
	subject: document.querySelector('[data-corkwall-subject]'),
	text: document.querySelector('[data-corkwall-text]'),
	html: document.querySelector('[data-corkwall-html]'),
};
const fields = [...form.querySelectorAll('[name^="mail["]')];
let last = fields.find((field) => field.tagName === 'TEXTAREA');
let timer;
let request = 0;
let isChanged = false;

const update = async () => {
	const number = ++request;
	const data = new FormData(form);
	data.set('task', 'mails.preview');

	try {
		const answer = await (await fetch(form.action, { method: 'POST', body: data })).json();

		// An older answer can arrive later than a newer one.
		if (!answer.success || number !== request) {
			return;
		}

		show.subject.textContent = answer.data.subject;
		show.text.textContent = answer.data.text;

		if (show.html) {
			show.html.srcdoc = answer.data.html;
		}
	} catch {
		// The example stays as it was. Saving tells what is wrong.
	}
};

form.addEventListener('input', (event) => {
	if (fields.includes(event.target)) {
		isChanged = true;
		clearTimeout(timer);
		timer = setTimeout(update, 400);
	}
});

fields.forEach((field) => field.addEventListener('focus', () => { last = field; }));

form.querySelectorAll('[data-corkwall-word]').forEach((button) => button.addEventListener('click', () => {
	last.focus();
	last.setRangeText(button.dataset.corkwallWord, last.selectionStart, last.selectionEnd, 'end');
	last.dispatchEvent(new Event('input', { bubbles: true }));
}));

form.querySelector('[data-corkwall-language]')?.addEventListener('change', (event) => {
	const url = new URL(window.location.href);
	url.searchParams.set('option', 'com_corkwall');
	url.searchParams.set('view', 'mails');
	url.searchParams.set('type', form.elements.type.value);
	url.searchParams.set('lang', event.target.value);
	window.location.assign(url);
});

// The browser asks before somebody loses a text. The buttons above the page send the form by themselves.
const submit = Joomla.submitbutton;
Joomla.submitbutton = (...parameters) => {
	isChanged = false;
	submit(...parameters);
};
window.addEventListener('beforeunload', (event) => {
	if (isChanged) {
		event.preventDefault();
	}
});
