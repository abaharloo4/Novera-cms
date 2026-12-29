import type { BuilderNode } from '../../../types';

export interface ColumnPreset {
    id: string;
    label: string;
    fractions: number[];
    gridTemplate: string;
}

export const COLUMN_PRESETS: ColumnPreset[] = [
    { id: '1col', label: '۱ ستون', fractions: [1], gridTemplate: '1fr' },
    { id: '2col', label: '۲ ستون برابر', fractions: [1, 1], gridTemplate: '1fr 1fr' },
    { id: '3col', label: '۳ ستون برابر', fractions: [1, 1, 1], gridTemplate: '1fr 1fr 1fr' },
    { id: '4col', label: '۴ ستون برابر', fractions: [1, 1, 1, 1], gridTemplate: '1fr 1fr 1fr 1fr' },
    { id: '33-66', label: 'یک‌سوم / دوسوم', fractions: [1, 2], gridTemplate: '1fr 2fr' },
    { id: '66-33', label: 'دوسوم / یک‌سوم', fractions: [2, 1], gridTemplate: '2fr 1fr' },
];

function uniqueId(prefix: string): string {
    return `${prefix}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`;
}

export function buildSectionFromPreset(presetId: string): BuilderNode {
    const preset = COLUMN_PRESETS.find((p) => p.id === presetId) ?? COLUMN_PRESETS[0];
    const colCount = preset.fractions.length;

    const columnNodes: BuilderNode[] = preset.fractions.map((_, idx) => ({
        id: uniqueId('col'),
        type: 'container',
        schema_version: 1,
        label: `ستون ${idx + 1}`,
        settings: { layout: 'flex', gap: 16 },
        style: { padding_block: 16, padding_inline: 16 },
        children: [],
    }));

    const rowContainer: BuilderNode = {
        id: uniqueId('row'),
        type: 'container',
        schema_version: 1,
        label: preset.label,
        settings: {
            layout: 'grid',
            columns: {
                desktop: colCount,
                tablet: Math.min(2, colCount),
                mobile: 1,
            },
            gap: 24,
        },
        style: preset.id === '33-66' || preset.id === '66-33'
            ? { grid_template_columns: { desktop: preset.gridTemplate, mobile: '1fr' } }
            : {},
        children: columnNodes,
    };

    return {
        id: uniqueId('sec'),
        type: 'section',
        schema_version: 1,
        label: `بخش (${preset.label})`,
        settings: { tag: 'section' },
        style: { padding_block: 40, padding_inline: 24 },
        children: [rowContainer],
    };
}
