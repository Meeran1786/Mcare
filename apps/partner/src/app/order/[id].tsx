import { Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Switch, View } from 'react-native';

import { ApiError } from '@/api/client';
import { api, type DeliveryUpdate, type Order, type Substitute } from '@/api/partner';
import { CallButton, PrescriptionImages, StatusPill } from '@/components/bits';
import { pickImages } from '@/components/pick-image';
import { BigButton, Card, ErrorText, Field, Loading, Screen, T } from '@/components/ui';
import { useLoad } from '@/hooks';
import { formatClock, formatDate, statusLabel } from '@/i18n';
import {
  addressLine,
  cleanSubstitutes,
  deliveryAddress,
  isClosed,
  missingForDispatch,
  money,
  needsDeliveryDetails,
  needsQuote,
  nextDays,
  nextStatus,
  parseAmount,
  shiftTime,
  suggestedTime,
} from '@/logic/orders';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

export default function OrderScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, lang } = useSession();
  const { data, error, reload } = useLoad(() => api.order(id));
  // The latest version after an update here, otherwise what the API returned.
  const [updated, setOrder] = useState<Order | null>(null);
  const order = updated ?? data?.data ?? null;

  if (error)
    return (
      <Screen>
        <ErrorText>{t('somethingWrong')}</ErrorText>
        <BigButton label={t('retry')} icon="refresh" onPress={reload} />
      </Screen>
    );
  if (!order || !data) return <Screen><Loading /></Screen>;

  const p = order.prescription;
  const address = order.address ?? deliveryAddress(p) ?? order.user?.address ?? null;
  return (
    <Screen>
      <Stack.Screen options={{ title: t('orderNo', { id: order.id }) }} />
      <View style={styles.row}>
        <T variant="small">{t('status')}</T>
        <StatusPill status={order.status} />
      </View>
      <Card>
        <T variant="small">{t('patient')}</T>
        <T variant="heading">{order.user?.name ?? '—'}</T>
        {address && <T>{addressLine(address)}</T>}
        {data.distance_km != null && <T color={colors.primaryDark}>{t('kmAway', { km: data.distance_km })}</T>}
        {!!p?.notes && <T variant="small">{`${t('patientNote')}: ${p.notes}`}</T>}
      </Card>
      <CallButton phone={order.user?.mobile_number} />
      {order.needs_cold_chain && <T color={colors.primaryDark}>{t('coldChainOrder')}</T>}
      {!!order.substitutes?.length && !needsQuote(order) && (
        <Card>
          <T variant="small">{t('substitutesSent')}</T>
          {order.substitutes.map((s, i) => (
            <T key={i}>{`${s.prescribed} → ${s.substitute}`}</T>
          ))}
        </Card>
      )}

      {needsQuote(order) ? <Quote order={order} onChange={setOrder} reload={reload} /> : <Steps order={order} onChange={setOrder} />}

      <T variant="heading">{t('prescriptionImage')}</T>
      <PrescriptionImages urls={(p?.files ?? []).map((f) => f.url).filter((u): u is string => !!u)} />
      {order.delivery_date && (
        <T variant="small">{`${t('deliveryDate')}: ${formatDate(lang, order.delivery_date)} ${formatClock(lang, order.delivery_clock_time)}`}</T>
      )}
    </Screen>
  );
}

/** Step 1 for a new order: send the price, then wait for the patient to approve it. */
function Quote({ order, onChange, reload }: { order: Order; onChange: (o: Order) => void; reload: () => void }) {
  const { t } = useSession();
  const waiting = order.quote_status === 'pending';
  const [editing, setEditing] = useState(!waiting);
  const [amount, setAmount] = useState(order.quote_amount ? String(Number(order.quote_amount)) : '');
  const [note, setNote] = useState(order.quote_note ?? '');
  const [subs, setSubs] = useState<Substitute[]>(order.substitutes?.length ? order.substitutes : []);
  const [cold, setCold] = useState(!!order.needs_cold_chain);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');

  async function send() {
    const parsed = parseAmount(amount);
    if (parsed === null) return setError(t('invalidAmount'));
    setError('');
    setBusy(true);
    try {
      const r = await api.sendQuote(order.id, parsed, note.trim() || undefined, {
        substitutes: cleanSubstitutes(subs),
        needs_cold_chain: cold,
      });
      onChange({ ...order, ...r.data });
      setInfo(r.auto_approved ? t('quoteAutoApproved') : '');
      setEditing(false);
    } catch {
      setError(t('somethingWrong'));
    } finally {
      setBusy(false);
    }
  }

  if (waiting && !editing)
    return (
      <Card>
        <T variant="heading">{t('quoteWaiting', { amount: money(order.quote_amount) })}</T>
        <T variant="small">{t('quoteWaitingHint')}</T>
        <BigButton label={t('refresh')} icon="refresh" onPress={reload} />
        <BigButton label={t('changeQuote')} icon="pencil" kind="secondary" onPress={() => setEditing(true)} />
      </Card>
    );

  return (
    <Card>
      <T variant="heading">{t('quoteTitle')}</T>
      <T variant="small">{t('quoteHint')}</T>
      <Field label={t('amount')} placeholder={t('amountHint')} value={amount} onChangeText={setAmount} keyboardType="decimal-pad" />
      {!!amount && parseAmount(amount) !== null && <T variant="small">{money(parseAmount(amount))}</T>}
      <Field label={t('quoteNote')} value={note} onChangeText={setNote} multiline />
      <Substitutes rows={subs} onChange={setSubs} />
      <View style={styles.row}>
        <View style={{ flex: 1 }}>
          <T>{t('needsColdChain')}</T>
        </View>
        <Switch value={cold} onValueChange={setCold} accessibilityLabel={t('needsColdChain')} trackColor={{ true: colors.primary, false: colors.border }} />
      </View>
      <ErrorText>{error}</ErrorText>
      {!!info && <T color={colors.success}>{info}</T>}
      <BigButton label={t('sendQuote')} icon="send" onPress={send} loading={busy} disabled={busy} />
    </Card>
  );
}

/** Delivery details plus the one big "next step" button. */
function Steps({ order, onChange }: { order: Order; onChange: (o: Order) => void }) {
  const { t, lang } = useSession();
  const days = nextDays(new Date());
  const [amount, setAmount] = useState(order.total_amount && Number(order.total_amount) > 0 ? String(Number(order.total_amount)) : '');
  const [date, setDate] = useState(order.delivery_date?.slice(0, 10) ?? days[0]);
  const [time, setTime] = useState(order.delivery_clock_time?.slice(0, 5) ?? suggestedTime(new Date()));
  const [note, setNote] = useState(order.delivery_note ?? '');
  const [busy, setBusy] = useState<'save' | 'next' | null>(null);
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');

  if (order.status === 'delivered') return <T color={colors.success}>{t('waitingForPatient')}</T>;
  if (isClosed(order.status)) return <T color={colors.muted}>{t('orderClosed')}</T>;

  const next = nextStatus(order.status);
  if (order.status === 'out_for_delivery') return <Deliver order={order} onChange={onChange} />;

  function details(): DeliveryUpdate | null {
    const parsed = amount.trim() ? parseAmount(amount) : undefined;
    if (parsed === null) {
      setError(t('invalidAmount'));
      return null;
    }
    return { amount: parsed, delivery_date: date, delivery_clock_time: time, delivery_note: note.trim() || undefined };
  }

  async function run(kind: 'save' | 'next') {
    setError('');
    setInfo('');
    const update = details();
    if (!update) return;
    const status = kind === 'next' && next ? next : order.status;
    if (needsDeliveryDetails(status) && missingForDispatch(order, update).length) return setError(t('needDetails'));
    setBusy(kind);
    try {
      const saved = await api.updateOrder(order.id, status, update);
      onChange({ ...order, ...saved });
      if (kind === 'save') setInfo(t('deliverySaved'));
    } catch (e) {
      const needs = e instanceof ApiError && (e.body as { requires_delivery_update?: boolean } | null)?.requires_delivery_update;
      setError(needs ? t('needDetails') : t('somethingWrong'));
    } finally {
      setBusy(null);
    }
  }

  return (
    <Card>
      {order.quote_status === 'approved' && order.quote_amount != null && (
        <T color={colors.success}>{t('quoteApproved', { amount: money(order.quote_amount) })}</T>
      )}
      <Field label={t('amount')} placeholder={t('amountHint')} value={amount} onChangeText={setAmount} keyboardType="decimal-pad" />
      {!!amount && parseAmount(amount) !== null && <T variant="small">{money(parseAmount(amount))}</T>}

      <T variant="small">{t('deliveryDate')}</T>
      <View style={styles.chips}>
        {days.map((d, i) => (
          <BigButton
            key={d}
            label={i === 0 ? t('today') : i === 1 ? t('tomorrow') : formatDate(lang, d)}
            kind={date === d ? 'primary' : 'secondary'}
            onPress={() => setDate(d)}
            style={styles.chip}
          />
        ))}
      </View>

      <T variant="small">{t('deliveryTime')}</T>
      <View style={styles.row}>
        <BigButton label="−30" kind="secondary" onPress={() => setTime(shiftTime(time, -30))} style={styles.step} />
        <View style={{ flex: 1 }}>
          <T variant="heading" center>
            {formatClock(lang, time)}
          </T>
        </View>
        <BigButton label="+30" kind="secondary" onPress={() => setTime(shiftTime(time, 30))} style={styles.step} />
      </View>

      <Field label={t('deliveryNote')} value={note} onChangeText={setNote} multiline />
      <ErrorText>{error}</ErrorText>
      {!!info && <T color={colors.success}>{info}</T>}
      <BigButton label={t('saveDelivery')} icon="content-save" kind="secondary" onPress={() => run('save')} loading={busy === 'save'} disabled={!!busy} />
      {next && (
        <BigButton
          label={t('markAs', { status: statusLabel(lang, next) })}
          icon="arrow-right-bold"
          onPress={() => run('next')}
          loading={busy === 'next'}
          disabled={!!busy}
        />
      )}
    </Card>
  );
}

/** Substitute rows inside the price: what was prescribed and what the pharmacy gives instead. */
function Substitutes({ rows, onChange }: { rows: Substitute[]; onChange: (rows: Substitute[]) => void }) {
  const { t } = useSession();
  const set = (i: number, key: 'prescribed' | 'substitute', value: string) =>
    onChange(rows.map((r, j) => (j === i ? { ...r, [key]: value } : r)));
  return (
    <View style={{ gap: space.sm }}>
      <T variant="heading">{t('substitutesTitle')}</T>
      <T variant="small">{t('substitutesHint')}</T>
      {rows.map((r, i) => (
        <Card key={i}>
          <Field label={t('prescribedMedicine')} value={r.prescribed} onChangeText={(v) => set(i, 'prescribed', v)} />
          <Field label={t('substituteMedicine')} value={r.substitute} onChangeText={(v) => set(i, 'substitute', v)} />
          <BigButton label={t('removeRow')} icon="close" kind="secondary" onPress={() => onChange(rows.filter((_, j) => j !== i))} />
        </Card>
      ))}
      {rows.length < 10 && (
        <BigButton label={t('addSubstitute')} icon="swap-horizontal" kind="secondary" onPress={() => onChange([...rows, { prescribed: '', substitute: '' }])} />
      )}
    </View>
  );
}

/** Last step: the patient's 4-digit code, or a photo of the handover. */
function Deliver({ order, onChange }: { order: Order; onChange: (o: Order) => void }) {
  const { t } = useSession();
  const [code, setCode] = useState('');
  const [busy, setBusy] = useState<'code' | 'photo' | null>(null);
  const [error, setError] = useState('');

  async function send(proof: { otp: string } | { photoUri: string }, kind: 'code' | 'photo') {
    setBusy(kind);
    setError('');
    try {
      const saved = await api.deliver(order.id, proof);
      onChange({ ...order, ...saved });
    } catch (e) {
      const c = e instanceof ApiError ? (e.body as { code?: string } | null)?.code : undefined;
      setError(c === 'WRONG_CODE' ? t('wrongCode') : c === 'TOO_MANY_TRIES' ? t('tooManyCodes') : t('somethingWrong'));
    } finally {
      setBusy(null);
    }
  }

  async function photo() {
    const [uri] = await pickImages('camera', 1);
    if (uri) send({ photoUri: uri }, 'photo');
  }

  return (
    <Card>
      <T variant="heading">{t('deliverTitle')}</T>
      <T variant="small">{t('deliverHint')}</T>
      <Field label={t('deliveryCode')} value={code} onChangeText={(v) => setCode(v.replace(/\D/g, ''))} keyboardType="number-pad" maxLength={4} />
      <ErrorText>{error}</ErrorText>
      <BigButton
        label={t('confirmDelivered')}
        icon="check-bold"
        onPress={() => send({ otp: code }, 'code')}
        loading={busy === 'code'}
        disabled={!!busy || code.length !== 4}
      />
      <BigButton label={t('noCodePhoto')} icon="camera" kind="secondary" onPress={photo} loading={busy === 'photo'} disabled={!!busy} />
    </Card>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: space.sm },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: space.sm },
  chip: { flexGrow: 1, minHeight: 48 },
  step: { minWidth: 88, minHeight: 48 },
});
