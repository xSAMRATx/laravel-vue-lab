<!--
  Level 88 — Package: laravel-dompdf — download a PDF
  Install: composer require barryvdh/laravel-dompdf
  Flow: GET /api/deals-pdf → Pdf::loadView('pdf.deals', ...) renders the Blade
  view (resources/views/pdf/deals.blade.php) to PDF → download() saves it,
  stream() (?stream=1) opens it in the tab. dompdf is not a browser: plain
  HTML + inline CSS + tables. Bengali text needs a Bengali font registered in
  config/dompdf.php and shaping is limited — the demo PDF is English.
-->
<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';

const count = ref(null);

onMounted(async () => {
    const { data } = await axios.get('/api/deals');
    count.value = data.length;
});
</script>

<template>
    <div class="space-y-4">
        <div class="card space-y-3 p-4">
            <p class="text-sm text-muted" data-test="pdf-count">
                A one-page PDF table of the lab deals{{ count !== null ? ` (${count} in the API list)` : '' }},
                rendered from a Blade view by dompdf.
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="/api/deals-pdf" class="btn btn-primary" data-test="pdf-download" download>Download deals.pdf</a>
                <a href="/api/deals-pdf?stream=1" class="btn btn-secondary" data-test="pdf-stream" target="_blank" rel="noopener">
                    View in a new tab
                </a>
            </div>
            <p class="text-sm text-muted">
                download() sends Content-Disposition: attachment (save the file);
                stream() sends inline (the browser shows it). Same PDF either way.
            </p>
        </div>
    </div>
</template>
