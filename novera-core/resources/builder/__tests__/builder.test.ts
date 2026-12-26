import { describe, expect, it } from 'vitest';
import { findNodeById, useBuilderStore } from '../store/useBuilderStore';
import { createPluginHost } from '../sdk/pluginHost';

describe('Novera Page Builder Store & Runtime JS Plugin Host', () => {
    it('supports 100 consecutive command-pattern Undo/Redo steps cleanly', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 1,
            type: 'page',
            sections: [
                { id: 's1', type: 'section', settings: {}, style: {}, children: [{ id: 'h1', type: 'heading', settings: { text: 'v0' }, style: {}, children: [] }] },
            ],
        });

        for (let i = 1; i <= 100; i++) {
            useBuilderStore.getState().updateNodeSetting('h1', 'text', `v${i}`);
        }

        expect(findNodeById(useBuilderStore.getState().document.sections, 'h1')?.settings.text).toBe('v100');

        for (let i = 0; i < 100; i++) {
            useBuilderStore.getState().undo();
        }
        expect(findNodeById(useBuilderStore.getState().document.sections, 'h1')?.settings.text).toBe('v0');

        for (let i = 0; i < 100; i++) {
            useBuilderStore.getState().redo();
        }
        expect(findNodeById(useBuilderStore.getState().document.sections, 'h1')?.settings.text).toBe('v100');
    });

    it('handles seeded nodes with missing children arrays safely', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 1,
            type: 'page',
            sections: [
                {
                    id: 'hero',
                    type: 'section',
                    settings: {},
                    style: {},
                    children: [
                        // Simulate DB-seeded leaf node without a `children` key
                        { id: 'h1', type: 'heading', settings: { text: 'تیتر' }, style: {} } as never,
                    ],
                },
            ],
        });

        useBuilderStore.getState().updateNodeSetting('h1', 'text', 'تیتر جدید');
        expect(findNodeById(useBuilderStore.getState().document.sections, 'h1')?.settings.text).toBe('تیتر جدید');
    });

    it('registers runtime plugin UI slots and custom block renderers without rebuilding Core', () => {
        const sdk = createPluginHost();
        const ProTab = () => null;
        const ProSlider = () => null;

        sdk.registerSlot('inspector.tabs', { id: 'pro.conditions', source: 'novera/builder-pro', component: ProTab });
        sdk.registerBlockRenderer('pro.slider', ProSlider);
        sdk.registerBlockMetadata({
            type: 'pro.slider',
            label: 'اسلایدر Pro',
            category: 'pro',
            icon: 'images',
            schema_version: 1,
            is_dynamic: true,
            settings_schema: {},
        });

        expect(sdk.getSlots('inspector.tabs')).toHaveLength(1);
        expect(sdk.getSlots('inspector.tabs')[0].source).toBe('novera/builder-pro');
        expect(sdk.getBlockRenderer('pro.slider')).toBe(ProSlider);
        expect(sdk.getExtraBlocks()).toHaveLength(1);
    });

    it('supports responsive + hover styles, layer reorder, and document meta tokens', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 1,
            type: 'page',
            sections: [
                { id: 's1', type: 'section', settings: {}, style: {}, children: [] },
                { id: 's2', type: 'section', settings: {}, style: {}, children: [] },
            ],
        });

        useBuilderStore.getState().updateNodeResponsiveStyle('s1', 'background', '#0f766e', 'mobile', 'normal');
        useBuilderStore.getState().updateNodeResponsiveStyle('s1', 'color', '#ffffff', 'desktop', 'hover');
        useBuilderStore.getState().reorderNodes('s2', 's1');
        useBuilderStore.getState().updateDocumentMeta('tokens', { primary: '#0f766e' });

        const doc = useBuilderStore.getState().document;
        expect(doc.sections.map((s) => s.id)).toEqual(['s2', 's1']);
        expect((findNodeById(doc.sections, 's1')?.style.background as Record<string, unknown>).mobile).toBe('#0f766e');
        expect((findNodeById(doc.sections, 's1')?.style.hover as Record<string, unknown>).color).toBe('#ffffff');
        expect((doc.meta?.tokens as Record<string, unknown>).primary).toBe('#0f766e');
    });
});
