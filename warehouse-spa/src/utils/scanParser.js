/**
 * Parse scanned barcode/QR code and extract medicine identifiers.
 * Handles structured (JSON, key=value) and unstructured formats.
 */

const QUANTITY_PATTERNS = [
  /\b(?:QTY|QUANTITY|PACK|BOX|PCS|COUNT)[:\s=]*(\d+)/i,
  /\b(\d+)\s*(?:PCS|PACK|BOX|UNITS?)\b/i,
];

const NOISE_PATTERNS = [
  /\bLOT[:\s=][^\s;,|]+/gi,
  /\bEXP(?:IRY)?[:\s=][^\s;,|]+/gi,
  /\bMFG[:\s=][^\s;,|]+/gi,
  /\bDATE[:\s=][^\s;,|]+/gi,
  /\bSERIAL[:\s=][^\s;,|]+/gi,
  /\bBATCH[:\s=][^\s;,|]+/gi,
  /\d{2}[\/\-]\d{2}[\/\-]\d{2,4}/g, // Date patterns
  /\d{4}[\/\-]\d{2}[\/\-]\d{2}/g,   // ISO date patterns
];

const KEY_MAPPINGS = {
  atc_code: ['ATC', 'ATC_CODE', 'ATCCODE'],
  item_code: ['ITEM', 'ITEM_CODE', 'ITEMCODE', 'CODE', 'PRODUCT_CODE', 'SKU'],
  name: ['NAME', 'GENERIC', 'MOLECULE', 'DRUG', 'MEDICINE', 'PRODUCT', 'DESCRIPTION'],
  qty_in_box: ['QTY', 'QUANTITY', 'PACK', 'BOX', 'PCS', 'COUNT', 'UNITS'],
};

/**
 * Try to parse as JSON
 */
function tryParseJSON(rawCode) {
  try {
    const parsed = JSON.parse(rawCode);
    if (typeof parsed === 'object' && parsed !== null) {
      return parsed;
    }
  } catch {
    // Not JSON
  }
  return null;
}

/**
 * Try to parse key=value format (KEY=VALUE;KEY2=VALUE2 or KEY:VALUE|KEY2:VALUE2)
 */
function tryParseKeyValue(rawCode) {
  const patterns = [
    /([A-Z_]+)\s*[=:]\s*([^;|,\n]+)/gi,
  ];

  const result = {};
  let hasMatch = false;

  for (const pattern of patterns) {
    let match;
    while ((match = pattern.exec(rawCode)) !== null) {
      result[match[1].toUpperCase().trim()] = match[2].trim();
      hasMatch = true;
    }
  }

  return hasMatch ? result : null;
}

/**
 * Map parsed object keys to standard fields
 */
function mapToStandardFields(obj) {
  const candidates = {
    atc_code: null,
    item_code: null,
    name: null,
    qty_in_box: null,
  };

  const upperObj = {};
  for (const [key, value] of Object.entries(obj)) {
    upperObj[key.toUpperCase().replace(/[^A-Z0-9]/g, '_')] = value;
  }

  for (const [field, aliases] of Object.entries(KEY_MAPPINGS)) {
    for (const alias of aliases) {
      if (upperObj[alias] !== undefined) {
        const val = upperObj[alias];
        if (field === 'qty_in_box') {
          const num = parseInt(val, 10);
          if (!isNaN(num) && num > 0) {
            candidates.qty_in_box = num;
          }
        } else {
          candidates[field] = String(val).trim();
        }
        break;
      }
    }
  }

  return candidates;
}

/**
 * Extract quantity from raw string
 */
function extractQuantity(rawCode) {
  for (const pattern of QUANTITY_PATTERNS) {
    const match = rawCode.match(pattern);
    if (match && match[1]) {
      const qty = parseInt(match[1], 10);
      if (!isNaN(qty) && qty > 0 && qty < 10000) {
        return qty;
      }
    }
  }
  return null;
}

/**
 * Clean noise from raw string for name extraction
 */
function cleanNoise(rawCode) {
  let cleaned = rawCode;
  for (const pattern of NOISE_PATTERNS) {
    cleaned = cleaned.replace(pattern, ' ');
  }
  return cleaned.replace(/\s+/g, ' ').trim();
}

/**
 * Extract best name candidate from unstructured string
 */
function extractNameCandidate(rawCode) {
  const cleaned = cleanNoise(rawCode);
  
  // Try splitting by common delimiters
  const delimiters = /[|;,\n\t]/;
  if (delimiters.test(cleaned)) {
    const tokens = cleaned.split(delimiters)
      .map(t => t.trim())
      .filter(t => t.length > 2 && /[A-Za-z]/.test(t));
    
    if (tokens.length > 0) {
      // Return the longest meaningful token (likely the name)
      return tokens.reduce((a, b) => a.length >= b.length ? a : b);
    }
  }
  
  // If no delimiters or no valid tokens, return cleaned string
  if (cleaned.length > 0 && /[A-Za-z]/.test(cleaned)) {
    return cleaned;
  }
  
  return null;
}

/**
 * Generate normalized search terms from candidates
 */
function generateSearchTerms(candidates, rawCode) {
  const terms = [];
  
  if (candidates.atc_code) {
    terms.push(candidates.atc_code.toUpperCase());
  }
  if (candidates.item_code) {
    terms.push(candidates.item_code.toUpperCase());
  }
  if (candidates.name) {
    terms.push(candidates.name.toUpperCase());
    // Also add individual words > 3 chars
    const words = candidates.name.split(/\s+/).filter(w => w.length > 3);
    terms.push(...words.map(w => w.toUpperCase()));
  }
  
  // Fallback: use cleaned raw code
  if (terms.length === 0) {
    const cleaned = cleanNoise(rawCode).toUpperCase();
    if (cleaned.length > 0) {
      terms.push(cleaned);
    }
  }
  
  // Deduplicate
  return [...new Set(terms)];
}

/**
 * Main parsing function
 * @param {string} rawCode - The raw scanned code string
 * @returns {{ candidates: object, normalized_search_terms: string[], raw: string }}
 */
export function parseScannedCode(rawCode) {
  if (!rawCode || typeof rawCode !== 'string') {
    return {
      candidates: { atc_code: null, item_code: null, name: null, qty_in_box: null },
      normalized_search_terms: [],
      raw: rawCode || '',
    };
  }

  const trimmed = rawCode.trim();
  let candidates = {
    atc_code: null,
    item_code: null,
    name: null,
    qty_in_box: null,
  };

  // 1. Try JSON parsing
  const jsonObj = tryParseJSON(trimmed);
  if (jsonObj) {
    candidates = { ...candidates, ...mapToStandardFields(jsonObj) };
  } else {
    // 2. Try key=value parsing
    const kvObj = tryParseKeyValue(trimmed);
    if (kvObj) {
      candidates = { ...candidates, ...mapToStandardFields(kvObj) };
    }
  }

  // 3. Extract quantity if not already found
  if (!candidates.qty_in_box) {
    candidates.qty_in_box = extractQuantity(trimmed);
  }

  // 4. Extract name candidate if not already found
  if (!candidates.name && !candidates.atc_code && !candidates.item_code) {
    candidates.name = extractNameCandidate(trimmed);
  }

  // 5. If rawCode looks like a simple code (alphanumeric, no spaces), treat as item_code
  if (!candidates.atc_code && !candidates.item_code && !candidates.name) {
    const simple = trimmed.replace(/\s/g, '');
    if (/^[A-Za-z0-9\-_]+$/.test(simple) && simple.length >= 3 && simple.length <= 30) {
      candidates.item_code = simple.toUpperCase();
    }
  }

  // Generate search terms
  const normalized_search_terms = generateSearchTerms(candidates, trimmed);

  return {
    candidates,
    normalized_search_terms,
    raw: trimmed,
  };
}

/**
 * Check if we have usable identifiers for item lookup
 */
export function hasUsableIdentifiers(parsed) {
  const { candidates } = parsed;
  return !!(
    candidates.atc_code ||
    candidates.item_code ||
    (candidates.name && candidates.name.length >= 3)
  );
}

export default parseScannedCode;
