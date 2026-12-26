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
    mediaListUrl?: string;
    mediaUploadUrl?: string;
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
              document: { schema_version: 1, type: 'page', sections: [] },
              blocks: [],
          };

    useBuilderStore.getState().setDocument(config.document);

    const postJson = async (url: string | undefined, body: Record<string, unknown>) => {
        if (!url) return;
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
    };

    createRoot(rootEl).render(
        <StrictMode>
            <EditorApp
                documentTitle={config.documentTitle}
                blocks={config.blocks}
                sdk={sdk}
                previewUrl={config.previewUrl}
                renderUrl={config.renderUrl}
                mediaListUrl={config.mediaListUrl}
                mediaUploadUrl={config.mediaUploadUrl}
                csrfToken={config.csrfToken}
                onSaveDraft={() =>
                    postJson(config.draftUrl, {
                        document: useBuilderStore.getState().document,
                        is_autosave: false,
                    })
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
