import { MaterialCommunityIcons } from '@expo/vector-icons';
import { useCallback, useEffect, useState } from 'react';
import { StyleSheet, Switch, View } from 'react-native';

import { apiErrorText } from '@/api/client';
import { api, type StockItem } from '@/api/partner';
import { BigButton, Card, ErrorText, Field, Loading, Screen, T } from '@/components/ui';
import { formatExpiry, parseAmount, parseExpiry } from '@/logic/orders';
import { useSession } from '@/state/session';
import { colors, space } from '@/theme';

/**
 * The pharmacy's medicine list. Without a search it shows what the pharmacy
 * stocks, then common medicines to tick. Price, quantity and expiry are optional.
 */
export default function MedicinesScreen() {
  const { t } = useSession();
  const [query, setQuery] = useState('');
  const [items, setItems] = useState<StockItem[] | null>(null);
  const [summary, setSummary] = useState<{ stocked: number; expiring_soon: number } | null>(null);
  const [error, setError] = useState('');

  const load = useCallback(
    async (q: string) => {
      try {
        const r = await api.medicines(q.trim());
        setItems(r.data);
        setSummary(r.summary);
        setError('');
      } catch (e) {
        setError(apiErrorText(e, t('somethingWrong')));
      }
    },
    [t],
  );

  // Search as the pharmacist types, after a short pause.
  useEffect(() => {
    const timer = setTimeout(() => load(query), query ? 350 : 0);
    return () => clearTimeout(timer);
  }, [query, load]);

  return (
    <Screen>
      <T variant="small">{t('medicinesHint')}</T>
      {summary && <T>{t('stockSummary', { stocked: summary.stocked, soon: summary.expiring_soon })}</T>}
      <Field label={t('searchMedicine')} value={query} onChangeText={setQuery} autoCorrect={false} />
      <ErrorText>{error}</ErrorText>
      {!items && !error && <Loading />}
      {items?.length === 0 && <T>{t('noMedicinesFound')}</T>}
      {items?.map((m) => <Row key={m.id} item={m} onChanged={() => load(query)} />)}
      <AddMedicine initialName={items?.length === 0 ? query : ''} onAdded={() => load(query)} />
    </Screen>
  );
}

function Row({ item, onChanged }: { item: StockItem; onChanged: () => void }) {
  const { t } = useSession();
  const [open, setOpen] = useState(false);
  const [inStock, setInStock] = useState(item.in_stock);
  const [price, setPrice] = useState(item.price != null ? String(Number(item.price)) : '');
  const [qty, setQty] = useState(item.stock_quantity ? String(item.stock_quantity) : '');
  const [expiry, setExpiry] = useState(formatExpiry(item.expiry_date));
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');

  async function save(nextInStock = inStock) {
    const p = price.trim() ? parseAmount(price) : null;
    const e = expiry.trim() ? parseExpiry(expiry) : null;
    if (price.trim() && p === null) return setError(t('invalidAmount'));
    if (expiry.trim() && e === null) return setError(t('invalidExpiry'));
    const q = qty.trim() ? Math.max(0, Math.floor(Number(qty))) : null;
    setBusy(true);
    setError('');
    try {
      await api.updateMedicine(item.id, { in_stock: nextInStock, price: p, stock_quantity: Number.isFinite(q) ? q : null, expiry_date: e });
      setInStock(nextInStock);
      setInfo(t('saved'));
      onChanged();
    } catch (err) {
      setError(apiErrorText(err, t('somethingWrong')));
    } finally {
      setBusy(false);
    }
  }

  async function remove() {
    setBusy(true);
    try {
      await api.removeMedicine(item.id);
      onChanged();
    } catch (err) {
      setError(apiErrorText(err, t('somethingWrong')));
      setBusy(false);
    }
  }

  const title = [item.name, item.strength, item.form].filter(Boolean).join(' · ');
  return (
    <Card style={item.expires_soon ? { borderColor: colors.danger, borderWidth: 2 } : undefined}>
      <View style={styles.row}>
        <View style={{ flex: 1, gap: 2 }}>
          <T variant="heading">{title}</T>
          {!!item.generic_name && item.generic_name !== item.name && <T variant="small">{item.generic_name}</T>}
          <View style={styles.tags}>
            {item.needs_cold_chain && <Tag icon="snowflake" text={t('coldChain')} color={colors.primaryDark} />}
            {item.expires_soon && <Tag icon="alert" text={`${t('expiresSoon')} ${formatExpiry(item.expiry_date)}`} color={colors.danger} />}
            {item.listed && item.price != null && <T variant="small">{`₹${Number(item.price)}`}</T>}
          </View>
        </View>
        <Switch
          value={inStock}
          disabled={busy}
          onValueChange={(v) => save(v)}
          accessibilityLabel={t('inStock')}
          trackColor={{ true: colors.success, false: colors.border }}
        />
      </View>
      {inStock && !open && (
        <BigButton label={t('editDetails')} icon="pencil" kind="secondary" onPress={() => setOpen(true)} />
      )}
      {open && (
        <>
          <Field label={t('price')} value={price} onChangeText={setPrice} keyboardType="decimal-pad" />
          <Field label={t('quantity')} value={qty} onChangeText={setQty} keyboardType="number-pad" />
          <Field label={t('expiryField')} value={expiry} onChangeText={setExpiry} placeholder="08/27" keyboardType="numbers-and-punctuation" maxLength={7} />
          <BigButton label={t('save')} icon="content-save" onPress={() => save()} loading={busy} disabled={busy} />
          {item.listed && <BigButton label={t('removeFromList')} icon="delete" kind="danger" onPress={remove} disabled={busy} />}
        </>
      )}
      <ErrorText>{error}</ErrorText>
      {!!info && <T color={colors.success}>{info}</T>}
    </Card>
  );
}

function Tag({ icon, text, color }: { icon: 'snowflake' | 'alert'; text: string; color: string }) {
  return (
    <View style={styles.tag}>
      <MaterialCommunityIcons name={icon} size={16} color={color} />
      <T variant="small" color={color}>
        {text}
      </T>
    </View>
  );
}

function AddMedicine({ initialName, onAdded }: { initialName: string; onAdded: () => void }) {
  const { t } = useSession();
  const [name, setName] = useState('');
  const [strength, setStrength] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function add() {
    const n = (name || initialName).trim();
    if (!n) return setError(t('required'));
    setBusy(true);
    setError('');
    try {
      await api.addMedicine(n, strength.trim());
      setName('');
      setStrength('');
      onAdded();
    } catch (e) {
      setError(apiErrorText(e, t('somethingWrong')));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card>
      <T variant="heading">{t('addMedicineTitle')}</T>
      <Field label={t('medicineName')} value={name || initialName} onChangeText={setName} />
      <Field label={t('strength')} value={strength} onChangeText={setStrength} />
      <ErrorText>{error}</ErrorText>
      <BigButton label={t('addMedicine')} icon="plus" onPress={add} loading={busy} disabled={busy} />
    </Card>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', alignItems: 'center', gap: space.sm },
  tags: { flexDirection: 'row', flexWrap: 'wrap', alignItems: 'center', gap: space.sm },
  tag: { flexDirection: 'row', alignItems: 'center', gap: 4 },
});
