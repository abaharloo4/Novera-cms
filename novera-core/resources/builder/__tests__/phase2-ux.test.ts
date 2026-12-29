import { describe, expect, it } from 'vitest';
import { findNodeById, useBuilderStore } from '../store/useBuilderStore';

describe('Phase 2 Elementor-Parity Store Actions', () => {
    it('duplicates a node with deep unique IDs directly after the original and supports undo', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 2,
            type: 'page',
            sections: [
                {
                    id: 's1',
                    type: 'section',
                    settings: {},
                    style: {},
                    children: [
                        { id: 'c1', type: 'container', settings: {}, style: {}, children: [
                            { id: 'h1', type: 'heading', settings: { text: 'تیتر اصلی' }, style: { color: '#111521' }, children: [] },
                        ] },
                    ],
                },
            ],
        });

        useBuilderStore.getState().duplicateNode('c1');
        const children = useBuilderStore.getState().document.sections[0].children;
        expect(children).toHaveLength(2);
        expect(children[1].id).not.toBe('c1');
        expect(children[1].children[0].id).not.toBe('h1');
        expect(children[1].children[0].settings.text).toBe('تیتر اصلی');

        useBuilderStore.getState().undo();
        expect(useBuilderStore.getState().document.sections[0].children).toHaveLength(1);
    });

    it('copies and pastes nodes and copies/pastes styles independently', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 2,
            type: 'page',
            sections: [
                {
                    id: 's1',
                    type: 'section',
                    settings: {},
                    style: {},
                    children: [
                        { id: 'h1', type: 'heading', settings: { text: 'اول' }, style: { color: '#6658E8', font_size: 32 }, children: [] },
                        { id: 'h2', type: 'heading', settings: { text: 'دوم' }, style: { color: '#111521' }, children: [] },
                    ],
                },
            ],
        });

        useBuilderStore.getState().copyStyle('h1');
        useBuilderStore.getState().pasteStyle('h2');

        const h2 = findNodeById(useBuilderStore.getState().document.sections, 'h2');
        expect(h2?.style.color).toBe('#6658E8');
        expect(h2?.style.font_size).toBe(32);
        expect(h2?.settings.text).toBe('دوم');

        useBuilderStore.getState().copyNode('h1');
        useBuilderStore.getState().pasteNode('s1');
        const sectionChildren = useBuilderStore.getState().document.sections[0].children;
        expect(sectionChildren).toHaveLength(3);
        expect(sectionChildren[2].settings.text).toBe('اول');
        expect(sectionChildren[2].id).not.toBe('h1');
    });

    it('toggles lock, hidden, responsive visibility, and renames layers', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 2,
            type: 'page',
            sections: [
                { id: 's1', type: 'section', settings: {}, style: {}, children: [] },
            ],
        });

        useBuilderStore.getState().renameNode('s1', 'هیرو اصلی');
        useBuilderStore.getState().toggleNodeVisibility('s1');
        useBuilderStore.getState().updateNodeBreakpointVisibility('s1', 'mobile', false);
        useBuilderStore.getState().toggleNodeLock('s1');

        const s1 = findNodeById(useBuilderStore.getState().document.sections, 's1');
        expect(s1?.label).toBe('هیرو اصلی');
        expect(s1?.hidden).toBe(true);
        expect(s1?.visibility?.mobile).toBe(false);
        expect(s1?.locked).toBe(true);
    });

    it('inserts a node at an exact index inside a parent container', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 2,
            type: 'page',
            sections: [
                {
                    id: 's1',
                    type: 'section',
                    settings: {},
                    style: {},
                    children: [
                        { id: 'a', type: 'heading', settings: { text: 'A' }, style: {}, children: [] },
                        { id: 'c', type: 'heading', settings: { text: 'C' }, style: {}, children: [] },
                    ],
                },
            ],
        });

        useBuilderStore.getState().insertNodeAt('s1', 1, {
            id: 'b',
            type: 'heading',
            settings: { text: 'B' },
            style: {},
            children: [],
        });

        const ids = useBuilderStore.getState().document.sections[0].children.map((n) => n.id);
        expect(ids).toEqual(['a', 'b', 'c']);
    });

    it('supports updating node meta fields (custom_css_id, custom_classes, custom_css) and multi-select', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 2,
            type: 'page',
            sections: [
                { id: 's1', type: 'section', settings: {}, style: {}, children: [] },
                { id: 's2', type: 'section', settings: {}, style: {}, children: [] },
            ],
        });

        useBuilderStore.getState().updateNodeCustomMeta('s1', 'custom_css_id', 'hero-top');
        useBuilderStore.getState().updateNodeCustomMeta('s1', 'custom_classes', 'nv-featured');
        useBuilderStore.getState().toggleSelectNode('s1', false);
        useBuilderStore.getState().toggleSelectNode('s2', true);

        const state = useBuilderStore.getState();
        expect(state.selectedNodeIds).toEqual(['s1', 's2']);
        expect((findNodeById(state.document.sections, 's1')?.meta as Record<string, unknown>)?.custom_css_id).toBe('hero-top');
        expect((findNodeById(state.document.sections, 's1')?.meta as Record<string, unknown>)?.custom_classes).toBe('nv-featured');
    });
});
