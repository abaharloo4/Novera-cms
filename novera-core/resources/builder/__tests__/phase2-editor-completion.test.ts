import { describe, expect, it } from 'vitest';
import { buildLayerContextActions } from '../components/editor/layers/contextMenuUtils';
import { useBuilderStore } from '../store/useBuilderStore';

describe('Phase 2 editor completion', () => {
    it('includes reset_style and save_as_template actions and respects lock state', () => {
        const unlocked = buildLayerContextActions({
            nodeId: 'n1',
            isLocked: false,
            isHidden: false,
            hasNodeClipboard: false,
            hasStyleClipboard: false,
            isContainer: false,
        });

        const resetAction = unlocked.find((a) => a.id === 'reset_style');
        const saveTemplateAction = unlocked.find((a) => a.id === 'save_as_template');

        expect(resetAction).toBeDefined();
        expect(resetAction?.disabled).toBe(false);
        expect(saveTemplateAction).toBeDefined();
        expect(saveTemplateAction?.disabled).toBeFalsy();

        const locked = buildLayerContextActions({
            nodeId: 'n1',
            isLocked: true,
            isHidden: false,
            hasNodeClipboard: false,
            hasStyleClipboard: false,
            isContainer: false,
        });
        expect(locked.find((a) => a.id === 'reset_style')?.disabled).toBe(true);
    });

    it('resets node style with full undo/redo support and skips locked nodes', () => {
        const store = useBuilderStore.getState();
        store.setDocument({
            schema_version: 3,
            type: 'page',
            sections: [
                {
                    id: 'h1',
                    type: 'heading',
                    settings: { text: 'سلام' },
                    style: { color: '#6658E8', font_size: 32 },
                    children: [],
                },
                {
                    id: 'locked1',
                    type: 'heading',
                    locked: true,
                    settings: { text: 'قفل' },
                    style: { color: '#111521' },
                    children: [],
                },
            ],
        });

        useBuilderStore.getState().resetNodeStyle('h1');
        expect(useBuilderStore.getState().document.sections[0].style).toEqual({});

        useBuilderStore.getState().undo();
        expect(useBuilderStore.getState().document.sections[0].style).toEqual({ color: '#6658E8', font_size: 32 });

        useBuilderStore.getState().redo();
        expect(useBuilderStore.getState().document.sections[0].style).toEqual({});

        useBuilderStore.getState().resetNodeStyle('locked1');
        expect(useBuilderStore.getState().document.sections[1].style).toEqual({ color: '#111521' });
    });
});
