export type Tone = 'success' | 'warning' | 'danger' | 'info' | 'neutral' | 'dark';

export type Status = { value: string; label: string; tone: Tone };

export type Facility = { name: string; icon: string };

export type PropertyCard = {
    id: string;
    slug: string;
    name: string;
    gender: Status;
    is_exclusive: boolean;
    area: string;
    district: string;
    city: string;
    distance_km: number | null;
    price_from: number;
    available_rooms: number;
    size_m2: number | null;
    photo: string | null;
    photos: { url: string; caption: string | null }[];
    facilities: Facility[];
    lat: number;
    lng: number;
    is_favorite: boolean;
};

export type InvoiceItem = { kind: string; description: string; quantity: number; amount: number };

export type PaymentRow = {
    id: string;
    channel: string;
    method: string | null;
    amount: number;
    status: Status;
    paid_at: string | null;
    created_at: string;
};

export type Invoice = {
    id: string;
    number: string;
    type: Status;
    status: Status;
    is_overdue: boolean;
    overdue_days: number;
    period: string;
    period_start: string | null;
    period_end: string | null;
    issue_date: string;
    due_date: string;
    payable_until: string | null;
    total: number;
    paid_at: string | null;
    paid_via: string | null;
    manual_note: string | null;
    pay_url: string;
    is_payable: boolean;
    tenant: { id: string; name: string } | null;
    room: string | null;
    property: string | null;
    items: InvoiceItem[];
    payments: PaymentRow[];
};

export type Person = {
    id: string;
    name: string;
    email: string | null;
    phone: string | null;
    phone_masked: string;
    whatsapp_url: string | null;
};

export type Tenancy = {
    id: string;
    status: Status;
    start_date: string;
    end_date: string | null;
    rent_amount: number;
    cycle_months: number;
    source: 'pengajuan' | 'manual' | 'pindah_kamar';
    deposit_amount: number;
    deposit_status: string;
    next_period_start: string;
    tenant: Person | null;
    room: { id: string; number: string; floor: number | null; type: string | null } | null;
    property: { id: string; name: string } | null;
};

export type ComplaintUpdate = {
    id: string;
    author: string;
    is_owner: boolean;
    to_status: Status | null;
    message: string | null;
    created_at: string;
    photos: { id: string; url: string }[];
};

export type Complaint = {
    id: string;
    number: string;
    title: string;
    description: string;
    category: Status;
    status: Status;
    created_at: string;
    room: string | null;
    property: string | null;
    tenant: string | null;
    photos: { id: string; url: string }[];
    updates: ComplaintUpdate[];
};

export type Application = {
    id: string;
    number: string;
    status: Status;
    property: string;
    property_slug: string;
    room_type: string;
    room: string | null;
    move_in_date: string;
    cycle_months: number;
    rent: number;
    deposit: number;
    response_deadline_at: string;
    payment_deadline_at: string | null;
    pay_url: string | null;
    rejection_reason: string | null;
    created_at: string;
};

export type Option = { value: string; label: string };
export type PropertyOption = { id: string; name: string };
