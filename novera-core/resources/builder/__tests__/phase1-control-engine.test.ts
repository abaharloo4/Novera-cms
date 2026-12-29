import { describe, expect, it } from 'vitest';
import {
    evaluateFieldCondition,
    groupFieldsByTabAndSection,
} from '../components/editor/controls/controlUtils';

describe('Phase 1 control engine', () => {
    it('evaluates AND, OR, nested terms, and negated conditions', () => {
        const settings = { layout: 'grid', columns: 3, show_badge: true, variant: 'outline' };

        expect(evaluateFieldCondition({ layout: 'grid', columns: 3 }, settings)).toBe(true);
        expect(evaluateFieldCondition({ layout: 'flex', columns: 3 }, settings)).toBe(false);
        expect(evaluateFieldCondition({ relation: 'or', layout: 'flex', show_badge: true }, settings)).toBe(true);
        expect(evaluateFieldCondition({ relation: 'or', layout: 'flex', variant: 'ghost' }, settings)).toBe(false);
        expect(evaluateFieldCondition({ 'layout!': 'flex', variant: ['primary', 'outline'] }, settings)).toBe(true);
        expect(
            evaluateFieldCondition(
                {
                    relation: 'or',
                    terms: [{ layout: 'flex' }, { layout: 'grid', columns: 3 }],
                },
                settings,
            ),
        ).toBe(true);
    });

    it('groups controls by tab and section cleanly', () => {
        const controls = {
            title: { type: 'text', tab: 'content' as const, section: 'محتوا' },
            color: { type: 'color', tab: 'style' as const, section: 'ظاهر' },
            size: { type: 'slider', tab: 'style' as const, section: 'ظاهر' },
            fallback: { type: 'text' },
        };

        const content = groupFieldsByTabAndSection(controls, 'content');
        expect(Object.keys(content)).toEqual(['محتوا', 'عمومی']);
        expect(content['محتوا'].map(([k]) => k)).toEqual(['title']);
        expect(content['عمومی'].map(([k]) => k)).toEqual(['fallback']);

        const style = groupFieldsByTabAndSection(controls, 'style');
        expect(Object.keys(style)).toEqual(['ظاهر']);
        expect(style['ظاهر'].map(([k]) => k)).toEqual(['color', 'size']);
    });
});
