import type { ComponentType } from 'react';
import type { useBuilderStore } from './store/useBuilderStore';

export type ViewportMode = 'desktop' | 'tablet' | 'mobile';
export type DirectionMode = 'rtl' | 'ltr';
export type EditorMode = 'simple' | 'advanced';
export type StyleStateMode = 'normal' | 'hover';

export interface BuilderNode {
    id: string;
    type: string;
    schema_version?: number;
    settings: Record<string, unknown>;
    style: Record<string, unknown>;
    bindings?: Record<string, unknown>;
    conditions?: Record<string, unknown>;
    children: BuilderNode[];
}

export interface BuilderDocument {
    schema_version: 1;
    type: string;
    meta?: Record<string, unknown>;
    sections: BuilderNode[];
}

export interface BlockMetadata {
    type: string;
    label: string;
    category: string;
    icon: string;
    schema_version: number;
    is_dynamic: boolean;
    settings_schema: Record<string, { type: string; default?: unknown }>;
}

export type BridgeMessage =
    | { kind: 'NOVERA_SYNC_DOC'; payload: { document: BuilderDocument; selectedId: string | null; direction: DirectionMode } }
    | { kind: 'NOVERA_SELECT_NODE'; payload: { nodeId: string | null } }
    | { kind: 'NOVERA_INLINE_EDIT'; payload: { nodeId: string; field: string; value: string } };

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
