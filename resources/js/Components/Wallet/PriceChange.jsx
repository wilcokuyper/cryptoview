import PropTypes from 'prop-types';
import numeral from 'numeral';
import { FaCaretUp, FaCaretDown } from "react-icons/fa";

const SIZES = {
    sm: 'text-xs px-1.5 py-0.5 gap-0.5',
    md: 'text-sm px-2 py-0.5 gap-1',
};

// Darker text in light mode / lighter in dark mode keeps small badge text above 4.5:1 contrast.
const COLORS = {
    up: 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-400/10',
    down: 'text-rose-700 bg-rose-50 dark:text-rose-300 dark:bg-rose-400/10',
    unchanged: 'text-gray-600 bg-gray-100 dark:text-gray-300 dark:bg-slate-700',
};

// Round to cents. This also clears floating-point residue such as 1.4e-14, which
// numeral would otherwise format as "NaN", and avoids a red "-0.00%".
const toCents = value => Math.round(value * 100) / 100 || 0;

const signed = value => `${value > 0 ? '+' : ''}${numeral(value).format('0,0.00')}`;

/**
 * Badge showing a 24h change, colored by direction.
 * Renders a muted dash when the change is unknown.
 */
const PriceChange = ({ percent, absolute = null, size = 'sm', label = null, partial = false, className = '' }) => {
    const textSize = size === 'md' ? 'text-sm' : 'text-xs';
    const labelNode = label && (
        <span className={`${textSize} text-gray-500 dark:text-gray-400`}>{label}</span>
    );

    if (percent === null || percent === undefined || !Number.isFinite(percent)) {
        return (
            <span className={`inline-flex items-center gap-1.5 ${textSize} ${className}`}>
                {labelNode}
                <span className="text-gray-500 dark:text-gray-400">
                    <span aria-hidden="true">—</span>
                    <span className="sr-only">24 hour change unavailable</span>
                </span>
            </span>
        );
    }

    const roundedPercent = toCents(percent);
    const roundedAbsolute = absolute !== null && Number.isFinite(absolute) ? toCents(absolute) : null;

    // A tiny percentage can still be a visible amount (e.g. +2.00 on a large portfolio),
    // so the amount decides the direction when there is one.
    const sign = Math.sign(roundedAbsolute !== null && roundedAbsolute !== 0 ? roundedAbsolute : roundedPercent);
    const direction = sign > 0 ? 'up' : sign < 0 ? 'down' : 'unchanged';

    const formattedPercent = `${signed(roundedPercent)}%`;
    const text = roundedAbsolute !== null ? `${signed(roundedAbsolute)} (${formattedPercent})` : formattedPercent;
    const partialNote = 'Excludes holdings without 24 hour price data';

    return (
        <span className={`inline-flex items-center gap-1.5 ${className}`}>
            {labelNode}
            <span className={`inline-flex items-center font-medium rounded-md whitespace-nowrap ${SIZES[size]} ${COLORS[direction]}`}>
                {direction === 'up' && <FaCaretUp className="w-3 h-3" aria-hidden="true" />}
                {direction === 'down' && <FaCaretDown className="w-3 h-3" aria-hidden="true" />}
                <span className="sr-only">24 hour change {direction}:</span>
                <span>{text}</span>
            </span>
            {partial && (
                <span className={`${textSize} text-gray-500 dark:text-gray-400`} title={partialNote}>
                    <span aria-hidden="true">partial</span>
                    <span className="sr-only">{partialNote}</span>
                </span>
            )}
        </span>
    );
};

PriceChange.propTypes = {
    percent: PropTypes.number,
    absolute: PropTypes.number,
    size: PropTypes.oneOf(['sm', 'md']),
    label: PropTypes.string,
    partial: PropTypes.bool,
    className: PropTypes.string,
};

export default PriceChange;
