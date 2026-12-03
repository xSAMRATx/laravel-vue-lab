<!--
  Level 44 — Old vs new Vue: Options API, Vuex and Vue 2 side by side
  The live demo runs the SAME counter written both ways. Below it: 8 topics, old code next to new code,
  and how a component runs (its lifecycle) in each style. Full notes: docs/VUE-OLD-VS-NEW.md.
  Why it matters for you: Nuxt 2 / Bootstrap-Vue projects (like travel-web) are written the OLD way.
-->
<script setup>
import { computed, ref } from 'vue';
import CodeBlock from '../components/CodeBlock.vue';
import BaseAlert from '../components/base/BaseAlert.vue';
import OldDealCounter from '../components/demo/old/OldDealCounter.vue';
import NewDealCounter from '../components/demo/NewDealCounter.vue';
import { lifecycle, topics } from '../content/oldVsNew';

const activeId = ref(topics[0].id);
const active = computed(() => topics.find((topic) => topic.id === activeId.value));
const bookedBy = ref('');
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <OldDealCounter :start="2" @booked="bookedBy = 'old'" />
        <NewDealCounter :start="2" @booked="bookedBy = 'new'" />
    </div>
    <p class="mt-2 text-sm text-muted">Both emit "booked" at 5 seats<span v-if="bookedBy" data-test="booked-by"> — last one: {{ bookedBy }}</span>.</p>

    <!-- Topic tabs: role="tablist" + aria-selected let the aria-selected: variant style the active one -->
    <div class="mt-6 flex flex-wrap gap-1.5" role="tablist" aria-label="Old vs new topics">
        <button
            v-for="topic in topics"
            :key="topic.id"
            type="button"
            role="tab"
            :aria-selected="topic.id === activeId"
            class="rounded-lg px-2.5 py-1 text-xs font-medium text-muted ring-1 ring-line transition hover:text-ink aria-selected:bg-brand-600 aria-selected:text-white aria-selected:ring-brand-600"
            :data-test="`topic-${topic.id}`"
            @click="activeId = topic.id"
        >
            {{ topic.title }}
        </button>
    </div>

    <div role="tabpanel" class="mt-4">
        <BaseAlert tone="info">{{ active.why }}</BaseAlert>
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <div class="min-w-0">
                <p class="mb-1 text-xs font-semibold tracking-wide text-amber-700 uppercase dark:text-amber-300">Old</p>
                <CodeBlock :code="active.old" data-test="old-code" />
            </div>
            <div class="min-w-0">
                <p class="mb-1 text-xs font-semibold tracking-wide text-accent uppercase">New</p>
                <CodeBlock :code="active.new" data-test="new-code" />
            </div>
        </div>
    </div>

    <!-- One under the other: the diagrams are wide and must not wrap -->
    <h3 class="mt-8 font-semibold">How a component runs — old vs new</h3>
    <div class="mt-3 grid gap-4">
        <CodeBlock :code="lifecycle.old" />
        <CodeBlock :code="lifecycle.new" />
    </div>
</template>
