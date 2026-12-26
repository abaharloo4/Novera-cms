import type { ComponentType } from 'react';
import { useBuilderStore } from '../store/useBuilderStore';
import type { BlockMetadata, BuilderNode, NoveraBuilderSDK, PluginSlotName, SlotRegistration } from '../types';

declare global {
    interface Window {
        __NOVERA_BUILDER__?: NoveraBuilderSDK;
        __NOVERA_REACT__?: unknown;
        __NOVERA_REACT_DOM__?: unknown;
    }
}

export function createPluginHost(): NoveraBuilderSDK {
    const slots = new Map<PluginSlotName, SlotRegistration[]>();
    const blockRenderers = new Map<string, ComponentType<{ node: BuilderNode }>>();
    const extraBlocks = new Map<string, BlockMetadata>();
    const listeners = new Set<() => void>();

    const notify = (): void => {
        for (const listener of listeners) {
            listener();
        }
    };

    return {
        version: '0.2.0',
        useStore: useBuilderStore,
        registerSlot(slot, reg) {
            const list = slots.get(slot) ?? [];
            const filtered = list.filter((item) => item.id !== reg.id);
            filtered.push(reg);
            slots.set(slot, filtered);
            notify();
        },
        getSlots(slot) {
            return slots.get(slot) ?? [];
        },
        registerBlockRenderer(type, component) {
            blockRenderers.set(type, component);
            notify();
        },
        getBlockRenderer(type) {
            return blockRenderers.get(type);
        },
        registerBlockMetadata(block) {
            extraBlocks.set(block.type, block);
            notify();
        },
        getExtraBlocks() {
            return Array.from(extraBlocks.values());
        },
        subscribe(listener) {
            listeners.add(listener);
            return () => {
                listeners.delete(listener);
            };
        },
    };
}

export function mountGlobalPluginHost(): NoveraBuilderSDK {
    const host = createPluginHost();
    if (typeof window !== 'undefined') {
        window.__NOVERA_BUILDER__ = host;
    }
    return host;
}
