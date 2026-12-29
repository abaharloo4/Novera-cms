import { describe, expect, it } from 'vitest';
import { buildSectionFromPreset, COLUMN_PRESETS } from '../components/editor/presets/presetUtils';

describe('Phase 11: Elementor Column Preset Picker', () => {
    it('defines standard Elementor column layout presets', () => {
        const ids = COLUMN_PRESETS.map((p) => p.id);
        expect(ids).toContain('1col');
        expect(ids).toContain('2col');
        expect(ids).toContain('3col');
        expect(ids).toContain('4col');
        expect(ids).toContain('33-66');
        expect(ids).toContain('66-33');
    });

    it('builds valid section > container node trees with responsive columns', () => {
        const section = buildSectionFromPreset('3col');
        expect(section.type).toBe('section');
        expect(section.children).toHaveLength(1);
        const container = section.children[0];
        expect(container.type).toBe('container');
        expect(container.settings.layout).toBe('grid');
        expect((container.settings.columns as Record<string, number>).desktop).toBe(3);
        expect((container.settings.columns as Record<string, number>).mobile).toBe(1);
        expect(container.children).toHaveLength(3);
    });
});
