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

function cloneNodeWithNewIds(node: BuilderNode): BuilderNode {
    const newId = `n_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 7)}`;
    return {
        ...structuredClone(node),
        id: newId,
        children: (node.children ?? []).map(cloneNodeWithNewIds),
    };
}

interface BuilderState {
    document: BuilderDocument;
    selectedNodeId: string | null;
    selectedNodeIds: string[];
    clipboardNode: BuilderNode | null;
    clipboardStyle: Record<string, unknown> | null;
    viewport: ViewportMode;
    styleState: StyleStateMode;
    direction: DirectionMode;
    editorMode: EditorMode;
    isDirty: boolean;
    undoStack: BuilderCommand[];
    redoStack: BuilderCommand[];
    setDocument: (doc: BuilderDocument) => void;
    selectNode: (id: string | null) => void;
    toggleSelectNode: (id: string, additive: boolean) => void;
    setViewport: (viewport: ViewportMode) => void;
    setStyleState: (state: StyleStateMode) => void;
    setDirection: (direction: DirectionMode) => void;
    setEditorMode: (mode: EditorMode) => void;
    runCommand: (command: BuilderCommand) => void;
    addChildNode: (parentId: string | null, node: BuilderNode) => void;
    insertNodeAt: (parentId: string | null, index: number, node: BuilderNode) => void;
    duplicateNode: (nodeId: string) => void;
    copyNode: (nodeId: string) => void;
    pasteNode: (targetParentId: string | null) => void;
    copyStyle: (nodeId: string) => void;
    pasteStyle: (nodeId: string) => void;
    resetNodeStyle: (nodeId: string) => void;
    renameNode: (nodeId: string, label: string) => void;
    toggleNodeLock: (nodeId: string) => void;
    toggleNodeVisibility: (nodeId: string) => void;
    updateNodeBreakpointVisibility: (nodeId: string, viewport: ViewportMode, visible: boolean) => void;
    updateNodeCustomMeta: (nodeId: string, key: string, value: unknown) => void;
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
    schema_version: 2,
    type: 'page',
    sections: [],
};

export const useBuilderStore = create<BuilderState>((set, get) => ({
    document: initialDocument,
    selectedNodeId: null,
    selectedNodeIds: [],
    clipboardNode: null,
    clipboardStyle: null,
    viewport: 'desktop',
    styleState: 'normal',
    direction: 'rtl',
    editorMode: 'simple',
    isDirty: false,
    undoStack: [],
    redoStack: [],

    setDocument: (doc) => set({ document: cloneDoc(doc), undoStack: [], redoStack: [], isDirty: false, selectedNodeId: null, selectedNodeIds: [] }),
    selectNode: (id) => set({ selectedNodeId: id, selectedNodeIds: id ? [id] : [] }),
    toggleSelectNode: (id, additive) => {
        if (!additive) {
            set({ selectedNodeId: id, selectedNodeIds: [id] });
            return;
        }
        const current = get().selectedNodeIds;
        const exists = current.includes(id);
        const next = exists ? current.filter((item) => item !== id) : [...current, id];
        set({ selectedNodeIds: next, selectedNodeId: next[next.length - 1] ?? null });
    },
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
        set({ selectedNodeId: node.id, selectedNodeIds: [node.id] });
    },

    insertNodeAt: (parentId, index, node) => {
        const snapshotNode = structuredClone(node);
        get().runCommand({
            label: `Insert ${node.type}`,
            execute: (doc) => {
                if (parentId === null) {
                    const next = [...doc.sections];
                    next.splice(Math.max(0, Math.min(index, next.length)), 0, structuredClone(snapshotNode));
                    return { ...doc, sections: next };
                }
                return {
                    ...doc,
                    sections: mapNodes(doc.sections, (n) => {
                        if (n.id !== parentId) return n;
                        const next = [...(n.children ?? [])];
                        next.splice(Math.max(0, Math.min(index, next.length)), 0, structuredClone(snapshotNode));
                        return { ...n, children: next };
                    }),
                };
            },
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === snapshotNode.id ? null : n)),
            }),
        });
        set({ selectedNodeId: node.id, selectedNodeIds: [node.id] });
    },

    duplicateNode: (nodeId) => {
        const original = findNodeById(get().document.sections, nodeId);
        if (!original) return;
        const copy = cloneNodeWithNewIds(original);
        const before = cloneDoc(get().document);

        const insertAfter = (list: BuilderNode[]): BuilderNode[] => {
            const idx = list.findIndex((n) => n.id === nodeId);
            if (idx !== -1) {
                const next = [...list];
                next.splice(idx + 1, 0, structuredClone(copy));
                return next;
            }
            return list.map((n) => ({ ...n, children: insertAfter(n.children ?? []) }));
        };

        get().runCommand({
            label: `Duplicate ${nodeId}`,
            execute: (doc) => ({ ...doc, sections: insertAfter(doc.sections ?? []) }),
            undo: () => cloneDoc(before),
        });
        set({ selectedNodeId: copy.id, selectedNodeIds: [copy.id] });
    },

    copyNode: (nodeId) => {
        const node = findNodeById(get().document.sections, nodeId);
        if (!node) return;
        set({ clipboardNode: structuredClone(node) });
    },

    pasteNode: (targetParentId) => {
        const clip = get().clipboardNode;
        if (!clip) return;
        get().addChildNode(targetParentId, cloneNodeWithNewIds(clip));
    },

    copyStyle: (nodeId) => {
        const node = findNodeById(get().document.sections, nodeId);
        if (!node) return;
        set({ clipboardStyle: structuredClone(node.style ?? {}) });
    },

    pasteStyle: (nodeId) => {
        const styleClip = get().clipboardStyle;
        const existing = findNodeById(get().document.sections, nodeId);
        if (!styleClip || !existing) return;
        const prevStyle = structuredClone(existing.style ?? {});
        const nextStyle = structuredClone(styleClip);

        get().runCommand({
            label: `Paste style ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, style: structuredClone(nextStyle) } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, style: structuredClone(prevStyle) } : n)),
            }),
        });
    },

    resetNodeStyle: (nodeId) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing || existing.locked) return;
        const prevStyle = structuredClone(existing.style ?? {});

        get().runCommand({
            label: `Reset style ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, style: {} } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, style: structuredClone(prevStyle) } : n)),
            }),
        });
    },

    renameNode: (nodeId, label) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prevLabel = existing.label ?? '';
        get().runCommand({
            label: `Rename ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, label } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, label: prevLabel } : n)),
            }),
        });
    },

    toggleNodeLock: (nodeId) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prev = Boolean(existing.locked);
        get().runCommand({
            label: `Lock ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, locked: !prev } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, locked: prev } : n)),
            }),
        });
    },

    toggleNodeVisibility: (nodeId) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prev = Boolean(existing.hidden);
        get().runCommand({
            label: `Hide ${nodeId}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, hidden: !prev } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, hidden: prev } : n)),
            }),
        });
    },

    updateNodeBreakpointVisibility: (nodeId, viewport, visible) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prevVis = structuredClone(existing.visibility ?? { desktop: true, tablet: true, mobile: true });
        const nextVis = { ...prevVis, [viewport]: visible };
        get().runCommand({
            label: `Visibility ${viewport}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, visibility: { ...nextVis } } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, visibility: { ...prevVis } } : n)),
            }),
        });
    },

    updateNodeCustomMeta: (nodeId, key, value) => {
        const existing = findNodeById(get().document.sections, nodeId);
        if (!existing) return;
        const prevMeta = structuredClone(existing.meta ?? {});
        const nextMeta = { ...prevMeta, [key]: structuredClone(value) };
        get().runCommand({
            label: `Node meta ${key}`,
            execute: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, meta: structuredClone(nextMeta) } : n)),
            }),
            undo: (doc) => ({
                ...doc,
                sections: mapNodes(doc.sections, (n) => (n.id === nodeId ? { ...n, meta: structuredClone(prevMeta) } : n)),
            }),
        });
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
                    if (state !== 'normal') {
                        const stateMap = (typeof nextStyle[state] === 'object' && nextStyle[state] !== null
                            ? nextStyle[state]
                            : {}) as Record<string, unknown>;
                        if (nextValue === '' || nextValue === null || nextValue === undefined) {
                            delete stateMap[key];
                        } else {
                            stateMap[key] = structuredClone(nextValue);
                        }
                        if (Object.keys(stateMap).length === 0) {
                            delete nextStyle[state];
                        } else {
                            nextStyle[state] = stateMap;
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
