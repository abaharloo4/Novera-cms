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
        label: 'شبکه نوشته‌های پویا (Pro)',
        category: 'pro',
        icon: 'layout-grid',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            post_type: { type: 'text', default: 'post' },
            limit: { type: 'number', default: 6 },
            columns: { type: 'number', default: 3 },
        },
    },
    {
        type: 'pro.slider',
        label: 'اسلایدر حرفه‌ای (Pro)',
        category: 'pro',
        icon: 'images',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            slides: { type: 'textarea', default: "اسلاید اول|توضیح اول\nاسلاید دوم|توضیح دوم" },
            autoplay: { type: 'number', default: 5000 },
        },
    },
    {
        type: 'pro.pricing_table',
        label: 'جدول تعرفه‌ها (Pro)',
        category: 'pro',
        icon: 'table',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', default: 'پلن حرفه‌ای' },
            price: { type: 'text', default: '۹۹۰,۰۰۰ تومان' },
            features: { type: 'textarea', default: "پشتیبانی اختصاصی\nبه‌روزرسانی ابری" },
        },
    },
    {
        type: 'pro.testimonial',
        label: 'نظرات مشتریان (Pro)',
        category: 'pro',
        icon: 'quote',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            quote: { type: 'textarea', default: 'تجربه‌ای عالی با نوورا داشتیم.' },
            author: { type: 'text', default: 'امیرحسین رضایی' },
        },
    },
    {
        type: 'pro.form',
        label: 'فرم‌ساز پیشرفته (Pro)',
        category: 'pro',
        icon: 'file-text',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', default: 'تماس با ما' },
            submit_label: { type: 'text', default: 'ارسال پیام' },
        },
    },
    {
        type: 'pro.countdown',
        label: 'شمارش معکوس (Pro)',
        category: 'pro',
        icon: 'clock',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            target_date: { type: 'text', default: '2027-01-01' },
            label: { type: 'text', default: 'تا پایان جشنواره' },
        },
    },
    {
        type: 'pro.gallery',
        label: 'گالری تصاویر پیشرفته (Pro)',
        category: 'pro',
        icon: 'images',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            images: { type: 'textarea', default: '' },
            columns: { type: 'number', default: 3 },
        },
    },
    {
        type: 'pro.accordion',
        label: 'آکاردئون سوالات متداول (Pro)',
        category: 'pro',
        icon: 'chevrons-down',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            items: { type: 'textarea', default: "سوال اول|پاسخ سوال اول\nسوال دوم|پاسخ سوال دوم" },
        },
    },
    {
        type: 'pro.tabs',
        label: 'تب‌های محتوا (Pro)',
        category: 'pro',
        icon: 'folder-kanban',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            items: { type: 'textarea', default: "تب اول|محتوای تب اول\nتب دوم|محتوای تب دوم" },
        },
    },
    {
        type: 'pro.map',
        label: 'نقشه تعاملی (Pro)',
        category: 'pro',
        icon: 'map-pin',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            address: { type: 'text', default: 'تهران، خیابان ولیعصر' },
            lat: { type: 'text', default: '35.6892' },
            lng: { type: 'text', default: '51.3890' },
        },
    },
    {
        type: 'pro.trust_badges',
        label: 'نمادهای اعتماد ایرانی (Pro)',
        category: 'pro',
        icon: 'shield-check',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            enamad_url: { type: 'url', default: '' },
            samandehi_url: { type: 'url', default: '' },
        },
    },
    {
        type: 'pro.animated_headline',
        label: 'تیتر انیمیشنی (Pro)',
        category: 'pro',
        icon: 'sparkles',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            text: { type: 'text', default: 'کسب‌وکار خود را متحول کنید' },
        },
    },
    {
        type: 'pro.call_to_action',
        label: 'باکس فراخوان اقدام CTA (Pro)',
        category: 'pro',
        icon: 'megaphone',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', default: 'همین حالا شروع کنید' },
            label: { type: 'text', default: 'ثبت‌نام رایگان' },
            url: { type: 'url', default: '#' },
        },
    },
    {
        type: 'pro.price_list',
        label: 'لیست قیمت و منو (Pro)',
        category: 'pro',
        icon: 'list',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            items: { type: 'textarea', default: "طراحی اختصاصی|۲,۵۰۰,۰۰۰ تومان\nسئو فنی|۱,۸۰۰,۰۰۰ تومان" },
        },
    },
    {
        type: 'pro.table_of_contents',
        label: 'فهرست مطالب خودکار (Pro)',
        category: 'pro',
        icon: 'book-open',
        schema_version: 1,
        is_dynamic: true,
        settings_schema: {
            title: { type: 'text', default: 'در این صفحه می‌خوانید' },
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
