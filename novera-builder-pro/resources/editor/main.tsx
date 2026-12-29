import React from 'react';
import { DynamicTagPicker } from './DynamicTagPicker';
import { ConditionsBuilder } from './ConditionsBuilder';
import { ClientSafeToggle, ThemeBuilderPanel } from './ThemeBuilderPanel';

interface NoveraSdk {
    useStore: {
        getState: () => {
            document: { meta?: Record<string, unknown> };
            updateNodeMeta: (nodeId: string, field: 'bindings' | 'conditions', value: Record<string, unknown>) => void;
            updateDocumentMeta: (key: string, value: unknown) => void;
        };
    };
    registerSlot: (slot: string, reg: { id: string; source: string; component: React.ComponentType<any> }) => void;
    registerBlockMetadata: (block: Record<string, unknown>) => void;
}

declare global {
    interface Window {
        __NOVERA_BUILDER__?: NoveraSdk;
    }
}

const PRO_BLOCKS = [
    {
        type: 'pro.posts_grid',
        label: 'شبکه نوشته‌های پویا',
        category: 'pro',
        icon: 'layout-grid',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            post_type: {
                type: 'select',
                section: 'کوئری محتوا',
                default: 'post',
                options: [
                    { label: 'نوشته‌ها', value: 'post' },
                    { label: 'برگه‌ها', value: 'page' },
                    { label: 'نمونه‌کارها', value: 'portfolio' },
                ],
            },
            limit: { type: 'slider', section: 'کوئری محتوا', default: 6, min: 1, max: 24 },
            columns: { type: 'slider', section: 'چیدمان', default: 3, min: 1, max: 6 },
        },
    },
    {
        type: 'pro.loop_grid',
        label: 'شبکه حلقه (Loop Grid)',
        category: 'pro',
        icon: 'layout-grid',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            post_type: { type: 'text', section: 'کوئری', default: 'post' },
            limit: { type: 'slider', section: 'کوئری', default: 6, min: 1, max: 24 },
            columns: { type: 'slider', section: 'چیدمان', default: 3, min: 1, max: 6 },
        },
    },
    {
        type: 'pro.slider',
        label: 'اسلایدر حرفه‌ای',
        category: 'pro',
        icon: 'images',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            slides: { type: 'textarea', section: 'محتوای اسلایدها', default: 'اسلاید اول|توضیح اول\nاسلاید دوم|توضیح دوم' },
            autoplay: { type: 'slider', section: 'تنظیمات پخش', default: 5000, min: 0, max: 15000, step: 500 },
        },
    },
    {
        type: 'pro.pricing_table',
        label: 'جدول تعرفه‌ها',
        category: 'pro',
        icon: 'table',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', section: 'مشخصات پلن', default: 'پلن حرفه‌ای' },
            price: { type: 'text', section: 'مشخصات پلن', default: '۹۹۰,۰۰۰ تومان' },
            features: { type: 'textarea', section: 'ویژگی‌ها', default: 'پشتیبانی اختصاصی\nبه‌روزرسانی ابری' },
            cta_label: { type: 'text', section: 'دکمه اقدام', default: 'انتخاب پلن' },
            cta_url: { type: 'url', section: 'دکمه اقدام', default: '#' },
        },
    },
    {
        type: 'pro.price_list',
        label: 'لیست قیمت و منو',
        category: 'pro',
        icon: 'list',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            items: { type: 'textarea', section: 'آیتم‌ها', default: 'طراحی اختصاصی|۲,۵۰۰,۰۰۰ تومان\nسئو فنی|۱,۸۰۰,۰۰۰ تومان' },
        },
    },
    {
        type: 'pro.countdown',
        label: 'شمارش معکوس',
        category: 'pro',
        icon: 'clock',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            target_date: { type: 'text', section: 'زمان‌بندی', default: '2027-01-01' },
            label: { type: 'text', section: 'زمان‌بندی', default: 'تا پایان جشنواره' },
        },
    },
    {
        type: 'pro.animated_headline',
        label: 'تیتر انیمیشنی',
        category: 'pro',
        icon: 'sparkles',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            text: { type: 'text', section: 'محتوای تیتر', default: 'کسب‌وکار خود را متحول کنید' },
        },
    },
    {
        type: 'pro.call_to_action',
        label: 'باکس فراخوان اقدام',
        category: 'pro',
        icon: 'megaphone',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', section: 'محتوا', default: 'همین حالا شروع کنید' },
            label: { type: 'text', section: 'دکمه اقدام', default: 'ثبت‌نام رایگان' },
            url: { type: 'url', section: 'دکمه اقدام', default: '#' },
        },
    },
    {
        type: 'pro.table_of_contents',
        label: 'فهرست مطالب خودکار',
        category: 'pro',
        icon: 'book-open',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', section: 'تنظیمات فهرست', default: 'در این صفحه می‌خوانید' },
        },
    },
    {
        type: 'pro.popup',
        label: 'پاپ‌آپ هوشمند',
        category: 'pro',
        icon: 'layers',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', section: 'محتوای پاپ‌آپ', default: 'پیشنهاد ویژه' },
            trigger_type: {
                type: 'select',
                section: 'تریگر نمایش',
                default: 'on_scroll',
                options: [
                    { label: 'هنگام بارگذاری', value: 'on_load' },
                    { label: 'هنگام اسکرول', value: 'on_scroll' },
                    { label: 'قصد خروج (Exit Intent)', value: 'exit_intent' },
                    { label: 'کلیک روی دکمه', value: 'on_click' },
                    { label: 'عدم فعالیت', value: 'inactivity' },
                ],
            },
            trigger_value: { type: 'slider', section: 'تریگر نمایش', default: 40, min: 0, max: 100 },
            max_shows: { type: 'slider', section: 'محدودیت تکرار', default: 2, min: 0, max: 20 },
        },
    },
];

function registerProExtensions(sdk: NoveraSdk): void {
    for (const block of PRO_BLOCKS) {
        sdk.registerBlockMetadata(block);
    }

    sdk.registerSlot('inspector.tabs', {
        id: 'novera-pro-dynamic-conditions',
        source: 'novera/builder-pro',
        component: ({ node }: { node: { id: string; settings: Record<string, unknown>; bindings?: Record<string, unknown>; conditions?: Record<string, unknown> } }) => (
            <div className="space-y-3 border-t border-stone-200 pt-3">
                <DynamicTagPicker node={node} sdk={sdk} />
                <ConditionsBuilder node={node} sdk={sdk} />
            </div>
        ),
    });

    sdk.registerSlot('topbar.actions', {
        id: 'novera-pro-theme-builder',
        source: 'novera/builder-pro',
        component: () => (
            <div className="flex items-center gap-1.5">
                <ThemeBuilderPanel sdk={sdk} />
                <ClientSafeToggle sdk={sdk} />
            </div>
        ),
    });
}

if (typeof window !== 'undefined') {
    if (window.__NOVERA_BUILDER__) {
        registerProExtensions(window.__NOVERA_BUILDER__);
    } else {
        window.addEventListener(
            'novera:builder-ready',
            () => {
                if (window.__NOVERA_BUILDER__) {
                    registerProExtensions(window.__NOVERA_BUILDER__);
                }
            },
            { once: true },
        );
    }
}
