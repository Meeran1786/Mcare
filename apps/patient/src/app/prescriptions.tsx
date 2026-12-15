import { router } from 'expo-router';
import { useState } from 'react';
import { Image, ScrollView, StyleSheet, View } from 'react-native';

import { api, type VaultPrescription } from '@/api/mcare';
import { ApiError } from '@/api/client';
import { BigButton, Card, ErrorText, Field, Loading, Screen, T } from '@/components/ui';
import { useLoad } from '@/hooks';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/** "YYYY-MM-DD", months from today. */
function monthsFromToday(n: number): string {
  const d = new Date();
  d.setMonth(d.getMonth() + n);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

/**
 * My prescriptions: earlier prescriptions with a name and how long they are
 * valid, and one tap to order the same medicines again with no new photo.
 * Refill warnings open this page.
 */
export default function PrescriptionsScreen() {
  const { t } = useSession();
  const { data, reload } = useLoad(api.vault);

  return (
    <Screen>
      {!data && <Loading />}
      {data?.length === 0 && (
        <>
          <T>{t('noPrescriptions')}</T>
          <BigButton label={t('orderTitle')} icon="cart" onPress={() => router.replace('/order')} />
        </>
      )}
      {data?.map((p) => <VaultCard key={p.id} item={p} onSaved={reload} />)}
    </Screen>
  );
}

function VaultCard({ item, onSaved }: { item: VaultPrescription; onSaved: () => void }) {
  const { t, lang } = useSession();
  const [title, setTitle] = useState(item.title ?? '');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const date = (iso: string) => new Date(iso).toLocaleDateString(lang.speech, { day: 'numeric', month: 'long', year: 'numeric' });

  async function save(body: { title?: string | null; valid_until?: string | null }) {
    await api.updateVault(item.id, body).catch(() => undefined);
    onSaved();
  }

  async function orderAgain() {
    setBusy(true);
    setError('');
    setMessage('');
    try {
      const list = await api.addresses();
      const address = list.find((a) => !!a.is_default) ?? list[0];
      if (!address) {
        setError(t('addressNeeded'));
        return;
      }
      await api.reorderPrescription({
        prescriptionId: item.id,
        latitude: Number(address.latitude),
        longitude: Number(address.longitude),
        addressId: address.id,
      });
      setMessage(t('orderAgainSent', { address: address.label || address.address_line }));
      onSaved();
    } catch (e) {
      const code = e instanceof ApiError ? (e.body as { code?: string } | null)?.code : undefined;
      setError(code === 'PRESCRIPTION_EXPIRED' ? t('prescriptionExpired') : e instanceof ApiError ? e.message : t('somethingWrong'));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card>
      <ScrollView horizontal contentContainerStyle={styles.photos}>
        {item.file_urls.map((uri) => (
          <Image key={uri} source={{ uri }} style={styles.photo} accessibilityLabel={item.title ?? t('myPrescriptions')} />
        ))}
      </ScrollView>
      <T variant="small">{date(item.created_at)}</T>
      <Field label={t('prescriptionName')} value={title} onChangeText={setTitle} onEndEditing={() => save({ title: title.trim() || null })} />

      <T variant="small">{t('validFor')}</T>
      <View style={styles.wrap}>
        {[1, 3, 6, 12].map((n) => (
          <BigButton key={n} label={t('months', { n })} kind="secondary" onPress={() => save({ valid_until: monthsFromToday(n) })} style={styles.small} />
        ))}
        <BigButton label={t('noExpiry')} kind="secondary" onPress={() => save({ valid_until: null })} style={styles.small} />
      </View>
      {item.valid_until ? (
        <T color={item.is_expired ? colors.danger : colors.success}>
          {item.is_expired ? `${t('expired')}: ${date(item.valid_until)}` : t('validUntil', { date: date(item.valid_until) })}
        </T>
      ) : null}

      <ErrorText>{error}</ErrorText>
      {!!message && <T color={colors.success}>{message}</T>}
      {item.is_expired ? (
        <BigButton label={t('orderTitle')} icon="camera" onPress={() => router.push('/order')} />
      ) : (
        <BigButton label={t('orderAgain')} icon="refresh" onPress={orderAgain} loading={busy} />
      )}
    </Card>
  );
}

const styles = StyleSheet.create({
  photos: { gap: space.sm },
  photo: { width: 120, height: 160, borderRadius: 12, backgroundColor: colors.card },
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm },
  small: { minHeight: 48, flexGrow: 1 },
});
