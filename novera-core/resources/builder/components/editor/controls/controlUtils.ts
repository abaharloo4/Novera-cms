import type { EditorMode, SettingFieldSchema } from '../../../types';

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

export function evaluateFieldCondition(
    condition: Record<string, unknown> | undefined,
    settings: Record<string, unknown>,
): boolean {
    if (!condition) return true;

    for (const [rawKey, expected] of Object.entries(condition)) {
        const isNegated = rawKey.endsWith('!');
        const key = isNegated ? rawKey.slice(0, -1) : rawKey;
        const actual = settings[key];

        if (Array.isArray(expected)) {
            const matched = expected.includes(actual);
            if (isNegated ? matched : !matched) return false;
            continue;
        }

        const matched = actual === expected;
        if (isNegated ? matched : !matched) return false;
    }

    return true;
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
