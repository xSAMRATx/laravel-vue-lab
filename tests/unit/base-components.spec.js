/*
 * Level 97 — test a Vue component with Vitest + Vue Test Utils.
 * mount() renders the component into jsdom (a fake browser DOM), then we
 * assert on what a user would see: text, classes, and emitted events.
 * No Laravel and no real browser, so this runs in milliseconds.
 * Run: npm run test:unit
 */
import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import BaseButton from '../../resources/js/components/base/BaseButton.vue';
import BaseBadge from '../../resources/js/components/base/BaseBadge.vue';

describe('BaseButton (level 36 component)', () => {
    it('renders its slot text as a primary button by default', () => {
        const wrapper = mount(BaseButton, { slots: { default: 'Save deal' } });

        expect(wrapper.element.tagName).toBe('BUTTON');
        expect(wrapper.text()).toBe('Save deal');
        expect(wrapper.classes()).toContain('btn-primary');
    });

    it('variant and size props pick the matching classes', () => {
        const wrapper = mount(BaseButton, {
            props: { variant: 'danger', size: 'sm' },
            slots: { default: 'Delete' },
        });

        expect(wrapper.classes()).toContain('btn-danger');
        expect(wrapper.classes()).toContain('btn-sm');
    });

    it('with href it renders a link, not a button', () => {
        const wrapper = mount(BaseButton, {
            props: { href: '/api/deals-pdf' },
            slots: { default: 'Download PDF' },
        });

        expect(wrapper.element.tagName).toBe('A');
        expect(wrapper.attributes('href')).toBe('/api/deals-pdf');
    });

    it('a click reaches the parent handler', async () => {
        const wrapper = mount(BaseButton, { slots: { default: 'Tap me' } });

        await wrapper.trigger('click'); // await: Vue updates are async

        // BaseButton declares no emits, so the click falls through to the
        // root element — the parent still receives it, and we can prove it.
        expect(wrapper.emitted('click')).toHaveLength(1);
    });
});

describe('BaseBadge', () => {
    it('tone prop picks the colour class, text comes from the slot', () => {
        const wrapper = mount(BaseBadge, {
            props: { tone: 'amber' },
            slots: { default: 'pkg' },
        });

        expect(wrapper.text()).toBe('pkg');
        expect(wrapper.classes()).toContain('badge-amber');
    });
});
