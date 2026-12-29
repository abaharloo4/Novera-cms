export const DEFAULT_PALETTE_SWATCHES: Array<{ label: string; value: string }> = [
    { label: 'Void', value: '#111521' },
    { label: 'Graphite', value: '#252C3A' },
    { label: 'Quantum Violet', value: '#6658E8' },
    { label: 'Violet Deep', value: '#4E3FD6' },
    { label: 'Ion', value: '#C7F36B' },
    { label: 'Polar', value: '#78C9D4' },
    { label: 'Titanium', value: '#8792A5' },
    { label: 'Silica', value: '#D5DCE6' },
    { label: 'Whitespace', value: '#F4F6FA' },
    { label: 'White', value: '#FFFFFF' },
    { label: 'Emerald', value: '#059669' },
    { label: 'Amber', value: '#D97706' },
    { label: 'Rose', value: '#E11D48' },
    { label: 'Slate', value: '#475569' },
];

export function isValidHexColor(raw: string): boolean {
    return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(raw.trim());
}

function expandHex(hex: string): string {
    const clean = hex.trim().replace('#', '');
    if (clean.length === 3) {
        return clean
            .split('')
            .map((ch) => ch + ch)
            .join('');
    }
    return clean;
}

export function hexToRgb(hex: string): { r: number; g: number; b: number } | null {
    if (!isValidHexColor(hex)) return null;
    const full = expandHex(hex);
    return {
        r: Number.parseInt(full.slice(0, 2), 16),
        g: Number.parseInt(full.slice(2, 4), 16),
        b: Number.parseInt(full.slice(4, 6), 16),
    };
}

export function hexToRgbaString(hex: string, opacity: number): string {
    const safeAlpha = Math.max(0, Math.min(1, Number(opacity.toFixed(2))));
    const rgb = hexToRgb(hex);
    if (!rgb) return hex;
    if (safeAlpha >= 1) return `#${expandHex(hex).toUpperCase()}`;
    return `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${safeAlpha})`;
}

function relativeLuminance(hex: string): number {
    const rgb = hexToRgb(hex);
    if (!rgb) return 0;
    const normalize = (channel: number): number => {
        const srgb = channel / 255;
        return srgb <= 0.03928 ? srgb / 12.92 : ((srgb + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * normalize(rgb.r) + 0.7152 * normalize(rgb.g) + 0.0722 * normalize(rgb.b);
}

export function calculateContrastRatio(foregroundHex: string, backgroundHex: string): number {
    const l1 = relativeLuminance(foregroundHex);
    const l2 = relativeLuminance(backgroundHex);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);
    return Number(((lighter + 0.05) / (darker + 0.05)).toFixed(2));
}
