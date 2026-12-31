/**
 * The form of a board. A purpose turns on what belongs to it, unless the administrator made choices there before.
 * The showon attributes in board.xml show the settings that fit.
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
const respond = '[params][respond]';
const presets = {
	area: {
		isUnused: () => text('[regions]') === '' && text('[map_type]') === '' && chosen('[events]') === '0',
		isUntouched: () => text('[regions]') === '' && text('[map_type]') === '',
		on: () => choose('[events]', '1'),
		off: () => choose('[events]', '0'),
	},
	bank: {
		isUnused: () => !relayRows().length && chosen(contacts) === 'name' && chosen(respond) === '0',
		isUntouched: () => relayRows().every(isEmpty) && chosen(contacts) === 'name,anonymous,relay',
		on: () => {
			choose(contacts, 'name,anonymous,relay');
			choose(respond, '1');
			// The board needs at least one contact person, so show where to enter it.
			relays()?.querySelector('.group-add')?.click();
		},
		off: () => {
			relayRows().forEach((row) => row.querySelector('.group-remove')?.click());
			choose(contacts, 'name');
			choose(respond, '0');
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
