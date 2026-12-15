import type { PillColor, PillShape } from '@/api/mcare';
import type { StringKey } from '@/i18n';

type Translate = (key: StringKey, vars?: Record<string, string | number>) => string;

/** "It is the white round tablet." from the reminder's tags; empty when none are set. */
export function pillDescription(t: Translate, color?: PillColor | null, shape?: PillShape | null): string {
  if (!color && !shape) return '';
  const text = t('pillLooks', {
    color: color ? t(`color_${color}`) : '',
    shape: t(`shape_${shape ?? 'other'}`),
  });
  return text.replace(/\s+/g, ' ').trim();
}
