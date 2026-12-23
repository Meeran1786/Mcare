import { router } from 'expo-router';
import { Alert } from 'react-native';

import { api } from '@/api/mcare';
import { BigButton, Card, Screen, T } from '@/components/ui';
import { useLoad } from '@/hooks';
import { planLine } from '@/plan';
import { useSession } from '@/state/session';

export default function ProfileScreen() {
  const { t, user, lang, signOut } = useSession();
  const { data: plan } = useLoad(api.plan);

  function deleteAccount() {
    Alert.alert(t('deleteAccountQ'), t('deleteAccountBody'), [
      { text: t('cancel'), style: 'cancel' },
      {
        text: t('deleteAccount'),
        style: 'destructive',
        onPress: () =>
          api
            .deleteAccount()
            .then(() => signOut())
            .then(() => router.replace('/login'))
            .catch(() => Alert.alert(t('somethingWrong'))),
      },
    ]);
  }

  return (
    <Screen>
      <T variant="title">{t('tabProfile')}</T>
      <Card>
        <T variant="heading">{user?.name ?? ''}</T>
        <T>+91 {user?.mobile_number ?? ''}</T>
        {plan ? <T variant="small">{planLine(t, plan, lang.speech)}</T> : null}
      </Card>
      <BigButton label={`${t('language')}: ${lang.name}`} icon="translate" kind="secondary" onPress={() => router.push('/change-language')} />
      <BigButton label={t('family')} icon="account-heart" kind="secondary" onPress={() => router.push('/family')} />
      <BigButton label={t('myPrescriptions')} icon="file-document-multiple" kind="secondary" onPress={() => router.push('/prescriptions')} />
      <BigButton label={t('medicineReport')} icon="chart-box" kind="secondary" onPress={() => router.push('/report')} />
      <BigButton label={t('addresses')} icon="map-marker" kind="secondary" onPress={() => router.push('/addresses')} />
      <BigButton label={t('notifications')} icon="bell" kind="secondary" onPress={() => router.push('/notifications')} />
      <BigButton label={t('help')} icon="help-circle" kind="secondary" onPress={() => router.push('/help')} />
      <BigButton label={t('logout')} icon="logout" kind="danger" onPress={() => signOut().then(() => router.replace('/login'))} />
      <BigButton label={t('deleteAccount')} icon="account-remove" kind="secondary" onPress={deleteAccount} />
    </Screen>
  );
}
