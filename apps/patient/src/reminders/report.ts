import type { AdherenceReport } from '@/api/mcare';

const esc = (s: string) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] as string);

/** The PDF is in English, the language doctors in India read prescriptions in. */
export function reportHtml(r: AdherenceReport): string {
  const rows = r.medicines
    .map(
      (m) =>
        `<tr><td>${esc(m.medicine)}</td><td>${esc(m.time)}</td><td>${m.scheduled}</td><td>${m.taken}</td><td>${m.skipped}</td><td>${m.missed}</td><td>${m.not_recorded}</td><td><b>${m.taken_percent}%</b></td></tr>`,
    )
    .join('');
  const who = esc(r.patient.name || `+91 ${r.patient.mobile_number}`);
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:Roboto,Arial,sans-serif;color:#1f2933;padding:24px}h1{color:#123F8C;margin:0 0 4px}
table{width:100%;border-collapse:collapse;margin-top:16px}th,td{border:1px solid #d8dee8;padding:8px;text-align:left;font-size:13px}
th{background:#eef3fb}.big{font-size:28px;font-weight:700;color:#1E63D6}.muted{color:#5f6b7a;font-size:12px}
</style></head><body>
<h1>Medicine report</h1>
<div>${who} · ${esc(r.from)} to ${esc(r.to)} (${r.days} days)</div>
<p><span class="big">${r.totals.taken_percent ?? 0}%</span> of ${r.totals.scheduled} scheduled doses marked taken
(${r.totals.skipped} skipped, ${r.totals.missed} missed, ${r.totals.not_recorded} not recorded).</p>
<table><tr><th>Medicine</th><th>Time</th><th>Doses</th><th>Taken</th><th>Skipped</th><th>Missed</th><th>Not recorded</th><th>Taken %</th></tr>${rows}</table>
<p class="muted">From the Mcare+ app. "Taken" and "Skipped" are what the patient tapped on the alarm; "Missed" means no answer within 30 minutes while family alerts were on; "Not recorded" means no answer was saved. Not a medical record.</p>
</body></html>`;
}
