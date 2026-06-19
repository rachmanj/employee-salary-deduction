import { useEffect } from 'react';
import { usePage } from '@inertiajs/react';
import { App } from 'antd';

export function FlashListener() {
    const { flash } = usePage().props;
    const { message } = App.useApp();

    useEffect(() => {
        if (flash?.success) message.success(flash.success);
        if (flash?.error) message.error(flash.error);
    }, [flash, message]);

    return null;
}
