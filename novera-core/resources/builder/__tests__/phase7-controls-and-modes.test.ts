import { describe, expect, it } from 'vitest';
import {
    evaluateFieldCondition,
    getEditorModeCapabilities,
    groupFieldsBySection,
} from '../components/editor/controls/controlUtils';

describe('Phase 7: Controls Engine v2 & Real Simple vs Advanced Separation', () => {
    it('evaluates field condition rules accurately (equality, inequality, array inclusion)', () => {
        const settings = { layout: 'grid', variant: 'primary', show_badge: true };

        expect(evaluateFieldCondition(undefined, settings)).toBe(true);
        expect(evaluateFieldCondition({ layout: 'grid' }, settings)).toBe(true);
        expect(evaluateFieldCondition({ layout: 'flex' }, settings)).toBe(false);
        expect(evaluateFieldCondition({ variant: ['primary', 'secondary'] }, settings)).toBe(true);
        expect(evaluateFieldCondition({ variant: ['ghost', 'outline'] }, settings)).toBe(false);
        expect(evaluateFieldCondition({ 'layout!': 'flex' }, settings)).toBe(true);
        expect(evaluateFieldCondition({ 'layout!': 'grid' }, settings)).toBe(false);
        expect(evaluateFieldCondition({ show_badge: true, layout: 'grid' }, settings)).toBe(true);
        expect(evaluateFieldCondition({ show_badge: false, layout: 'grid' }, settings)).toBe(false);
    });

    it('groups schema fields into collapsible sections preserving order', () => {
        const grouped = groupFieldsBySection({
            text: { type: 'text', section: 'محتوای اصلی' },
            level: { type: 'select', section: 'محتوای اصلی' },
            url: { type: 'url', section: 'لینک' },
            alt: { type: 'text' },
        });

        expect(Object.keys(grouped)).toEqual(['محتوای اصلی', 'لینک', 'عمومی']);
        expect(grouped['محتوای اصلی'].map(([k]) => k)).toEqual(['text', 'level']);
        expect(grouped['لینک'].map(([k]) => k)).toEqual(['url']);
        expect(grouped['عمومی'].map(([k]) => k)).toEqual(['alt']);
    });

    it('exposes clearly distinct capabilities for simple vs advanced editor modes', () => {
        const simple = getEditorModeCapabilities('simple');
        const advanced = getEditorModeCapabilities('advanced');

        expect(simple.showAdvancedTab).toBe(false);
        expect(simple.showPseudoStates).toBe(false);
        expect(simple.showFourSidedDimensions).toBe(false);
        expect(simple.showFlexGridAdvanced).toBe(false);
        expect(simple.showPositionAndZIndex).toBe(false);
        expect(simple.showCustomCssAndId).toBe(false);
        expect(simple.showMotionControls).toBe(false);
        expect(simple.showTechnicalBlocks).toBe(false);
        expect(simple.showNodeIds).toBe(false);

        expect(advanced.showAdvancedTab).toBe(true);
        expect(advanced.showPseudoStates).toBe(true);
        expect(advanced.showFourSidedDimensions).toBe(true);
        expect(advanced.showFlexGridAdvanced).toBe(true);
        expect(advanced.showPositionAndZIndex).toBe(true);
        expect(advanced.showCustomCssAndId).toBe(true);
        expect(advanced.showMotionControls).toBe(true);
        expect(advanced.showTechnicalBlocks).toBe(true);
        expect(advanced.showNodeIds).toBe(true);
    });
});
