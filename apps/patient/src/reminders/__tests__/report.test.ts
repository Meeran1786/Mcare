import { reportHtml } from '../report';

test('report PDF escapes medicine names and shows totals', () => {
  const html = reportHtml({
    patient: { name: 'Amma <script>', mobile_number: '9000000001' },
    days: 30,
    from: '2026-11-15',
    to: '2026-12-14',
    totals: { scheduled: 5, taken: 2, skipped: 1, missed: 1, not_recorded: 1, taken_percent: 40 },
    medicines: [{ reminder_id: 1, medicine: 'Metformin & co', time: '08:00', scheduled: 5, taken: 2, skipped: 1, missed: 1, not_recorded: 1, taken_percent: 40 }],
  });
  expect(html).toContain('40%');
  expect(html).toContain('Metformin &amp; co');
  expect(html).not.toContain('<script>');
});
