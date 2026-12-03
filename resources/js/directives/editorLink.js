/*
 * directives/editorLink.js — v-editor-link: put it on every vscode:// link (HowItWorks.vue).
 * Flow: you Ctrl/Cmd+click or middle-click a file:line link → we stop the browser's default
 *       → open the link like a plain click → show a tip once per browser tab session.
 *
 * Why: browsers send Ctrl+click / middle-click to a NEW BACKGROUND TAB. A custom protocol such as
 * vscode:// does nothing in a background tab, so it looks broken. A plain click works.
 * (Ctrl+click on file:line text is a VS Code TERMINAL habit; it doesn't apply to web pages.)
 */
import { useToastStore } from '../stores/toast';

const TIP_KEY = 'lab-editor-link-tip'; // sessionStorage: only a UI "already shown" flag, nothing important

function handle(event) {
    const opensNewTab = event.ctrlKey || event.metaKey || event.button === 1; // button 1 = middle mouse button
    if (!opensNewTab) return; // a plain click already works → leave it alone

    event.preventDefault();
    window.location.href = event.currentTarget.href; // open it like a plain click

    if (sessionStorage.getItem(TIP_KEY)) return; // the tip was shown already in this tab
    sessionStorage.setItem(TIP_KEY, '1');
    useToastStore().show('Tip: a plain click opens VS Code. Ctrl+click only works in the VS Code terminal.', 'info');
}

export const vEditorLink = {
    mounted(el) {
        el.addEventListener('click', handle);    // Ctrl / Cmd + left click
        el.addEventListener('auxclick', handle); // middle click arrives as "auxclick", not "click"
    },
    unmounted(el) {
        el.removeEventListener('click', handle);
        el.removeEventListener('auxclick', handle);
    },
};
