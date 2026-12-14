/*
 * lib/i18n.js — vue-i18n setup (level 90): English + বাংলা for ONE demo panel.
 * Install: npm install vue-i18n
 * Flow: app.js does app.use(i18n) → any component can useI18n() → t('deals.title')
 *       picks the text for the current locale. The choice is saved in
 *       localStorage so a reload keeps your language. The rest of the lab
 *       stays English on purpose — translating everything is the same
 *       pattern repeated, not a new idea.
 */
import { createI18n } from 'vue-i18n';

export const i18n = createI18n({
    legacy: false, // Composition API mode: useI18n() in <script setup>
    locale: localStorage.getItem('lab-locale') || 'en',
    fallbackLocale: 'en', // a missing বাংলা key shows English, never a raw key
    messages: {
        en: {
            deals: {
                title: 'Flight deals',
                subtitle: 'Prices in Bangladeshi taka',
                // Pluralisation: "no deals | 1 deal | {count} deals" — t(key, count) picks the part.
                count: 'no deals | 1 deal | {count} deals',
                book: 'Book now',
                active: 'Active',
                inactive: 'Inactive',
                price: 'Price',
                updated: 'Last updated',
            },
        },
        bn: {
            deals: {
                title: 'ফ্লাইট ডিল',
                subtitle: 'বাংলাদেশি টাকায় দাম',
                count: 'কোনো ডিল নেই | ১টি ডিল | {count}টি ডিল',
                book: 'এখনই বুক করুন',
                active: 'চালু',
                inactive: 'বন্ধ',
                price: 'দাম',
                updated: 'সর্বশেষ আপডেট',
            },
        },
    },
    // Number formats: n(4500, 'currency') → ৳4,500 in en, ৪,৫০০৳ in bn (Intl does the digits).
    numberFormats: {
        en: { currency: { style: 'currency', currency: 'BDT', maximumFractionDigits: 0 } },
        bn: { currency: { style: 'currency', currency: 'BDT', maximumFractionDigits: 0 } },
    },
    // Date formats: d(new Date(), 'short') → locale-aware date text.
    datetimeFormats: {
        en: { short: { year: 'numeric', month: 'short', day: 'numeric' } },
        bn: { short: { year: 'numeric', month: 'short', day: 'numeric' } },
    },
});
