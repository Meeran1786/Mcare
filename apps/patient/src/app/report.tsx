import * as FileSystem from 'expo-file-system/legacy';
import * as Print from 'expo-print';
import * as Sharing from 'expo-sharing';
import { useState } from 'react';
import { Platform, StyleSheet, View } from 'react-native';

import { api } from '@/api/mcare';
import { BigButton, Card, ErrorText, Loading, Screen, T } from '@/components/ui';
import { useLoad } from '@/hooks';
import { reportHtml } from '@/reminders/report';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/** 30-day summary of doses taken, to share with the doctor as a PDF. */
export default function ReportScreen() {
  const { t } = useSession();
  const { data } = useLoad(() => api.adherenceReport(30));
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function share() {
    if (!data) return;
    setBusy(true);
    setError('');
    try {
      const html = reportHtml(data);
      if (Platform.OS === 'web') {
        await Print.printAsync({ html });
        return;
      }
      const printed = await Print.printToFileAsync({ html });
      const uri = `${FileSystem.cacheDirectory}mcare-medicine-report-${data.to}.pdf`;
      await FileSystem.moveAsync({ from: printed.uri, to: uri });
      await Sharing.shareAsync(uri, { mimeType: 'application/pdf', dialogTitle: t('medicineReport'), UTI: 'com.adobe.pdf' });
    } catch {
      setError(t('somethingWrong'));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Screen>
      <T>{t('medicineReportHint')}</T>
      {!data && <Loading />}
      {data && data.totals.scheduled === 0 && <T>{t('reportNoDoses')}</T>}
      {data && data.totals.scheduled > 0 && (
        <>
          <Card>
            <T variant="title" center color={colors.primary}>
              {data.totals.taken_percent ?? 0}%
            </T>
            <View style={styles.row}>
              <Count label={t('reportTaken')} n={data.totals.taken} color={colors.success} />
              <Count label={t('reportSkipped')} n={data.totals.skipped} />
              <Count label={t('reportMissed')} n={data.totals.missed} color={colors.danger} />
              <Count label={t('reportNotRecorded')} n={data.totals.not_recorded} />
            </View>
          </Card>
          {data.medicines.map((m) => (
            <Card key={m.reminder_id}>
              <T variant="heading">{m.medicine}</T>
              <T>
                {m.time} · {t('reportTaken')} {m.taken}/{m.scheduled} ({m.taken_percent}%)
              </T>
            </Card>
          ))}
          <ErrorText>{error}</ErrorText>
          <BigButton label={t('shareReport')} icon="share-variant" onPress={share} loading={busy} />
        </>
      )}
    </Screen>
  );
}

function Count({ label, n, color }: { label: string; n: number; color?: string }) {
  return (
    <View style={styles.count}>
      <T variant="heading" center color={color}>
        {n}
      </T>
      <T variant="small" center>
        {label}
      </T>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm, justifyContent: 'space-between' },
  count: { minWidth: 70, flexGrow: 1 },
});
