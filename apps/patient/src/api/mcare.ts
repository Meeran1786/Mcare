/** Typed calls to the existing Mcare Laravel API (routes/api.php). */
import { getLanguage } from '@/i18n';
import { syncAlarms } from '@/reminders/alarms';
import type { Day } from '@/voice/types';

import { getAppLanguage, request } from './client';

/** After any reminder change, reload the list, which reschedules the phone's alarms. */
function thenResync<T>(p: Promise<T>): Promise<T> {
  return p.then((value) => {
    api.reminders().catch(() => undefined);
    return value;
  });
}

export interface User {
  id: number;
  name: string | null;
  mobile_number: string;
  role: string;
  preferred_language?: string | null;
}

export interface Reminder {
  id: number;
  /** Display time from the server, e.g. "08:00 AM" */
  time: string;
  /** "HH:mm" or "HH:mm:ss" */
  raw_time: string;
  days: Day[];
  note: string | null;
  medicine_name: string | null;
  timezone: string;
  is_active: boolean;
  /** Tablets left now, worked out by the server from the count the person entered. */
  pills_left?: number | null;
  pills_per_dose?: number;
  days_left?: number | null;
  /** Signed link to the photo of the tablet or strip, shown on the alarm. */
  pill_photo_url?: string | null;
  pill_color?: PillColor | null;
  pill_shape?: PillShape | null;
}

export const PILL_COLORS = ['white', 'yellow', 'orange', 'pink', 'red', 'blue', 'green', 'brown'] as const;
export const PILL_SHAPES = ['round', 'oval', 'capsule', 'other'] as const;
export type PillColor = (typeof PILL_COLORS)[number];
export type PillShape = (typeof PILL_SHAPES)[number];

export interface PillTag {
  pill_color?: PillColor | null;
  pill_shape?: PillShape | null;
}

/** A saved prescription that can be ordered again without a new photo. */
export interface VaultPrescription {
  id: number;
  title: string | null;
  valid_until: string | null;
  is_expired: boolean;
  created_at: string;
  file_urls: string[];
  reorders: number;
}

export interface AdherenceRow {
  reminder_id: number;
  medicine: string;
  time: string;
  scheduled: number;
  taken: number;
  skipped: number;
  missed: number;
  not_recorded: number;
  taken_percent: number;
}

export interface AdherenceReport {
  patient: { name: string | null; mobile_number: string };
  days: number;
  from: string;
  to: string;
  totals: Omit<AdherenceRow, 'reminder_id' | 'medicine' | 'time' | 'taken_percent'> & { taken_percent: number | null };
  medicines: AdherenceRow[];
}

export interface PillCount {
  /** null clears the count; leave it out to keep the current count. */
  pills_left?: number | null;
  pills_per_dose?: number;
}

export interface Pharmacy {
  id: number;
  pharmacy_name: string;
}

/** A pharmacy found by name. is_deliverable: within 5 km of the delivery point. */
export interface PharmacyResult {
  id: number;
  pharmacy_name: string;
  area: string | null;
  city: string | null;
  distance_km?: number | string | null;
  is_deliverable?: number | boolean;
  /** Main shop photo first. */
  photo_urls?: string[];
  /** Joined Mcare in the last 30 days. */
  is_new?: boolean;
}

export interface Order {
  id: number;
  status: string;
  created_at: string;
  total_amount?: string | number | null;
  quote_amount?: string | number | null;
  quote_note?: string | null;
  quote_status?: 'pending' | 'approved' | 'declined' | null;
  /** Medicines the pharmacy gives instead of the prescribed ones. */
  substitutes?: { prescribed: string; substitute: string; note?: string }[] | null;
  /** Insulin and other medicines that must stay cold. */
  needs_cold_chain?: boolean;
  pharmacy?: Pharmacy | null;
}

export interface Address {
  id: number;
  label: string | null;
  name?: string | null;
  address_line: string;
  city?: string | null;
  state?: string | null;
  pincode?: string | null;
  latitude: string | number;
  longitude: string | number;
  is_default: boolean | number;
}

export interface NewAddress {
  label?: string;
  name: string;
  phone: string;
  address_line: string;
  city?: string;
  pincode?: string;
  latitude: number;
  longitude: number;
}

export interface Faq {
  id: number;
  question: string;
  answer: string;
}

export interface AppNotification {
  id: number;
  title: string;
  body: string;
  is_read?: boolean | number;
  created_at: string;
}

export interface DoseLog {
  id: number;
  reminder_id: number;
  scheduled_for: string;
  status: 'taken' | 'skipped' | 'missed';
  taken_at: string | null;
}

export interface FamilyPerson {
  id: number;
  patient_id?: number;
  name: string | null;
  mobile_number: string;
}

export interface FamilyDose {
  reminder_id: number;
  medicine_name: string | null;
  time: string;
  scheduled_for: string;
  status: 'taken' | 'skipped' | 'missed' | 'due' | 'upcoming';
}

export interface FamilySummary {
  patient: { id: number; name: string | null; mobile_number: string };
  today: FamilyDose[];
  last_7_days: { taken: number; skipped: number; missed: number };
}

/** The account's plan. Plans are sold only on the website, so no price here. */
export interface PlanStatus {
  plan: string;
  plan_name: string;
  is_trial: boolean;
  ends_at: string | null;
  days_left: number | null;
  family_members: number | null;
}

type Paginated<T> = { data: T[]; current_page: number; last_page: number };

export const api = {
  sendOtp: (mobile: string) =>
    request<{ success: boolean; message?: string }>('POST', '/auth/send-otp', {
      body: { mobile_number: mobile, role: 'user' },
    }),

  verifyOtp: (mobile: string, otp: string) =>
    request<{ token: string; is_new_user: boolean; user: User }>('POST', '/auth/verify-otp', {
      body: { mobile_number: mobile, otp, role: 'user' },
    }),

  completeProfile: (name: string) => request<{ user: User }>('POST', '/profile/complete', { body: { name } }),

  setLanguage: (preferred_language: string) =>
    request<{ user: User }>('POST', '/update-profile', { body: { preferred_language } }),

  profile: () => request<{ user: User }>('GET', '/profile').then((r) => r.user),

  /** local_reminders: this phone rings reminders itself, so the server should not push them. */
  saveFcmToken: (fcm_token: string, platform: string) =>
    request('POST', '/save-fcm-token', { body: { fcm_token, platform, local_reminders: true } }),

  logout: () => request('POST', '/auth/logout').catch(() => undefined),

  /** Deletes the account and its data on the server (Google Play account deletion rule). */
  deleteAccount: () =>
    request('DELETE', '/account').then(() => syncAlarms([], getLanguage(getAppLanguage()))),

  reminders: () =>
    request<{ data: Reminder[] }>('GET', '/reminders').then((r) => {
      syncAlarms(r.data, getLanguage(getAppLanguage()));
      return r.data;
    }),

  createReminder: (r: { time: string; days: Day[]; medicine_name?: string; note?: string; timezone: string } & PillCount & PillTag) =>
    thenResync(request<{ data: Reminder }>('POST', '/reminders', { body: r }).then((x) => x.data)),

  updateReminder: (id: number, r: { time: string; days: Day[]; medicine_name?: string; timezone: string } & PillCount & PillTag) =>
    thenResync(request<{ data: Reminder }>('PUT', `/reminders/${id}`, { body: r }).then((x) => x.data)),

  toggleReminder: (id: number) => thenResync(request('PUT', `/reminders/${id}/toggle`)),

  uploadPillPhoto: (id: number, uri: string) => {
    const form = new FormData();
    form.append('photo', { uri, name: 'pill.jpg', type: 'image/jpeg' } as unknown as Blob);
    return request<{ data: { pill_photo_url: string } }>('POST', `/reminders/${id}/pill-photo`, { form }).then((r) => r.data);
  },

  deletePillPhoto: (id: number) => request('DELETE', `/reminders/${id}/pill-photo`),

  vault: () => request<{ data: VaultPrescription[] }>('GET', '/user/prescription-vault').then((r) => r.data),

  updateVault: (id: number, body: { title?: string | null; valid_until?: string | null }) =>
    request('PUT', `/user/prescription-vault/${id}`, { body }),

  /** Sends an earlier prescription again, to pharmacies near the address, with no new photo. */
  reorderPrescription: (p: { prescriptionId: number; latitude: number; longitude: number; addressId?: number }) =>
    request<{ message: string; assigned_pharmacies: number }>('POST', '/prescriptions', {
      body: { reorder_of: p.prescriptionId, mode: 'nearby', latitude: p.latitude, longitude: p.longitude, address_id: p.addressId },
    }),

  adherenceReport: (days = 30) =>
    request<{ data: AdherenceReport }>('GET', '/user/adherence-report', { query: { days } }).then((r) => r.data),

  deleteReminder: (id: number) => thenResync(request('DELETE', `/reminders/${id}`)),

  orders: (status?: string) =>
    request<{ data: Paginated<Order> }>('GET', '/user/orders', { query: { status } }).then((r) => r.data.data),

  /** The 4-digit code to give the delivery person; null until the order is on the way. */
  deliveryCode: (id: number) =>
    request<{ data: { code: string | null } }>('GET', `/user/orders/${id}/delivery-code`).then((r) => r.data.code),

  reorder: (id: number) => request<{ message: string }>('POST', `/orders/${id}/reorder`),

  approveQuote: (id: number) => request('POST', `/user/orders/${id}/quote/approve`),

  declineQuote: (id: number) => request('POST', `/user/orders/${id}/quote/decline`),

  confirmDelivery: (id: number) => request('POST', `/user/orders/${id}/confirm`),

  addresses: () => request<{ data: Address[] }>('GET', '/addresses').then((r) => r.data),

  addAddress: (a: NewAddress) => request<{ data: Address }>('POST', '/addresses', { body: a }).then((r) => r.data),

  deleteAddress: (id: number) => request('DELETE', `/addresses/${id}`),

  setDefaultAddress: (id: number) => request('PUT', `/addresses/${id}/default`),

  /** The API falls back to English for languages it has no FAQ text for. */
  faqs: () => request<{ data: Faq[] }>('GET', '/faqs/help').then((r) => r.data),

  sendHelp: (subject: string, message: string) => request('POST', '/help', { body: { subject, message } }),

  /** Open pharmacies whose name matches, nearest first, including ones too far to deliver. */
  searchPharmacies: (search: string, latitude: number, longitude: number) =>
    request<{ data: { data: PharmacyResult[] } }>('GET', '/pharmacies', {
      query: { search, lat: latitude, lng: longitude, radius: 5, limit: 20 },
    }).then((r) => r.data.data),

  /** Open pharmacies that deliver to this point (within 5 km), nearest first. */
  nearbyPharmacies: (latitude: number, longitude: number) =>
    request<{ data: { data: PharmacyResult[] } }>('GET', '/pharmacies', {
      query: { lat: latitude, lng: longitude, radius: 5, limit: 30 },
    }).then((r) => r.data.data),

  /**
   * Sends prescription photos to every verified pharmacy within 5 km, or only
   * to the pharmacy the person chose.
   */
  uploadPrescription: (p: {
    uris: string[];
    latitude: number;
    longitude: number;
    addressId?: number;
    notes?: string;
    pharmacyId?: number;
  }) => {
    const form = new FormData();
    p.uris.forEach((uri, i) => {
      // React Native's FormData accepts { uri, name, type } for files.
      form.append('files[]', { uri, name: `prescription-${i + 1}.jpg`, type: 'image/jpeg' } as unknown as Blob);
    });
    form.append('mode', p.pharmacyId ? 'single' : 'nearby');
    if (p.pharmacyId) form.append('pharmacy_id', String(p.pharmacyId));
    form.append('latitude', String(p.latitude));
    form.append('longitude', String(p.longitude));
    if (p.addressId) form.append('address_id', String(p.addressId));
    if (p.notes) form.append('notes', p.notes);
    return request<{ message: string }>('POST', '/prescriptions', { form });
  },

  doses: (from: string, to: string) =>
    request<{ data: DoseLog[] }>('GET', '/doses', { query: { from, to } }).then((r) => r.data),

  logDose: (reminder_id: number, scheduled_for: string, status: 'taken' | 'skipped') =>
    request<{ data: DoseLog }>('POST', '/doses', { body: { reminder_id, scheduled_for, status } }).then((r) => r.data),

  family: () =>
    request<{ data: { my_caregivers: FamilyPerson[]; i_care_for: FamilyPerson[] } }>('GET', '/caregivers').then((r) => r.data),

  familyInvite: () => request<{ data: { code: string; expires_at: string } }>('POST', '/caregivers/invite').then((r) => r.data),

  familyAccept: (code: string) =>
    request<{ data: { id: number; patient_id: number; name: string | null } }>('POST', '/caregivers/accept', {
      body: { code },
    }).then((r) => r.data),

  plan: () => request<{ data: PlanStatus }>('GET', '/plan').then((r) => r.data),

  familyRemove: (id: number) => request('DELETE', `/caregivers/${id}`),

  familySummary: (patientId: number) =>
    request<{ data: FamilySummary }>('GET', `/caregivers/patients/${patientId}/summary`).then((r) => r.data),

  clearNotification: (id: number) => request('DELETE', `/notifications/${id}`),
  clearAllNotifications: () => request('DELETE', '/notifications'),

  notifications: () =>
    request<{ data: Paginated<AppNotification> }>('GET', '/notifications').then((r) => r.data.data),
};
