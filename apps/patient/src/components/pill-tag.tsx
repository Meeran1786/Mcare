import * as ImagePicker from 'expo-image-picker';
import { Image, Pressable, StyleSheet, View } from 'react-native';

import { PILL_COLORS, PILL_SHAPES, type PillColor, type PillShape } from '@/api/mcare';
import { BigButton, T } from '@/components/ui';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/** Dot colours for the colour chips. */
const SWATCH: Record<PillColor, string> = {
  white: '#FFFFFF',
  yellow: '#F7D54A',
  orange: '#F39A2B',
  pink: '#F4A6C6',
  red: '#D93A3A',
  blue: '#3B7DDD',
  green: '#3FA66B',
  brown: '#8B5A3C',
};

export interface PillTagValue {
  color: PillColor | null;
  shape: PillShape | null;
  /** Photo on the server, or a new photo picked on this phone. */
  photoUri: string | null;
  photoChanged: boolean;
}

/**
 * Optional photo of the strip or tablet plus its colour and shape, so the
 * alarm can show and say which tablet to take.
 */
export function PillTagField({ value, onChange }: { value: PillTagValue; onChange: (v: PillTagValue) => void }) {
  const { t } = useSession();

  async function pick() {
    const opts: ImagePicker.ImagePickerOptions = { mediaTypes: ['images'], quality: 0.6 };
    const perm = await ImagePicker.requestCameraPermissionsAsync();
    const res = perm.granted ? await ImagePicker.launchCameraAsync(opts) : await ImagePicker.launchImageLibraryAsync(opts);
    if (!res.canceled && res.assets[0]) onChange({ ...value, photoUri: res.assets[0].uri, photoChanged: true });
  }

  return (
    <View style={styles.box}>
      <T variant="small">{t('pillColor')}</T>
      <View style={styles.wrap}>
        {PILL_COLORS.map((c) => (
          <Chip key={c} on={value.color === c} onPress={() => onChange({ ...value, color: value.color === c ? null : c })}>
            <View style={[styles.dot, { backgroundColor: SWATCH[c] }]} />
            <T color={value.color === c ? colors.onPrimary : colors.text}>{t(`color_${c}`)}</T>
          </Chip>
        ))}
      </View>

      <T variant="small">{t('pillShape')}</T>
      <View style={styles.wrap}>
        {PILL_SHAPES.map((s) => (
          <Chip key={s} on={value.shape === s} onPress={() => onChange({ ...value, shape: value.shape === s ? null : s })}>
            <T color={value.shape === s ? colors.onPrimary : colors.text}>{t(`shape_${s}`)}</T>
          </Chip>
        ))}
      </View>

      <T variant="small">{t('pillPhoto')}</T>
      <T variant="small">{t('pillPhotoHint')}</T>
      {value.photoUri ? <Image source={{ uri: value.photoUri }} style={styles.photo} accessibilityLabel={t('pillPhoto')} /> : null}
      <BigButton label={value.photoUri ? t('changePhoto') : t('addPhoto')} icon="camera" kind="secondary" onPress={pick} />
      {value.photoUri ? (
        <BigButton
          label={t('removePhoto')}
          icon="close"
          kind="secondary"
          onPress={() => onChange({ ...value, photoUri: null, photoChanged: true })}
        />
      ) : null}
    </View>
  );
}

function Chip({ on, onPress, children }: { on: boolean; onPress: () => void; children: React.ReactNode }) {
  return (
    <Pressable
      accessibilityRole="checkbox"
      accessibilityState={{ checked: on }}
      onPress={onPress}
      style={[styles.chip, on && { backgroundColor: colors.primary, borderColor: colors.primary }]}>
      {children}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  box: { gap: space.sm },
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm },
  chip: {
    minHeight: 56,
    minWidth: 72,
    paddingHorizontal: space.md,
    borderRadius: 28,
    borderWidth: 2,
    borderColor: colors.border,
    backgroundColor: colors.card,
    alignItems: 'center',
    justifyContent: 'center',
    flexDirection: 'row',
    gap: space.sm,
  },
  dot: { width: 18, height: 18, borderRadius: 9, borderWidth: 1, borderColor: colors.border },
  photo: { width: '100%', height: 180, borderRadius: 16, backgroundColor: colors.card },
});
