import {
  createAudioPlayer,
  RecordingPresets,
  requestRecordingPermissionsAsync,
  setAudioModeAsync,
  useAudioRecorder,
  type AudioPlayer,
} from 'expo-audio';
import { useEffect, useRef, useState } from 'react';
import { StyleSheet, View } from 'react-native';

import { BigButton, ErrorText, T } from '@/components/ui';
import { voiceNoteFor } from '@/reminders/voiceNote';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/** Longest message, so a forgotten recording does not run on. */
const MAX_SECONDS = 30;

/** What the form should do with the reminder's recording when it saves. */
export type VoiceNoteChange = { kind: 'keep' } | { kind: 'new'; uri: string } | { kind: 'delete' };

/** Record, play back and delete the patient's own message for one reminder. */
export function VoiceNoteField({ reminderId, onChange }: { reminderId?: number; onChange: (c: VoiceNoteChange) => void }) {
  const { t } = useSession();
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);
  const [uri, setUri] = useState<string | null>(null);
  const [recording, setRecording] = useState(false);
  const [error, setError] = useState('');
  const player = useRef<AudioPlayer | null>(null);
  const limit = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    if (reminderId) voiceNoteFor(reminderId).then(setUri);
  }, [reminderId]);

  useEffect(
    () => () => {
      if (limit.current) clearTimeout(limit.current);
      player.current?.remove();
    },
    [],
  );

  function stopPlayback() {
    player.current?.remove();
    player.current = null;
  }

  async function start() {
    setError('');
    stopPlayback();
    const permission = await requestRecordingPermissionsAsync();
    if (!permission.granted) {
      setError(t('micDenied'));
      return;
    }
    try {
      await setAudioModeAsync({ allowsRecording: true, playsInSilentMode: true });
      await recorder.prepareToRecordAsync();
      recorder.record();
      setRecording(true);
      limit.current = setTimeout(stop, MAX_SECONDS * 1000);
    } catch {
      setError(t('somethingWrong'));
    }
  }

  async function stop() {
    if (limit.current) clearTimeout(limit.current);
    limit.current = null;
    try {
      await recorder.stop();
    } catch {
      // Already stopped by the time limit.
    }
    setRecording(false);
    await setAudioModeAsync({ allowsRecording: false, playsInSilentMode: true }).catch(() => undefined);
    if (recorder.uri) {
      setUri(recorder.uri);
      onChange({ kind: 'new', uri: recorder.uri });
    }
  }

  function play() {
    if (!uri) return;
    stopPlayback();
    const p = createAudioPlayer(uri);
    player.current = p;
    p.play();
  }

  function remove() {
    stopPlayback();
    setUri(null);
    onChange({ kind: 'delete' });
  }

  return (
    <View style={styles.box}>
      <T variant="small">{t('voiceNote')}</T>
      <T variant="small" color={colors.muted}>
        {recording ? t('voiceNoteRecording', { sec: MAX_SECONDS }) : t('voiceNoteHint')}
      </T>
      {recording ? (
        <BigButton label={t('voiceNoteStop')} icon="stop" kind="danger" onPress={stop} />
      ) : (
        <BigButton label={uri ? t('voiceNoteAgain') : t('voiceNoteRecord')} icon="microphone" kind="secondary" onPress={start} />
      )}
      {!!uri && !recording && (
        <View style={styles.row}>
          <View style={styles.half}>
            <BigButton label={t('voiceNotePlay')} icon="play" kind="secondary" onPress={play} />
          </View>
          <View style={styles.half}>
            <BigButton label={t('delete')} icon="delete" kind="secondary" onPress={remove} />
          </View>
        </View>
      )}
      <ErrorText>{error}</ErrorText>
    </View>
  );
}

const styles = StyleSheet.create({
  box: { gap: space.sm },
  row: { flexDirection: 'row', gap: space.sm },
  half: { flex: 1 },
});
