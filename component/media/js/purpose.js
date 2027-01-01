/**
 * The form of a board. A purpose turns on what belongs to it, unless the administrator made choices there before.
 * The showon attributes in board.xml show the settings that fit. Groups and tabs without such a setting are hidden here.
 */
const form = document.getElementById('board-form');
const fields = (name) => [...form.querySelectorAll(`[name="jform${name}"]`)];
const text = (name) => fields(name)[0]?.value.trim() ?? '';

/** The value of radio buttons, or the values of checkboxes. */
const chosen = (name) => fields(name).filter((field) => field.checked).map((field) => field.value).join();
const choose = (name, values) => fields(name).forEach((field) => {
	const checked = values.split(',').includes(field.value);

	if (field.checked !== checked) {
		field.checked = checked;
		field.dispatchEvent(new Event('change', { bubbles: true }));
	}
});

const relays = () => form.querySelector('joomla-field-subform[name="jform[params][relays]"]');
const relayRows = () => [...(relays()?.querySelectorAll('.subform-repeatable-group') ?? [])];
const isEmpty = (row) => !row.querySelector('input[name$="[name]"]')?.value.trim();

const contacts = '[params][contacts][]';
const switches = ['[params][respond]', '[params][fulfil]', '[params][titles]'];
const length = '[params][max_text]';
const bankIs = (ways, on, max) => chosen(contacts) === ways && switches.every((name) => chosen(name) === on) && text(length) === max;
const setBank = (ways, on, max) => {
	choose(contacts, ways);
	switches.forEach((name) => choose(name, on));
	fields(length).forEach((field) => { field.value = max; });
};
// Requests: the kinds of them are the topics. A request without a day would stay for ever.
const requestSwitches = [...switches, '[params][details]'];
const kinds = Joomla.getOptions('com_corkwall.kinds', '');
const requestsAre = (topics, on, days) => text('[topics]').replaceAll('\r', '') === topics && requestSwitches.every((name) => chosen(name) === on) && text('[lifetime]') === days;
const setRequests = (topics, on, days) => {
	requestSwitches.forEach((name) => choose(name, on));
	fields('[topics]').forEach((field) => { field.value = topics; });
	fields('[lifetime]').forEach((field) => { field.value = days; });
};
const presets = {
	requests: {
		isUnused: () => requestsAre('', '0', '0'),
		isUntouched: () => requestsAre(kinds, '1', '60'),
		on: () => setRequests(kinds, '1', '60'),
		off: () => setRequests('', '0', '0'),
	},
	area: {
		isUnused: () => text('[regions]') === '' && text('[map_type]') === '' && chosen('[events]') === '0',
		isUntouched: () => text('[regions]') === '' && text('[map_type]') === '',
		on: () => choose('[events]', '1'),
		off: () => choose('[events]', '0'),
	},
	bank: {
		isUnused: () => !relayRows().length && bankIs('name', '0', '500'),
		isUntouched: () => relayRows().every(isEmpty) && bankIs('name,anonymous,relay', '1', '2000'),
		on: () => {
			setBank('name,anonymous,relay', '1', '2000');
			// The board needs at least one contact person, so show where to enter it.
			relays()?.querySelector('.group-add')?.click();
		},
		off: () => {
			relayRows().forEach((row) => row.querySelector('.group-remove')?.click());
			setBank('name', '0', '500');
		},
	},
};

let applied = null;

fields('[params][purpose]').forEach((field) => field.addEventListener('change', () => {
	if (!field.checked) {
		return;
	}

	// Somebody who only looks at a purpose does not keep its choices.
	if (applied?.isUntouched()) {
		applied.off();
	}

	applied = null;
	const preset = presets[field.value];

	if (preset?.isUnused()) {
		preset.on();
		applied = preset;
	}
}));

// Joomla has no showon for a tab. A setting in a hidden row of a subform counts as hidden too.
const tabset = form.querySelector('joomla-tab');
const hasSettings = (part) => [...part.querySelectorAll('.control-group')].some((group) => !group.closest('.control-group.hidden'));

customElements.whenDefined('joomla-tab').then(() => {
	const all = [...tabset.tabs];

	const fit = () => {
		tabset.querySelectorAll('[data-corkwall-group]').forEach((group) => group.classList.toggle('hidden', !hasSettings(group)));

		const used = all.filter(({ tab }) => !tab.querySelector('[data-corkwall-group]') || hasSettings(tab));

		if (all.some((item) => item.tab.hasAttribute('active') && !used.includes(item))) {
			tabset.activateTab(all[0].tab, false);
		}

		all.forEach((item) => [item.tabButton, item.accordionButton].forEach((button) => button.classList.toggle('d-none', !used.includes(item))));
		// The arrow keys go through this list.
		tabset.tabs = used;
	};

	let isWaiting = false;
	const fitLater = () => {
		if (!isWaiting) {
			isWaiting = true;
			setTimeout(() => { isWaiting = false; fit(); });
		}
	};

	['joomla:showon-show', 'joomla:showon-hide'].forEach((name) => form.addEventListener(name, fitLater));
	fit();

	// The server refused a number, and its tab would stay closed.
	const wrong = [...tabset.querySelectorAll(':invalid')].map((field) => tabset.tabs.find(({ tab }) => tab.contains(field))).find(Boolean);

	if (wrong) {
		tabset.activateTab(wrong.tab, false);
	}
});
