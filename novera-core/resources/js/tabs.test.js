import { describe, expect, it } from 'vitest';
import { initTabs, resolveTabIndex } from './tabs.js';

function createFakeElement(tag, attrs = {}) {
    const attributes = new Map(Object.entries(attrs));
    const listeners = new Map();
    const element = {
        tagName: tag.toUpperCase(),
        hidden: attributes.has('hidden'),
        focused: false,
        children: [],
        parentNode: null,
        getAttribute(name) {
            return attributes.has(name) ? String(attributes.get(name)) : null;
        },
        setAttribute(name, value) {
            attributes.set(name, String(value));
            if (name === 'hidden') {
                element.hidden = true;
            }
        },
        removeAttribute(name) {
            attributes.delete(name);
            if (name === 'hidden') {
                element.hidden = false;
            }
        },
        hasAttribute(name) {
            return attributes.has(name);
        },
        addEventListener(type, fn) {
            const list = listeners.get(type) ?? [];
            list.push(fn);
            listeners.set(type, list);
        },
        dispatch(type, eventInit = {}) {
            const event = {
                type,
                key: eventInit.key ?? '',
                defaultPrevented: false,
                preventDefault() {
                    this.defaultPrevented = true;
                },
            };
            for (const fn of listeners.get(type) ?? []) {
                fn(event);
            }
            return event;
        },
        focus() {
            element.focused = true;
        },
        closest(selector) {
            if (selector === '[data-nv-tabs]') {
                let cur = element;
                while (cur) {
                    if (cur.hasAttribute('data-nv-tabs')) return cur;
                    cur = cur.parentNode;
                }
            }
            if (selector === '[dir]') {
                let cur = element;
                while (cur) {
                    if (cur.hasAttribute('dir')) return cur;
                    cur = cur.parentNode;
                }
            }
            return null;
        },
        append(...nodes) {
            for (const n of nodes) {
                n.parentNode = element;
                element.children.push(n);
            }
        },
    };
    return element;
}

function makeTabsWidget(prefix, dir = 'rtl') {
    const widget = createFakeElement('div', { 'data-nv-tabs': '', dir });
    const tablist = createFakeElement('div', { role: 'tablist' });
    const tab0 = createFakeElement('button', { role: 'tab', id: `${prefix}-t0`, 'aria-controls': `${prefix}-p0`, 'aria-selected': 'true' });
    const tab1 = createFakeElement('button', { role: 'tab', id: `${prefix}-t1`, 'aria-controls': `${prefix}-p1`, 'aria-selected': 'false' });
    const tab2 = createFakeElement('button', { role: 'tab', id: `${prefix}-t2`, 'aria-controls': `${prefix}-p2`, 'aria-selected': 'false' });
    tablist.append(tab0, tab1, tab2);

    const panel0 = createFakeElement('div', { role: 'tabpanel', id: `${prefix}-p0`, 'aria-labelledby': `${prefix}-t0` });
    const panel1 = createFakeElement('div', { role: 'tabpanel', id: `${prefix}-p1`, 'aria-labelledby': `${prefix}-t1`, hidden: '' });
    const panel2 = createFakeElement('div', { role: 'tabpanel', id: `${prefix}-p2`, 'aria-labelledby': `${prefix}-t2`, hidden: '' });
    widget.append(tablist, panel0, panel1, panel2);

    const tabs = [tab0, tab1, tab2];
    const panels = [panel0, panel1, panel2];
    widget.querySelectorAll = (selector) => {
        if (selector === '[role="tab"]') return tabs;
        if (selector === '[role="tabpanel"]') return panels;
        return [];
    };

    return { widget, tabs, panels };
}

describe('data-nv-tabs', () => {
    it('resolves keyboard navigation respecting RTL and LTR direction', () => {
        expect(resolveTabIndex(0, 3, 'ArrowRight', false)).toBe(1);
        expect(resolveTabIndex(0, 3, 'ArrowLeft', false)).toBe(2);
        expect(resolveTabIndex(0, 3, 'ArrowLeft', true)).toBe(1);
        expect(resolveTabIndex(0, 3, 'ArrowRight', true)).toBe(2);
        expect(resolveTabIndex(2, 3, 'Home', true)).toBe(0);
        expect(resolveTabIndex(0, 3, 'End', true)).toBe(2);
        expect(resolveTabIndex(1, 3, 'Enter', true)).toBeNull();
    });

    it('switches tabs independently across multiple widgets on click and RTL keys', () => {
        const a = makeTabsWidget('a', 'rtl');
        const b = makeTabsWidget('b', 'ltr');

        const root = {
            documentElement: createFakeElement('html', { dir: 'rtl' }),
            querySelectorAll(selector) {
                if (selector === '[data-nv-tabs]') return [a.widget, b.widget];
                return [];
            },
        };

        initTabs(root);

        a.tabs[1].dispatch('click');
        expect(a.tabs[0].getAttribute('aria-selected')).toBe('false');
        expect(a.tabs[1].getAttribute('aria-selected')).toBe('true');
        expect(a.panels[0].hidden).toBe(true);
        expect(a.panels[1].hidden).toBe(false);

        // Widget B remains untouched
        expect(b.tabs[0].getAttribute('aria-selected')).toBe('true');
        expect(b.tabs[1].getAttribute('aria-selected')).toBe('false');
        expect(b.panels[0].hidden).toBe(false);
        expect(b.panels[1].hidden).toBe(true);

        // In RTL widget A, ArrowLeft advances from tab 1 -> tab 2
        const ev = a.tabs[1].dispatch('keydown', { key: 'ArrowLeft' });
        expect(ev.defaultPrevented).toBe(true);
        expect(a.tabs[2].getAttribute('aria-selected')).toBe('true');
        expect(a.tabs[2].focused).toBe(true);
        expect(a.panels[2].hidden).toBe(false);
        expect(a.panels[1].hidden).toBe(true);

        // In LTR widget B, ArrowRight advances from tab 0 -> tab 1
        b.tabs[0].dispatch('keydown', { key: 'ArrowRight' });
        expect(b.tabs[1].getAttribute('aria-selected')).toBe('true');
        expect(b.panels[1].hidden).toBe(false);
    });
});
