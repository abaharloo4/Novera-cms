import { describe, expect, it } from 'vitest';
import {
    calculateContrastRatio,
    DEFAULT_PALETTE_SWATCHES,
    hexToRgbaString,
    isValidHexColor,
} from '../components/editor/controls/colorUtils';
import { buildLayerContextActions } from '../components/editor/layers/contextMenuUtils';

describe('Phase 7.5: Color Picker Utils & Full Layer Context Menu', () => {
    it('validates hex colors, converts hex+opacity to rgba, and calculates WCAG contrast accurately', () => {
        expect(isValidHexColor('#6658E8')).toBe(true);
        expect(isValidHexColor('#fff')).toBe(true);
        expect(isValidHexColor('javascript:alert(1)')).toBe(false);
        expect(isValidHexColor('not-a-color')).toBe(false);

        expect(hexToRgbaString('#6658E8', 0.5)).toBe('rgba(102, 88, 232, 0.5)');
        expect(hexToRgbaString('#111521', 1)).toBe('#111521');

        const highContrast = calculateContrastRatio('#111521', '#FFFFFF');
        expect(highContrast).toBeGreaterThan(15);

        const lowContrast = calculateContrastRatio('#D5DCE6', '#FFFFFF');
        expect(lowContrast).toBeLessThan(2);

        expect(DEFAULT_PALETTE_SWATCHES.length).toBeGreaterThanOrEqual(8);
    });

    it('builds complete context menu actions respecting lock, hidden, and clipboard state', () => {
        const actions = buildLayerContextActions({
            nodeId: 'n1',
            isLocked: false,
            isHidden: false,
            hasNodeClipboard: true,
            hasStyleClipboard: true,
            isContainer: true,
        });

        const ids = actions.map((a) => a.id);
        expect(ids).toContain('rename');
        expect(ids).toContain('move_up');
        expect(ids).toContain('move_down');
        expect(ids).toContain('duplicate');
        expect(ids).toContain('copy');
        expect(ids).toContain('paste');
        expect(ids).toContain('copy_style');
        expect(ids).toContain('paste_style');
        expect(ids).toContain('toggle_lock');
        expect(ids).toContain('toggle_hidden');
        expect(ids).toContain('delete');

        const lockedActions = buildLayerContextActions({
            nodeId: 'n1',
            isLocked: true,
            isHidden: true,
            hasNodeClipboard: false,
            hasStyleClipboard: false,
            isContainer: false,
        });
        expect(lockedActions.find((a) => a.id === 'delete')?.disabled).toBe(true);
        expect(lockedActions.find((a) => a.id === 'paste')?.disabled).toBe(true);
        expect(lockedActions.find((a) => a.id === 'paste_style')?.disabled).toBe(true);
        expect(lockedActions.find((a) => a.id === 'toggle_lock')?.label).toBe('باز کردن قفل');
        expect(lockedActions.find((a) => a.id === 'toggle_hidden')?.label).toBe('نمایش لایه');
    });
});
