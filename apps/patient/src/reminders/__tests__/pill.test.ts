import { getLanguage, translate } from '@/i18n';
import { pillDescription } from '../pill';

const tFor = (code: string) => (key: Parameters<typeof translate>[1], vars?: Record<string, string | number>) =>
  translate(getLanguage(code), key, vars);

describe('pill description spoken on the alarm', () => {
  test('colour and shape in English and Hindi', () => {
    expect(pillDescription(tFor('en'), 'white', 'round')).toBe('It is the white round tablet.');
    expect(pillDescription(tFor('hi'), 'white', 'round')).toBe('यह सफ़ेद गोल गोली है।');
  });

  test('only one tag, or none', () => {
    expect(pillDescription(tFor('en'), null, 'capsule')).toBe('It is the capsule.');
    expect(pillDescription(tFor('en'), 'pink', null)).toBe('It is the pink tablet.');
    expect(pillDescription(tFor('en'), null, null)).toBe('');
  });

  test('every language has the new words', () => {
    for (const code of ['en', 'hi', 'bn', 'mr', 'te', 'ta', 'gu', 'ur', 'kn', 'or', 'ml', 'pa']) {
      const text = pillDescription(tFor(code), 'blue', 'oval');
      expect(text).not.toContain('{');
      expect(text.length).toBeGreaterThan(5);
    }
  });
});
