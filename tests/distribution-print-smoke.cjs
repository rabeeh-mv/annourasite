/** Selection and print-sheet smoke test. Run: node tests/distribution-print-smoke.cjs */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

// Minimal synthetic DOM: exercise the actual event handlers without WordPress.
class Element {
    constructor() {
        this.children = [];
        this.dataset = {};
        this.events = {};
        this.attrs = {};
        this.hidden = false;
        this.checked = false;
        this.disabled = false;
        this.value = '';
        this.textContent = '';
        const classes = new Set();
        this.classList = {
            add: name => classes.add(name),
            remove: name => classes.delete(name),
            toggle: (name, on) => on ? classes.add(name) : classes.delete(name),
            contains: name => classes.has(name)
        };
    }
    addEventListener(name, handler) { (this.events[name] ||= []).push(handler); }
    emit(name, event = {}) { (this.events[name] || []).forEach(handler => handler(event)); }
    setAttribute(name, value) { this.attrs[name] = value; }
    appendChild(child) { child.parent = this; this.children.push(child); return child; }
    remove() { this.parent.children = this.parent.children.filter(child => child !== this); }
}
const document = new Element();
document.body = new Element();
document.createElement = () => new Element();
const controls = Object.fromEntries([
    'am-distribution-form', 'am-dist-search', 'am-dist-type', 'am-dist-select-all',
    'am-dist-selection-count', 'am-dist-bulk-status', 'am-dist-apply', 'am-dist-print',
    'am-dist-results', 'am-dist-no-results', 'am-dist-selected-ids',
    'am-dist-active-filter', 'am-dist-active-type'
].map(id => [id, new Element()]));
document.getElementById = id => controls[id] || document.body.children.find(child => child.id === id) || null;
controls['am-dist-active-filter'].value = 'all';
controls['am-dist-active-type'].value = 'all';
const filters = ['all', 'allocated', 'dispatched'].map(value => {
    const el = new Element();
    el.dataset.distFilter = value;
    return el;
});
document.querySelectorAll = selector => selector === '[data-dist-filter]' ? filters : [];
const records = Array.from({ length: 31 }, (_, i) => ({
    name: i === 0 ? 'Ahmed & Ali <test>' : 'Recipient ' + (i + 1),
    phone: '+91 90000 ' + String(i + 1).padStart(5, '0'),
    address: 'House ' + (i + 1) + '\nExample Road\nExample Town, 123456',
    status: i % 2 ? 'dispatched' : 'allocated',
    copies: i === 0 ? '5' : '1'
}));
const rows = records.map((record, i) => {
    const row = new Element();
    const checkbox = new Element();
    checkbox.value = String(i + 1);
    row.dataset = {
        status: record.status, type: 'personal', copies: record.copies,
        printName: record.name, printPhone: record.phone, printAddress: record.address
    };
    row.querySelector = () => checkbox;
    row.querySelectorAll = () => [{ textContent: record.name + ' ' + record.phone }, { textContent: record.address }];
    return row;
});
controls['am-distribution-form'].querySelectorAll = () => rows;
const window = new Element();
let printCalls = 0;
window.print = () => printCalls++;
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../plugins/magazine-manager/admin/assets/js/admin.js'), 'utf8'), { document, window });
document.emit('DOMContentLoaded');

const print = controls['am-dist-print'];
const master = controls['am-dist-select-all'];
const search = controls['am-dist-search'];
const checkbox = i => rows[i].querySelector();
const check = i => { checkbox(i).checked = true; checkbox(i).emit('change'); };
const labels = () => document.getElementById('am-dist-print-sheet').children.flatMap(line => line.children);
const printedNames = () => labels().map(label => label.children[0].textContent);
const cleanup = () => window.emit('afterprint');

assert.equal(print.disabled, true);
print.emit('click');
assert.equal(printCalls, 0);
check(0);
check(2);
assert.equal(print.disabled, false);
assert.equal(controls['am-dist-apply'].disabled, true); // Printing requires no status.
print.emit('click');
assert.equal(printCalls, 1);
assert.deepEqual(printedNames(), [records[0].name, records[2].name]);
assert.deepEqual(labels()[0].children.map(field => field.textContent), [records[0].name, records[0].phone, records[0].address]);
assert.equal(document.body.classList.contains('am-print-addresses'), true);
cleanup();
assert.equal(document.getElementById('am-dist-print-sheet'), null);
assert.equal(document.body.classList.contains('am-print-addresses'), false);
assert.equal(checkbox(0).checked, true);
filters[2].emit('click');
assert.equal(checkbox(0).checked, false);
assert.equal(print.disabled, true);
master.checked = true;
master.emit('change');
print.emit('click');
assert.deepEqual(printedNames(), records.filter(r => r.status === 'dispatched').map(r => r.name));
cleanup();
search.value = 'nonexistent recipient';
search.emit('input');
assert.equal(print.disabled, true);
assert.equal(master.disabled, true);
search.value = '';
search.emit('input');
filters[0].emit('click');
master.checked = true;
master.emit('change');
print.emit('click');
assert.equal(labels().length, records.length); // One per recipient even for five copies.
assert.equal(document.getElementById('am-dist-print-sheet').children.length, Math.ceil(records.length / 2));
assert.equal(controls['am-dist-selected-ids'].value, '');
assert.deepEqual(rows.map(row => row.dataset.status), records.map(r => r.status));
cleanup();
assert.equal(printCalls, 3);
console.log('Distribution print: selection, filters, literal text, cleanup, and unchanged statuses passed.');
