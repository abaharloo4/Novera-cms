import { create } from 'zustand';
import type { BuilderDocument, BuilderNode, DirectionMode, EditorMode, StyleStateMode, ViewportMode } from '../types';

export interface BuilderCommand {
    label: string;
    execute: (doc: BuilderDocument) => BuilderDocument;
    undo: (doc: BuilderDocument) => BuilderDocument;
}

const MAX_HISTORY = 120;

function cloneDoc(doc: BuilderDocument): BuilderDocument {
    return structuredClone(doc);
}

function mapNodes(nodes: BuilderNode[] | undefined, fn: (node: BuilderNode) => BuilderNode | null): BuilderNode[] {
    if (!Array.isArray(nodes)) {
        return [];
    }
    const result: BuilderNode[] = [];
    for (const node of nodes) {
        const mapped = fn({
            ...node,
            settings: node.settings ?? {},
            style: node.style ?? {},
            children: mapNodes(node.children, fn),
        });
        if (mapped !== null) {
            result.push(mapped);
        }
    }
    return result;
}

export function findNodeById(nodes: BuilderNode[] | undefined, id: string): BuilderNode | null {
    if (!Array.isArray(nodes)) {
        return null;
    }
    for (const node of nodes) {
        if (node.id === id) return node;
        const found = findNodeById(node.children, id);
        if (found) return found;
    }
    return null;
}

interface BuilderState {
    document: BuilderDocument;
    selectedNodeId: string | null;
    viewport: ViewportMode;
    styleState: StyleStateMode;
    direction: DirectionMode;
    editorMode: EditorMode;
    isDirty: boolean;
    undoStack: BuilderCommand[];
    redoStack: BuilderCommand[];
    setDocument: (doc: BuilderDocument) => void;
    selectNode: (id: string | null) => void;
    setViewport: (viewport: ViewportMode) => void;
    setStyleState: (state: StyleStateMode) => void;
    setDirection: (direction: DirectionMode) => void;
    setEditorMode: (mode: EditorMode) => void;
    runCommand: (command: BuilderCommand) => void;
    addChildNode: (parentId: string | null, node: BuilderNode) => void;
    updateNodeSetting: (nodeId: string, key: string, value: unknown) => void;
    updateNodeStyle: (nodeId: string, key: string, value: unknown) => void;
    updateNodeResponsiveStyle: (nodeId: string, key: string, value: unknown, viewport?: ViewportMode, state?: StyleStateMode) => void;
    updateNodeMeta: (nodeId: string, field: 'bindings' | 'conditions', value: Record<string, unknown>) => void;
    updateDocumentMeta: (key: string, value: unknown) => void;
    moveNode: (nodeId: string, direction: 'up' | 'down') => void;
    reorderNodes: (dragId: string, targetId: string) => void;
    removeNode: (nodeId: string) => void;
    undo: () => void;
    redo: () => void;
    markClean: () => void;
}

const initialDocument: BuilderDocument = {
    schema_version: 1,
    type: 'page',
    sections: [],
};

export const useBuilderStore = create<BuilderState>((set, get) => ({
    document: initialDocument,
    selectedNodeId: null,
    viewport: 'desktop',
    styleState: 'normal',
    direction: 'rtl',
    editorMode: 'simple',
    isDirty: false,
    undoStack: [],
    redoStack: [],

    setDocument: (doc) => set({ document: cloneDoc(doc), undoStack: [], redoStack: [], isDirty: false }),
    selectNode: (id) => set({ selectedNodeId: id }),
    setViewport: (viewport) => set({ viewport }),
    setStyleState: (styleState) => set({ styleState }),
    setDirection: (direction) => set({ direction }),
    setEditorMode: (editorMode) => set({ editorMode }),
    markClean: () => set({ isDirty: false }),

    runCommand: (command) => {
        const current = get().document;
        const nextDoc = command.execute(cloneDoc(current));
        const nextUndo = [...get().undoStack, command].slice(-MAX_HISTORY);
        set({
            document: nextDoc,
            undoStack: nextUndo,
            redoStack: [],
            isDirty: true,
        });
    },

    addChildNode: (parentId, node) => {
        const snapshotNode = structuredClone(node);
        get().runCommand({
            label: `Add ${node.type}`,
            execute: (doc) => {
                if (parentId === null) {
                    return { ...doc, sections: [...doc.sections, structuredClone(snapshotNode)] };
                }
                return {
                    ...doc,
                    sections: mapNodes(doc.sections, (n) =>
                        n.id === parentId
                            ? { ...n, children: [...n.children, structuredClone(snapshotNode)] }
                            : n,
                    ),
                };
            },
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === snapshotNode.id ? null : n)),
            }),
        });
        set({ selectedNodeId: node.id });
    },

    updateNodeSetting: (nodeId, key, value) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const hadKey = Object.prototype.hasOwnProperty.call(existing.settings, key);
        const prevValue = structuredClone(existing.settings[key]);
        const nextValue = structuredClone(value);

        get().runCommand({
            label: `Update ${key}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) =>
                    n.id === nodeId ? { ...n, settings: { ...n.settings, [key]: structuredClone(nextValue) } } : n,
                ),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => {
                    if (n.id !== nodeId) return n;
                    const restored = { ...n.settings };
                    if (hadKey) {
                        restored[key] = structuredClone(prevValue);
                    } else {
                        delete restored[key];
                    }
                    return { ...n, settings: restored };
                }),
            }),
        });
    },

    removeNode: (nodeId) => {
        const before = cloneDoc(get().document);
        get().runCommand({
            label: `Remove ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? null : n)),
            }),
            undo: () => cloneDoc(before),
        });
        if (get().selectedNodeId === nodeId) {
            set({ selectedNodeId: null });
        }
    },

    updateNodeStyle: (nodeId, key, value) => {
        get().updateNodeResponsiveStyle(nodeId, key, value, 'desktop', 'normal');
    },

    updateNodeResponsiveStyle: (nodeId, key, value, viewport = 'desktop', state = 'normal') => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prevStyle = structuredClone(existing.style ?? {});
        const nextValue = structuredClone(value);

        get().runCommand({
            label: `Style ${key}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => {
                    if (n.id !== nodeId) return n;
                    const nextStyle = structuredClone(n.style ?? {});
                    if (state === 'hover') {
                        const hoverMap = (typeof nextStyle.hover === 'object' && nextStyle.hover !== null
                            ? nextStyle.hover
                            : {}) as Record<string, unknown>;
                        if (nextValue === '' || nextValue === null || nextValue === undefined) {
                            delete hoverMap[key];
                        } else {
                            hoverMap[key] = structuredClone(nextValue);
                        }
                        if (Object.keys(hoverMap).length === 0) {
                            delete nextStyle.hover;
                        } else {
                            nextStyle.hover = hoverMap;
                        }
                        return { ...n, style: nextStyle };
                    }

                    if (viewport === 'desktop' && (typeof nextStyle[key] !== 'object' || nextStyle[key] === null)) {
                        if (nextValue === '' || nextValue === null || nextValue === undefined) {
                            delete nextStyle[key];
                        } else {
                            nextStyle[key] = structuredClone(nextValue);
                        }
                        return { ...n, style: nextStyle };
                    }

                    const currentObj: Record<string, unknown> =
                        typeof nextStyle[key] === 'object' && nextStyle[key] !== null
                            ? { ...(nextStyle[key] as Record<string, unknown>) }
                            : nextStyle[key] !== undefined
                              ? { desktop: nextStyle[key] }
                              : {};

                    if (nextValue === '' || nextValue === null || nextValue === undefined) {
                        delete currentObj[viewport];
                    } else {
                        currentObj[viewport] = structuredClone(nextValue);
                    }

                    if (Object.keys(currentObj).length === 0) {
                        delete nextStyle[key];
                    } else {
                        nextStyle[key] = currentObj;
                    }
                    return { ...n, style: nextStyle };
                }),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) =>
                    n.id === nodeId ? { ...n, style: structuredClone(prevStyle) } : n,
                ),
            }),
        });
    },

    updateNodeMeta: (nodeId, field, value) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prevVal = structuredClone(existing[field] ?? {});
        const nextVal = structuredClone(value);

        get().runCommand({
            label: `Update ${field}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, [field]: structuredClone(nextVal) } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, [field]: structuredClone(prevVal) } : n)),
            }),
        });
    },

    updateDocumentMeta: (key, value) => {
        const prevMeta = structuredClone(get().document.meta ?? {});
        const nextVal = structuredClone(value);
        get().runCommand({
            label: `Meta ${key}`,
            execute: (doc) => ({
                ...doc,
                meta: { ...(doc.meta ?? {}), [key]: structuredClone(nextVal) },
            }),
            undo: (doc) => ({
                ...doc,
                meta: structuredClone(prevMeta),
            }),
        });
    },

    reorderNodes: (dragId, targetId) => {
        if (dragId === targetId) return;
        const before = cloneDoc(get().document);
        let dragged: BuilderNode | null = null;

        const withoutDragged = mapNodes(before.sections ?? [], (n) => {
            if (n.id === dragId) {
                dragged = structuredClone(n);
                return null;
            }
            return n;
        });

        if (!dragged) return;
        const insertBefore = (list: BuilderNode[]): BuilderNode[] => {
            const idx = list.findIndex((n) => n.id === targetId);
            if (idx !== -1 && dragged) {
                const copy = [...list];
                copy.splice(idx, 0, dragged);
                return copy;
            }
            return list.map((n) => ({ ...n, children: insertBefore(n.children ?? []) }));
        };

        get().runCommand({
            label: `Reorder ${dragId}`,
            execute: () => ({ ...cloneDoc(before), sections: insertBefore(withoutDragged) }),
            undo: () => cloneDoc(before),
        });
    },

    moveNode: (nodeId, direction) => {
        const before = cloneDoc(get().document);
        const reorder = (list: BuilderNode[]): BuilderNode[] => {
            const idx = list.findIndex((n) => n.id === nodeId);
            if (idx !== -1) {
                const target = direction === 'up' ? idx - 1 : idx + 1;
                if (target < 0 || target >= list.length) return list;
                const copy = [...list];
                const [item] = copy.splice(idx, 1);
                copy.splice(target, 0, item);
                return copy;
            }
            return list.map((n) => ({ ...n, children: reorder(n.children ?? []) }));
        };

        get().runCommand({
            label: `Move ${nodeId} ${direction}`,
            execute: (doc) => ({ ...doc, sections: reorder(doc.sections ?? []) }),
            undo: () => cloneDoc(before),
        });
    },

    undo: () => {
        const stack = get().undoStack;
        if (stack.length === 0) return;
        const command = stack[stack.length - 1];
        const prevDoc = command.undo(cloneDoc(get().document));
        set({
            document: prevDoc,
            undoStack: stack.slice(0, -1),
            redoStack: [...get().redoStack, command],
            isDirty: true,
        });
    },

    redo: () => {
        const stack = get().redoStack;
        if (stack.length === 0) return;
        const command = stack[stack.length - 1];
        const nextDoc = command.execute(cloneDoc(get().document));
        set({
            document: nextDoc,
            undoStack: [...get().undoStack, command],
            redoStack: stack.slice(0, -1),
            isDirty: true,
        });
    },
}));
