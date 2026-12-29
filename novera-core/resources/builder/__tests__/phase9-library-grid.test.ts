import { describe, expect, it } from 'vitest';
import {
    BLOCK_TYPE_LABELS,
    CATEGORY_LABELS,
    PRO_SHOWCASE_BLOCKS,
} from '../components/editor/constants';

const ALL_FREE_BLOCK_TYPES = [
    'section',
    'container',
    'heading',
    'rich_text',
    'image',
    'button',
    'divider',
    'spacer',
    'safe_html',
    'video',
    'icon',
    'icon_list',
    'embed',
    'aparat',
    'form',
    'image_box',
    'icon_box',
    'accordion',
    'tabs',
    'toggle',
    'alert',
    'counter',
    'progress',
    'testimonial',
    'social_icons',
    'star_rating',
    'gallery',
    'map',
    'trust_badges',
    'menu_anchor',
];

describe('Phase 9: Elementor 2-Column Icon Grid Library & Clean Free/Pro Catalog', () => {
    it('defines Persian labels for all 30 free widgets and standard categories', () => {
        for (const type of ALL_FREE_BLOCK_TYPES) {
            expect(BLOCK_TYPE_LABELS[type], `Missing Persian label for ${type}`).toBeTruthy();
        }
        expect(CATEGORY_LABELS.layout).toBeTruthy();
        expect(CATEGORY_LABELS.basic).toBeTruthy();
        expect(CATEGORY_LABELS.media).toBeTruthy();
        expect(CATEGORY_LABELS.pro).toBeTruthy();
    });

    it('removes free widgets from PRO_SHOWCASE_BLOCKS so zero duplicates exist', () => {
        const freeSet = new Set(ALL_FREE_BLOCK_TYPES);
        for (const proItem of PRO_SHOWCASE_BLOCKS) {
            const bareName = proItem.type.replace(/^pro\./, '');
            expect(freeSet.has(bareName), `Duplicate free widget listed in PRO_SHOWCASE_BLOCKS: ${proItem.type}`).toBe(false);
        }
        expect(PRO_SHOWCASE_BLOCKS.length).toBeGreaterThanOrEqual(8);
    });
});
