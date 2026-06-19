export function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);
}

export const typeTagColor = {
    on_slip: 'green',
    off_slip_personal: 'blue',
    off_slip_cooperative: 'orange',
};
