/*
 * lib/fileSize.js — show a byte count the way humans read it: 812 B, 48.2 KB, 1.4 MB.
 * Used by the upload levels (62–66), where both the picked file and Laravel's answer
 * carry a size in bytes. One tiny helper, so every level formats it the same way.
 */
export function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
