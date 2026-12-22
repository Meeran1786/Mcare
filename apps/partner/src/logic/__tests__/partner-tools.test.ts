import { cleanSubstitutes, formatExpiry, parseExpiry, parsePincodes } from '../orders';

describe('parsePincodes', () => {
  it('splits on commas and spaces and drops duplicates', () => {
    expect(parsePincodes('500024, 500036 500024')).toEqual({ pincodes: ['500024', '500036'], invalid: [] });
  });
  it('reports what is not a pincode', () => {
    expect(parsePincodes('500024 5000 012345')).toEqual({ pincodes: ['500024'], invalid: ['5000', '012345'] });
  });
  it('is empty for empty text', () => {
    expect(parsePincodes('  ')).toEqual({ pincodes: [], invalid: [] });
  });
});

describe('cleanSubstitutes', () => {
  it('keeps only rows with both names, trimmed', () => {
    expect(
      cleanSubstitutes([
        { prescribed: ' Dolo 650 ', substitute: ' Calpol 650' },
        { prescribed: 'Crocin', substitute: '' },
        { prescribed: '', substitute: '' },
      ]),
    ).toEqual([{ prescribed: 'Dolo 650', substitute: 'Calpol 650' }]);
  });
});

describe('parseExpiry', () => {
  it('reads MM/YY and MM/YYYY as the last day of the month', () => {
    expect(parseExpiry('08/27')).toBe('2027-08-31');
    expect(parseExpiry('2/2028')).toBe('2028-02-29');
    expect(parseExpiry('11-2026')).toBe('2026-11-30');
  });
  it('rejects anything else', () => {
    expect(parseExpiry('13/27')).toBeNull();
    expect(parseExpiry('2027')).toBeNull();
    expect(parseExpiry('')).toBeNull();
  });
  it('formats back for the field', () => {
    expect(formatExpiry('2027-08-31')).toBe('08/2027');
    expect(formatExpiry(null)).toBe('');
  });
});
