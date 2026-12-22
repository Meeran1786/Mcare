import { useState } from 'react';
import { Linking, StyleSheet, Switch, View } from 'react-native';

import { apiErrorText } from '@/api/client';
import { api } from '@/api/partner';
import { BigButton, Card, ErrorText, Field, Screen, T } from '@/components/ui';
import { parsePincodes } from '@/logic/orders';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/** Opt in to a pharmacy page on maqsusi.care, with delivery distance and pincodes. */
export default function WebsiteScreen() {
  const { t, pharmacy, refreshPharmacy } = useSession();
  const [on, setOn] = useState(!!pharmacy?.show_on_website);
  const [radius, setRadius] = useState(pharmacy?.delivery_radius_km ? String(pharmacy.delivery_radius_km) : '');
  const [pincodes, setPincodes] = useState((pharmacy?.service_pincodes ?? []).join(', '));
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');
  if (!pharmacy) return null;

  async function save() {
    setInfo('');
    const km = radius.trim() ? Number(radius) : null;
    if (km !== null && (!Number.isInteger(km) || km < 1 || km > 50)) return setError(t('invalidRadius'));
    const parsed = parsePincodes(pincodes);
    if (parsed.invalid.length) return setError(t('invalidPincodes', { list: parsed.invalid.join(', ') }));
    setBusy(true);
    setError('');
    try {
      await api.updateWebsite({ show_on_website: on, delivery_radius_km: km, service_pincodes: parsed.pincodes });
      await refreshPharmacy();
      setInfo(t('saved'));
    } catch (e) {
      setError(apiErrorText(e, t('somethingWrong')));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Screen>
      <T variant="small">{t('websiteHint')}</T>
      <Card>
        <View style={styles.row}>
          <View style={{ flex: 1 }}>
            <T>{t('websiteOn')}</T>
          </View>
          <Switch value={on} onValueChange={setOn} accessibilityLabel={t('websiteOn')} trackColor={{ true: colors.success, false: colors.border }} />
        </View>
        {on && !pharmacy.is_verified && <T variant="small">{t('websiteNeedsVerify')}</T>}
        {on && !!pharmacy.website_url && (
          <>
            <T variant="small">{t('websiteLive')}</T>
            <BigButton label={pharmacy.website_url} icon="open-in-new" kind="secondary" onPress={() => Linking.openURL(pharmacy.website_url!)} />
          </>
        )}
      </Card>
      <Field label={t('deliveryRadius')} value={radius} onChangeText={setRadius} keyboardType="number-pad" maxLength={2} />
      <Field label={t('servicePincodes')} placeholder={t('pincodesHint')} value={pincodes} onChangeText={setPincodes} keyboardType="numbers-and-punctuation" multiline />
      <ErrorText>{error}</ErrorText>
      {!!info && <T color={colors.success}>{info}</T>}
      <BigButton label={t('save')} icon="content-save" onPress={save} loading={busy} disabled={busy} />
    </Screen>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: space.sm },
});
