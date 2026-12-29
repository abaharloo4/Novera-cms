import type { ComponentType } from 'react';
import type { useBuilderStore } from './store/useBuilderStore';

export type ViewportMode = 'desktop' | 'tablet' | 'mobile';
export type DirectionMode = 'rtl' | 'ltr';
export type EditorMode = 'simple' | 'advanced';
export type StyleStateMode = 'normal' | 'hover' | 'active' | 'focus';
export type InspectorTabMode = 'content' | 'style' | 'advanced';

export interface NodeVisibility {
    desktop: boolean;
    tablet: boolean;
    mobile: boolean;
}

export interface SizeValue {
    size: number | string;
    unit: 'px' | '%' | 'em' | 'rem' | 'vw' | 'vh' | 'custom';
}

export interface BoxValue {
    block_start?: number | string;
    inline_end?: number | string;
    block_end?: number | string;
    inline_start?: number | string;
    unit?: string;
    linked?: boolean;
}

export interface GlobalRefValue {
    $global: string;
}

export interface ResponsiveValue<T = unknown> {
    desktop?: T;
    tablet?: T;
    mobile?: T;
}

export interface BuilderNode {
    id: string;
    type: string;
    schema_version?: number;
    label?: string;
    locked?: boolean;
    hidden?: boolean;
    settings: Record<string, unknown>;
    style: Record<string, unknown>;
    classes?: string[];
    visibility?: NodeVisibility;
    motion?: Record<string, unknown>;
    meta?: Record<string, unknown>;
    bindings?: Record<string, unknown>;
    conditions?: Record<string, unknown>;
    children: BuilderNode[];
}

export interface BuilderDocument {
    schema_version: 1 | 2 | 3;
    type: string;
    meta?: Record<string, unknown>;
    sections: BuilderNode[];
}

export interface FieldOption {
    label: string;
    value: string;
}

export interface SettingFieldSchema {
    type: string;
    label?: string;
    default?: unknown;
    tab?: InspectorTabMode;
    section?: string;
    placeholder?: string;
    options?: Array<FieldOption | string>;
    condition?: Record<string, unknown>;
    fields?: Record<string, SettingFieldSchema>;
    min?: number;
    max?: number;
    step?: number;
    units?: string[];
    responsive?: boolean;
    states?: StyleStateMode[];
    dynamic?: boolean;
    selectors?: Record<string, string>;
}

export interface BlockMetadata {
    type: string;
    label: string;
    category: string;
    icon: string;
    keywords?: string[];
    tier?: 'free' | 'pro';
    schema_version: number;
    version?: number;
    is_dynamic: boolean;
    parts?: Record<string, string>;
    supports?: string[];
    assets?: { css?: string[]; js?: string[] };
    elementor_type?: string | null;
    controls?: Record<string, SettingFieldSchema>;
    settings_schema: Record<string, SettingFieldSchema>;
}

export type BridgeMessage =
    | { kind: 'NOVERA_SYNC_DOC'; payload: { document: BuilderDocument; selectedId: string | null; direction: DirectionMode } }
    | { kind: 'NOVERA_SELECT_NODE'; payload: { nodeId: string | null } }
    | { kind: 'NOVERA_CANVAS_CLICK'; payload: Record<string, never> }
    | { kind: 'NOVERA_INLINE_EDIT'; payload: { nodeId: string; field: string; value: string } }
    | { kind: 'NOVERA_CONTEXT_MENU'; payload: { nodeId: string; clientX: number; clientY: number } };

export type PluginSlotName =
    | 'topbar.actions'
    | 'inspector.tabs'
    | 'inspector.field.addon'
    | 'sidebar.panels';

export interface SlotRegistration {
    id: string;
    source: string;
    component: ComponentType<Record<string, unknown>>;
}

export interface NoveraBuilderSDK {
    version: string;
    useStore: typeof useBuilderStore;
    registerSlot: (slot: PluginSlotName, reg: SlotRegistration) => void;
    getSlots: (slot: PluginSlotName) => SlotRegistration[];
    registerBlockRenderer: (type: string, component: ComponentType<{ node: BuilderNode }>) => void;
    getBlockRenderer: (type: string) => ComponentType<{ node: BuilderNode }> | undefined;
    registerBlockMetadata: (block: BlockMetadata) => void;
    getExtraBlocks: () => BlockMetadata[];
    subscribe: (listener: () => void) => () => void;
}
