import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { Toaster as Sonner, toast } from 'sonner';
import { useIsMobile } from '@/hooks/use-mobile';

type FlashToast = { type: 'success' | 'info' | 'warning' | 'error'; message: string };

/** Toast kanan bawah (desktop) / atas (HP), UI/UX Brief 4. */
function Toaster() {
    const isMobile = useIsMobile();

    useEffect(() => {
        return router.on('success', (event) => {
            const data = event.detail.page.props.toast as FlashToast | null | undefined;

            if (data?.message) {
                toast[data.type](data.message);
            }
        });
    }, []);

    return (
        <Sonner
            position={isMobile ? 'top-center' : 'bottom-right'}
            duration={4000}
            toastOptions={{
                className: '!rounded-xl !border-line !bg-surface !text-ink !shadow-pop !font-sans',
            }}
        />
    );
}

export { Toaster };
