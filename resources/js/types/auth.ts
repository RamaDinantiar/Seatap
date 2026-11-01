export type AccountType = 'penyewa' | 'pemilik' | 'admin';

export type User = {
    id: string;
    name: string;
    first_name: string;
    email: string | null;
    phone: string | null;
    account_type: AccountType;
    home_url: string;
};

export type Auth = {
    user: User | null;
};
