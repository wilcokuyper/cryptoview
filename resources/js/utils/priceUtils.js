/**
 * Get the EUR price for a given currency from the prices array
 * @param {string} currency - The currency symbol/name to look up
 * @param {Array} prices - Array of price objects with name and prices.EUR
 * @returns {number} The EUR price or 0 if not found
 */
export const getPriceForCurrency = (currency, prices) => {
    const asset = prices.find(p => p.name === currency);
    return asset?.prices?.EUR ?? 0;
};

/**
 * Calculate the total value of all assets in EUR
 * @param {Array} assets - Array of asset objects with currency and amount
 * @param {Array} prices - Array of price objects
 * @returns {number} Total value in EUR
 */
export const calculateTotalValue = (assets, prices) => {
    return assets.reduce((sum, item) => {
        const price = getPriceForCurrency(item.currency, prices);
        return sum + item.amount * price;
    }, 0);
};

/**
 * Get the 24h EUR price change (in percent) for a given currency
 * @param {string} currency - The currency symbol/name to look up
 * @param {Array} prices - Array of price objects with name and change24h.EUR
 * @returns {number|null} The 24h change in percent, or null when unknown
 */
export const getChangeForCurrency = (currency, prices) => {
    const asset = prices.find(p => p.name === currency);
    const change = asset?.change24h?.EUR;
    return typeof change === 'number' && Number.isFinite(change) ? change : null;
};

const isFiniteNumber = value => typeof value === 'number' && Number.isFinite(value);

/**
 * Get the EUR price of a currency 24 hours ago.
 * Prefers the provider's 24h open price; falls back to deriving it from the
 * current price and the 24h change percentage.
 * @param {string} currency - The currency symbol/name to look up
 * @param {Array} prices - Array of price objects
 * @returns {number|null} The price 24h ago, or null when unknown
 */
export const getPreviousPriceForCurrency = (currency, prices) => {
    const asset = prices.find(p => p.name === currency);
    if (!asset) {
        return null;
    }

    const open = asset.open24h?.EUR;
    if (isFiniteNumber(open) && open > 0) {
        return open;
    }

    const price = asset.prices?.EUR;
    const change = asset.change24h?.EUR;
    if (isFiniteNumber(price) && isFiniteNumber(change) && change > -100) {
        return price / (1 + change / 100);
    }

    return null;
};

/**
 * Calculate the 24h change of the portfolio, weighted by each holding's value.
 *
 * Holdings without a known 24h-ago price are left out of both the current and
 * the previous value, so they don't skew the percentage; `complete` is false
 * when that happened so the UI can say the figure is partial.
 *
 * @param {Array} assets - Array of asset objects with currency and amount
 * @param {Array} prices - Array of price objects
 * @returns {{ absolute: number, percent: number, complete: boolean }|null} null when no change data is available
 */
export const calculatePortfolioChange = (assets, prices) => {
    let current = 0;
    let previous = 0;
    let complete = true;

    for (const item of assets) {
        const amount = Number(item.amount);
        if (!Number.isFinite(amount) || amount === 0) {
            continue;
        }

        const previousPrice = getPreviousPriceForCurrency(item.currency, prices);
        if (previousPrice === null) {
            complete = false;
            continue;
        }

        current += amount * getPriceForCurrency(item.currency, prices);
        previous += amount * previousPrice;
    }

    if (previous <= 0) {
        return null;
    }

    return {
        absolute: current - previous,
        percent: ((current - previous) / previous) * 100,
        complete,
    };
};
