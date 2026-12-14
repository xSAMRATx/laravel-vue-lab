<!--
  Level 97 — Package: Vitest + Vue Test Utils, test a Vue component
  Install: npm install -D vitest @vue/test-utils jsdom
  Real file: tests/unit/base-components.spec.js. mount() renders a component
  into jsdom (a fake browser DOM); assert text, classes and events.
-->
<script setup>
import TestLesson from '../components/demo/TestLesson.vue';

// Real code from this repo (trimmed). The full file is linked in "How this works" below.
const code = `// tests/unit/base-components.spec.js
import { mount } from '@vue/test-utils';
import BaseButton from '../../resources/js/components/base/BaseButton.vue';

it('variant and size props pick the matching classes', () => {
    const wrapper = mount(BaseButton, {
        props: { variant: 'danger', size: 'sm' },
        slots: { default: 'Delete' },
    });

    expect(wrapper.text()).toBe('Delete');
    expect(wrapper.classes()).toContain('btn-danger');
    expect(wrapper.classes()).toContain('btn-sm');
});

it('a click reaches the parent handler', async () => {
    const wrapper = mount(BaseButton, { slots: { default: 'Tap me' } });
    await wrapper.trigger('click');
    expect(wrapper.emitted('click')).toHaveLength(1);
});`;
const points = [
        "Run npm run test:unit: component + store tests pass",
        "Change BaseButton's default variant to secondary, watch a test fail, undo",
        "Write one assertion of your own for BaseBadge tone='sky'"
];
</script>

<template>
    <TestLesson prefix="level97" run="npm run test:unit" :code="code" :points="points">
        <p>
            <strong>Vitest</strong> is the Vite-native test runner; <strong>Vue Test Utils</strong> mounts a component
            so you can assert what a user sees — slot text, classes from props, clicks reaching the parent.
            No Laravel, no real browser: milliseconds per test.
        </p>
        <p class="text-muted">
            Config is <code class="font-mono">vitest.config.js</code>: just the Vue plugin + jsdom. It is separate from
            <code class="font-mono">vite.config.js</code> because tests do not need the Laravel plugin.
        </p>
    </TestLesson>
</template>
