/** Typed calls to the existing Mcare Laravel API for pharmacies (routes/api.php, "vendor" routes). */
import { request } from './client';

export interface User {
  id: number;
  name: string | null;
  mobile_number: string;
  role: string;
  email?: string | null;
  preferred_language?: string | null;
}

export type VerificationStatus = 'pending' | 'approved' | 'rejected' | string;

export interface PharmacyDetails {
  id: number;
  owner_name: string | null;
  pharmacy_name: string;
  license_number: string | null;
  registration_number: string | null;
  gst_number: string | null;
  address_line: string | null;
  area: string | null;
  city: string | null;
  state: string | null;
  pincode: string | null;
  landmark: string | null;
  latitude: number | string | null;
  longitude: number | string | null;
  is_delivery_available: boolean;
  pharmacy_photo_url: string | null;
  license_file_url: string | null;
  gst_file_url: string | null;
  /** Extra shop photos (the cover is pharmacy_photo_url). Older servers leave these out. */
  photos?: { id: number; url: string }[];
  license_pages?: string[];
  gst_pages?: string[];
  verification_status: VerificationStatus;
  is_verified: boolean;
  /** Website listing settings. Older servers leave these out. */
  show_on_website?: boolean;
  delivery_radius_km?: number | null;
  service_pincodes?: string[];
  website_url?: string | null;
}

export interface NewPharmacy {
  owner_name: string;
  pharmacy_name: string;
  license_number: string;
  registration_number: string;
  gst_number?: string;
  address_line: string;
  area: string;
  landmark?: string;
  city: string;
  state: string;
  pincode: string;
  latitude: number;
  longitude: number;
}

export interface Address {
  id: number;
  name?: string | null;
  phone?: string | null;
  address_line: string | null;
  city: string | null;
  state?: string | null;
  pincode: string | null;
  latitude?: number | string | null;
  longitude?: number | string | null;
}

export interface Patient {
  id: number;
  name: string | null;
  mobile_number: string;
  address?: Address | null;
}

export interface PrescriptionFile {
  id: number;
  url: string | null;
}

export interface Prescription {
  id: number;
  status: string;
  notes: string | null;
  latitude: number | string | null;
  longitude: number | string | null;
  created_at: string;
  user?: Patient | null;
  address?: Address | null;
  files?: PrescriptionFile[];
  order?: { id: number; status: string; address?: Address | null } | null;
}

/** One prescription sent to this pharmacy (a row of prescription_pharmacies). */
export interface Assignment {
  id: number;
  prescription_id: number;
  status: 'sent' | 'accepted' | 'rejected' | string;
  rejection_reason: string | null;
  distance_km: number | null;
  created_at: string;
  prescription: Prescription;
}

export interface Order {
  id: number;
  status: string;
  total_amount: string | number | null;
  delivery_date: string | null;
  delivery_clock_time: string | null;
  delivery_time: string | null;
  delivery_note: string | null;
  /** The price sent to the patient, who approves it before preparing. */
  quote_amount?: string | number | null;
  quote_note?: string | null;
  quote_status?: 'pending' | 'approved' | 'declined' | null;
  substitutes?: Substitute[] | null;
  needs_cold_chain?: boolean;
  delivery_proof?: 'otp' | 'photo' | null;
  payment_status?: string;
  payment_method?: string;
  created_at: string;
  completed_at?: string | null;
  user?: Patient | null;
  address?: Address | null;
  prescription?: Prescription | null;
}

export interface HistoryOrder {
  id: number;
  status: string;
  created_at: string;
  completed_at: string | null;
  total_amount: string | number | null;
  user: { name: string | null; mobile_number: string | null };
  prescription_image: string | null;
}

export interface Analytics {
  totals: { completed_deliveries: number; total_earnings: number };
  daily: { label: string; total: number; revenue: number | string }[];
  monthly: { label: string; total: number; revenue: number | string }[];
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

export interface DeliveryUpdate {
  amount?: number;
  delivery_date?: string; // YYYY-MM-DD
  delivery_clock_time?: string; // HH:mm
  delivery_note?: string;
}

export interface PharmacyUpdate {
  name: string;
  mobile_number: string;
  email?: string | null;
  pharmacy_name: string;
  license_number: string;
  registration_number?: string;
  gst_number?: string;
  address_line: string;
  area: string;
  landmark?: string;
  city: string;
  state: string;
  pincode: string;
}

export interface ExportRow {
  order_id: number;
  customer_name: string;
  prescription_count: number;
  delivered_date: string | null;
  amount: number;
  delivery_status: string;
}

export interface ExportResult {
  summary: { total_prescriptions_delivered: number; total_earnings: number; orders_count: number };
  data: ExportRow[];
}

type Paginated<T> = { data: T[]; current_page: number; last_page: number };

/** A photo or a PDF chosen on the phone. */
export interface PickedFile {
  uri: string;
  name?: string | null;
  mimeType?: string | null;
}

/** "application/pdf" etc. from what the picker told us, or from the file name. */
export function fileType(file: PickedFile): { ext: 'pdf' | 'png' | 'jpg'; type: string } {
  const source = `${file.mimeType ?? ''} ${file.name ?? ''} ${file.uri.split('?')[0]}`.toLowerCase();
  if (/pdf/.test(source)) return { ext: 'pdf', type: 'application/pdf' };
  if (/png/.test(source)) return { ext: 'png', type: 'image/png' };
  return { ext: 'jpg', type: 'image/jpeg' };
}

/** React Native's FormData takes { uri, name, type } objects for files. */
function fileField(file: PickedFile | string, name: string) {
  const f = typeof file === 'string' ? { uri: file } : file;
  const { ext, type } = fileType(f);
  return { uri: f.uri, name: `${name}.${ext}`, type } as unknown as Blob;
}

/** A medicine given instead of the prescribed one; the patient approves it with the price. */
export interface Substitute {
  prescribed: string;
  substitute: string;
  note?: string;
}

export interface WebsiteSettings {
  show_on_website: boolean;
  delivery_radius_km: number | null;
  service_pincodes: string[];
}

/** One medicine from the shared list, with this pharmacy's stock details. */
export interface StockItem {
  id: number;
  name: string;
  strength: string | null;
  form: string | null;
  generic_name: string | null;
  needs_cold_chain: boolean;
  in_stock: boolean;
  listed: boolean;
  price: string | number | null;
  stock_quantity: number | null;
  expiry_date: string | null;
  expires_soon: boolean;
}

export interface StockUpdate {
  in_stock: boolean;
  price?: number | null;
  stock_quantity?: number | null;
  expiry_date?: string | null;
}

/** The pharmacy's plan. Plans are sold only on the website, so no price here. */
export interface PlanStatus {
  plan: string;
  plan_name: string;
  is_trial: boolean;
  ends_at: string | null;
  days_left: number | null;
}

export const api = {
  sendOtp: (mobile: string) =>
    request<{ success: boolean }>('POST', '/auth/send-otp', { body: { mobile_number: mobile, role: 'vendor' } }),

  verifyOtp: (mobile: string, otp: string) =>
    request<{ token: string; is_new_user: boolean; user: User }>('POST', '/auth/verify-otp', {
      body: { mobile_number: mobile, otp, role: 'vendor' },
    }),

  setLanguage: (preferred_language: string) =>
    request('POST', '/update-profile', { body: { preferred_language } }),

  saveFcmToken: (fcm_token: string, platform: string) =>
    request('POST', '/save-fcm-token', { body: { fcm_token, platform } }),

  logout: () => request('POST', '/auth/logout').catch(() => undefined),

  /** Deletes the account, removes the shop and its files on the server (Google Play rule). */
  deleteAccount: () => request('DELETE', '/account'),

  /** null when this vendor has not registered a pharmacy yet. */
  pharmacy: async (): Promise<{ pharmacy: PharmacyDetails; user: Partial<User> } | null> => {
    const head = await request<{ data: { exists: boolean } }>('GET', '/vendor/pharmacy');
    if (!head.data.exists) return null;
    const full = await request<{ data: { pharmacy: PharmacyDetails; user: Partial<User> } }>(
      'GET',
      '/vendor/pharmacy/details',
    );
    return full.data;
  },

  registerPharmacy: (p: NewPharmacy, photoUri?: string) => {
    const form = new FormData();
    Object.entries(p).forEach(([k, v]) => v !== undefined && v !== '' && form.append(k, String(v)));
    if (photoUri) form.append('pharmacy_photo', fileField(photoUri, 'pharmacy'));
    return request<{ data: { pharmacy_id: number } }>('POST', '/vendor/pharmacy', { form });
  },

  /** Every page of the licence (required) and of the GST certificate (optional). */
  uploadDocuments: (license: PickedFile[], gst: PickedFile[] = []) => {
    const form = new FormData();
    license.forEach((f, i) => form.append('license_files[]', fileField(f, `license-${i + 1}`)));
    gst.forEach((f, i) => form.append('gst_files[]', fileField(f, `gst-${i + 1}`)));
    return request<{ data: { verification_status: string } }>('POST', '/vendor/pharmacy/documents', { form });
  },

  /** Adds shop photos; the first becomes the main photo when there is none. */
  addPhotos: (uris: string[]) => {
    const form = new FormData();
    uris.forEach((uri, i) => form.append('photos[]', fileField(uri, `photo-${i + 1}`)));
    return request<{ data: { photos: { id: number; url: string }[] } }>('POST', '/vendor/pharmacy/photos', { form });
  },

  deletePhoto: (id: number) => request('DELETE', `/vendor/pharmacy/photos/${id}`),

  updatePhoto: (uri: string) => {
    const form = new FormData();
    form.append('pharmacy_photo', fileField(uri, 'pharmacy'));
    return request('POST', '/vendor/pharmacy/update-photo', { form });
  },

  /** Saves the owner's and pharmacy's details. The API needs every required field each time. */
  updatePharmacy: (p: PharmacyUpdate) =>
    request<{ data: { pharmacy: PharmacyDetails } }>('PUT', '/vendor/pharmacy', { body: p }),

  /** Delivered and completed orders between two dates (YYYY-MM-DD), for the export file. */
  exportDelivered: (from_date: string, to_date: string) =>
    request<ExportResult>('GET', '/vendor/orders/export', { query: { from_date, to_date } }),

  /** "Receive orders" switch. Offline pharmacies get no new prescriptions. */
  setOnline: (online: boolean) =>
    request<{ data: { is_active: boolean } }>('POST', '/vendor/pharmacy/toggle-status', {
      body: { is_active: online },
    }).then((r) => r.data.is_active),

  inbox: () => request<{ data: Assignment[] }>('GET', '/vendor/prescriptions').then((r) => r.data),

  /** Accepting creates the order and withdraws the prescription from other pharmacies. */
  answerPrescription: (assignmentId: number, status: 'accepted' | 'rejected', rejection_reason?: string) =>
    request('POST', `/vendor/prescriptions/${assignmentId}/status`, { body: { status, rejection_reason } }),

  orders: (status?: string) =>
    request<{ data: Paginated<Order> }>('GET', '/vendor/orders', { query: { status } }).then((r) => r.data.data),

  order: (id: number | string) =>
    request<{ data: Order; distance_km: number | null }>('GET', `/vendor/orders/${id}`),

  updateOrder: (id: number, status: string, delivery: DeliveryUpdate = {}) =>
    request<{ data: Order }>('PUT', `/vendor/orders/${id}/status`, { body: { status, ...delivery } }).then(
      (r) => r.data,
    ),

  sendQuote: (id: number, amount: number, note?: string, extra: { substitutes?: Substitute[]; needs_cold_chain?: boolean } = {}) =>
    request<{ data: Order; auto_approved: boolean }>('POST', `/vendor/orders/${id}/quote`, {
      body: { amount, note, ...extra },
    }),

  /** Marks an out-for-delivery order delivered with the patient's code or a handover photo. */
  deliver: (id: number, proof: { otp: string } | { photoUri: string }) => {
    if ('otp' in proof)
      return request<{ data: Order }>('POST', `/vendor/orders/${id}/deliver`, { body: { otp: proof.otp } }).then((r) => r.data);
    const form = new FormData();
    form.append('photo', fileField(proof.photoUri, `delivery-${id}`));
    return request<{ data: Order }>('POST', `/vendor/orders/${id}/deliver`, { form }).then((r) => r.data);
  },

  updateWebsite: (w: WebsiteSettings) =>
    request<{ data: WebsiteSettings & { is_listed: boolean } }>('PUT', '/vendor/pharmacy/website', { body: w }).then(
      (r) => r.data,
    ),

  medicines: (q?: string) =>
    request<{ data: StockItem[]; summary: { stocked: number; expiring_soon: number } }>('GET', '/vendor/medicines', {
      query: { q: q || undefined },
    }),

  addMedicine: (name: string, strength?: string) =>
    request<{ data: { id: number } }>('POST', '/vendor/medicines', { body: { name, strength: strength || undefined } }),

  updateMedicine: (id: number, u: StockUpdate) => request('PUT', `/vendor/medicines/${id}`, { body: u }),

  removeMedicine: (id: number) => request('DELETE', `/vendor/medicines/${id}`),

  history: () => request<{ orders: HistoryOrder[] }>('GET', '/order-history').then((r) => r.orders),

  analytics: () => request<{ data: Analytics }>('GET', '/vendor/analytics').then((r) => r.data),

  plan: () => request<{ data: PlanStatus }>('GET', '/plan').then((r) => r.data),
  faqs: () => request<{ data: Faq[] }>('GET', '/faqs/help').then((r) => r.data),

  sendHelp: (subject: string, message: string) => request('POST', '/help', { body: { subject, message } }),

  clearNotification: (id: number) => request('DELETE', `/notifications/${id}`),
  clearAllNotifications: () => request('DELETE', '/notifications'),

  notifications: () =>
    request<{ data: Paginated<AppNotification> }>('GET', '/notifications').then((r) => r.data.data),
};
