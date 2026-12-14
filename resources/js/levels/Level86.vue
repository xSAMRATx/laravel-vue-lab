<!--
  Level 86 — Package: Laravel Excel — export deals to Excel/CSV
  Install: composer require maatwebsite/excel (needs PHP zip + gd extensions;
  in XAMPP's php.ini make sure extension=zip and extension=gd are uncommented).
  app/Exports/DealsExport.php describes rows/headings/mapping; the controller
  answers Excel::download(...). These are plain <a href> links, not axios —
  the browser saves the file because the response says "attachment".
  Same export class makes both files; only the name/writer changes.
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
            <p class="text-sm text-muted" data-test="export-count">
                Exporting the lab deals{{ count !== null ? ` (${count} shown in the API list)` : '' }} with headings
                id, title, price, active, airline, airline_id, created_at. The title/price/active/airline_id
                columns match level 87's import, so you can edit the file and import it back.
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="/api/deals-export/xlsx" class="btn btn-primary" data-test="export-xlsx" download>Download deals.xlsx</a>
                <a href="/api/deals-export/csv" class="btn btn-secondary" data-test="export-csv" download>Download deals.csv</a>
            </div>
            <p class="text-sm text-muted">
                Open the .xlsx in Excel/LibreOffice: one row per deal, active as 1/0 so the import validation accepts it back.
            </p>
        </div>
    </div>
</template>
