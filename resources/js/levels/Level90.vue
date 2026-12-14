<!--
  Level 90 — Package: vue-i18n — English / বাংলা
  Install: npm install vue-i18n
  Messages live in resources/js/lib/i18n.js; app.js installs the plugin.
  useI18n() gives t() (text + plurals), n() (numbers/currency) and d()
  (dates) — all following the current locale. The switcher saves the choice
  in localStorage. Only THIS panel is translated; the rest of the lab stays
  English, because repeating t() everywhere teaches nothing new.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import { useI18n } from 'vue-i18n';

const { t, n, d, locale } = useI18n();
const deals = ref([]);
const today = new Date();

function setLocale(value) {
    locale.value = value;
    localStorage.setItem('lab-locale', value); // lib/i18n.js reads this on load
}

onMounted(async () => {
    const { data } = await axios.get('/api/deals');
    deals.value = data.slice(0, 4);
});
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Language">
                <button
                    type="button"
                    class="btn"
                    :class="locale === 'en' ? 'btn-primary' : 'btn-secondary'"
                    data-test="i18n-en"
                    @click="setLocale('en')"
                >
                    English
                </button>
                <button
                    type="button"
                    class="btn"
                    :class="locale === 'bn' ? 'btn-primary' : 'btn-secondary'"
                    data-test="i18n-bn"
                    @click="setLocale('bn')"
                >
                    বাংলা
                </button>
                <span class="text-sm text-muted" data-test="i18n-locale">locale: {{ locale }}</span>
            </div>

            <!-- The translated demo panel -->
            <div class="panel space-y-2" data-test="i18n-panel">
                <h3 class="text-lg font-semibold" data-test="i18n-title">{{ t('deals.title') }}</h3>
                <p class="text-sm text-muted">{{ t('deals.subtitle') }}</p>
                <p class="text-sm" data-test="i18n-count">{{ t('deals.count', deals.length) }}</p>
                <ul class="space-y-1 text-sm">
                    <li v-for="deal in deals" :key="deal.id" class="flex flex-wrap items-center gap-2" data-test="i18n-deal">
                        <span>{{ deal.title }}</span>
                        <span class="badge" :class="deal.active ? 'badge-brand' : 'badge-slate'">
                            {{ deal.active ? t('deals.active') : t('deals.inactive') }}
                        </span>
                        <span class="ml-auto font-medium" data-test="i18n-price">{{ n(deal.price, 'currency') }}</span>
                    </li>
                </ul>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="btn btn-primary btn-sm" data-test="i18n-book">{{ t('deals.book') }}</button>
                    <span class="text-xs text-muted" data-test="i18n-date">{{ t('deals.updated') }}: {{ d(today, 'short') }}</span>
                </div>
            </div>

            <p class="text-sm text-muted">
                Watch the price and date change format with the language — that is
                <code class="font-mono">n()</code> and <code class="font-mono">d()</code> using the browser's
                Intl formatters, including Bengali digits. Reload the page: your choice is remembered.
            </p>
        </div>
    </div>
</template>
