import React, { StrictMode } from 'react';
import * as ReactDOM from 'react-dom/client';
import { createRoot } from 'react-dom/client';
import { EditorApp } from './components/EditorApp';
import { mountGlobalPluginHost } from './sdk/pluginHost';
import { useBuilderStore } from './store/useBuilderStore';
import type { BlockMetadata, BuilderDocument } from './types';

interface BootConfig {
    documentTitle: string;
    document: BuilderDocument;
    blocks: BlockMetadata[];
    draftUrl?: string;
    publishUrl?: string;
    renderUrl?: string;
    previewUrl?: string;
    lockHeartbeatUrl?: string;
    lockTakeOverUrl?: string;
    previewTokenUrl?: string;
    mediaListUrl?: string;
    mediaUploadUrl?: string;
    elementorPreviewUrl?: string;
    elementorImportUrl?: string;
    revisionsUrl?: string;
    csrfToken?: string;
}

if (typeof window !== 'undefined') {
    window.__NOVERA_REACT__ = React;
    window.__NOVERA_REACT_DOM__ = ReactDOM;
}

const sdk = mountGlobalPluginHost();

if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('novera:builder-ready', { detail: sdk }));
}
const rootEl = document.getElementById('novera-builder-root');

if (rootEl) {
    const rawConfig = rootEl.getAttribute('data-config');
    const config: BootConfig = rawConfig
        ? (JSON.parse(rawConfig) as BootConfig)
        : {
              documentTitle: 'صفحه جدید',
              document: { schema_version: 3, type: 'page', sections: [] },
              blocks: [],
          };

    useBuilderStore.getState().setDocument(config.document);

    const postJson = async (url: string | undefined, body: Record<string, unknown>): Promise<Record<string, unknown> | undefined> => {
        if (!url) return undefined;
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrfToken ?? '',
            },
            body: JSON.stringify(body),
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }
        useBuilderStore.getState().markClean();
        return (await res.json()) as Record<string, unknown>;
    };

    createRoot(rootEl).render(
        <StrictMode>
            <EditorApp
                documentTitle={config.documentTitle}
                blocks={config.blocks}
                sdk={sdk}
                previewUrl={config.previewUrl}
                renderUrl={config.renderUrl}
                lockHeartbeatUrl={config.lockHeartbeatUrl}
                lockTakeOverUrl={config.lockTakeOverUrl}
                previewTokenUrl={config.previewTokenUrl}
                mediaListUrl={config.mediaListUrl}
                mediaUploadUrl={config.mediaUploadUrl}
                elementorPreviewUrl={config.elementorPreviewUrl}
                elementorImportUrl={config.elementorImportUrl}
                revisionsUrl={config.revisionsUrl}
                csrfToken={config.csrfToken}
                onSaveDraft={(isAutosave = false) =>
                    postJson(config.draftUrl, {
                        document: useBuilderStore.getState().document,
                        is_autosave: isAutosave,
                    }).then(() => undefined)
                }
                onPublish={() =>
                    postJson(config.publishUrl, {
                        document: useBuilderStore.getState().document,
                    })
                }
            />
        </StrictMode>,
    );
}
