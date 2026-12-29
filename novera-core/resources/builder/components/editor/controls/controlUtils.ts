import type { EditorMode, InspectorTabMode, SettingFieldSchema } from '../../../types';

export interface EditorModeCapabilities {
    showAdvancedTab: boolean;
    showPseudoStates: boolean;
    showFourSidedDimensions: boolean;
    showFlexGridAdvanced: boolean;
    showPositionAndZIndex: boolean;
    showCustomCssAndId: boolean;
    showMotionControls: boolean;
    showTechnicalBlocks: boolean;
    showNodeIds: boolean;
    showFinderButton: boolean;
}

export function getEditorModeCapabilities(mode: EditorMode): EditorModeCapabilities {
    if (mode === 'simple') {
        return {
            showAdvancedTab: false,
            showPseudoStates: false,
            showFourSidedDimensions: false,
            showFlexGridAdvanced: false,
            showPositionAndZIndex: false,
            showCustomCssAndId: false,
            showMotionControls: false,
            showTechnicalBlocks: false,
            showNodeIds: false,
            showFinderButton: false,
        };
    }

    return {
        showAdvancedTab: true,
        showPseudoStates: true,
        showFourSidedDimensions: true,
        showFlexGridAdvanced: true,
        showPositionAndZIndex: true,
        showCustomCssAndId: true,
        showMotionControls: true,
        showTechnicalBlocks: true,
        showNodeIds: true,
        showFinderButton: true,
    };
}

function matchSingleCondition(rawKey: string, expected: unknown, settings: Record<string, unknown>): boolean {
    const isNegated = rawKey.endsWith('!');
    const key = isNegated ? rawKey.slice(0, -1) : rawKey;
    const actual = settings[key];

    if (Array.isArray(expected)) {
        const matched = expected.includes(actual);
        return isNegated ? !matched : matched;
    }

    const matched = actual === expected;
    return isNegated ? !matched : matched;
}

export function evaluateFieldCondition(
    condition: Record<string, unknown> | undefined,
    settings: Record<string, unknown>,
): boolean {
    if (!condition) return true;

    const relation = String(condition.relation ?? 'and').toLowerCase() === 'or' ? 'or' : 'and';
    const entries = Object.entries(condition).filter(([k]) => k !== 'relation');
    if (entries.length === 0) return true;

    if (relation === 'or') {
        return entries.some(([key, expected]) => {
            if (key === 'terms' && Array.isArray(expected)) {
                return expected.some((term) =>
                    typeof term === 'object' && term !== null
                        ? evaluateFieldCondition(term as Record<string, unknown>, settings)
                        : false,
                );
            }
            if (typeof expected === 'object' && expected !== null && !Array.isArray(expected)) {
                return evaluateFieldCondition(expected as Record<string, unknown>, settings);
            }
            return matchSingleCondition(key, expected, settings);
        });
    }

    return entries.every(([key, expected]) => {
        if (key === 'terms' && Array.isArray(expected)) {
            return expected.every((term) =>
                typeof term === 'object' && term !== null
                    ? evaluateFieldCondition(term as Record<string, unknown>, settings)
                    : true,
            );
        }
        if (typeof expected === 'object' && expected !== null && !Array.isArray(expected)) {
            return evaluateFieldCondition(expected as Record<string, unknown>, settings);
        }
        return matchSingleCondition(key, expected, settings);
    });
}

export function groupFieldsBySection(
    schema: Record<string, SettingFieldSchema>,
): Record<string, Array<[string, SettingFieldSchema]>> {
    const groups: Record<string, Array<[string, SettingFieldSchema]>> = {};

    for (const entry of Object.entries(schema)) {
        const sectionName = entry[1].section || 'عمومی';
        if (!groups[sectionName]) {
            groups[sectionName] = [];
        }
        groups[sectionName].push(entry);
    }

    return groups;
}

export function groupFieldsByTabAndSection(
    schema: Record<string, SettingFieldSchema>,
    tab: InspectorTabMode,
): Record<string, Array<[string, SettingFieldSchema]>> {
    const filtered: Record<string, SettingFieldSchema> = {};

    for (const [key, spec] of Object.entries(schema)) {
        const fieldTab = spec.tab ?? 'content';
        if (fieldTab === tab) {
            filtered[key] = spec;
        }
    }

    return groupFieldsBySection(filtered);
}
