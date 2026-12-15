import * as FileSystem from 'expo-file-system/legacy';

/**
 * A short message the patient records for one reminder ("Ammi, take your
 * sugar tablet now"). It stays on this phone only and plays on the
 * full-screen alarm page. The notification itself keeps the bundled alarm
 * tone, because Android only lets notifications use sounds built into the app.
 */
const folder = () => (FileSystem.documentDirectory ? `${FileSystem.documentDirectory}voice-notes/` : null);

const pathFor = (reminderId: number) => {
  const dir = folder();
  return dir ? `${dir}reminder-${reminderId}.m4a` : null;
};

/** The recording's file uri, or null when this reminder has none. */
export async function voiceNoteFor(reminderId: number): Promise<string | null> {
  const path = pathFor(reminderId);
  if (!path) return null;
  const info = await FileSystem.getInfoAsync(path).catch(() => null);
  return info?.exists ? path : null;
}

/** Keeps a fresh recording (a temporary file from the recorder) for this reminder. */
export async function saveVoiceNote(reminderId: number, recordingUri: string): Promise<void> {
  const dir = folder();
  const path = pathFor(reminderId);
  if (!dir || !path) return;
  await FileSystem.makeDirectoryAsync(dir, { intermediates: true }).catch(() => undefined);
  await FileSystem.deleteAsync(path, { idempotent: true });
  await FileSystem.copyAsync({ from: recordingUri, to: path });
}

export async function deleteVoiceNote(reminderId: number): Promise<void> {
  const path = pathFor(reminderId);
  if (path) await FileSystem.deleteAsync(path, { idempotent: true }).catch(() => undefined);
}
