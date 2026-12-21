const dateFormatter = new Intl.DateTimeFormat(undefined, {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
});

const dateTimeFormatter = new Intl.DateTimeFormat(undefined, {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: 'numeric',
    minute: '2-digit',
});

const parseNumericValue = (value: string | number): number | null => {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : null;
};

const parseDateValue = (value: string): Date | null => {
    const parsedDate = new Date(value);

    return Number.isNaN(parsedDate.getTime()) ? null : parsedDate;
};

export const formatDate = (value: string | null | undefined): string => {
    if (!value) {
        return '—';
    }

    const parsedDate = parseDateValue(value);

    return parsedDate ? dateFormatter.format(parsedDate) : value;
};

export const formatDateTime = (value: string | null | undefined): string => {
    if (!value) {
        return '—';
    }

    const parsedDate = parseDateValue(value);

    return parsedDate ? dateTimeFormatter.format(parsedDate) : value;
};

export const formatNumber = (
    value: string | number | null | undefined,
    maximumFractionDigits = 2,
): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const parsedNumber = parseNumericValue(value);

    if (parsedNumber === null) {
        return String(value);
    }

    return new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 0,
        maximumFractionDigits,
    }).format(parsedNumber);
};

export const formatCurrency = (
    value: string | number | null | undefined,
    currencyCode: string,
): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const parsedNumber = parseNumericValue(value);

    if (parsedNumber === null) {
        return `${value} ${currencyCode}`;
    }

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: currencyCode,
            maximumFractionDigits: 2,
        }).format(parsedNumber);
    } catch {
        return `${formatNumber(parsedNumber, 2)} ${currencyCode}`;
    }
};
