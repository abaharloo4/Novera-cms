import React from 'react';

interface ProSdk {
    useStore: {
        getState: () => {
            updateNodeMeta: (nodeId: string, field: 'bindings' | 'conditions', value: Record<string, unknown>) => void;
        };
    };
}

interface DynamicTagPickerProps {
    node: {
        id: string;
        settings: Record<string, unknown>;
        bindings?: Record<string, unknown>;
    };
    sdk: ProSdk;
}

const DYNAMIC_SOURCES = [
    { value: '', label: 'بدون اتصال (مقدار ثابت)' },
    { value: 'post.title', label: 'عنوان نوشته جاری' },
    { value: 'post.excerpt', label: 'خلاصه نوشته' },
    { value: 'post.author', label: 'نام نویسنده' },
    { value: 'site.name', label: 'نام سایت' },
    { value: 'user.name', label: 'نام کاربر واردشده' },
];

export function DynamicTagPicker({ node, sdk }: DynamicTagPickerProps) {
    const bindings = node.bindings ?? {};
    const bindableKeys = Object.keys(node.settings ?? {});
    const targetKey = bindableKeys[0] ?? 'text';
    const currentSource = typeof bindings[targetKey] === 'string' ? bindings[targetKey] : '';

    return (
        <div className="rounded-lg border border-teal-200 bg-teal-50/50 p-2.5 text-xs space-y-2">
            <div className="font-semibold text-teal-800">برچسب پویا (Pro)</div>
            <label className="block">
                <span className="mb-1 block text-stone-600">اتصال فیلد «{targetKey}» به داده:</span>
                <select
                    value={currentSource}
                    onChange={(e) => {
                        const next = { ...bindings };
                        if (e.target.value) {
                            next[targetKey] = e.target.value;
                        } else {
                            delete next[targetKey];
                        }
                        sdk.useStore.getState().updateNodeMeta(node.id, 'bindings', next);
                    }}
                    className="w-full rounded border border-stone-300 bg-white px-2 py-1 text-xs"
                >
                    {DYNAMIC_SOURCES.map((src) => (
                        <option key={src.value} value={src.value}>
                            {src.label}
                        </option>
                    ))}
                </select>
            </label>
        </div>
    );
}
