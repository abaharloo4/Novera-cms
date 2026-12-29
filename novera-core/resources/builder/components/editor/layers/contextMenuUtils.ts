export type LayerContextActionId =
    | 'rename'
    | 'move_up'
    | 'move_down'
    | 'duplicate'
    | 'copy'
    | 'paste'
    | 'copy_style'
    | 'paste_style'
    | 'reset_style'
    | 'save_as_template'
    | 'toggle_lock'
    | 'toggle_hidden'
    | 'delete';

export interface LayerContextAction {
    id: LayerContextActionId;
    label: string;
    shortcut?: string;
    danger?: boolean;
    disabled?: boolean;
    dividerBefore?: boolean;
}

export interface LayerContextState {
    nodeId: string;
    isLocked: boolean;
    isHidden: boolean;
    hasNodeClipboard: boolean;
    hasStyleClipboard: boolean;
    isContainer: boolean;
}

export function buildLayerContextActions(state: LayerContextState): LayerContextAction[] {
    return [
        { id: 'rename', label: 'تغییر نام لایه', disabled: state.isLocked },
        { id: 'move_up', label: 'انتقال به بالا', disabled: state.isLocked, dividerBefore: true },
        { id: 'move_down', label: 'انتقال به پایین', disabled: state.isLocked },
        { id: 'duplicate', label: 'تکثیر', shortcut: 'Ctrl+D', disabled: state.isLocked, dividerBefore: true },
        { id: 'copy', label: 'کپی', shortcut: 'Ctrl+C' },
        {
            id: 'paste',
            label: state.isContainer ? 'پیست در داخل' : 'پیست',
            shortcut: 'Ctrl+V',
            disabled: !state.hasNodeClipboard || state.isLocked,
        },
        { id: 'copy_style', label: 'کپی استایل', shortcut: 'Ctrl+Shift+C', dividerBefore: true },
        {
            id: 'paste_style',
            label: 'پیست استایل',
            shortcut: 'Ctrl+Shift+V',
            disabled: !state.hasStyleClipboard || state.isLocked,
        },
        {
            id: 'reset_style',
            label: 'بازنشانی استایل',
            disabled: state.isLocked,
        },
        {
            id: 'save_as_template',
            label: 'ذخیره به‌عنوان قالب',
            dividerBefore: true,
        },
        {
            id: 'toggle_lock',
            label: state.isLocked ? 'باز کردن قفل' : 'قفل کردن لایه',
            dividerBefore: true,
        },
        {
            id: 'toggle_hidden',
            label: state.isHidden ? 'نمایش لایه' : 'مخفی کردن لایه',
        },
        {
            id: 'delete',
            label: 'حذف لایه',
            shortcut: 'Del',
            danger: true,
            disabled: state.isLocked,
            dividerBefore: true,
        },
    ];
}
