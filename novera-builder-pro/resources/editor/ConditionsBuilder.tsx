import React from 'react';

interface ProSdk {
    useStore: {
        getState: () => {
            updateNodeMeta: (nodeId: string, field: 'bindings' | 'conditions', value: Record<string, unknown>) => void;
        };
    };
}

interface ConditionsBuilderProps {
    node: {
        id: string;
        conditions?: Record<string, unknown>;
    };
    sdk: ProSdk;
}

export function ConditionsBuilder({ node, sdk }: ConditionsBuilderProps) {
    const conditions = node.conditions ?? {};
    const device = typeof conditions.device === 'string' ? conditions.device : 'all';
    const auth = typeof conditions.auth === 'string' ? conditions.auth : 'all';

    const update = (key: string, value: string) => {
        const next = { ...conditions };
        if (value === 'all') {
            delete next[key];
        } else {
            next[key] = value;
        }
        sdk.useStore.getState().updateNodeMeta(node.id, 'conditions', next);
    };

    return (
        <div className="rounded-lg border border-stone-200 bg-stone-50 p-2.5 text-xs space-y-2">
            <div className="font-semibold text-stone-700">شروط نمایش (Pro)</div>
            <div className="grid grid-cols-2 gap-2">
                <label className="block">
                    <span className="mb-1 block text-stone-500">دستگاه</span>
                    <select
                        value={device}
                        onChange={(e) => update('device', e.target.value)}
                        className="w-full rounded border border-stone-300 bg-white px-1.5 py-1"
                    >
                        <option value="all">همه</option>
                        <option value="desktop">فقط دسکتاپ</option>
                        <option value="mobile">فقط موبایل</option>
                    </select>
                </label>
                <label className="block">
                    <span className="mb-1 block text-stone-500">وضعیت کاربر</span>
                    <select
                        value={auth}
                        onChange={(e) => update('auth', e.target.value)}
                        className="w-full rounded border border-stone-300 bg-white px-1.5 py-1"
                    >
                        <option value="all">همه</option>
                        <option value="logged_in">واردشده</option>
                        <option value="guest">مهمان</option>
                    </select>
                </label>
            </div>
        </div>
    );
}
