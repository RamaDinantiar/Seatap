import {
    AirVent,
    AppWindow,
    Archive,
    Armchair,
    BedDouble,
    Bike,
    Car,
    Cctv,
    Check,
    Clock,
    CookingPot,
    Fan,
    Heater,
    type LucideIcon,
    ShieldCheck,
    Shirt,
    ShowerHead,
    Sofa,
    Tv,
    WashingMachine,
    Wifi,
} from 'lucide-react';

const ICONS: Record<string, LucideIcon> = {
    'air-vent': AirVent,
    fan: Fan,
    'shower-head': ShowerHead,
    heater: Heater,
    'bed-double': BedDouble,
    archive: Archive,
    armchair: Armchair,
    'app-window': AppWindow,
    tv: Tv,
    wifi: Wifi,
    bike: Bike,
    car: Car,
    'cooking-pot': CookingPot,
    'washing-machine': WashingMachine,
    sofa: Sofa,
    cctv: Cctv,
    'shield-check': ShieldCheck,
    clock: Clock,
    shirt: Shirt,
};

export function FacilityIcon({ name, className }: { name: string; className?: string }) {
    const Icon = ICONS[name] ?? Check;

    return <Icon className={className} strokeWidth={1.75} />;
}
